<?php
/**
 * Dameosai - Manage Roles (Extensible RBAC)
 * System roles (admin, super-admin, user) cannot be deleted.
 */
$page_title      = 'Manage Roles';
$required_portal = 'central';
require_once dirname(__DIR__) . '/assets/helper/helper.php';
admin_require_portal_access('central');

$db = auth_db();
$system_protected = ['admin', 'super-admin', 'user'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        admin_flash('error', 'Security token check failed. Please refresh.');
        header('Location: ' . admin_module_url('central/roles'), true, 303);
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'create_role') {
        $slug = strtolower(preg_replace('/[^a-z0-9_-]/', '-', trim((string) ($_POST['slug'] ?? ''))) ?? '');
        $slug = trim(preg_replace('/-+/', '-', $slug) ?? '', '-');
        $name = trim((string) ($_POST['name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));

        if ($slug === '' || $name === '') {
            admin_flash('error', 'Role slug and name are required.');
        } else {
            try {
                $stmt = $db->prepare('INSERT INTO roles (slug, name, description, is_system, created_at, updated_at) VALUES (?, ?, ?, 0, NOW(), NOW())');
                $stmt->execute([$slug, $name, $desc !== '' ? $desc : null]);
                admin_flash('success', "Role '{$name}' created. Configure its portal access under Portal Permissions.");
                if (function_exists('log_activity')) {
                    log_activity('system', 'Created Role', "Slug: $slug | Name: $name");
                }
            } catch (Throwable $e) {
                admin_flash('error', 'Unable to create role. Ensure the slug is unique.');
            }
        }
    } elseif ($action === 'update_role') {
        $id   = (int) ($_POST['role_id'] ?? 0);
        $name = trim((string) ($_POST['name'] ?? ''));
        $desc = trim((string) ($_POST['description'] ?? ''));

        if ($id <= 0 || $name === '') {
            admin_flash('error', 'Valid role ID and name are required.');
        } else {
            try {
                $db->prepare('UPDATE roles SET name = ?, description = ?, updated_at = NOW() WHERE id = ?')->execute([$name, $desc !== '' ? $desc : null, $id]);
                admin_flash('success', 'Role updated successfully.');
            } catch (Throwable $e) {
                admin_flash('error', 'Failed to update role.');
            }
        }
    } elseif ($action === 'delete_role') {
        $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
        if (in_array($slug, $system_protected, true)) {
            admin_flash('error', 'System roles cannot be deleted.');
        } elseif ($slug !== '') {
            try {
                $cntStmt = $db->prepare('SELECT COUNT(*) FROM users WHERE role = ?');
                $cntStmt->execute([$slug]);
                if ((int) $cntStmt->fetchColumn() > 0) {
                    admin_flash('error', 'Cannot delete role while users are assigned to it. Reassign users first.');
                } else {
                    $db->prepare('DELETE FROM role_portal_permissions WHERE role_slug = ?')->execute([$slug]);
                    $db->prepare('DELETE FROM roles WHERE slug = ? AND is_system = 0')->execute([$slug]);
                    admin_flash('success', 'Role deleted successfully.');
                }
            } catch (Throwable $e) {
                admin_flash('error', 'Failed to delete role.');
            }
        }
    }

    header('Location: ' . admin_module_url('central/roles'), true, 303);
    exit;
}

include dirname(__DIR__) . '/assets/php/admin_header.php';
include dirname(__DIR__) . '/assets/php/admin_sidebar.php';

$roles = admin_get_roles();
$csrf  = generate_csrf_token();
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-[#0066ff]">Users & RBAC</span>
            <h1 class="font-heading font-extrabold text-2xl text-[#0a0a0a]">Manage Roles</h1>
            <p class="text-xs text-slate-500 mt-1">Create and manage extensible roles. Assign portal access on the Permissions page.</p>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo h(admin_module_url('central/user')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">All Users</a>
            <a href="<?php echo h(admin_module_url('central/permissions')); ?>" class="px-4 py-2 rounded-full bg-[#0066ff] hover:bg-[#0052cc] text-white text-xs font-semibold">Portal Permissions</a>
        </div>
    </div>

    <?php echo admin_render_flash(); ?>

    <!-- Create Role Form -->
    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm">
        <h2 class="font-heading font-bold text-base text-[#0a0a0a] mb-4">Create New Role</h2>
        <form method="post" class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs items-end">
            <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
            <input type="hidden" name="action" value="create_role">
            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Role Slug *</label>
                <input type="text" name="slug" placeholder="e.g. content-editor" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
            </div>
            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Display Name *</label>
                <input type="text" name="name" placeholder="e.g. Content Editor" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
            </div>
            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Description</label>
                <input type="text" name="description" placeholder="Optional short description" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
            </div>
            <button type="submit" class="px-5 py-2 rounded-full bg-[#0066ff] hover:bg-[#0052cc] text-white font-semibold cursor-pointer">Create Role</button>
        </form>
    </div>

    <!-- Roles List -->
    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm overflow-x-auto">
        <?php if (empty($roles)): ?>
            <p class="text-sm text-slate-500 text-center py-8">No roles found in the database. Import <code>md/database/database.sql</code> to create the <code>roles</code> table.</p>
        <?php else: ?>
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                        <th class="py-2.5 pr-3">Slug</th>
                        <th class="py-2.5 pr-3">Name</th>
                        <th class="py-2.5 pr-3">Description</th>
                        <th class="py-2.5 pr-3">Type</th>
                        <th class="py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($roles as $r):
                        $slug = strtolower((string) ($r['slug'] ?? ''));
                        $is_sys = !empty($r['is_system']) || in_array($slug, $system_protected, true);
                    ?>
                    <tr>
                        <td class="py-3 pr-3 font-mono font-semibold text-[#0a0a0a]"><?php echo h($slug); ?></td>
                        <td class="py-3 pr-3">
                            <form method="post" class="flex flex-wrap items-center gap-2">
                                <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
                                <input type="hidden" name="action" value="update_role">
                                <input type="hidden" name="role_id" value="<?php echo (int) $r['id']; ?>">
                                <input type="text" name="name" value="<?php echo h((string) ($r['name'] ?? '')); ?>" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-[#f8fafc] w-40">
                                <input type="text" name="description" value="<?php echo h((string) ($r['description'] ?? '')); ?>" class="px-2.5 py-1 rounded-lg border border-slate-200 bg-[#f8fafc] w-56" placeholder="Description">
                                <button type="submit" class="px-3 py-1 rounded-full border border-slate-200 hover:border-[#0066ff] hover:text-[#0066ff] font-semibold cursor-pointer">Save</button>
                            </form>
                        </td>
                        <td class="py-3 pr-3 text-slate-500 hidden md:table-cell"><?php echo h((string) ($r['description'] ?? '—')); ?></td>
                        <td class="py-3 pr-3">
                            <span class="px-2 py-0.5 rounded-full <?php echo $is_sys ? 'bg-[#eff6ff] text-[#0066ff]' : 'bg-slate-100 text-slate-600'; ?> font-semibold uppercase text-[10px]">
                                <?php echo $is_sys ? 'System' : 'Custom'; ?>
                            </span>
                        </td>
                        <td class="py-3 text-right whitespace-nowrap">
                            <?php if (!$is_sys): ?>
                            <form method="post" class="inline" onsubmit="return confirm('Delete this custom role?');">
                                <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">
                                <input type="hidden" name="action" value="delete_role">
                                <input type="hidden" name="slug" value="<?php echo h($slug); ?>">
                                <button type="submit" class="px-3 py-1 rounded-full border border-red-200 text-red-600 hover:bg-red-50 font-semibold cursor-pointer">Delete</button>
                            </form>
                            <?php else: ?>
                                <span class="text-[10px] text-slate-400">Protected</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </div>
</div>

<?php include dirname(__DIR__) . '/assets/php/admin_footer.php'; ?>
