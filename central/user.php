<?php
/**
 * Dameosai - Central Users Management (RBAC-enabled)
 * Supports Create, Edit, Delete, Role Assignment, Status & Secure Password Updates.
 */
$page_title      = 'Manage Users';
$required_portal = 'central';
require_once dirname(__DIR__) . '/assets/helper/helper.php';
require_once dirname(__DIR__) . '/assets/php/admin_pagination.php';
admin_require_portal_access('central');

$current_user = admin_current_user() ?? [];
$db           = auth_db();

$roles = admin_get_roles();
$allowed_roles = [];
foreach ($roles as $r) {
    $slug = strtolower(trim((string) ($r['slug'] ?? '')));
    if ($slug !== '') {
        $allowed_roles[$slug] = (string) ($r['name'] ?? ucfirst($slug));
    }
}
if (empty($allowed_roles)) {
    $allowed_roles = ['admin' => 'Administrator', 'user' => 'User'];
}

$allowed_statuses = ['active', 'inactive', 'suspended', 'pending'];

$hash_pw = static function (string $plain): string {
    if (function_exists('hash_password_secure')) {
        return hash_password_secure($plain);
    }
    $algo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    return password_hash($plain, $algo);
};

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = (string) ($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($csrf)) {
        admin_flash('error', 'Security token check failed. Please refresh and try again.');
        header('Location: ' . admin_module_url('central/user'), true, 303);
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');

    if ($action === 'delete_user') {
        $del_id = trim((string) ($_POST['user_id'] ?? ''));
        if ($del_id === '') {
            admin_flash('error', 'Invalid user ID.');
        } elseif ($del_id === (string) ($current_user['id'] ?? '')) {
            admin_flash('error', 'You cannot delete your own active administrator account.');
        } else {
            try {
                $infoStmt = $db->prepare('SELECT name, email FROM users WHERE id = ? LIMIT 1');
                $infoStmt->execute([$del_id]);
                $usr = $infoStmt->fetch(PDO::FETCH_ASSOC);

                $db->prepare('DELETE FROM user_sessions WHERE user_id = ?')->execute([$del_id]);
                $db->prepare('DELETE FROM users WHERE id = ?')->execute([$del_id]);
                admin_flash('success', 'User deleted successfully.');
                if (function_exists('log_activity')) {
                    log_activity('system', 'Deleted User Profile', 'User ID: ' . $del_id . ($usr ? ' (' . $usr['email'] . ')' : ''));
                }
            } catch (Throwable $e) {
                admin_log('users', 'error', 'delete_failed', 'Failed deleting user.', ['user_id' => $del_id, 'error' => $e->getMessage()]);
                admin_flash('error', 'Failed to delete user record.');
            }
        }
    } elseif ($action === 'create_user' || $action === 'update_user') {
        $edit_id      = trim((string) ($_POST['user_id'] ?? ''));
        $first_name   = trim((string) ($_POST['first_name'] ?? ''));
        $last_name    = trim((string) ($_POST['last_name'] ?? ''));
        $username     = trim((string) ($_POST['name'] ?? ''));
        $email        = strtolower(trim((string) ($_POST['email'] ?? '')));
        $phone        = preg_replace('/[\s().-]+/', '', trim((string) ($_POST['phone'] ?? ''))) ?? '';
        $company_name = trim((string) ($_POST['company_name'] ?? ''));
        $role         = strtolower(trim((string) ($_POST['role'] ?? 'user')));
        $status       = strtolower(trim((string) ($_POST['status'] ?? 'active')));
        $password     = (string) ($_POST['password'] ?? '');

        if ($username === '' || $email === '') {
            admin_flash('error', 'Username and Email are required.');
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            admin_flash('error', 'Please enter a valid email address.');
        } elseif ($phone !== '' && preg_match('/^\+?[0-9]{7,15}$/', $phone) !== 1) {
            admin_flash('error', 'Please enter a valid mobile number (7-15 digits, optional leading +).');
        } elseif (!array_key_exists($role, $allowed_roles)) {
            admin_flash('error', 'Invalid role selected.');
        } elseif (!in_array($status, $allowed_statuses, true)) {
            admin_flash('error', 'Invalid account status selected.');
        } elseif ($action === 'create_user' && strlen($password) < 8) {
            admin_flash('error', 'Password must be at least 8 characters when creating a user.');
        } elseif ($action === 'update_user' && $password !== '' && strlen($password) < 8) {
            admin_flash('error', 'New password must be at least 8 characters.');
        } elseif ($action === 'update_user' && $edit_id === (string) ($current_user['id'] ?? '') && !in_array($role, ['admin', 'super-admin'], true)) {
            admin_flash('error', 'You cannot demote yourself from administrator privileges.');
        } else {
            try {
                if ($action === 'create_user') {
                    $dupStmt = $db->prepare('SELECT id FROM users WHERE email = ? OR name = ? LIMIT 1');
                    $dupStmt->execute([$email, $username]);
                    if ($dupStmt->fetch()) {
                        admin_flash('error', 'A user with this email or username already exists.');
                    } else {
                        $new_id = 'dai' . strtolower(bin2hex(random_bytes(3)));
                        $ins = $db->prepare('INSERT INTO users (id, name, email, phone, first_name, last_name, company_name, password, role, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())');
                        $ins->execute([
                            $new_id,
                            $username,
                            $email,
                            $phone !== '' ? $phone : null,
                            $first_name !== '' ? $first_name : null,
                            $last_name !== '' ? $last_name : null,
                            $company_name !== '' ? $company_name : null,
                            $hash_pw($password),
                            $role,
                            $status,
                        ]);
                        admin_flash('success', 'User created successfully.');
                        if (function_exists('log_activity')) {
                            log_activity('system', 'Created User Profile', "User ID: $new_id | Email: $email | Role: $role");
                        }
                    }
                } else {
                    $dupStmt = $db->prepare('SELECT id FROM users WHERE email = ? AND id != ? LIMIT 1');
                    $dupStmt->execute([$email, $edit_id]);
                    if ($dupStmt->fetch()) {
                        admin_flash('error', 'That email address is already in use by another account.');
                    } else {
                        $upd = $db->prepare('UPDATE users SET name = ?, email = ?, phone = ?, first_name = ?, last_name = ?, company_name = ?, role = ?, status = ? WHERE id = ?');
                        $upd->execute([
                            $username,
                            $email,
                            $phone !== '' ? $phone : null,
                            $first_name !== '' ? $first_name : null,
                            $last_name !== '' ? $last_name : null,
                            $company_name !== '' ? $company_name : null,
                            $role,
                            $status,
                            $edit_id,
                        ]);

                        if ($password !== '') {
                            $db->prepare('UPDATE users SET password = ? WHERE id = ?')->execute([$hash_pw($password), $edit_id]);
                            $db->prepare('DELETE FROM user_sessions WHERE user_id = ?')->execute([$edit_id]);
                        }

                        admin_flash('success', 'User updated successfully.');
                        if (function_exists('log_activity')) {
                            log_activity('system', 'Updated User Profile', "User ID: $edit_id | Email: $email | Role: $role | Status: $status");
                        }
                    }
                }
            } catch (Throwable $e) {
                admin_log('users', 'error', 'save_failed', 'Failed saving user.', ['action' => $action, 'error' => $e->getMessage()]);
                admin_flash('error', 'Unable to save user record. Please check logs for details.');
            }
        }
    }

    header('Location: ' . admin_module_url('central/user'), true, 303);
    exit;
}

