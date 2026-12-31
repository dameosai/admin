<?php
/**
 * Dameosai - HRMS Module Dashboard
 * Displays ONLY HRMS / Internship data (hrms_db).
 */
$page_title      = 'HRMS Dashboard';
$required_portal = 'hrms';
require_once dirname(__DIR__) . '/assets/php/admin_header.php';
include dirname(__DIR__) . '/assets/php/admin_sidebar.php';

$stats = admin_get_module_stats('hrms');

$recent_interns = [];
try {
    $recent_interns = hrms_db()->query('SELECT id, name, email, position, status, created_at FROM internships ORDER BY id DESC LIMIT 10')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $recent_interns = [];
}
?>

<div class="space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-[#0066ff]">HRMS Portal</span>
            <h1 class="font-heading font-extrabold text-2xl text-[#0a0a0a]">HRMS Dashboard</h1>
            <p class="text-xs text-slate-500 mt-1">Internship positions, applicant records, education, and experience data.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?php echo h(admin_module_url('hrms/internship?tab=applications')); ?>" class="px-4 py-2 rounded-full bg-[#0066ff] hover:bg-[#0052cc] text-white text-xs font-semibold transition-colors">Applications</a>
            <a href="<?php echo h(admin_module_url('hrms/internship?tab=positions')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">Positions</a>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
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

    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm overflow-x-auto">
        <div class="flex items-center justify-between mb-4">
            <h2 class="font-heading font-bold text-base text-[#0a0a0a]">Recent Internship Applications</h2>
            <a href="<?php echo h(admin_module_url('hrms/internship?tab=applications')); ?>" class="text-xs font-semibold text-[#0066ff] hover:underline">Manage all</a>
        </div>
        <?php if (empty($recent_interns)): ?>
            <p class="text-xs text-slate-500">No internship applications found.</p>
        <?php else: ?>
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                        <th class="py-2 pr-3">Applicant</th>
                        <th class="py-2 pr-3">Email</th>
                        <th class="py-2 pr-3">Position</th>
                        <th class="py-2 pr-3">Status</th>
                        <th class="py-2">Submitted</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($recent_interns as $row): ?>
                    <tr>
                        <td class="py-2.5 pr-3 font-medium text-[#0a0a0a]"><?php echo h((string) ($row['name'] ?? '—')); ?></td>
                        <td class="py-2.5 pr-3 text-slate-600"><?php echo h((string) ($row['email'] ?? '—')); ?></td>
                        <td class="py-2.5 pr-3 text-slate-600"><?php echo h((string) ($row['position'] ?? '—')); ?></td>
                        <td class="py-2.5 pr-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold text-[10px]"><?php echo h((string) ($row['status'] ?? '')); ?></span></td>
                        <td class="py-2.5 text-slate-500 whitespace-nowrap"><?php echo h((string) ($row['created_at'] ?? '')); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php include dirname(__DIR__) . '/assets/php/admin_footer.php'; ?>
