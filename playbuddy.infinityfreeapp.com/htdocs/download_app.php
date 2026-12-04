<?php
// Public download link for the Android app:  download_app.php  (use ?src=web / update / share to see where downloads come from)
// Counts the download, then sends the newest published APK (uploaded by the admin in Admin -> Mobile App).
ini_set('display_errors', '0');
require_once __DIR__ . '/api/app_lib.php';
pb_app_tables();
$v = pb_latest_version();
$src = preg_replace('/[^a-z]/', '', strtolower(isset($_GET['src']) ? $_GET['src'] : 'web'));
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !pb_is_bot()) pb_app_log('download', null, 'android', $v ? $v['version_name'] : null, substr($src, 0, 20));

if ($v && !empty($v['apk_url'])) { header('Location: ' . $v['apk_url']); exit; }

$file = null; $name = 'PlayBuddy.apk';
if ($v && !empty($v['apk_file']) && is_file(__DIR__ . '/downloads/' . basename($v['apk_file']))) {
    $file = __DIR__ . '/downloads/' . basename($v['apk_file']);
    $name = 'PlayBuddy-' . preg_replace('/[^0-9A-Za-z.\-]/', '', $v['version_name']) . '.apk';
} elseif (defined('APK_PATH')) {
    if (preg_match('#^https?://#i', APK_PATH)) { header('Location: ' . APK_PATH); exit; }
    if (is_file(__DIR__ . '/' . APK_PATH)) $file = __DIR__ . '/' . APK_PATH;
}
if (!$file) {
    http_response_code(404);
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:system-ui;text-align:center;padding:3rem"><h2>App not available yet</h2><p>The Android app has not been uploaded. Please check back soon.</p><p><a href="index.php">Back to PlayBuddy</a></p>';
    exit;
}
while (ob_get_level()) ob_end_clean();
header('Content-Type: application/vnd.android.package-archive');
header('Content-Disposition: attachment; filename="' . $name . '"');
header('Content-Length: ' . filesize($file));
header('X-Content-Type-Options: nosniff');
readfile($file);
