<?php
/**
 * Dameosai - Support & Outreach Module Dashboard
 * Displays ONLY Support Tickets, Inquiries, Sent Emails & Promotions data (support_db).
 */
$page_title      = 'Support Dashboard';
$required_portal = 'support';
require_once dirname(__DIR__) . '/assets/php/admin_header.php';
include dirname(__DIR__) . '/assets/php/admin_sidebar.php';

$stats = admin_get_module_stats('support');

$recent_messages = [];
$recent_tickets  = [];
try {
    $recent_messages = support_db()->query('SELECT id, name, email, subject, created_at FROM messages ORDER BY id DESC LIMIT 8')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $recent_messages = [];
}
try {
    $recent_tickets = support_db()->query('SELECT id, ticket_no, subject, status, created_at FROM support_tickets ORDER BY id DESC LIMIT 8')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $recent_tickets = [];
}
?>

<div class="space-y-8">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-[#0066ff]">Support & Outreach</span>
            <h1 class="font-heading font-extrabold text-2xl text-[#0a0a0a]">Support Dashboard</h1>
            <p class="text-xs text-slate-500 mt-1">Contact inquiries, support tickets, email dispatch, and promotional campaigns.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?php echo h(admin_module_url('support/messages')); ?>" class="px-4 py-2 rounded-full bg-[#0066ff] hover:bg-[#0052cc] text-white text-xs font-semibold transition-colors">Inquiries</a>
            <a href="<?php echo h(admin_module_url('support/support')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">Tickets</a>
            <a href="<?php echo h(admin_module_url('support/promotion')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold transition-colors">Promotions</a>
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

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm overflow-x-auto">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-heading font-bold text-base text-[#0a0a0a]">Recent Inquiries</h2>
                <a href="<?php echo h(admin_module_url('support/messages')); ?>" class="text-xs font-semibold text-[#0066ff] hover:underline">View all</a>
            </div>
            <?php if (empty($recent_messages)): ?>
                <p class="text-xs text-slate-500">No inquiries found.</p>
            <?php else: ?>
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                            <th class="py-2 pr-3">Sender</th>
                            <th class="py-2 pr-3">Subject</th>
                            <th class="py-2">Received</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recent_messages as $m): ?>
                        <tr>
                            <td class="py-2.5 pr-3 font-medium text-[#0a0a0a]"><?php echo h((string) ($m['name'] ?? '—')); ?></td>
                            <td class="py-2.5 pr-3 text-slate-600"><?php echo h((string) ($m['subject'] ?? '—')); ?></td>
                            <td class="py-2.5 text-slate-500 whitespace-nowrap"><?php echo h((string) ($m['created_at'] ?? '')); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm overflow-x-auto">
            <div class="flex items-center justify-between mb-4">
                <h2 class="font-heading font-bold text-base text-[#0a0a0a]">Recent Support Tickets</h2>
                <a href="<?php echo h(admin_module_url('support/support')); ?>" class="text-xs font-semibold text-[#0066ff] hover:underline">View all</a>
            </div>
            <?php if (empty($recent_tickets)): ?>
                <p class="text-xs text-slate-500">No support tickets found.</p>
            <?php else: ?>
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                            <th class="py-2 pr-3">Ticket</th>
                            <th class="py-2 pr-3">Subject</th>
                            <th class="py-2">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($recent_tickets as $t): ?>
                        <tr>
                            <td class="py-2.5 pr-3 font-semibold text-[#0a0a0a]"><?php echo h((string) ($t['ticket_no'] ?? ('#' . $t['id']))); ?></td>
                            <td class="py-2.5 pr-3 text-slate-600"><?php echo h((string) ($t['subject'] ?? '—')); ?></td>
                            <td class="py-2.5"><span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 font-semibold text-[10px]"><?php echo h((string) ($t['status'] ?? '')); ?></span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include dirname(__DIR__) . '/assets/php/admin_footer.php'; ?>
