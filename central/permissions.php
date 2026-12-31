<?php
/**
 * Dameosai - Role Portal Permissions Matrix
 * Controls server-side access for each role across all portals.
 */
$page_title      = 'Portal Permissions';
$required_portal = 'central';
require_once dirname(__DIR__) . '/assets/helper/helper.php';
admin_require_portal_access('central');

$db      = auth_db();
$catalog = admin_portal_catalog();
$portals = array_keys($catalog);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        admin_flash('error', 'Security token check failed. Please refresh.');
        header('Location: ' . admin_module_url('central/permissions'), true, 303);
        exit;
    }

    $submitted = is_array($_POST['perms'] ?? null) ? $_POST['perms'] : [];
    $roles     = admin_get_roles();

    try {
        $upsert = $db->prepare('INSERT INTO role_portal_permissions (role_slug, portal, can_access, updated_at) VALUES (?, ?, ?, NOW()) ON DUPLICATE KEY UPDATE can_access = VALUES(can_access), updated_at = NOW()');

        foreach ($roles as $role) {
            $slug = strtolower(trim((string) ($role['slug'] ?? '')));
            if ($slug === '' || $slug === 'admin' || $slug === 'super-admin') {
                // Admin & super-admin always retain full access
                continue;
            }
            if ($slug === 'user') {
                // Standard user is restricted to Dameosai public site only
                foreach ($portals as $p) {
                    $upsert->execute([$slug, $p, $p === 'dameosai' ? 1 : 0]);
                }
                continue;
            }
            foreach ($portals as $p) {
                $allowed = !empty($submitted[$slug][$p]) ? 1 : 0;
                $upsert->execute([$slug, $p, $allowed]);
            }
        }

        admin_flash('success', 'Portal permissions updated successfully.');
        if (function_exists('log_activity')) {
            log_activity('system', 'Updated Portal Permissions', 'Updated RBAC role-to-portal access matrix.');
        }
    } catch (Throwable $e) {
        admin_log('rbac', 'error', 'perms_save_failed', 'Failed saving portal permissions.', ['error' => $e->getMessage()]);
        admin_flash('error', 'Unable to save permissions. Verify the role_portal_permissions table exists.');
    }

    header('Location: ' . admin_module_url('central/permissions'), true, 303);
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
            <h1 class="font-heading font-extrabold text-2xl text-[#0a0a0a]">Portal Access Permissions</h1>
            <p class="text-xs text-slate-500 mt-1">Server-side enforced access matrix. <strong>Admin</strong> always has full access; <strong>User</strong> is restricted to Dameosai public site.</p>
        </div>
        <div class="flex gap-2">
            <a href="<?php echo h(admin_module_url('central/user')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">All Users</a>
            <a href="<?php echo h(admin_module_url('central/roles')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Manage Roles</a>
        </div>
    </div>

    <?php echo admin_render_flash(); ?>

    <form method="post" class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm overflow-x-auto space-y-5">
        <input type="hidden" name="csrf_token" value="<?php echo h($csrf); ?>">

        <?php if (empty($roles)): ?>
            <p class="text-sm text-slate-500 text-center py-8">No roles found. Import <code>md/database/database.sql</code> first.</p>
        <?php else: ?>
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                        <th class="py-2.5 pr-4">Role</th>
                        <?php foreach ($catalog as $p_key => $p_meta): ?>
                            <th class="py-2.5 px-2 text-center whitespace-nowrap"><?php echo h($p_key); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($roles as $role):
                        $slug      = strtolower(trim((string) ($role['slug'] ?? '')));
                        $is_admin  = ($slug === 'admin' || $slug === 'super-admin');
                        $is_user   = ($slug === 'user');
                        $is_locked = $is_admin || $is_user;
                    ?>
                    <tr>
                        <td class="py-3 pr-4">
                            <div class="font-semibold text-[#0a0a0a]"><?php echo h((string) ($role['name'] ?? $slug)); ?></div>
                            <div class="text-[10px] text-slate-400 font-mono"><?php echo h($slug); ?><?php echo $is_locked ? ' (locked)' : ''; ?></div>
                        </td>
                        <?php foreach ($catalog as $p_key => $p_meta):
                            $checked = admin_user_can_access_portal($slug, $p_key);
                        ?>
                            <td class="py-3 px-2 text-center">
                                <input type="checkbox"
                                    name="perms[<?php echo h($slug); ?>][<?php echo h($p_key); ?>]"
                                    value="1"
                                    <?php echo $checked ? 'checked' : ''; ?>
                                    <?php echo $is_locked ? 'disabled' : ''; ?>
                                    class="w-4 h-4 accent-[#0066ff] cursor-pointer disabled:opacity-60">
                            </td>
                        <?php endforeach; ?>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="flex justify-end">
                <button type="submit" class="px-6 py-2.5 rounded-full bg-[#0066ff] hover:bg-[#0052cc] text-white text-xs font-semibold cursor-pointer">Save Permissions</button>
            </div>
        <?php endif; ?>
    </form>
</div>

<?php include dirname(__DIR__) . '/assets/php/admin_footer.php'; ?>
