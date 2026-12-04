<?php
// Open  https://YOUR-SITE/upload_check.php  while logged in to PlayBuddy. It tests every step of image upload.
// DELETE THIS FILE when you are done.
ini_set('display_errors', '1');
require_once __DIR__ . '/helpers.php';
header('Content-Type: text/html; charset=utf-8');
function row($ok, $label, $detail = '') { echo '<tr><td style="font-size:20px">' . ($ok ? '✅' : '❌') . '</td><td><b>' . htmlspecialchars($label) . '</b><br><small>' . htmlspecialchars($detail) . '</small></td></tr>'; }
echo '<!DOCTYPE html><meta name="viewport" content="width=device-width,initial-scale=1"><body style="font-family:system-ui;max-width:640px;margin:1rem auto;padding:0 1rem"><h2>PlayBuddy upload check</h2><table cellpadding="6">';
row(PHP_VERSION_ID >= 70000, 'PHP version', PHP_VERSION);
row(!empty($_SESSION['user_id']), 'Logged in', !empty($_SESSION['user_id']) ? 'user id ' . $_SESSION['user_id'] : 'Log in to PlayBuddy first, then reload this page');
try { $c = db()->query("SHOW COLUMNS FROM pb_tournaments LIKE 'image'")->fetch(); row((bool)$c, "Database column pb_tournaments.image", $c ? 'exists' : 'missing — it is added automatically on the first upload'); }
catch (Exception $e) { row(false, 'Database', $e->getMessage()); }
$dir = __DIR__ . '/uploads/tournaments';
row(is_dir($dir), 'Folder uploads/tournaments exists', $dir);
row(is_dir($dir) && is_writable($dir), 'Folder is writable', is_dir($dir) ? 'permissions ' . substr(sprintf('%o', fileperms($dir)), -4) : '');
$test = $dir . '/_test_' . bin2hex(random_bytes(3)) . '.txt';
$w = is_dir($dir) ? @file_put_contents($test, 'ok') : false;
row($w !== false, 'Can write a test file in the folder', $w !== false ? 'yes' : 'NO — this is why images fail. Set the folder permission to 755 or 777 in your file manager.');
if ($w !== false) @unlink($test);
row(true, 'upload_max_filesize', ini_get('upload_max_filesize'));
row(true, 'post_max_size', ini_get('post_max_size'));
row((bool)ini_get('file_uploads'), 'file_uploads enabled', ini_get('file_uploads'));
row(function_exists('getimagesizefromstring'), 'Image functions (getimagesizefromstring)');
row(file_exists(__DIR__ . '/api/upload_tournament_image.php') && strpos(file_get_contents(__DIR__ . '/api/upload_tournament_image.php'), 'Self-contained') !== false, 'New upload file is installed', 'api/upload_tournament_image.php');
echo '</table><p>Pick a test image to try a real upload (it is not attached to any tournament):</p>
<form method="post" enctype="multipart/form-data"><input type="file" name="t" accept="image/*"> <button>Test upload</button></form>';
if (!empty($_FILES['t'])) {
    $f = $_FILES['t'];
    echo '<h3>Test upload result</h3><pre>' . htmlspecialchars(print_r(['error_code' => $f['error'], 'size' => $f['size'], 'type' => $f['type'], 'is_uploaded_file' => $f['error'] === 0 ? is_uploaded_file($f['tmp_name']) : null], true));
    if ($f['error'] === 0 && is_dir($dir)) { $d = $dir . '/_test_' . bin2hex(random_bytes(3)) . '.jpg'; $ok = @move_uploaded_file($f['tmp_name'], $d); echo 'saved to folder: ' . ($ok ? 'YES' : 'NO'); if ($ok) @unlink($d); }
    echo '</pre>';
}
