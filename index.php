<?php
/**
 * Dameosai - Central Admin Landing Page
 * Entry point displaying all authorized admin modules with real database statistics.
 */
$page_title        = 'Central Admin Hub';
$skip_portal_guard = true;

require_once __DIR__ . '/assets/php/admin_header.php';
include __DIR__ . '/assets/php/admin_sidebar.php';

$catalog     = admin_portal_catalog();
$active_role = (string) ($current_user['role'] ?? 'user');
$role_label  = ucfirst($active_role);
?>

<div class="space-y-8">
    <!-- Hero / Welcome Banner -->
    <div class="bg-white border border-slate-200 rounded-3xl p-6 sm:p-8 shadow-sm flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div class="space-y-1.5">
            <span class="text-[10px] font-bold uppercase tracking-widest text-[#0066ff]">Dameosai Control Panel</span>
            <h1 class="font-heading font-extrabold text-2xl sm:text-3xl text-[#0a0a0a]">
                Welcome back, <?php echo h($user_display_name ?? ($current_user['name'] ?? 'Admin')); ?>
            </h1>
            <p class="text-sm text-slate-500">
                Select an authorized module below to manage its data, users, and operations.
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <span class="px-3.5 py-1.5 rounded-full bg-[#eff6ff] text-[#0066ff] border border-[#0066ff]/20 text-xs font-bold uppercase tracking-wider">
                Role: <?php echo h($role_label); ?>
            </span>
            <?php if (admin_user_can_access_portal($active_role, 'central')): ?>
                <a href="<?php echo h(admin_module_url('central/profile')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">
                    My Profile
                </a>
            <?php endif; ?>
        </div>
    </div>

    <?php echo admin_render_flash(); ?>

    <!-- Authorized Modules Grid -->
    <div>
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-heading font-bold text-lg text-[#0a0a0a]">Authorized Modules</h2>
            <span class="text-xs text-slate-500">Live counts from connected databases</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
            <?php
            $rendered_count = 0;
            foreach ($catalog as $module_key => $meta):
                if (empty($meta['is_admin_module'])) {
                    continue;
                }
                if (!admin_user_can_access_portal($active_role, $module_key)) {
                    continue;
                }
                $rendered_count++;
                $stats = admin_get_module_stats($module_key);
                $primary_stats = array_slice($stats, 0, 3);
            ?>
            <a href="<?php echo h(admin_module_url($meta['entry'])); ?>"
               class="group bg-white border border-slate-200 hover:border-[#0066ff]/50 rounded-3xl p-6 shadow-sm hover:shadow-md transition-all flex flex-col justify-between gap-5">
                <div class="space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="w-12 h-12 rounded-2xl bg-[#eff6ff] text-[#0066ff] flex items-center justify-center text-2xl shrink-0">
                            <span class="iconify" data-icon="<?php echo h($meta['icon']); ?>"></span>
                        </div>
                        <span class="text-[10px] font-bold uppercase tracking-widest px-2.5 py-1 rounded-full bg-slate-100 text-slate-600">
                            <?php echo h($module_key); ?>
                        </span>
                    </div>
                    <div>
                        <h3 class="font-heading font-bold text-lg text-[#0a0a0a] group-hover:text-[#0066ff] transition-colors">
                            <?php echo h($meta['label']); ?>
                        </h3>
                        <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                            <?php echo h($meta['description']); ?>
                        </p>
                    </div>
                </div>

                <?php if (!empty($primary_stats)): ?>
                <div class="grid grid-cols-3 gap-2 pt-4 border-t border-slate-100">
                    <?php foreach ($primary_stats as $st): ?>
                    <div class="text-left">
                        <div class="text-lg font-extrabold text-[#0a0a0a] leading-tight">
                            <?php echo number_format((int) $st['value']); ?>
                        </div>
                        <div class="text-[10px] text-slate-500 leading-tight mt-0.5 truncate" title="<?php echo h($st['label']); ?>">
                            <?php echo h($st['label']); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <div class="flex items-center justify-between text-xs font-semibold text-[#0066ff] pt-1">
                    <span>Open module dashboard</span>
                    <span class="iconify text-base group-hover:translate-x-0.5 transition-transform" data-icon="solar:arrow-right-linear"></span>
                </div>
            </a>
            <?php endforeach; ?>

            <?php if ($rendered_count === 0): ?>
            <div class="col-span-full bg-white border border-slate-200 rounded-3xl p-10 text-center text-slate-500 text-sm">
                No administrative modules are assigned to your role.
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Quick RBAC Shortcuts (Central Admins Only) -->
    <?php if (admin_user_can_access_portal($active_role, 'central')): ?>
    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
        <h2 class="font-heading font-bold text-base text-[#0a0a0a] mb-4">Quick Administration</h2>
        <div class="flex flex-wrap gap-3">
            <a href="<?php echo h(admin_module_url('central/user')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-[#f8fafc] hover:border-[#0066ff] hover:text-[#0066ff] text-xs font-semibold transition-colors inline-flex items-center gap-2">
                <span class="iconify" data-icon="solar:users-group-rounded-linear"></span> Manage Users
            </a>
            <a href="<?php echo h(admin_module_url('central/roles')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-[#f8fafc] hover:border-[#0066ff] hover:text-[#0066ff] text-xs font-semibold transition-colors inline-flex items-center gap-2">
                <span class="iconify" data-icon="solar:key-linear"></span> Manage Roles
            </a>
            <a href="<?php echo h(admin_module_url('central/permissions')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-[#f8fafc] hover:border-[#0066ff] hover:text-[#0066ff] text-xs font-semibold transition-colors inline-flex items-center gap-2">
                <span class="iconify" data-icon="solar:shield-check-linear"></span> Portal Permissions
            </a>
            <a href="<?php echo h(admin_module_url('central/setting')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-[#f8fafc] hover:border-[#0066ff] hover:text-[#0066ff] text-xs font-semibold transition-colors inline-flex items-center gap-2">
                <span class="iconify" data-icon="solar:settings-linear"></span> Global Settings
            </a>
            <a href="<?php echo h(admin_module_url('central/logs')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-[#f8fafc] hover:border-[#0066ff] hover:text-[#0066ff] text-xs font-semibold transition-colors inline-flex items-center gap-2">
                <span class="iconify" data-icon="solar:history-linear"></span> Activity Logs
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/assets/php/admin_footer.php'; ?>
