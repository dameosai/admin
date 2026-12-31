<?php
/**
 * Dameosai - Admin Panel Header
 */
ob_start();
// Include single central admin helper (loads components/db/config.php, db.php, error-message.php & $global_settings)
require_once dirname(__DIR__) . '/helper/helper.php';
if (function_exists('require_admin')) {
    require_admin();
}

// Determine base URL relative to admin directory
$base_url = function_exists('app_base_url') ? app_base_url() : admin_site_url();

// Active page helper & automatic per-page log (logs/admin-{page}.log)
$current_page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'dashboard'), '.php');
if (function_exists('admin_log')) {
    admin_log($current_page, 'info', 'page_view', 'Admin page rendered.', [
        'method' => (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
    ]);
}
function is_admin_active($page, $current_page) {
    return $current_page === $page 
        ? 'bg-[#0066ff] text-white shadow-md shadow-[#0066ff]/20' 
        : 'text-slate-600 hover:bg-slate-100 hover:text-[#0a0a0a]';
}

// Read branding directly from already-loaded $global_settings (zero extra SQL queries)
$site_name = $global_settings['site_name'] ?? 'Dameosai';
$favicon_path = $global_settings['favicon_path'] ?? '';
$logo_path = $global_settings['logo_path'] ?? '';
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <script>
    (() => {
        const home = <?php echo json_encode($base_url . 'index', JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
        const desktop = window.matchMedia('(min-width: 1024px)');
        function enforceDesktop() {
            if (!desktop.matches || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1)) {
                window.location.replace(home);
            }
        }
        enforceDesktop();
        desktop.addEventListener('change', enforceDesktop);
    })();
    </script>
    <?php if (!empty($favicon_path)): ?>
        <link rel="icon" type="image/png" href="<?php echo $base_url . h($favicon_path); ?>" />
    <?php endif; ?>
    <title><?php echo isset($page_title) ? h($page_title) . " - " . h($site_name) . " Admin" : h($site_name) . " - Admin Control Panel"; ?></title>
    <?php if (in_array($current_page, ['learning', 'internship', 'services'], true)): ?>
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.css">
        <script defer src="https://cdn.jsdelivr.net/npm/flatpickr@4.6.13/dist/flatpickr.min.js"></script>
    <?php endif; ?>
    
    <!-- Sreda Font & Google Fonts Fallback -->
    <link href="https://fonts.cdnfonts.com/css/sreda" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Roboto+Slab:wght@400;500;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />

    <!-- Standalone Admin CSS (No Tailwind / No Bootstrap) -->
    <link rel="stylesheet" href="<?php echo $base_url; ?>assets/css/admin.css?v=<?php echo filemtime(dirname(__DIR__, 2) . '/assets/css/admin.css'); ?>" />
    
    <!-- Iconify Icons (Deferred for faster first paint) -->
    <script defer src="https://code.iconify.design/3/3.1.0/iconify.min.js"></script>
    
    <script>
        window.baseUrl = "<?php echo $base_url; ?>";
        window.isLoggedIn = true;
    </script>
</head>
<body class="admin-modern bg-[#f8fafc] text-[#0a0a0a] font-sans min-h-screen">

    <!-- Admin Wrapper Grid -->
    <div class="flex min-h-screen relative overflow-hidden" id="admin-viewport">
        <!-- Sidebar and Content go here -->