include dirname(__DIR__) . '/assets/php/admin_header.php';
include dirname(__DIR__) . '/assets/php/admin_sidebar.php';

$users = [];
try {
    $users = $db->query('SELECT id, name, email, phone, first_name, last_name, company_name, role, status, profile_image, created_at FROM users ORDER BY created_at DESC')->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $users = [];
}

$search = strtolower(trim((string) ($_GET['q'] ?? '')));
if ($search !== '') {
    $users = array_values(array_filter($users, static function (array $u) use ($search): bool {
        $hay = strtolower(($u['name'] ?? '') . ' ' . ($u['email'] ?? '') . ' ' . ($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? '') . ' ' . ($u['role'] ?? ''));
        return str_contains($hay, $search);
    }));
}

$pagination = admin_paginate_items($users, 'users_page');
$page_users = $pagination['items'];
$csrf_token = generate_csrf_token();
?>

<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="text-[10px] font-bold uppercase tracking-widest text-[#0066ff]">Users & RBAC</span>
            <h1 class="font-heading font-extrabold text-2xl text-[#0a0a0a]">All Users</h1>
            <p class="text-xs text-slate-500 mt-1">Create, edit, assign roles, update statuses, and manage user credentials.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="<?php echo h(admin_module_url('central/roles')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Manage Roles</a>
            <a href="<?php echo h(admin_module_url('central/permissions')); ?>" class="px-4 py-2 rounded-full border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-semibold">Portal Permissions</a>
            <button type="button" onclick="openUserModal(null)" class="px-4 py-2 rounded-full bg-[#0066ff] hover:bg-[#0052cc] text-white text-xs font-semibold cursor-pointer">+ Add User</button>
        </div>
    </div>

    <?php echo admin_render_flash(); ?>

    <!-- Search Bar -->
    <form method="get" class="bg-white border border-slate-200 rounded-2xl p-4 shadow-sm flex flex-col sm:flex-row gap-3">
        <input type="text" name="q" value="<?php echo h($_GET['q'] ?? ''); ?>" placeholder="Search by name, username, email, or role..." class="flex-1 px-4 py-2 rounded-full border border-slate-200 bg-[#f8fafc] text-xs outline-none focus:border-[#0066ff]">
        <button type="submit" class="px-5 py-2 rounded-full bg-[#0a0a0a] text-white text-xs font-semibold cursor-pointer">Search</button>
        <?php if ($search !== ''): ?>
            <a href="<?php echo h(admin_module_url('central/user')); ?>" class="px-4 py-2 rounded-full border border-slate-200 text-slate-600 text-xs font-semibold text-center">Clear</a>
        <?php endif; ?>
    </form>

    <!-- Users Table -->
    <div class="bg-white border border-slate-200 rounded-3xl p-6 shadow-sm overflow-x-auto">
        <?php if (empty($page_users)): ?>
            <p class="text-sm text-slate-500 py-8 text-center">No users found.</p>
        <?php else: ?>
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="border-b border-slate-200 text-slate-500 uppercase tracking-wider text-[10px]">
                        <th class="py-2.5 pr-3">User</th>
                        <th class="py-2.5 pr-3">Email / Mobile</th>
                        <th class="py-2.5 pr-3">Role</th>
                        <th class="py-2.5 pr-3">Status</th>
                        <th class="py-2.5 pr-3">Joined</th>
                        <th class="py-2.5 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <?php foreach ($page_users as $u):
                        $full_name = trim(($u['first_name'] ?? '') . ' ' . ($u['last_name'] ?? ''));
                        $role_slug = strtolower((string) ($u['role'] ?? 'user'));
                        $status_val = strtolower((string) ($u['status'] ?? 'active'));
                    ?>
                    <tr>
                        <td class="py-3 pr-3">
                            <div class="font-semibold text-[#0a0a0a]"><?php echo h($full_name !== '' ? $full_name : (string) ($u['name'] ?? '')); ?></div>
                            <div class="text-[11px] text-slate-500">@<?php echo h((string) ($u['name'] ?? '')); ?></div>
                        </td>
                        <td class="py-3 pr-3">
                            <div class="text-[#0a0a0a]"><?php echo h((string) ($u['email'] ?? '')); ?></div>
                            <div class="text-[11px] text-slate-500"><?php echo h((string) ($u['phone'] ?? '—')); ?></div>
                        </td>
                        <td class="py-3 pr-3">
                            <span class="px-2.5 py-0.5 rounded-full bg-[#eff6ff] text-[#0066ff] font-semibold uppercase text-[10px]">
                                <?php echo h($allowed_roles[$role_slug] ?? $role_slug); ?>
                            </span>
                        </td>
                        <td class="py-3 pr-3">
                            <span class="px-2.5 py-0.5 rounded-full <?php echo $status_val === 'active' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'; ?> font-semibold uppercase text-[10px]">
                                <?php echo h($status_val); ?>
                            </span>
                        </td>
                        <td class="py-3 pr-3 text-slate-500 whitespace-nowrap"><?php echo h((string) ($u['created_at'] ?? '—')); ?></td>
                        <td class="py-3 text-right whitespace-nowrap">
                            <button type="button" class="px-3 py-1.5 rounded-full border border-slate-200 hover:border-[#0066ff] hover:text-[#0066ff] text-[11px] font-semibold cursor-pointer"
                                onclick='openUserModal(<?php echo json_encode([
                                    'id'           => (string) $u['id'],
                                    'first_name'   => (string) ($u['first_name'] ?? ''),
                                    'last_name'    => (string) ($u['last_name'] ?? ''),
                                    'name'         => (string) ($u['name'] ?? ''),
                                    'email'        => (string) ($u['email'] ?? ''),
                                    'phone'        => (string) ($u['phone'] ?? ''),
                                    'company_name' => (string) ($u['company_name'] ?? ''),
                                    'role'         => $role_slug,
                                    'status'       => $status_val,
                                ], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>Edit</button>
                            <?php if ((string) $u['id'] !== (string) ($current_user['id'] ?? '')): ?>
                            <form method="post" class="inline" onsubmit="return confirm('Delete this user permanently?');">
                                <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
                                <input type="hidden" name="action" value="delete_user">
                                <input type="hidden" name="user_id" value="<?php echo h((string) $u['id']); ?>">
                                <button type="submit" class="px-3 py-1.5 rounded-full border border-red-200 text-red-600 hover:bg-red-50 text-[11px] font-semibold cursor-pointer ml-1">Delete</button>
                            </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if (function_exists('admin_render_pagination')) { echo admin_render_pagination($pagination); } ?>
        <?php endif; ?>
    </div>
