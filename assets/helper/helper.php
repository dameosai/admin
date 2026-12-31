<?php
declare(strict_types=1);

/* ============================================================
 * Dameosai Admin - Single Central Helper & Bootstrap
 * Links directly to /home/sites/31a/f/ff536b85a5/components/db/config.php
 * (falls back to parent workspace locally).
 * Per-file logs: /home/sites/31a/f/ff536b85a5/logs/admin-*.log
 * ============================================================ */
if (!defined('DAMEOS_PORTAL')) {
    define('DAMEOS_PORTAL', 'admin');
}
if (!defined('DAMEOS_APP_ROOT')) {
    define('DAMEOS_APP_ROOT', dirname(__DIR__, 2));
}

$liveRoot    = '/home/sites/31a/f/ff536b85a5';
$centralRoot = is_file($liveRoot . '/.env') ? $liveRoot : dirname(__DIR__, 3);
$centralCfg  = $centralRoot . DIRECTORY_SEPARATOR . 'components' . DIRECTORY_SEPARATOR . 'db' . DIRECTORY_SEPARATOR . 'config.php';

if (is_file($centralCfg)) {
    require_once $centralCfg;
}

/* ------------------------------------------------------------
 * 1. Portal URLs & DB Settings (Strictly From .env & admin_db)
 * ------------------------------------------------------------ */
$admin_urls      = function_exists('dameos_config_get') ? (array) dameos_config_get('urls', []) : [];
$global_settings = function_exists('dameos_load_site_settings') ? dameos_load_site_settings() : [];

if (!function_exists('admin_log')) {
    /**
     * Writes structured per-file logs to logs/admin-{file}.log.
     *
     * @param array<string, mixed> $context
     */
    function admin_log(string $file, string $level, string $event, string $message, array $context = []): void
    {
        if (function_exists('dameos_write_log')) {
            dameos_write_log('admin-' . $file, $level, $event, $message, $context);
        }
    }
}

if (!function_exists('admin_url_for')) {
    function admin_url_for(string $portal, string $path = ''): string
    {
        global $admin_urls;
        $base  = rtrim((string) ($admin_urls[$portal] ?? ''), '/');
        $clean = ltrim($path, '/');
        if ($base === '') {
            return $clean === '' ? '/' : '/' . $clean;
        }
        return $clean === '' ? $base . '/' : $base . '/' . $clean;
    }
}

if (!function_exists('admin_site_url'))     { function admin_site_url(string $path = ''): string     { return admin_url_for('admin', $path); } }
if (!function_exists('admin_dai_url'))      { function admin_dai_url(string $path = ''): string      { return admin_url_for('site', $path); } }
if (!function_exists('admin_auth_url'))     { function admin_auth_url(string $path = ''): string     { return admin_url_for('auth', $path); } }
if (!function_exists('admin_policies_url')) { function admin_policies_url(string $path = ''): string { return admin_url_for('policies', $path); } }

if (!function_exists('admin_asset_url')) {
    function admin_asset_url(string $relativePath): string
    {
        $clean    = ltrim($relativePath, '/');
        $diskPath = DAMEOS_APP_ROOT . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $clean);
        $url      = $clean;
        if (is_file($diskPath)) {
            $ver = (int) @filemtime($diskPath);
            if ($ver > 0) {
                $url .= '?v=' . $ver;
            }
        }
        return $url;
    }
}
