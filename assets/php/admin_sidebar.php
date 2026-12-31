<?php
/**
 * Dameosai - Admin Panel Collapsible Sidebar
 * RBAC-filtered module navigation with nested Users -> Roles / Permissions dropdown.
 * View Website link intentionally redirects to admin/index.php.
 */
if (!isset($base_url)) {
    $base_url = admin_base_path();
}
if (!isset($current_page)) {
    $current_page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'dashboard'), '.php');
}
if (!isset($current_module)) {
    $current_module = admin_current_module();
}

$active_user = is_array($current_user ?? null) ? $current_user : (admin_current_user() ?? []);
$active_role = (string) ($active_user['role'] ?? 'user');

$admin_avatar_value     = trim((string) ($active_user['profile_image'] ?? ''));
$admin_avatar_is_remote = filter_var($admin_avatar_value, FILTER_VALIDATE_URL) && strtolower((string) parse_url($admin_avatar_value, PHP_URL_SCHEME)) === 'https';
$admin_avatar_src       = $admin_avatar_is_remote
    ? $admin_avatar_value
    : ($admin_avatar_value !== '' ? admin_dai_url(ltrim(str_replace('\\', '/', $admin_avatar_value), '/')) : '');

$sidebar_tab = is_string($_GET['tab'] ?? null) ? $_GET['tab'] : '';

$user_display_name = trim((string) ($active_user['name'] ?? trim(((string) ($active_user['first_name'] ?? '')) . ' ' . ((string) ($active_user['last_name'] ?? '')))));
if ($user_display_name === '') {
    $user_display_name = (string) ($active_user['username'] ?? 'Admin');
}

/**
 * Each group specifies its required RBAC portal key ('*' = visible to any admin user).
 * Route format: ['module/page', 'Label', 'solar-icon', [optional children], 'optional-match-module/page']
 */
