<?php
declare(strict_types=1);
/**
 * Dameosai - Admin Central Profile Panel (Synchronized with auth_db().users)
 */
$page_title      = 'Admin Profile';
$required_portal = 'central';
require_once dirname(__DIR__) . '/assets/helper/helper.php';
require_admin();

$error_message   = (string) ($_SESSION['flash_admin_profile_error'] ?? '');
$success_message = (string) ($_SESSION['flash_admin_profile_success'] ?? '');
unset($_SESSION['flash_admin_profile_error'], $_SESSION['flash_admin_profile_success']);

$userId = (string) ($current_user['id'] ?? '');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (function_exists('dameos_post_exceeded_limit') && dameos_post_exceeded_limit()) {
        $error_message = 'The selected image exceeds the server upload size limit. Please choose a smaller image.';
    } elseif (!isset($_POST['csrf_token']) || !verify_csrf_token($_POST['csrf_token'])) {
        $error_message = 'Security token check failed. Please refresh and try again.';
    } else {
        $res = dameos_profile_update($userId, $_POST, $_FILES['avatar_image'] ?? null);
        if ($res['ok']) {
            if (is_array($res['user'])) {
                $current_user = array_merge($current_user, $res['user']);
            }
            if (function_exists('log_activity')) {
                log_activity('auth', 'Admin Profile Updated', "User ID: {$userId}");
            }
            $success_message = $res['success'];
        } else {
            $error_message = $res['error'];
        }
    }
    admin_prg_redirect('flash_admin_profile', $success_message, $error_message);
}

$profile_user = dameos_profile_load_user($userId) ?? $current_user;
$current_user = array_merge($current_user, $profile_user);

include '../assets/php/admin_header.php';
include '../assets/php/admin_sidebar.php';

$address_page_value = filter_var($_GET['addresses_page'] ?? 1, FILTER_VALIDATE_INT);
$addresses_page     = max(1, $address_page_value === false ? 1 : (int) $address_page_value);
$address_page_size  = 5;
$addresses_total    = 0;
$address_pages      = 1;
$address_offset     = 0;
$saved_addresses    = [];

try {
    $address_count_stmt = auth_db()->prepare('SELECT COUNT(*) FROM addresses WHERE user_id = ?');
    $address_count_stmt->execute([$userId]);
    $addresses_total = (int) $address_count_stmt->fetchColumn();
    $address_pages   = max(1, (int) ceil($addresses_total / $address_page_size));
    $addresses_page  = min($addresses_page, $address_pages);
    $address_offset  = ($addresses_page - 1) * $address_page_size;
    $address_stmt    = auth_db()->prepare("SELECT id, address_type, name, street, city, state, country, created_at FROM addresses WHERE user_id = ? ORDER BY id DESC LIMIT $address_page_size OFFSET $address_offset");
    $address_stmt->execute([$userId]);
    $saved_addresses = $address_stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Throwable $e) {
    $saved_addresses = [];
}
?>

<main class="admin-workspace space-y-6">
    <?php echo dameos_render_profile_card($profile_user, [
        'csrf_token'      => generate_csrf_token(),
        'csrf_name'       => 'csrf_token',
        'action'          => '',
        'eyebrow'         => 'Central Administration',
        'heading'         => 'My Profile',
        'subtitle'        => 'Review and update your administrator profile details and photo (synced across all portals).',
        'error_message'   => $error_message,
        'success_message' => $success_message,
    ]); ?>

    <!-- Saved Addresses Card -->
    <div class="workspace-card bg-white border border-slate-200/50 p-6 sm:p-8 rounded-2xl shadow-sm space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-heading font-bold text-lg text-slate-900">Saved Addresses</h3>
                <p class="mt-1 text-xs text-slate-500">Shipping and billing addresses saved during checkout.</p>
            </div>
            <a href="<?php echo h(admin_dai_url('checkout')); ?>" class="text-xs font-semibold text-[#0066ff] hover:underline">Manage at checkout</a>
        </div>
        <?php if ($saved_addresses): ?>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <?php foreach ($saved_addresses as $address): ?>
                    <article class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <div class="flex justify-between gap-3">
                            <strong class="text-xs text-slate-900"><?php echo h((string) ($address['name'] ?? '')); ?></strong>
                            <span class="rounded-full bg-[#0066ff]/10 px-2.5 py-1 text-[9px] font-semibold uppercase text-[#0066ff]"><?php echo h((string) ($address['address_type'] ?? '')); ?></span>
                        </div>
                        <p class="mt-2 text-xs leading-relaxed text-slate-600">
                            <?php echo h((string) ($address['street'] ?? '')); ?><br>
                            <?php echo h((string) ($address['city'] ?? '')); ?><?php echo !empty($address['state']) ? ', ' . h((string) $address['state']) : ''; ?><?php echo !empty($address['country']) ? ', ' . h((string) $address['country']) : ''; ?>
                        </p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="rounded-xl border border-dashed border-slate-300 p-4 text-xs text-slate-500">No saved addresses yet. Address details are saved after checkout.</p>
        <?php endif; ?>
        <?php if ($address_pages > 1): ?>
            <nav aria-label="Saved address pagination" class="flex items-center justify-between border-t border-slate-100 pt-3 text-xs">
                <span class="text-slate-500">Showing <?php echo $address_offset + 1; ?>–<?php echo min($addresses_total, $address_offset + count($saved_addresses)); ?> of <?php echo $addresses_total; ?></span>
                <span class="flex gap-2">
                    <?php if ($addresses_page > 1): ?><a class="text-[#0066ff] hover:underline" href="?addresses_page=<?php echo $addresses_page - 1; ?>">Previous</a><?php endif; ?>
                    <?php if ($addresses_page < $address_pages): ?><a class="text-[#0066ff] hover:underline" href="?addresses_page=<?php echo $addresses_page + 1; ?>">Next</a><?php endif; ?>
                </span>
            </nav>
        <?php endif; ?>
    </div>
</main>

<?php include '../assets/php/admin_footer.php'; ?>
