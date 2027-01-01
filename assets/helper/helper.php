<?php
declare(strict_types=1);

/* ============================================================
 * Dameosai Admin - Single Central Helper, RBAC & Bootstrap
 * Links directly to /home/sites/31a/f/ff536b85a5/components/db/config.php
 * (falls back to parent workspace locally).
 * Per-file logs: /home/sites/31a/f/ff536b85a5/logs/admin-*.log
 * ============================================================ */
if (!defined('DAMEOS_PORTAL')) {
    define('DAMEOS_PORTAL', 'admin');
}
if (!defined('DAMEOS_APP_ROOT')) {
    define('DAMEOS_APP_ROOT', dirname(__DIR__, 2));
}

$liveRoot    = '/home/sites/31a/f/ff536b85a5';
$centralRoot = is_file($liveRoot . '/.env') ? $liveRoot : dirname(__DIR__, 3);
$centralCfg  = $centralRoot . DIRECTORY_SEPARATOR . 'components' . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'config.php';

if (is_file($centralCfg)) {
    require_once $centralCfg;
}

if (function_exists('dameos_start_session')) {
    dameos_start_session();
} elseif (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// Table-aware multi-DB PDO router so every legacy admin page automatically hits its exact DB
if (class_exists('DameosRoutingPDO')) {
    $pdo = new DameosRoutingPDO('admin');
}

if (!function_exists('admin_attach_users')) {
    /**
     * Batch-hydrates user fields from auth_db() onto rows from another DB (zero cross-DB JOINs, zero N+1).
     * @param array<int, array<string, mixed>> $rows
     * @param array<string, string> $fieldMap ['target_col' => 'users_col']
     */
    function admin_attach_users(array &$rows, string $idKey = 'user_id', array $fieldMap = ['user_name' => 'name']): void
    {
        $ids = [];
        foreach ($rows as $row) {
            $uid = trim((string) ($row[$idKey] ?? ''));
            if ($uid !== '') {
                $ids[$uid] = true;
            }
        }
        $userMap = [];
        if (!empty($ids)) {
            try {
                $idList = array_keys($ids);
                $ph     = implode(',', array_fill(0, count($idList), '?'));
                $stmt   = auth_db()->prepare("SELECT id, name, email, phone, company_name, first_name, last_name FROM users WHERE id IN ($ph)");
                $stmt->execute($idList);
                foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $u) {
                    $userMap[(string) $u['id']] = $u;
                }
            } catch (Throwable $e) {
                admin_log('db', 'warning', 'user_hydrate_failed', 'Failed batch-hydrating users from auth_db.', ['error' => $e->getMessage()]);
            }
        }
        foreach ($rows as &$row) {
            $uid = trim((string) ($row[$idKey] ?? ''));
            $u   = $userMap[$uid] ?? [];
            foreach ($fieldMap as $targetCol => $srcCol) {
                $row[$targetCol] = $u[$srcCol] ?? null;
            }
        }
        unset($row);
    }
}

/* ------------------------------------------------------------
 * 1. Portal URLs, DB Settings & Shared Escaping / Logging
 * ------------------------------------------------------------ */
$admin_urls      = function_exists('dameos_config_get') ? (array) dameos_config_get('urls', []) : [];
$global_settings = function_exists('dameos_load_site_settings') ? dameos_load_site_settings() : [];