$sidebar_groups = [
    [
        'label'  => 'Central Hub',
        'portal' => '*',
        'items'  => [
            ['index', 'All Modules', 'widget-2'],
        ],
    ],
    [
        'label'  => 'Central Admin',
        'portal' => 'central',
        'items'  => [
            ['central/dashboard', 'Dashboard', 'home-2'],
            ['central/analytics', 'Analytics', 'chart-2'],
            ['central/user', 'Users', 'users-group-rounded', [
                ['central/user', 'All Users', 'user'],
                ['central/roles', 'Manage Roles', 'roles'],
                ['central/permissions', 'Portal Permissions', 'permissions'],
            ]],
            ['central/companies', 'Companies', 'buildings-2', [
                ['central/companies?tab=companies', 'Group companies', 'companies'],
                ['central/companies?tab=team', 'Founders & board', 'team'],
            ]],
            ['central/technologies', 'Technologies', 'code-square'],
            ['central/testimonials', 'Testimonials', 'star', [
                ['central/testimonials?tab=pending', 'Pending moderation', 'pending'],
                ['central/testimonials?tab=approved', 'Approved reviews', 'approved'],
            ]],
            ['central/setting', 'Settings', 'settings', [
                ['central/setting?tab=global', 'General settings', 'global'],
                ['central/setting?tab=currency-tax', 'Currency & tax', 'currency-tax'],
                ['central/setting?tab=social', 'Social sign-in', 'social'],
                ['central/setting?tab=captcha', 'Bot protection', 'captcha'],
                ['central/setting?tab=menus', 'Navigation menus', 'menus'],
                ['central/setting?tab=features', 'Feature highlights', 'features'],
                ['central/setting?tab=seo', 'Page SEO', 'seo'],
                ['central/setting?tab=robots', 'Crawlers & consent', 'robots'],
                ['central/setting?tab=google-analytics', 'Google Analytics', 'google-analytics'],
                ['central/setting?tab=microsoft-clarity', 'Microsoft Clarity', 'microsoft-clarity'],
            ]],
            ['central/logs', 'Activity logs', 'history'],
            ['central/profile', 'My profile', 'user-circle'],
        ],
    ],
    [
        'label'  => 'Website & Store',
        'portal' => 'web',
        'items'  => [
            ['web/dashboard', 'Web Dashboard', 'global'],
            ['web/blog', 'Blog', 'notebook-bookmark', [
                ['web/blog?tab=posts', 'All posts', 'posts'],
                ['web/blog-editor', 'Create post', 'editor'],
                ['web/blog?tab=categories', 'Categories', 'categories'],
                ['web/blog?tab=tags', 'Tags', 'tags'],
            ]],
            ['web/cart', 'Shopping carts', 'cart', [
                ['web/cart?tab=carts', 'Active carts', 'carts'],
                ['web/cart?tab=orders', 'Placed orders', 'orders'],
                ['web/cart?tab=bank', 'Bank details', 'bank'],
                ['web/cart?tab=gateways', 'Payment gateways', 'gateways'],
                ['web/cart?tab=invoice', 'Invoice template', 'invoice'],
            ]],
            ['web/license_api', 'License API', 'key'],
        ],
    ],
    [
        'label'  => 'Policies',
        'portal' => 'policies',
        'items'  => [
            ['policies/dashboard', 'Policies Dashboard', 'document-text'],
            ['policies/policies', 'Manage Policies', 'clipboard-text'],
        ],
    ],
    [
        'label'  => 'LMS Portal',
        'portal' => 'lms',
        'items'  => [
            ['lms/dashboard', 'LMS Dashboard', 'notebook'],
            ['lms/learning', 'Learning', 'book-bookmark', [
                ['lms/learning?tab=applications', 'Applications', 'applications'],
                ['lms/learning?tab=details', 'Credentials & LMS', 'details'],
                ['lms/learning?tab=programs', 'Manage programs', 'programs'],
            ]],
        ],
    ],
    [
        'label'  => 'HRMS Portal',
        'portal' => 'hrms',
        'items'  => [
            ['hrms/dashboard', 'HRMS Dashboard', 'users-group-two-rounded'],
            ['hrms/internship', 'Internships', 'square-academic-cap', [
                ['hrms/internship?tab=applications', 'Applications', 'applications'],
                ['hrms/internship?tab=positions', 'Manage positions', 'positions'],
            ]],
        ],
    ],
    [
        'label'  => 'PMS & Services',
        'portal' => 'pms',
        'items'  => [
            ['pms/dashboard', 'PMS Dashboard', 'box'],
            ['pms/services', 'Projects', 'layers', [
                ['pms/services?section=projects&view=view', 'All projects', 'projects-view'],
                ['pms/services?section=projects&view=add', 'Add projects', 'projects-add'],
                ['pms/services?section=projects&view=edit', 'Edit projects', 'projects-edit'],
                ['pms/services?section=categories&view=view', 'All categories', 'categories-view'],
                ['pms/services?section=categories&view=add', 'Add categories', 'categories-add'],
                ['pms/services?section=categories&view=edit', 'Edit categories', 'categories-edit'],
                ['pms/services?section=stacks&view=view', 'All tech stacks', 'stacks-view'],
                ['pms/services?section=stacks&view=add', 'Add tech stacks', 'stacks-add'],
                ['pms/services?section=stacks&view=edit', 'Edit tech stacks', 'stacks-edit'],
            ]],
            ['pms/service_quotes', 'Services & quotes', 'checklist', [
                ['pms/service_quotes?tab=quotes', 'Quote requests', 'quotes'],
                ['pms/service_quotes?tab=services', 'Service plans', 'services'],
            ]],
        ],
    ],
    [
        'label'  => 'Support & Outreach',
        'portal' => 'support',
        'items'  => [
            ['support/dashboard', 'Support Dashboard', 'chat-round-dots'],
            ['support/messages', 'Inquiries', 'letter'],
            ['support/support', 'Support tickets', 'headphones-round'],
            ['support/promotion', 'Promotions', 'ticket-sale', [
                ['support/promotion?tab=subscribers', 'Subscribers', 'subscribers'],
                ['support/promotion?tab=coupons', 'Promo codes', 'coupons'],
            ]],
        ],
    ],
];

