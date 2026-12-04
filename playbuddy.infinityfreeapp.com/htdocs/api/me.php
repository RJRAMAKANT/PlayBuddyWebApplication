<?php
require_once __DIR__ . '/../helpers.php';
if (empty($_SESSION['user_id'])) json_out(['error' => 'Not logged in'], 401);

$stmt = db()->prepare('SELECT id, name, username, email, contact, city, latitude, longitude, last_lat, last_lng, verified, created_at FROM users WHERE id = ?');
$stmt->execute([$_SESSION['user_id']]);
$u = $stmt->fetch();
if (!$u) json_out(['error' => 'Not logged in'], 401);

// If somehow unverified user has a session, kill it
if ((int)$u['verified'] !== 1) {
    session_destroy();
    json_out(['error' => 'Not verified'], 401);
}

$u['id'] = (int)$u['id'];
$u['verified'] = (int)$u['verified'];
json_out($u);