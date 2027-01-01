<?php
/**
 * Dameosai - Admin Panel Header
 * Central layout header enforcing server-side RBAC for every module.
 */
ob_start();
require_once dirname(__DIR__) . '/helper/helper.php';
admin_enforce_desktop_only();

$current_module = admin_current_module();
$current_page   = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'dashboard'), '.php');

if (!empty($skip_portal_guard)) {
    // Used by admin/index.php: user must be logged in and have access to at least one admin module
    $current_user = admin_current_user();
    if ($current_user === null) {
        $scheme   = (function_exists('dameos_is_https') && dameos_is_https()) ? 'https' : 'http';
        $host     = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $reqUri   = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $currUrl  = $host !== '' ? ($scheme . '://' . $host . $reqUri) : '';
        $loginUrl = admin_auth_url('login' . ($currUrl !== '' ? '?redirect=' . rawurlencode($currUrl) : ''));
        header('Location: ' . ($loginUrl !== '/' ? $loginUrl : '/login'), true, 302);
        exit;
    }
    $user_role = (string) ($current_user['role'] ?? 'user');
    $has_any_module = false;
    foreach (admin_portal_catalog() as $portal_key => $portal_meta) {
        if (!empty($portal_meta['is_admin_module']) && admin_user_can_access_portal($user_role, $portal_key)) {
            $has_any_module = true;
            break;
        }
    }
    if (!$has_any_module) {
        admin_log('rbac', 'warning', 'index_access_denied', 'User has no admin module permissions.', [
            'user_id' => (string) ($current_user['id'] ?? ''),
            'role'    => $user_role,
        ]);
        if (function_exists('dameos_error_page_url')) {
            header('Location: ' . dameos_error_page_url(403), true, 302);
            exit;
        }
        http_response_code(403);
        exit('403 Forbidden — You do not have permission to access the Admin Panel.');
    }
} else {
    $guard_module = isset($required_portal) && is_string($required_portal) && $required_portal !== ''
        ? $required_portal
        : $current_module;
    admin_require_portal_access($guard_module);
    $current_user = admin_current_user();
}

$base_url      = admin_base_path();
$admin_abs_url = admin_site_url();

if (function_exists('admin_log')) {
    admin_log($current_module . '-' . $current_page, 'info', 'page_view', 'Admin page rendered.', [
        'method' => (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
        'module' => $current_module,
        'role'   => (string) ($current_user['role'] ?? ''),
    ]);
}

function is_admin_active($page, $current_page) {
    return $current_page === $page
        ? 'bg-[#0066ff] text-white shadow-md shadow-[#0066ff]/20'
        : 'text-slate-600 hover:bg-slate-100 hover:text-[#0a0a0a]';
}

$site_name    = (string) ($global_settings['site_name'] ?? 'Dameosai');
$favicon_path = trim((string) ($global_settings['favicon_path'] ?? ''));
$logo_path    = trim((string) ($global_settings['logo_path'] ?? ''));

$favicon_href = '';
if ($favicon_path !== '') {
    $favicon_href = (str_starts_with($favicon_path, 'http://') || str_starts_with($favicon_path, 'https://'))
        ? $favicon_path
        : admin_dai_url($favicon_path);
}
$logo_href = '';
if ($logo_path !== '') {
    $logo_href = (str_starts_with($logo_path, 'http://') || str_starts_with($logo_path, 'https://'))
        ? $logo_path
        : admin_dai_url($logo_path);
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <!-- Restrict Admin Portal to Desktop (>= 1024px): instant redirect to SITE_URL on mobile/tablet -->
    <script>
        (function () {
            var siteUrl = <?php echo json_encode(admin_dai_url() !== '/' ? admin_dai_url() : 'https://dameosai.com/'); ?>;
            function checkDesktopViewport() {
                if (window.innerWidth < 1024) {
                    window.location.replace(siteUrl);
                }
            }
            checkDesktopViewport();
            window.addEventListener('resize', checkDesktopViewport);
        })();
    </script>
    <?php if ($favicon_href !== ''): ?>
        <link rel="icon" type="image/png" href="<?php echo h($favicon_href); ?>" />
    <?php endif; ?>
    <title><?php echo isset($page_title) ? h($page_title) . ' - ' . h($site_name) . ' Admin' : h($site_name) . ' - Admin Control Panel'; ?></title>
    <?php if (in_array($current_page, ['learning', 'internship', 'services'], true)): ?>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
        <script defer src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <?php endif; ?>

    <link href="https://fonts.cdnfonts.com/css/sreda" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Slab:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

    <!-- Standalone Admin CSS (No Tailwind / No Bootstrap) -->
    <link rel="stylesheet" href="<?php echo h(admin_asset_url('assets/css/admin.css')); ?>" />

    <!-- Iconify Icons -->
    <script defer src="https://code.iconify.design/3/3.1.0/iconify.min.js"></script>

    <script>
        window.baseUrl = <?php echo json_encode($base_url); ?>;
        window.adminSiteUrl = <?php echo json_encode($admin_abs_url); ?>;
        window.adminMailEndpoint = <?php echo json_encode(admin_module_url('support/send_email.php')); ?>;
        window.isLoggedIn = true;
    </script>
</head>
<body class="admin-modern bg-[#f8fafc] text-[#0a0a0a] font-sans min-h-screen">

    <!-- Admin Wrapper Grid -->
    <div class="flex min-h-screen relative overflow-hidden" id="admin-viewport">
        <!-- Sidebar and Content go here -->