$is_admin_index = ($current_page === 'index' && !empty($skip_portal_guard));
$current_route_key = $is_admin_index ? 'index' : ($current_module . '/' . $current_page);
$logo_display = $logo_href ?? '';
?>
<button type="button" id="admin-sidebar-backdrop" class="admin-sidebar-backdrop" aria-label="Close navigation" hidden></button>
<aside id="admin-sidebar" aria-label="Admin sidebar">
    <div class="branding-container">
        <a href="<?php echo h(admin_module_url('index')); ?>" class="admin-brand" aria-label="Dameosai admin home">
            <span class="admin-brand-compact" aria-hidden="true">D</span>
            <span class="admin-brand-full">
                <?php if ($logo_display !== ''): ?>
                    <img src="<?php echo h($logo_display); ?>" alt="<?php echo h($site_name ?? 'Dameosai'); ?>">
                <?php else: ?>
                    <span class="admin-brand-name">Dameosai<span>.</span></span>
                <?php endif; ?>
                <span class="admin-brand-caption">ADMIN WORKSPACE</span>
            </span>
        </a>
        <button type="button" id="sidebar-toggle-btn" aria-controls="admin-sidebar-nav" aria-expanded="true" aria-label="Collapse sidebar" title="Collapse sidebar">
            <span id="sidebar-toggle-icon" class="iconify" data-icon="solar:sidebar-minimalistic-linear" aria-hidden="true"></span>
        </button>
    </div>
    <nav id="admin-sidebar-nav" aria-label="Administration">
        <?php foreach ($sidebar_groups as $group):
            $req_portal = $group['portal'];
            if ($req_portal !== '*' && !admin_user_can_access_portal($active_role, $req_portal)) {
                continue;
            }
        ?>
            <div class="admin-nav-group">
                <p class="admin-nav-heading sidebar-label"><?php echo h($group['label']); ?></p>
                <ul>
                    <?php foreach ($group['items'] as $item):
                        [$route, $label, $icon] = $item;
                        $children = $item[3] ?? [];

                        $is_users_menu = ($route === 'central/user');
                        $active = ($current_route_key === $route)
                            || ($route === 'web/blog' && $current_route_key === 'web/blog-editor')
                            || ($is_users_menu && in_array($current_route_key, ['central/user', 'central/roles', 'central/permissions'], true));

                        $active_tab = $sidebar_tab;
                        if ($route === 'pms/services') {
                            $project_section = is_string($_GET['section'] ?? null) && in_array($_GET['section'], ['projects', 'categories', 'stacks'], true) ? $_GET['section'] : 'projects';
                            $project_view    = is_string($_GET['view'] ?? null) && in_array($_GET['view'], ['view', 'add', 'edit'], true) ? $_GET['view'] : 'view';
                            $active_tab      = $project_section . '-' . $project_view;
                        } elseif ($route === 'web/blog') {
                            $active_tab = ($current_page === 'blog-editor') ? 'editor' : (in_array($sidebar_tab, ['posts', 'categories', 'tags'], true) ? $sidebar_tab : 'posts');
                        } elseif ($is_users_menu) {
                            $active_tab = $current_page;
                        } elseif ($children && !in_array($active_tab, array_column($children, 2), true)) {
                            $active_tab = $children[0][2];
                        }
                    ?>
                    <li>
                        <?php if ($children): ?>
                            <details class="admin-nav-disclosure" <?php echo $active ? 'open' : ''; ?>>
                                <summary class="admin-nav-link <?php echo $active ? 'is-active' : ''; ?>" title="<?php echo h($label); ?>">
                                    <span class="admin-nav-icon iconify" data-icon="solar:<?php echo h($icon); ?>-linear" aria-hidden="true"></span>
                                    <span class="sidebar-label"><?php echo h($label); ?></span>
                                    <span class="admin-nav-chevron sidebar-label iconify" data-icon="solar:alt-arrow-down-linear" aria-hidden="true"></span>
                                </summary>
                                <ul class="sidebar-submenu">
                                    <?php foreach ($children as [$child_route, $child_label, $child_tab]):
                                        $child_active = $active && ($active_tab === $child_tab);
                                    ?>
                                        <li><a href="<?php echo h(admin_module_url($child_route)); ?>" <?php echo $child_active ? 'aria-current="page"' : ''; ?>><?php echo h($child_label); ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </details>
                        <?php else: ?>
                            <a href="<?php echo h(admin_module_url($route)); ?>" class="admin-nav-link <?php echo $active ? 'is-active' : ''; ?>" title="<?php echo h($label); ?>" <?php echo $active ? 'aria-current="page"' : ''; ?>>
                                <span class="admin-nav-icon iconify" data-icon="solar:<?php echo h($icon); ?>-linear" aria-hidden="true"></span>
                                <span class="sidebar-label"><?php echo h($label); ?></span>
                            </a>
                        <?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endforeach; ?>
    </nav>
    <div class="admin-sidebar-footer">
        <a class="admin-nav-link" href="<?php echo h(admin_module_url('index')); ?>" title="View website">
            <span class="admin-nav-icon iconify" data-icon="solar:global-linear" aria-hidden="true"></span>
            <span class="sidebar-label">View website</span>
            <span class="sidebar-label admin-nav-chevron iconify" data-icon="solar:arrow-right-up-linear" aria-hidden="true"></span>
        </a>
        <a class="admin-nav-link admin-signout" href="<?php echo h(admin_auth_url('login?logout=1')); ?>" title="Sign out">
            <span class="admin-nav-icon iconify" data-icon="solar:logout-2-linear" aria-hidden="true"></span>
            <span class="sidebar-label">Sign out</span>
        </a>
    </div>
