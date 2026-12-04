<?php
// Should the Home screen show "New app available - download it"?  Set by the admin (Admin -> Mobile App -> message ON/OFF).
//  GET ?app=1&v=<versionCode>&vn=<versionName>   (app=1 when running inside the installed app)
// Hidden when: admin switched it off / no version / the app is already up to date / the user already has a device on the new version.
ini_set('display_errors', '0');
require_once __DIR__ . '/app_lib.php';
$a = pb_announced_version();
$no = ['show' => false];
if (!$a) json_out($no);
$inApp = !empty($_GET['app']);
$vcode = (int)(isset($_GET['v']) ? $_GET['v'] : 0);
$vname = preg_replace('/[^0-9A-Za-z.\-]/', '', (string)(isset($_GET['vn']) ? $_GET['vn'] : ''));
$code = (int)$a['version_code'];
if ($inApp) {
    $outdated = $vcode > 0 ? ($vcode < $code) : version_compare($a['version_name'], $vname ?: '0', '>');
    if (!$outdated) json_out($no);
} elseif (!empty($_SESSION['user_id'])) {
    // browser user who already installed the new app on any of their devices
    try {
        $st = db()->prepare('SELECT COUNT(*) FROM pb_app_devices WHERE user_id = ? AND version_code >= ?');
        $st->execute([(int)$_SESSION['user_id'], $code]);
        if ((int)$st->fetchColumn() > 0) json_out($no);
    } catch (Exception $e) {}
}
json_out(['show' => true, 'force' => (int)$a['force_update'] === 1, 'versionName' => $a['version_name'], 'versionCode' => $code,
          'notes' => (string)$a['notes'], 'link' => 'download_app.php?src=notice']);
