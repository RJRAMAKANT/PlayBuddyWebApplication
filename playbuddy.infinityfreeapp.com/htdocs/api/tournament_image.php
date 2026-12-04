<?php
// Shows a tournament image. Works for both storage styles:
//  - image file in uploads/tournaments/ (path saved in pb_tournaments.image)  -> streamed from the folder
//  - image kept in the database (fallback when the folder is not writable)
// Using this one URL everywhere means the picture shows even if the host blocks direct access to /uploads.
ini_set('display_errors', '0');
require_once __DIR__ . '/../helpers.php';
$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$mime = null; $data = null;
try {
    $st = db()->prepare('SELECT image FROM pb_tournaments WHERE id = ?');
    $st->execute([$id]);
    $img = $st->fetchColumn();
    if ($img && preg_match('#^uploads/tournaments/(t\d+_[a-f0-9]+\.(jpg|png|gif|webp))$#', $img, $m)) {
        $f = dirname(__DIR__) . '/uploads/tournaments/' . $m[1];
        if (is_file($f)) {
            $data = file_get_contents($f);
            $mime = ['jpg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'][$m[2]];
        }
    }
    if ($data === null) {
        $st = db()->prepare('SELECT mime, data FROM pb_tournament_images WHERE tournament_id = ?');
        $st->execute([$id]);
        $r = $st->fetch();
        if ($r) { $mime = $r['mime']; $data = $r['data']; }
    }
} catch (Exception $e) {}
if ($data === null) { http_response_code(404); exit; }
header('Content-Type: ' . $mime);
header('Cache-Control: public, max-age=604800');
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . strlen($data));
echo $data;