</aside>

<!-- Content Container Offset Wrapper -->
<div id="admin-main-content" class="flex-grow flex flex-col min-h-screen">
    <!-- Top Header bar -->
    <header class="h-16 border-b border-slate-200/80 px-6 sm:px-10 flex items-center justify-between bg-white z-10 shrink-0">
        <div class="flex items-center gap-3">
            <button type="button" id="admin-mobile-menu" aria-controls="admin-sidebar" aria-expanded="false" aria-label="Open navigation">
                <span class="iconify" data-icon="solar:hamburger-menu-linear" aria-hidden="true"></span>
            </button>
            <div class="flex items-center gap-2 text-xs sm:text-sm">
                <a href="<?php echo h(admin_module_url('index')); ?>" class="font-heading font-extrabold text-[#0a0a0a] uppercase tracking-wider hover:text-[#0066ff] transition-colors">Control Panel</a>
                <?php if (!$is_admin_index): ?>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-500 uppercase tracking-wider font-semibold text-[11px]"><?php echo h($current_module); ?></span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Header Actions -->
        <div class="flex items-center gap-4">
            <a href="<?php echo h(admin_module_url('central/profile')); ?>" class="flex items-center gap-3" title="My profile">
                <?php if ($admin_avatar_src !== ''): ?>
                    <img src="<?php echo h($admin_avatar_src); ?>" class="w-9 h-9 rounded-full object-cover border-2 border-[#0066ff]/20" alt="Admin avatar" onerror="this.hidden=true;this.nextElementSibling.classList.remove('hidden')">
                    <div class="hidden w-9 h-9 rounded-full bg-[#eff6ff] text-[#0066ff] items-center justify-center border border-[#0066ff]/20"><span class="iconify text-xl" data-icon="solar:user-circle-bold"></span></div>
                <?php else: ?>
                    <div class="w-9 h-9 rounded-full bg-[#eff6ff] text-[#0066ff] flex items-center justify-center border border-[#0066ff]/20">
                        <span class="iconify text-xl" data-icon="solar:user-circle-bold"></span>
                    </div>
                <?php endif; ?>
                <div class="hidden sm:block text-left">
                    <div class="text-xs font-bold text-[#0a0a0a] leading-tight"><?php echo h($user_display_name); ?></div>
                    <span class="text-[9px] text-slate-500 uppercase tracking-wider font-bold"><?php echo h(ucfirst($active_role)); ?></span>
                </div>
            </a>
        </div>
    </header>

    <!-- Main inner section content wrapper -->
    <div class="flex-grow p-6 sm:p-10">
