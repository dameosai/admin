<?php
/**
 * Dameosai - Central Administration Dashboard
 * Displays ONLY Central Admin data (auth_db + admin_db).
 */
$page_title      = 'Central Admin Dashboard';
$required_portal = 'central';
require_once dirname(__DIR__) . '/assets/php/admin_header.php';
include dirname(__DIR__) . '/assets/php/admin_sidebar.php';

$stats = admin_get_module_stats('central');

$recent_logs = [];
$role_counts = [];
try {
    $recent_logs = admin_db()->query('SELECT id, log_type, action, user_id, ip_address, created_at FROM activity_logs ORDER BY id DESC LIMIT 10')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $recent_logs = [];
}
try {
    $role_counts = auth_db()->query('SELECT role, COUNT(*) AS total FROM users GROUP BY role ORDER BY total DESC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $role_counts = [];
}
?>

<div class="space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-[#0066ff]">Central Administration</span>
            <h1 class="font-heading font-extrabold text-2xl text-[#0a0a0a]">Central Dashboard</h1>
            <p class="text-xs text-slate-500 mt-1">Users, roles, sessions, companies, technologies, and system activity logs.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?php echo h(admin_module_url('central/user')); ?>" class="px-4 py-2 rounded-full bg-[#0066ff] hover:bg-[#0052cc] text-white text-xs font-semibold transition-colors">Manage Users</a>
            <a href="<?php echo h(admin_module_url('central/roles')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">Roles</a>
            <a href="<?php echo h(admin_module_url('central/permissions')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">Permissions</a>
        </div>
    </div>

    <?php echo admin_render_flash(); ?>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($stats as $st): ?>
        <div class="bg-white border border-slate-200 rounded-2xl p-5 shadow-sm flex items-center justify-between gap-4">
            <div>
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500"><?php echo h($st['label']); ?></div>
                <div class="text-2xl font-extrabold text-[#0a0a0a] mt-1"><?php echo number_format((int) $st['value']); ?></div>
            </div>
            <div class="w-11 h-11 rounded-xl bg-[#eff6ff] text-[#0066ff] flex items-center justify-center text-xl shrink-0">
                <span class="iconify" data-icon="<?php echo h($st['icon']); ?>"></span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Role Distribution -->
        <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
            <h2 class="font-heading font-bold text-base text-[#0a0a0a] mb-4">Users by Role</h2>
            <?php if (empty($role_counts)): ?>
                <p class="text-xs text-slate-500">No user records found.</p>
            <?php else: ?>
                <div class="space-y-3">
                    <?php
                    $total_u = array_sum(array_map(fn($r) => (int) $r['total'], $role_counts));
                    foreach ($role_counts as $rc):
                        $cnt = (int) $rc['total'];
                        $pct = $total_u > 0 ? round(($cnt / $total_u) * 100) : 0;
                    ?>
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1">
                            <span class="text-[#0a0a0a] uppercase tracking-wider"><?php echo h((string) $rc['role']); ?></span>
                            <span class="text-slate-500"><?php echo number_format($cnt); ?> (<?php echo $pct; ?>%)</span>
                        </div>
                        <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                            <div class="h-full bg-[#0066ff] rounded-full" style="width: <?php echo $pct; ?>%;"></div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Recent Activity Logs -->
        <div class="lg:col-span-2 bg-white border border-slate-200 rounded-3xl p-6 shadow-sm overflow-x-auto">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-heading font-bold text-base text-[#0a0a0a]">Recent Activity Logs</h2>
                <a href="<?php echo h(admin_module_url('central/logs')); ?>" class="text-xs font-semibold text-[#0066ff] hover:underline">View all</a>
            </div>
            <?php if (empty($recent_logs)): ?>
                <p class="text-xs text-slate-500">No activity logs recorded yet.</p>
            <?php else: ?>
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                            <th class="py-2 pr-3">Type</th>
                            <th class="py-2 pr-3">Action</th>
                            <th class="py-2 pr-3">User ID</th>
                            <th class="py-2 pr-3">IP</th>
                            <th class="py-2">Time</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recent_logs as $log): ?>
                        <tr>
                            <td class="py-2.5 pr-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-semibold uppercase text-[10px]"><?php echo h((string) ($log['log_type'] ?? '')); ?></span></td>
                            <td class="py-2.5 pr-3 font-medium text-[#0a0a0a]"><?php echo h((string) ($log['action'] ?? '')); ?></td>
                            <td class="py-2.5 pr-3 text-slate-500"><?php echo h((string) ($log['user_id'] ?? '—')); ?></td>
                            <td class="py-2.5 pr-3 text-slate-500"><?php echo h((string) ($log['ip_address'] ?? '—')); ?></td>
                            <td class="py-2.5 text-slate-500 whitespace-nowrap"><?php echo h((string) ($log['created_at'] ?? '')); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/assets/php/admin_footer.php'; ?>