if (!function_exists('h')) {
    function h(?string $value): string
    {
        return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('admin_log')) {
    /** @param array<string, mixed> $context */
    function admin_log(string $file, string $level, string $event, string $message, array $context = []): void
    {
        if (function_exists('dameos_write_log')) {
            dameos_write_log('admin-' . $file, $level, $event, $message, $context);
        }
    }
}

if (!function_exists('admin_url_for')) {
    function admin_url_for(string $portal, string $path = ''): string
    {
        global $admin_urls;
        $base  = rtrim((string) ($admin_urls[$portal] ?? ''), '/');
        $clean = ltrim($path, '/');
        if ($base === '') {
            return $clean === '' ? '/' : '/' . $clean;
        }
        return $clean === '' ? $base . '/' : $base . '/' . $clean;
    }
}

if (!function_exists('admin_site_url'))     { function admin_site_url(string $path = ''): string     { return admin_url_for('admin', $path); } }
if (!function_exists('admin_dai_url'))      { function admin_dai_url(string $path = ''): string      { return admin_url_for('site', $path); } }
if (!function_exists('admin_auth_url'))     { function admin_auth_url(string $path = ''): string     { return admin_url_for('auth', $path); } }
if (!function_exists('admin_policies_url')) { function admin_policies_url(string $path = ''): string { return admin_url_for('policies', $path); } }

if (!function_exists('admin_base_path')) {
    /**
     * Resolves the relative prefix back to admin/ root from any depth
     * (e.g. '' at admin/index.php, '../' at admin/central/dashboard.php).
     */
    function admin_base_path(): string
    {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $root   = str_replace('\\', '/', DAMEOS_APP_ROOT);
        if ($script !== '' && stripos($script, $root) === 0) {
            $rel   = ltrim(substr($script, strlen($root)), '/');
            $depth = substr_count($rel, '/');
            return str_repeat('../', $depth);
        }
        return '';
    }
}

if (!function_exists('admin_module_url')) {
    function admin_module_url(string $path = ''): string
    {
        return admin_base_path() . ltrim($path, '/');
    }
}

if (!function_exists('admin_asset_url')) {
    function admin_asset_url(string $relativePath): string
    {
        $clean    = ltrim($relativePath, '/');
        $diskPath = DAMEOS_APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
        $url      = admin_base_path() . $clean;
        if (is_file($diskPath)) {
            $ver = (int) @filemtime($diskPath);
            if ($ver > 0) {
                $url .= '?v=' . $ver;
            }
        }
        return $url;
    }
}

if (!function_exists('admin_current_module')) {
    function admin_current_module(): string
    {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $root   = str_replace('\\', '/', DAMEOS_APP_ROOT);
        if ($script !== '' && stripos($script, $root) === 0) {
            $rel = ltrim(substr($script, strlen($root)), '/');
            $dir = explode('/', $rel)[0] ?? '';
            if (in_array($dir, ['central', 'web', 'policies', 'lms', 'hrms', 'pms', 'support'], true)) {
                return $dir;
            }
        }
        return 'central';
    }
}

/* ------------------------------------------------------------
 * 2. CSRF Protection & Flash Notices
 * ------------------------------------------------------------ */
if (!function_exists('admin_csrf_token')) {
    function admin_csrf_token(): string
    {
        if (empty($_SESSION['admin_csrf_token'])) {
            $_SESSION['admin_csrf_token'] = bin2hex(random_bytes(32));
        }
        return (string) $_SESSION['admin_csrf_token'];
    }
}

if (!function_exists('admin_verify_csrf')) {
    function admin_verify_csrf(string $submitted): bool
    {
        $expected = (string) ($_SESSION['admin_csrf_token'] ?? '');
        return $expected !== '' && $submitted !== '' && hash_equals($expected, $submitted);
    }
}

if (!function_exists('admin_flash')) {
    function admin_flash(string $type, string $message): void
    {
        if (function_exists('dameos_flash_set')) {
            dameos_flash_set($type, $message);
            return;
        }
        $_SESSION['toast_type']    = $type;
        $_SESSION['toast_message'] = $message;
    }
}

if (!function_exists('admin_render_flash')) {
    function admin_render_flash(): string
    {
        if (function_exists('dameos_render_flash_notice')) {
            return dameos_render_flash_notice();
        }
        $msg = trim((string) ($_SESSION['toast_message'] ?? ''));
        if ($msg === '') {
            return '';
        }
        $type = (string) ($_SESSION['toast_type'] ?? 'info');
        unset($_SESSION['toast_message'], $_SESSION['toast_type']);
        return '<div class="dameos-notice dameos-notice-' . h($type) . '">' . h($msg) . '</div>';
    }
}

/* ------------------------------------------------------------
 * 3. Module & Portal Catalog (Single Source of Truth)
 * ------------------------------------------------------------ */
if (!function_exists('admin_portal_catalog')) {
    /**
     * All controllable portals (used for RBAC matrix, index cards & sidebar).
     * @return array<string, array{label: string, description: string, icon: string, is_admin_module: bool, entry: string}>
     */
    function admin_portal_catalog(): array
    {
        return [
            'central' => [
                'label'           => 'Central Administration',
                'description'     => 'Users, roles, permissions, settings, analytics, logs, companies & technologies.',
                'icon'            => 'solar:shield-user-bold',
                'is_admin_module' => true,
                'entry'           => 'central/dashboard',
            ],
            'web' => [
                'label'           => 'DameosAI Website',
                'description'     => 'Blog posts, categories, tags, shopping carts, orders, gateways & license API.',
                'icon'            => 'solar:global-bold',
                'is_admin_module' => true,
                'entry'           => 'web/dashboard',
            ],
            'policies' => [
                'label'           => 'Legal & Policies',
                'description'     => 'Manage Privacy, Terms, Refund, Cookies, and Account Deletion pages.',
                'icon'            => 'solar:document-text-bold',
                'is_admin_module' => true,
                'entry'           => 'policies/dashboard',
            ],
            'lms' => [
                'label'           => 'LMS Portal',
                'description'     => 'Learning programs, student applications & LMS onboarding credentials.',
                'icon'            => 'solar:notebook-bold',
                'is_admin_module' => true,
                'entry'           => 'lms/dashboard',
            ],
            'hrms' => [
                'label'           => 'HRMS Portal',
                'description'     => 'Internship positions, applicant reviews, education & experience records.',
                'icon'            => 'solar:users-group-two-rounded-bold',
                'is_admin_module' => true,
                'entry'           => 'hrms/dashboard',
            ],
            'pms' => [
                'label'           => 'PMS & Services',
                'description'     => 'Marketplace projects, service plans, categories, stacks & quote requests.',
                'icon'            => 'solar:box-bold',
                'is_admin_module' => true,
                'entry'           => 'pms/dashboard',
            ],
            'support' => [
                'label'           => 'Support & Outreach',
                'description'     => 'Contact inquiries, support tickets, replies, email dispatch & promotions.',
                'icon'            => 'solar:chat-round-dots-bold',
                'is_admin_module' => true,
                'entry'           => 'support/dashboard',
            ],
            'dameosai' => [
                'label'           => 'Dameosai Public Site',
                'description'     => 'Public website access for standard users.',
                'icon'            => 'solar:home-2-bold',
                'is_admin_module' => false,
                'entry'           => '',
            ],
        ];
    }
}

/* ------------------------------------------------------------
 * 4. Extensible Database-Backed RBAC & Server-Side Guards
 * ------------------------------------------------------------ */
if (!function_exists('admin_get_roles')) {
    /** @return array<int, array<string, mixed>> */
    function admin_get_roles(): array
    {
        try {
            return auth_db()->query('SELECT * FROM roles ORDER BY is_system DESC, name ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            admin_log('rbac', 'warning', 'roles_load_failed', 'Unable to read roles table.', ['error' => $e->getMessage()]);
            return [];
        }
    }
}

if (!function_exists('admin_get_role_permissions')) {
    /** @return array<string, bool> */
    function admin_get_role_permissions(string $roleSlug): array
    {
        $slug = strtolower(trim($roleSlug));
        $perms = [];
        try {
            $stmt = auth_db()->prepare('SELECT portal, can_access FROM role_portal_permissions WHERE role_slug = ?');
            $stmt->execute([$slug]);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $perms[strtolower((string) $row['portal'])] = ((int) $row['can_access']) === 1;
            }
        } catch (Throwable $e) {
            admin_log('rbac', 'warning', 'perms_load_failed', 'Unable to read role_portal_permissions.', ['role' => $slug, 'error' => $e->getMessage()]);
        }
        return $perms;
    }
}

if (!function_exists('admin_user_can_access_portal')) {
    /**
     * Authoritative RBAC check:
     *   - admin / super-admin -> full access to all portals
     *   - user                -> Dameosai public site ONLY (never admin portals)
     *   - custom roles        -> strictly DB role_portal_permissions
     */
    function admin_user_can_access_portal(string $role, string $portal): bool
    {
        $r = strtolower(trim($role));
        $p = strtolower(trim($portal));

        if ($r === '' || $p === '') {
            return false;
        }
        if ($r === 'admin' || $r === 'super-admin') {
            return true;
        }
        if ($r === 'user') {
            return $p === 'dameosai';
        }

        $perms = admin_get_role_permissions($r);
        return !empty($perms[$p]);
    }
}

if (!function_exists('admin_current_user')) {
    /** @return array<string, mixed>|null */
    function admin_current_user(): ?array
    {
        global $current_user;
        if (is_array($current_user) && !empty($current_user['id'])) {
            return $current_user;
        }

        if (function_exists('dameos_sso_current_user')) {
            $ssoUser = dameos_sso_current_user();
            if (is_array($ssoUser)) {
                $current_user = $ssoUser;
                return $ssoUser;
            }
        }

        $uid = (string) ($_SESSION['auth_user_id'] ?? ($_SESSION['user_id'] ?? ''));
        if ($uid === '') {
            return null;
        }

        try {
            $stmt = auth_db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
            $stmt->execute([$uid]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if (is_array($row)) {
                $current_user = $row;
                return $row;
            }
        } catch (Throwable $e) {
            admin_log('auth', 'error', 'user_load_failed', 'Failed loading current user.', ['error' => $e->getMessage()]);
        }
        return null;
    }
}

if (!function_exists('admin_redirect_url_for_role')) {
    function admin_redirect_url_for_role(string $role): string
    {
        $r = strtolower(trim($role));
        if ($r === 'admin' || $r === 'super-admin') {
            return admin_site_url('index');
        }
        if ($r === 'user') {
            return admin_dai_url();
        }
        foreach (admin_portal_catalog() as $portal => $meta) {
            if (!empty($meta['is_admin_module']) && admin_user_can_access_portal($r, $portal)) {
                return admin_site_url($meta['entry']);
            }
        }
        return admin_dai_url();
    }
}

if (!function_exists('admin_is_mobile_or_tablet')) {
    /**
     * Detects mobile phones and tablets via Client Hints + User-Agent.
     */
    function admin_is_mobile_or_tablet(): bool
    {
        if (PHP_SAPI === 'cli') {
            return false;
        }
        if (($_SERVER['HTTP_SEC_CH_UA_MOBILE'] ?? '') === '?1') {
            return true;
        }
        $ua = (string) ($_SERVER['HTTP_USER_AGENT'] ?? '');
        return preg_match('/Android|iPhone|iPad|iPod|Tablet|Kindle|Silk|PlayBook|Mobile|IEMobile|Opera Mini|webOS|BlackBerry/i', $ua) === 1;
    }
}

if (!function_exists('admin_enforce_desktop_only')) {
    /**
     * Restricts the Admin Panel to desktop viewports/devices.
     * Redirects mobile & tablet clients immediately to SITE_URL (dameosai.com).
     */
    function admin_enforce_desktop_only(): void
    {
        if (!admin_is_mobile_or_tablet()) {
            return;
        }
        $expectsJson = strpos(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json') !== false;
        if ($expectsJson) {
            http_response_code(403);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'message' => 'Admin Panel is only available on desktop devices.']);
            exit;
        }
        $dest = admin_dai_url();
        header('Location: ' . ($dest !== '' && $dest !== '/' ? $dest : 'https://dameosai.com/'), true, 302);
        exit;
    }
}

if (!function_exists('admin_require_portal_access')) {
    /**
     * Server-side authorization guard called on every protected admin page.
     * Prevents unauthorized direct URL access (returns HTTP 403).
     */
    function admin_require_portal_access(string $portal): void
    {
        admin_enforce_desktop_only();
        $user = admin_current_user();
        if ($user === null) {
            $scheme   = (function_exists('dameos_is_https') && dameos_is_https()) ? 'https' : 'http';
            $host     = (string) ($_SERVER['HTTP_HOST'] ?? '');
            $reqUri   = (string) ($_SERVER['REQUEST_URI'] ?? '/');
            $currUrl  = $host !== '' ? ($scheme . '://' . $host . $reqUri) : '';
            $loginUrl = admin_auth_url('login' . ($currUrl !== '' ? '?redirect=' . rawurlencode($currUrl) : ''));
            header('Location: ' . ($loginUrl !== '/' ? $loginUrl : '/login'), true, 302);
            exit;
        }

        $role = (string) ($user['role'] ?? 'user');
        if (!admin_user_can_access_portal($role, $portal)) {
            admin_log('rbac', 'warning', 'access_denied', 'Blocked unauthorized direct URL access.', [
                'user_id' => (string) ($user['id'] ?? ''),
                'role'    => $role,
                'portal'  => $portal,
            ]);
            if (function_exists('dameos_error_page_url')) {
                $errUrl = dameos_error_page_url(403);
                if ($errUrl !== '' && str_starts_with($errUrl, 'http')) {
                    header('Location: ' . $errUrl, true, 302);
                    exit;
                }
            }
            http_response_code(403);
            exit('403 Forbidden — Access Denied.');
        }
    }
}

/* ------------------------------------------------------------
 * 5. Real Database-Driven Module Statistics (Zero Fake Data)
 * ------------------------------------------------------------ */
if (!function_exists('admin_table_count')) {
    function admin_table_count(string $dbKey, string $table, string $where = ''): int
    {
        try {
            $sql = 'SELECT COUNT(*) FROM `' . preg_replace('/[^a-zA-Z0-9_]/', '', $table) . '`'
                . ($where !== '' ? ' WHERE ' . $where : '');
            return (int) get_db_connection($dbKey)->query($sql)->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }
}

if (!function_exists('admin_get_module_stats')) {
    /**
     * Returns ONLY actual DB record counts relevant to the requested module.
     * @return array<int, array{label: string, value: int, icon: string}>
     */
    function admin_get_module_stats(string $module): array
    {
        switch (strtolower(trim($module))) {
            case 'central':
                return [
                    ['label' => 'Total Users',     'value' => admin_table_count('auth', 'users'),            'icon' => 'solar:users-group-rounded-bold'],
                    ['label' => 'Active Sessions', 'value' => admin_table_count('auth', 'user_sessions'),    'icon' => 'solar:shield-check-bold'],
                    ['label' => 'Defined Roles',   'value' => admin_table_count('auth', 'roles'),            'icon' => 'solar:key-bold'],
                    ['label' => 'Companies',       'value' => admin_table_count('admin', 'companies'),       'icon' => 'solar:buildings-2-bold'],
                    ['label' => 'Technologies',    'value' => admin_table_count('admin', 'technologies'),    'icon' => 'solar:code-square-bold'],
                    ['label' => 'Activity Logs',   'value' => admin_table_count('admin', 'activity_logs'),   'icon' => 'solar:history-bold'],
                ];

            case 'web':
                return [
                    ['label' => 'Blog Posts',      'value' => admin_table_count('dai', 'blog_posts'),        'icon' => 'solar:notebook-bookmark-bold'],
                    ['label' => 'Blog Categories', 'value' => admin_table_count('dai', 'blog_categories'),   'icon' => 'solar:folder-bold'],
                    ['label' => 'Orders',          'value' => admin_table_count('dai', 'orders'),            'icon' => 'solar:bag-check-bold'],
                    ['label' => 'Active Carts',    'value' => admin_table_count('dai', 'cart'),              'icon' => 'solar:cart-bold'],
                    ['label' => 'Product Keys',    'value' => admin_table_count('dai', 'product_keys'),      'icon' => 'solar:key-bold'],
                    ['label' => 'Subscribers',     'value' => admin_table_count('dai', 'subscribers'),       'icon' => 'solar:letter-bold'],
                ];

            case 'policies':
                return [
                    ['label' => 'Total Policies',  'value' => admin_table_count('admin', 'policies'),                                'icon' => 'solar:document-text-bold'],
                    ['label' => 'Published',       'value' => admin_table_count('admin', 'policies', 'is_published = 1'),            'icon' => 'solar:check-circle-bold'],
                    ['label' => 'Visible in Nav',  'value' => admin_table_count('admin', 'policies', 'show_in_nav = 1'),             'icon' => 'solar:hamburger-menu-bold'],
                    ['label' => 'SEO Meta Rows',   'value' => admin_table_count('admin', 'page_meta', "portal = 'policies'"),        'icon' => 'solar:global-bold'],
                ];

            case 'lms':
                return [
                    ['label' => 'Learning Programs', 'value' => admin_table_count('lms', 'learning_programs'),                             'icon' => 'solar:notebook-bold'],
                    ['label' => 'Applications',      'value' => admin_table_count('lms', 'learning_applications'),                         'icon' => 'solar:document-bold'],
                    ['label' => 'Pending Review',    'value' => admin_table_count('lms', 'learning_applications', "status = 'pending'"),   'icon' => 'solar:clock-circle-bold'],
                ];

            case 'hrms':
                return [
                    ['label' => 'Open Positions',   'value' => admin_table_count('hrms', 'internship_positions'),                    'icon' => 'solar:case-bold'],
                    ['label' => 'Applications',     'value' => admin_table_count('hrms', 'internships'),                             'icon' => 'solar:users-group-two-rounded-bold'],
                    ['label' => 'Pending Review',   'value' => admin_table_count('hrms', 'internships', "status = 'pending'"),       'icon' => 'solar:clock-circle-bold'],
                    ['label' => 'Education Rows',   'value' => admin_table_count('hrms', 'user_education'),                          'icon' => 'solar:square-academic-cap-bold'],
                ];

            case 'pms':
                return [
                    ['label' => 'Marketplace Projects', 'value' => admin_table_count('dai', 'services'),           'icon' => 'solar:box-bold'],
                    ['label' => 'Quote Requests',       'value' => admin_table_count('dai', 'quote_requests'),     'icon' => 'solar:checklist-bold'],
                    ['label' => 'PMS Projects',         'value' => admin_table_count('pms', 'pms_projects'),       'icon' => 'solar:widget-2-bold'],
                    ['label' => 'PMS Tasks',            'value' => admin_table_count('pms', 'pms_tasks'),          'icon' => 'solar:check-square-bold'],
                ];

            case 'support':
                return [
                    ['label' => 'Contact Inquiries', 'value' => admin_table_count('support', 'messages'),                        'icon' => 'solar:letter-bold'],
                    ['label' => 'Support Tickets',   'value' => admin_table_count('support', 'support_tickets'),                 'icon' => 'solar:chat-round-dots-bold'],
                    ['label' => 'Ticket Replies',    'value' => admin_table_count('support', 'support_ticket_replies'),          'icon' => 'solar:reply-bold'],
                    ['label' => 'Sent Emails',       'value' => admin_table_count('support', 'sent_emails'),                     'icon' => 'solar:plain-bold'],
                ];

            default:
                return [];
        }
    }
}
