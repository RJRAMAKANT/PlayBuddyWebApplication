<?php
// Called by the mobile app each time it opens. Registers the device and says whether a newer version exists.
//  POST JSON: {deviceId, platform:'android'|'ios', versionName, versionCode, event?: 'open'|'update_shown'|'update_click'}
ini_set('display_errors', '0');
require_once __DIR__ . '/app_lib.php';
pb_app_tables();
$in = json_input();
$dev = isset($in['deviceId']) ? (string)$in['deviceId'] : '';
if (!preg_match('/^[A-Za-z0-9\-]{8,64}$/', $dev)) json_out(['error' => 'bad device'], 400);
$platform = (isset($in['platform']) && $in['platform'] === 'ios') ? 'ios' : 'android';
$vname = substr(preg_replace('/[^0-9A-Za-z.\-]/', '', (string)(isset($in['versionName']) ? $in['versionName'] : '')), 0, 20);
$vcode = (int)(isset($in['versionCode']) ? $in['versionCode'] : 0);
$event = isset($in['event']) ? (string)$in['event'] : 'open';
$uid = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

try {
    $st = db()->prepare('SELECT last_seen, TIMESTAMPDIFF(HOUR, last_seen, NOW()) AS hrs FROM pb_app_devices WHERE device_id = ?');
    $st->execute([$dev]);
    $row = $st->fetch();
    if (!$row) {
        db()->prepare('INSERT INTO pb_app_devices (device_id, platform, version_name, version_code, user_id) VALUES (?,?,?,?,?)')->execute([$dev, $platform, $vname, $vcode, $uid]);
        pb_app_log('install', $dev, $platform, $vname, 'app');
        pb_app_log('open', $dev, $platform, $vname, 'app');
    } else {
        $newSession = ((int)$row['hrs'] >= 6);
        db()->prepare('UPDATE pb_app_devices SET platform = ?, version_name = ?, version_code = ?, user_id = COALESCE(?, user_id), opens = opens + ?, last_seen = NOW() WHERE device_id = ?')
            ->execute([$platform, $vname, $vcode, $uid, $newSession ? 1 : 0, $dev]);
        if ($newSession && $event === 'open') pb_app_log('open', $dev, $platform, $vname, 'app');
    }
    if ($event === 'update_shown' || $event === 'update_click') pb_app_log($event, $dev, $platform, $vname, 'app');
} catch (Exception $e) { error_log('[PlayBuddy] ping: ' . $e->getMessage()); }

$latest = pb_announced_version();
$out = ['update' => false];
if ($latest) {
    $newer = $vcode > 0 ? ((int)$latest['version_code'] > $vcode) : (version_compare($latest['version_name'], $vname ?: '0', '>'));
    $link = ($platform === 'ios') ? (defined('IOS_APP_URL') ? IOS_APP_URL : '') : 'download_app.php?src=update';
    if ($newer && $link) {
        $out = ['update' => true, 'force' => (int)$latest['force_update'] === 1, 'versionName' => $latest['version_name'],
                'versionCode' => (int)$latest['version_code'], 'notes' => (string)$latest['notes'], 'link' => $link];
    }
}
json_out($out);
