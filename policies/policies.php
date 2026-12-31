<?php
/**
 * Dameosai - Manage Policies (CRUD on admin_db.policies)
 */
$page_title      = 'Manage Policies';
$required_portal = 'policies';
require_once dirname(__DIR__) . '/assets/helper/helper.php';
admin_require_portal_access('policies');

$db = admin_db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        admin_flash('error', 'Security token check failed. Please refresh.');
        header('Location: ' . admin_module_url('policies/policies'), true, 303);
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'save_policy') {
        $id           = (int) ($_POST['policy_id'] ?? 0);
        $slug         = strtolower(trim(preg_replace('/[^a-z0-9-]+/', '-', trim((string) ($_POST['slug'] ?? ''))) ?? '', '-'));
        $title        = trim((string) ($_POST['title'] ?? ''));
        $content      = trim((string) ($_POST['content'] ?? ''));
        $is_published = !empty($_POST['is_published']) ? 1 : 0;
        $show_in_nav  = !empty($_POST['show_in_nav']) ? 1 : 0;
        $sort_order   = (int) ($_POST['sort_order'] ?? 0);

        if ($slug === '' || $title === '') {
            admin_flash('error', 'Policy slug and title are required.');
        } else {
            try {
                if ($id > 0) {
                    $stmt = $db->prepare('UPDATE policies SET slug = ?, title = ?, content = ?, is_published = ?, show_in_nav = ?, sort_order = ?, updated_at = NOW() WHERE id = ?');
                    $stmt->execute([$slug, $title, $content, $is_published, $show_in_nav, $sort_order, $id]);
                    admin_flash('success', 'Policy updated successfully.');
                } else {
                    $stmt = $db->prepare('INSERT INTO policies (slug, title, content, is_published, show_in_nav, sort_order, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, NOW(), NOW())');
                    $stmt->execute([$slug, $title, $content, $is_published, $show_in_nav, $sort_order]);
                    admin_flash('success', 'Policy created successfully.');
                }
            } catch (Throwable $e) {
                admin_log('policies', 'error', 'save_failed', 'Failed saving policy.', ['error' => $e->getMessage()]);
                admin_flash('error', 'Failed to save policy. Ensure the slug is unique.');
            }
        }
    } elseif ($action === 'delete_policy') {
        $id = (int) ($_POST['policy_id'] ?? 0);
        if ($id > 0) {
            try {
                $db->prepare('DELETE FROM policies WHERE id = ?')->execute([$id]);
                admin_flash('success', 'Policy deleted successfully.');
            } catch (Throwable $e) {
                admin_flash('error', 'Failed to delete policy.');
            }
        }
    }

    header('Location: ' . admin_module_url('policies/policies'), true, 303);
    exit;
}

include dirname(__DIR__) . '/assets/php/admin_header.php';
include dirname(__DIR__) . '/assets/php/admin_sidebar.php';

