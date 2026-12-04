<?php
// Host uploads (or removes) the banner image of a tournament.
// The image file is saved in  uploads/tournaments/  and its PATH is stored in pb_tournaments.image.
// (If that folder is not writable on the host, the image is stored in the database instead and still shown.)
// Self-contained: only needs helpers.php's require_login(), can_manage_tournament(), db(), json_out(), json_input().
ini_set('display_errors', '0');
ini_set('html_errors', '0');
require_once __DIR__ . '/../helpers.php';

register_shutdown_function(function () {
    $e = error_get_last();
    if ($e && in_array($e['type'], [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR], true) && !headers_sent()) {
        http_response_code(500);
        header('Content-Type: application/json');
        echo json_encode(['error' => 'Server error: ' . $e['message'] . ' (' . basename($e['file']) . ':' . $e['line'] . ')']);
    }
});

try {
    $userId = require_login();
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

    // make sure the image column exists
    try {
        $c = db()->query("SHOW COLUMNS FROM pb_tournaments LIKE 'image'")->fetch();
        if (!$c) db()->exec('ALTER TABLE pb_tournaments ADD COLUMN image VARCHAR(255) NULL');
    } catch (Exception $e) {}

    $isJson = stripos(isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '', 'application/json') !== false;
    $body = $isJson ? json_input() : array();
    $tid = (int)($isJson ? (isset($body['tournamentId']) ? $body['tournamentId'] : 0) : (isset($_POST['tournamentId']) ? $_POST['tournamentId'] : 0));
    $remove = $isJson ? !empty($body['remove']) : !empty($_POST['remove']);

    if (!$isJson && empty($_POST) && empty($_FILES) && (int)(isset($_SERVER['CONTENT_LENGTH']) ? $_SERVER['CONTENT_LENGTH'] : 0) > 0) {
        json_out(['error' => 'Image is too large for the server (limit ' . ini_get('post_max_size') . '). Choose a smaller image.'], 413);
    }

    $st = db()->prepare('SELECT * FROM pb_tournaments WHERE id = ?');
    $st->execute([$tid]);
    $t = $st->fetch();
    if (!$t) json_out(['error' => 'Tournament not found'], 404);
    if (!can_manage_tournament($t)) json_out(['error' => 'Only the host can change the tournament image'], 403);

    $dir = dirname(__DIR__) . '/uploads/tournaments';

    // delete the old file (only files we created)
    $deleteOld = function ($rel) use ($dir) {
        if (!$rel) return;
        $f = basename($rel);
        if (preg_match('/^t\d+_[a-f0-9]+\.(jpg|png|webp|gif)$/', $f) && is_file($dir . '/' . $f)) @unlink($dir . '/' . $f);
    };
    $clearDb = function () use ($tid) {
        try { db()->prepare('DELETE FROM pb_tournament_images WHERE tournament_id = ?')->execute([$tid]); } catch (Exception $e) {}
    };

    if ($remove) {
        $deleteOld(isset($t['image']) ? $t['image'] : null);
        $clearDb();
        db()->prepare('UPDATE pb_tournaments SET image = NULL WHERE id = ?')->execute([$tid]);
        json_out(['success' => true, 'image' => null]);
    }

    // ---- get the image bytes ----
    $bytes = null; $uploadedTmp = null;
    if ($isJson) {
        $d = (string)(isset($body['dataUrl']) ? $body['dataUrl'] : '');
        if (!preg_match('#^data:image/[a-z+.-]+;base64,#i', $d)) json_out(['error' => 'No image received'], 400);
        $bytes = base64_decode(substr($d, strpos($d, ',') + 1), true);
        if ($bytes === false || $bytes === '') json_out(['error' => 'Image data is corrupted'], 400);
    } else {
        if (empty($_FILES['image']) || !is_array($_FILES['image'])) json_out(['error' => 'No image received. In the app, allow photo access and try again.'], 400);
        $f = $_FILES['image'];
        if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) json_out(['error' => 'Image is too large for the server (limit ' . ini_get('upload_max_filesize') . ')'], 400);
        if ($f['error'] !== UPLOAD_ERR_OK) json_out(['error' => 'Upload failed (code ' . $f['error'] . '), please try again'], 400);
        if (!is_uploaded_file($f['tmp_name'])) json_out(['error' => 'Invalid upload'], 400);
        $uploadedTmp = $f['tmp_name'];
        $bytes = file_get_contents($uploadedTmp);
        if ($bytes === false) json_out(['error' => 'Could not read the uploaded file'], 500);
    }
    if (strlen($bytes) > 5 * 1024 * 1024) json_out(['error' => 'Image is too large (max 5 MB)'], 400);

    // ---- check it is really an image ----
    $info = @getimagesizefromstring($bytes);
    if (!$info) json_out(['error' => 'That file is not a valid image'], 400);
    $types = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
    if (defined('IMAGETYPE_WEBP')) $types[IMAGETYPE_WEBP] = 'webp';
    if (!isset($types[$info[2]])) json_out(['error' => 'Please upload a JPG, PNG, WEBP or GIF image'], 400);
    $ext = $types[$info[2]];
    $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'][$ext];

    // ---- save in the folder (path goes to the database) ----
    $name = 't' . $tid . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
    $saved = false; $why = '';
    if (!is_dir($dir)) { @mkdir($dir, 0755, true); if (!is_dir($dir)) @mkdir($dir, 0777, true); }
    if (!is_dir($dir)) {
        $why = 'folder uploads/tournaments does not exist and could not be created';
    } else {
        if (!is_writable($dir)) @chmod($dir, 0755);
        if (!is_writable($dir)) @chmod($dir, 0777);
        if (!is_writable($dir)) {
            $why = 'folder uploads/tournaments is not writable (set its permission to 755 or 777)';
        } else {
            if ($uploadedTmp && @move_uploaded_file($uploadedTmp, $dir . '/' . $name)) $saved = true;
            elseif (@file_put_contents($dir . '/' . $name, $bytes) !== false) $saved = true;
            else $why = 'writing the file failed';
        }
    }

    if ($saved) {
        @chmod($dir . '/' . $name, 0644);
        $rel = 'uploads/tournaments/' . $name;
        $clearDb();
    } else {
        // fallback: keep the image in the database so it is still shown
        try {
            db()->exec('CREATE TABLE IF NOT EXISTS pb_tournament_images ( tournament_id INT NOT NULL PRIMARY KEY, mime VARCHAR(30) NOT NULL, data MEDIUMBLOB NOT NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
            $ins = db()->prepare('REPLACE INTO pb_tournament_images (tournament_id, mime, data) VALUES (?, ?, ?)');
            $ins->bindValue(1, $tid, PDO::PARAM_INT);
            $ins->bindValue(2, $mime);
            $ins->bindValue(3, $bytes, PDO::PARAM_LOB);
            $ins->execute();
            $rel = 'api/tournament_image.php?id=' . $tid . '&v=' . time();
        } catch (Exception $e) {
            json_out(['error' => 'Could not save the image: ' . $why . '; database fallback failed: ' . $e->getMessage()], 500);
        }
    }

    $deleteOld(isset($t['image']) ? $t['image'] : null);
    db()->prepare('UPDATE pb_tournaments SET image = ? WHERE id = ?')->execute([$rel, $tid]);
    json_out(['success' => true, 'image' => $rel]);
} catch (Throwable $e) {
    json_out(['error' => 'Server error: ' . $e->getMessage()], 500);
}
