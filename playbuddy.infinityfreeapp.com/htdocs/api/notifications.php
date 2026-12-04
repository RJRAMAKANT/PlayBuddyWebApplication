<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
    $stmt->execute([$userId]);
    json_out(['success' => true]);
}

$stmt = db()->prepare('SELECT id, type, message, link, is_read, created_at FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 30');
$stmt->execute([$userId]);
$rows = $stmt->fetchAll();

$stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
$stmt->execute([$userId]);
$unread = (int)$stmt->fetchColumn();

json_out(['unread' => $unread, 'notifications' => $rows]);