$all_policies = [];
try {
    $all_policies = $db->query('SELECT id, slug, title, content, is_published, show_in_nav, sort_order, updated_at FROM policies ORDER BY sort_order ASC, id ASC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $all_policies = [];
}

$pagination = dameos_paginate_items($all_policies, 'policies_page', 10);
$policies   = $pagination['items'];
$csrf       = generate_csrf_token();
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-[#0066ff]">Legal & Policies</span>
            <h1 class="font-heading font-extrabold text-2xl text-[#0a0a0a]">Manage Policies</h1>
            <p class="text-xs text-slate-500 mt-1">Create, update, publish, and organize policy pages displayed on policies.dameosai.com.</p>
        </div>
        <button type="button" onclick="openPolicyModal(null)" class="px-4 py-2 rounded-full bg-[#0066ff] hover:bg-[#0052cc] text-white text-xs font-semibold cursor-pointer">+ Add Policy</button>
    </div>

    <?php echo admin_render_flash(); ?>

    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm overflow-x-auto">
        <?php if (empty($policies)): ?>
            <p class="text-sm text-slate-500 text-center py-8">No policy pages found. Click "+ Add Policy" to create one.</p>
        <?php else: ?>
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                        <th class="py-2.5 pr-3">Order</th>
                        <th class="py-2.5 pr-3">Title</th>
                        <th class="py-2.5 pr-3">Slug</th>
                        <th class="py-2.5 pr-3">Published</th>
                        <th class="py-2.5 pr-3">In Nav</th>
                        <th class="py-2.5 pr-3">Updated</th>
                        <th class="py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($policies as $pol): ?>
                    <tr>
                        <td class="py-3 pr-3 text-slate-500"><?php echo (int) ($pol['sort_order'] ?? 0); ?></td>
                        <td class="py-3 pr-3 font-semibold text-[#0a0a0a]"><?php echo h((string) ($pol['title'] ?? '')); ?></td>
                        <td class="py-3 pr-3 font-mono text-slate-500"><?php echo h((string) ($pol['slug'] ?? '')); ?></td>
                        <td class="py-3 pr-3"><?php echo !empty($pol['is_published']) ? '<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-semibold text-[10px]">Published</span>' : '<span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-500 font-semibold text-[10px]">Draft</span>'; ?></td>
                        <td class="py-3 pr-3"><?php echo !empty($pol['show_in_nav']) ? 'Yes' : 'No'; ?></td>
                        <td class="py-3 pr-3 text-slate-500 whitespace-nowrap"><?php echo h((string) ($pol['updated_at'] ?? '—')); ?></td>
                        <td class="py-3 text-right whitespace-nowrap">
                            <button type="button" class="px-3 py-1 rounded-full border border-slate-200 hover:border-[#0066ff] hover:text-[#0066ff] font-semibold cursor-pointer"
                                onclick='openPolicyModal(<?php echo json_encode([
                                    'id'           => (int) $pol['id'],
                                    'slug'         => (string) ($pol['slug'] ?? ''),
                                    'title'        => (string) ($pol['title'] ?? ''),
                                    'content'      => (string) ($pol['content'] ?? ''),
                                    'is_published' => !empty($pol['is_published']),
                                    'show_in_nav'  => !empty($pol['show_in_nav']),
                                    'sort_order'   => (int) ($pol['sort_order'] ?? 0),
                                ], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>Edit</button>
                            <form method="post" class="inline" onsubmit="return confirm('Delete this policy page?');">
                                <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
                                <input type="hidden" name="action" value="delete_policy">
                                <input type="hidden" name="policy_id" value="<?php echo (int) $pol['id']; ?>">
                                <button type="submit" class="px-3 py-1 rounded-full border border-red-200 text-red-600 hover:bg-red-50 font-semibold cursor-pointer ml-1">Delete</button>
                            </form>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php dameos_render_pagination($pagination); ?>
        <?php endif; ?>
    </div>
</div>

<!-- Policy Editor Modal -->
<div id="policy-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 items-center justify-center hidden p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl max-h-[90vh] overflow-y-auto relative">
        <button type="button" onclick="closePolicyModal()" class="absolute top-4 right-4 w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-500 cursor-pointer">
            <span class="iconify text-xl" data-icon="solar:close-circle-linear"></span>
        </button>
        <h3 id="pm-heading" class="font-heading font-bold text-lg text-[#0a0a0a] mb-4">Add Policy</h3>
        <form method="post" class="space-y-3 text-xs">
            <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
            <input type="hidden" name="action" value="save_policy">
            <input type="hidden" name="policy_id" id="pm-id" value="0">

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                <div class="sm:col-span-1">
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Slug *</label>
                    <input type="text" name="slug" id="pm-slug" placeholder="privacy-policy" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
                </div>
                <div class="sm:col-span-1">
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Title *</label>
                    <input type="text" name="title" id="pm-title" placeholder="Privacy Policy" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
                </div>
                <div class="sm:col-span-1">
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Sort Order</label>
                    <input type="number" name="sort_order" id="pm-order" value="0" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Policy Content (HTML)</label>
                <textarea name="content" id="pm-content" rows="10" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff] font-mono"></textarea>
            </div>

            <div class="flex flex-wrap gap-6 pt-1">
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="is_published" id="pm-pub" value="1" checked class="w-4 h-4 accent-[#0066ff]">
                    <span>Published</span>
                </label>
                <label class="inline-flex items-center gap-2 cursor-pointer">
                    <input type="checkbox" name="show_in_nav" id="pm-nav" value="1" checked class="w-4 h-4 accent-[#0066ff]">
                    <span>Show in Navigation</span>
                </label>
            </div>

            <div class="flex justify-end gap-2 pt-3">
                <button type="button" onclick="closePolicyModal()" class="px-5 py-2 rounded-full border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                <button type="submit" class="px-6 py-2 rounded-full bg-[#0066ff] hover:bg-[#0052cc] text-white font-semibold cursor-pointer">Save Policy</button>
            </div>
        </form>
    </div>
</div>

<script>
function openPolicyModal(pol) {
    const m = document.getElementById('policy-modal');
    const isEdit = Boolean(pol && pol.id);
    document.getElementById('pm-heading').textContent = isEdit ? 'Edit Policy' : 'Add Policy';
    document.getElementById('pm-id').value = isEdit ? pol.id : 0;
    document.getElementById('pm-slug').value = isEdit ? pol.slug : '';
    document.getElementById('pm-title').value = isEdit ? pol.title : '';
    document.getElementById('pm-order').value = isEdit ? pol.sort_order : 0;
    document.getElementById('pm-content').value = isEdit ? pol.content : '';
    document.getElementById('pm-pub').checked = isEdit ? Boolean(pol.is_published) : true;
    document.getElementById('pm-nav').checked = isEdit ? Boolean(pol.show_in_nav) : true;
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function closePolicyModal() {
    const m = document.getElementById('policy-modal');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
</script>

<?php include dirname(__DIR__) . '/assets/php/admin_footer.php'; ?>
