<?php
/**
 * Dameosai - Website & Store Module Dashboard
 * Displays ONLY Website/Store data (dai_db).
 */
$page_title      = 'Web & Store Dashboard';
$required_portal = 'web';
require_once dirname(__DIR__) . '/assets/php/admin_header.php';
include dirname(__DIR__) . '/assets/php/admin_sidebar.php';

$stats = admin_get_module_stats('web');

$recent_orders = [];
$recent_posts  = [];
try {
    $recent_orders = dai_db()->query('SELECT id, order_no, user_id, grand_total, currency_code, status, created_at FROM orders ORDER BY id DESC LIMIT 8')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $recent_orders = [];
}
try {
    $recent_posts = dai_db()->query('SELECT id, title, status, created_at FROM blog_posts ORDER BY id DESC LIMIT 8')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $recent_posts = [];
}
?>

<div class="space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-[#0066ff]">Website & Store</span>
            <h1 class="font-heading font-extrabold text-2xl text-[#0a0a0a]">Web Dashboard</h1>
            <p class="text-xs text-slate-500 mt-1">Blog posts, categories, shopping carts, orders, license keys, and subscribers.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?php echo h(admin_module_url('web/blog-editor')); ?>" class="px-4 py-2 rounded-full bg-[#0066ff] hover:bg-[#0052cc] text-white text-xs font-semibold transition-colors">New Blog Post</a>
            <a href="<?php echo h(admin_module_url('web/cart?tab=orders')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">Orders</a>
            <a href="<?php echo h(admin_module_url('web/license_api')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">License API</a>
        </div>
    </div>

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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm overflow-x-auto">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-heading font-bold text-base text-[#0a0a0a]">Recent Orders</h2>
                <a href="<?php echo h(admin_module_url('web/cart?tab=orders')); ?>" class="text-xs font-semibold text-[#0066ff] hover:underline">View all</a>
            </div>
            <?php if (empty($recent_orders)): ?>
                <p class="text-xs text-slate-500">No orders found.</p>
            <?php else: ?>
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                            <th class="py-2 pr-3">Order</th>
                            <th class="py-2 pr-3">Customer</th>
                            <th class="py-2 pr-3">Total</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recent_orders as $o): ?>
                        <tr>
                            <td class="py-2.5 pr-3 font-semibold text-[#0a0a0a]"><?php echo h((string) ($o['order_no'] ?? ('#' . $o['id']))); ?></td>
                            <td class="py-2.5 pr-3 text-slate-600"><?php echo h((string) ($o['user_id'] ?? '—')); ?></td>
                            <td class="py-2.5 pr-3 font-semibold"><?php echo h((string) ($o['currency_code'] ?? 'PKR') . ' ' . number_format((float) ($o['grand_total'] ?? 0), 2)); ?></td>
                            <td class="py-2.5"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold text-[10px]"><?php echo h((string) ($o['status'] ?? '')); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm overflow-x-auto">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-heading font-bold text-base text-[#0a0a0a]">Recent Blog Posts</h2>
                <a href="<?php echo h(admin_module_url('web/blog')); ?>" class="text-xs font-semibold text-[#0066ff] hover:underline">View all</a>
            </div>
            <?php if (empty($recent_posts)): ?>
                <p class="text-xs text-slate-500">No blog posts found.</p>
            <?php else: ?>
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                            <th class="py-2 pr-3">Title</th>
                            <th class="py-2 pr-3">Status</th>
                            <th class="py-2">Created</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recent_posts as $p): ?>
                        <tr>
                            <td class="py-2.5 pr-3 font-medium text-[#0a0a0a]"><?php echo h((string) ($p['title'] ?? '')); ?></td>
                            <td class="py-2.5 pr-3"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold text-[10px]"><?php echo h((string) ($p['status'] ?? '')); ?></span></td>
                            <td class="py-2.5 text-slate-500 whitespace-nowrap"><?php echo h((string) ($p['created_at'] ?? '')); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/assets/php/admin_footer.php'; ?>
