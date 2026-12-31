<?php
/**
 * Dameosai - Policies Module Dashboard
 * Displays ONLY Legal & Policies data (admin_db).
 */
$page_title      = 'Policies Dashboard';
$required_portal = 'policies';
require_once dirname(__DIR__) . '/assets/php/admin_header.php';
include dirname(__DIR__) . '/assets/php/admin_sidebar.php';

$stats = admin_get_module_stats('policies');

$policies_list = [];
try {
    $policies_list = admin_db()->query('SELECT id, slug, title, is_published, show_in_nav, updated_at FROM policies ORDER BY id ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $policies_list = [];
}
?>

<div class="space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-[#0066ff]">Legal & Policies</span>
            <h1 class="font-heading font-extrabold text-2xl text-[#0a0a0a]">Policies Dashboard</h1>
            <p class="text-xs text-slate-500 mt-1">Manage published legal policies, navigation visibility, and policy metadata.</p>
        </div>
        <a href="<?php echo h(admin_module_url('policies/policies')); ?>" class="px-4 py-2 rounded-full bg-[#0066ff] hover:bg-[#0052cc] text-white text-xs font-semibold transition-colors">Manage Policies</a>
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
            <h2 class="font-heading font-bold text-base text-[#0a0a0a]">Policy Pages</h2>
            <a href="<?php echo h(admin_module_url('policies/policies')); ?>" class="text-xs font-semibold text-[#0066ff] hover:underline">Edit policies</a>
        </div>
        <?php if (empty($policies_list)): ?>
            <p class="text-xs text-slate-500">No policy records found.</p>
        <?php else: ?>
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                        <th class="py-2 pr-3">Title</th>
                        <th class="py-2 pr-3">Slug</th>
                        <th class="py-2 pr-3">Published</th>
                        <th class="py-2 pr-3">In Nav</th>
                        <th class="py-2">Updated</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($policies_list as $pol): ?>
                    <tr>
                        <td class="py-2.5 pr-3 font-medium text-[#0a0a0a]"><?php echo h((string) ($pol['title'] ?? '')); ?></td>
                        <td class="py-2.5 pr-3 text-slate-500 font-mono"><?php echo h((string) ($pol['slug'] ?? '')); ?></td>
                        <td class="py-2.5 pr-3"><?php echo !empty($pol['is_published']) ? '<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[10px]">Yes</span>' : '<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 font-semibold text-[10px]">No</span>'; ?></td>
                        <td class="py-2.5 pr-3"><?php echo !empty($pol['show_in_nav']) ? 'Yes' : 'No'; ?></td>
                        <td class="py-2.5 text-slate-500 whitespace-nowrap"><?php echo h((string) ($pol['updated_at'] ?? '—')); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php include dirname(__DIR__) . '/assets/php/admin_footer.php'; ?>