</div>

<!-- Create / Edit User Modal -->
<div id="user-modal" class="fixed inset-0 bg-slate-900/60 backdrop-blur-sm z-50 items-center justify-center hidden p-4">
    <div class="bg-white border border-slate-200 rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl max-h-[90vh] overflow-y-auto relative">
        <button type="button" onclick="closeUserModal()" class="absolute top-4 right-4 w-8 h-8 rounded-lg hover:bg-slate-100 flex items-center justify-center text-slate-500 cursor-pointer">
            <span class="iconify text-xl" data-icon="solar:close-circle-linear"></span>
        </button>
        <h3 id="user-modal-title" class="font-heading font-bold text-lg text-[#0a0a0a] mb-4">Add User</h3>
        <form method="post" class="space-y-3 text-xs">
            <input type="hidden" name="csrf_token" value="<?php echo h($csrf_token); ?>">
            <input type="hidden" name="action" id="um-action" value="create_user">
            <input type="hidden" name="user_id" id="um-id" value="">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">First Name</label>
                    <input type="text" name="first_name" id="um-first" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
                </div>
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Last Name</label>
                    <input type="text" name="last_name" id="um-last" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Username *</label>
                    <input type="text" name="name" id="um-name" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
                </div>
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Email *</label>
                    <input type="email" name="email" id="um-email" required class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Mobile Number</label>
                    <input type="text" name="phone" id="um-phone" placeholder="+923001234567" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
                </div>
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Company</label>
                    <input type="text" name="company_name" id="um-company" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Role *</label>
                    <select name="role" id="um-role" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
                        <?php foreach ($allowed_roles as $slug => $label): ?>
                            <option value="<?php echo h($slug); ?>"><?php echo h($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Status *</label>
                    <select name="status" id="um-status" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
                        <?php foreach ($allowed_statuses as $st): ?>
                            <option value="<?php echo h($st); ?>"><?php echo h(ucfirst($st)); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div>
                <label class="block text-[10px] font-semibold uppercase tracking-wider text-slate-500 mb-1">Password <span id="um-pw-hint" class="text-slate-400 normal-case">(min 8 chars)</span></label>
                <input type="password" name="password" id="um-password" minlength="8" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 bg-[#f8fafc] outline-none focus:border-[#0066ff]">
            </div>

            <div class="flex justify-end gap-2 pt-3">
                <button type="button" onclick="closeUserModal()" class="px-5 py-2 rounded-full border border-slate-200 text-slate-600 font-semibold cursor-pointer">Cancel</button>
                <button type="submit" class="px-6 py-2 rounded-full bg-[#0066ff] hover:bg-[#0052cc] text-white font-semibold cursor-pointer">Save User</button>
            </div>
        </form>
    </div>
</div>

<script>
function openUserModal(user) {
    const m = document.getElementById('user-modal');
    const isEdit = Boolean(user && user.id);
    document.getElementById('user-modal-title').textContent = isEdit ? 'Edit User' : 'Add User';
    document.getElementById('um-action').value = isEdit ? 'update_user' : 'create_user';
    document.getElementById('um-id').value = isEdit ? user.id : '';
    document.getElementById('um-first').value = isEdit ? user.first_name : '';
    document.getElementById('um-last').value = isEdit ? user.last_name : '';
    document.getElementById('um-name').value = isEdit ? user.name : '';
    document.getElementById('um-email').value = isEdit ? user.email : '';
    document.getElementById('um-phone').value = isEdit ? user.phone : '';
    document.getElementById('um-company').value = isEdit ? user.company_name : '';
    document.getElementById('um-role').value = isEdit ? user.role : 'user';
    document.getElementById('um-status').value = isEdit ? user.status : 'active';
    const pw = document.getElementById('um-password');
    pw.value = '';
    pw.required = !isEdit;
    document.getElementById('um-pw-hint').textContent = isEdit ? '(leave blank to keep current)' : '(required, min 8 chars)';
    m.classList.remove('hidden');
    m.classList.add('flex');
}
function closeUserModal() {
    const m = document.getElementById('user-modal');
    m.classList.add('hidden');
    m.classList.remove('flex');
}
</script>

<?php include dirname(__DIR__) . '/assets/php/admin_footer.php'; ?>
