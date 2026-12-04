<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();

$stmt = db()->prepare('SELECT id, name, username, email, contact, city, latitude, longitude, last_lat, last_lng, verified, created_at FROM users WHERE id = ?');
$stmt->execute([$userId]);
$u = $stmt->fetch();
if (!$u) json_out(['error' => 'User not found'], 404);

$stmt = db()->prepare('SELECT COUNT(*) FROM matches WHERE created_by = ?');
$stmt->execute([$userId]);
$u['matches_created'] = (int)$stmt->fetchColumn();

$stmt = db()->prepare('SELECT COUNT(*) FROM match_players WHERE user_id = ?');
$stmt->execute([$userId]);
$u['matches_joined'] = (int)$stmt->fetchColumn();

$u['id'] = (int)$u['id'];
$u['verified'] = (int)$u['verified'];
json_out($u);