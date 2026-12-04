<?php
// Admin API for the Mobile App panel: stats, publish a new version, activate/deactivate, force update, delete.
ini_set('display_errors', '0');
require_once __DIR__ . '/app_lib.php';
$adminId = require_admin();
pb_app_tables();
$action = isset($_GET['action']) ? $_GET['action'] : '';
$q = function ($sql, $args = []) { $s = db()->prepare($sql); $s->execute($args); return $s; };
$one = function ($sql, $args = []) use ($q) { return $q($sql, $args)->fetchColumn(); };

if ($action === 'stats') {
    $latest = pb_latest_version();
    $lc = $latest ? (int)$latest['version_code'] : 0;
    $out = [
        'latest' => $latest ? ['name' => $latest['version_name'], 'code' => $lc] : null,
        'downloads_total' => (int)$one("SELECT COUNT(*) FROM pb_app_events WHERE event='download'"),
        'downloads_today' => (int)$one("SELECT COUNT(*) FROM pb_app_events WHERE event='download' AND created_at >= CURDATE()"),
        'downloads_7d' => (int)$one("SELECT COUNT(*) FROM pb_app_events WHERE event='download' AND created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)"),
        'downloads_30d' => (int)$one("SELECT COUNT(*) FROM pb_app_events WHERE event='download' AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)"),
        'unique_downloaders' => (int)$one("SELECT COUNT(DISTINCT ip_hash) FROM pb_app_events WHERE event='download'"),
        'installs' => (int)$one('SELECT COUNT(*) FROM pb_app_devices'),
        'active_24h' => (int)$one('SELECT COUNT(*) FROM pb_app_devices WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 1 DAY)'),
        'active_7d' => (int)$one('SELECT COUNT(*) FROM pb_app_devices WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 7 DAY)'),
        'active_30d' => (int)$one('SELECT COUNT(*) FROM pb_app_devices WHERE last_seen >= DATE_SUB(NOW(), INTERVAL 30 DAY)'),
        'app_users' => (int)$one('SELECT COUNT(DISTINCT user_id) FROM pb_app_devices WHERE user_id IS NOT NULL'),
        'total_users' => (int)$one('SELECT COUNT(*) FROM users'),
        'outdated' => $lc ? (int)$one('SELECT COUNT(*) FROM pb_app_devices WHERE version_code < ?', [$lc]) : 0,
        'announced' => ($an = pb_announced_version()) ? ['name' => $an['version_name'], 'code' => (int)$an['version_code']] : null,
        'update_shown' => (int)$one("SELECT COUNT(*) FROM pb_app_events WHERE event='update_shown'"),
        'update_click' => (int)$one("SELECT COUNT(*) FROM pb_app_events WHERE event='update_click'"),
    ];
    // last 14 days
    $days = [];
    for ($i = 13; $i >= 0; $i--) { $d = date('Y-m-d', strtotime("-$i day")); $days[$d] = ['date' => $d, 'downloads' => 0, 'installs' => 0, 'opens' => 0]; }
    $rows = $q("SELECT DATE(created_at) d, event, COUNT(*) c FROM pb_app_events WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 13 DAY) AND event IN ('download','install','open') GROUP BY DATE(created_at), event")->fetchAll();
    foreach ($rows as $r) { if (isset($days[$r['d']])) { $k = $r['event'] === 'download' ? 'downloads' : ($r['event'] === 'install' ? 'installs' : 'opens'); $days[$r['d']][$k] = (int)$r['c']; } }
    $out['daily'] = array_values($days);
    $out['by_version'] = $q('SELECT COALESCE(NULLIF(version_name, ""), "unknown") v, COUNT(*) c FROM pb_app_devices GROUP BY v ORDER BY c DESC LIMIT 10')->fetchAll();
    $out['by_platform'] = $q('SELECT platform p, COUNT(*) c FROM pb_app_devices GROUP BY platform')->fetchAll();
    $out['by_source'] = $q("SELECT COALESCE(NULLIF(source,''),'web') s, COUNT(*) c FROM pb_app_events WHERE event='download' GROUP BY s ORDER BY c DESC")->fetchAll();
    $out['recent'] = $q("SELECT e.event, e.version_name, e.platform, e.source, e.created_at, u.name AS user_name
        FROM pb_app_events e LEFT JOIN users u ON u.id = e.user_id ORDER BY e.id DESC LIMIT 20")->fetchAll();
    $out['versions'] = $q('SELECT id, version_name, version_code, apk_file, apk_url, notes, force_update, is_active, announce, created_at FROM pb_app_versions ORDER BY version_code DESC')->fetchAll();
    json_out($out);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);
$isJson = stripos(isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '', 'application/json') !== false;
$in = $isJson ? json_input() : $_POST;

if ($action === 'publish') {
    $name = trim((string)(isset($in['version_name']) ? $in['version_name'] : ''));
    $code = (int)(isset($in['version_code']) ? $in['version_code'] : 0);
    $notes = trim((string)(isset($in['notes']) ? $in['notes'] : ''));
    $force = !empty($in['force_update']) ? 1 : 0;
    $announce = !empty($in['announce']) ? 1 : 0;
    $url = trim((string)(isset($in['apk_url']) ? $in['apk_url'] : ''));
    if (!preg_match('/^[0-9A-Za-z.\-]{1,20}$/', $name)) json_out(['error' => 'Version name like 1.2.0'], 400);
    if ($code < 1) json_out(['error' => 'Version code must be a number (1, 2, 3 ...). It must match the versionCode of the APK.'], 400);
    if ($url !== '' && !preg_match('#^https://#i', $url)) json_out(['error' => 'Download link must start with https://'], 400);
    if ($one('SELECT COUNT(*) FROM pb_app_versions WHERE version_code = ?', [$code])) json_out(['error' => 'Version code ' . $code . ' already exists'], 400);
    $file = null;
    if (!empty($_FILES['apk']) && $_FILES['apk']['error'] !== UPLOAD_ERR_NO_FILE) {
        $f = $_FILES['apk'];
        if ($f['error'] !== UPLOAD_ERR_OK) json_out(['error' => 'APK upload failed (code ' . $f['error'] . '). Server limit: ' . ini_get('upload_max_filesize') . '. You can paste a download link instead.'], 400);
        if (strtolower(pathinfo($f['name'], PATHINFO_EXTENSION)) !== 'apk') json_out(['error' => 'Please choose an .apk file'], 400);
        $dir = dirname(__DIR__) . '/downloads';
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
        $file = 'PlayBuddy-' . $code . '.apk';
        if (!@move_uploaded_file($f['tmp_name'], $dir . '/' . $file)) json_out(['error' => 'Could not save the APK in the downloads folder (check its permission). You can paste a download link instead.'], 500);
    }
    if (!$file && $url === '') json_out(['error' => 'Upload the APK file or paste a download link'], 400);
    $q('INSERT INTO pb_app_versions (version_name, version_code, apk_file, apk_url, notes, force_update, announce, created_by) VALUES (?,?,?,?,?,?,?,?)',
        [$name, $code, $file, $url !== '' ? $url : null, $notes, $force, $announce, $adminId]);
    json_out(['success' => true]);
}

$id = (int)(isset($in['id']) ? $in['id'] : 0);
$row = $q('SELECT * FROM pb_app_versions WHERE id = ?', [$id])->fetch();
if (!$row) json_out(['error' => 'Version not found'], 404);
if ($action === 'toggle') { $q('UPDATE pb_app_versions SET is_active = 1 - is_active WHERE id = ?', [$id]); json_out(['success' => true]); }
if ($action === 'announce') { $q('UPDATE pb_app_versions SET announce = 1 - announce WHERE id = ?', [$id]); json_out(['success' => true]); }
if ($action === 'force') { $q('UPDATE pb_app_versions SET force_update = 1 - force_update WHERE id = ?', [$id]); json_out(['success' => true]); }
if ($action === 'delete') {
    if (!empty($row['apk_file'])) { $f = dirname(__DIR__) . '/downloads/' . basename($row['apk_file']); if (is_file($f)) @unlink($f); }
    $q('DELETE FROM pb_app_versions WHERE id = ?', [$id]);
    json_out(['success' => true]);
}
json_out(['error' => 'Unknown action'], 400);
