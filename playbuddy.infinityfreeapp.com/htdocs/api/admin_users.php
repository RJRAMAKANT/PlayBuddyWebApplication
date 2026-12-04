<?php
require_once __DIR__ . '/../helpers.php';
require_admin();

$search = trim($_GET['search'] ?? '');

$sql = 'SELECT id, name, username, email, contact, city, verified, is_admin, created_at FROM users WHERE 1=1';
$params = [];
if ($search) {
    $sql .= ' AND (name LIKE ? OR username LIKE ? OR email LIKE ? OR city LIKE ?)';
    $s = '%' . $search . '%';
    $params = [$s, $s, $s, $s];
}
$sql .= ' ORDER BY created_at DESC LIMIT 200';

$stmt = db()->prepare($sql);
$stmt->execute($params);
$users = $stmt->fetchAll();

foreach ($users as &$u) {
    $u['id'] = (int)$u['id'];
    $u['verified'] = (int)$u['verified'];
    $u['is_admin'] = (int)$u['is_admin'];

    // Count matches
    $stmt = db()->prepare('SELECT COUNT(*) FROM matches WHERE created_by = ?');
    $stmt->execute([$u['id']]);
    $u['matches_created'] = (int)$stmt->fetchColumn();

    $stmt = db()->prepare('SELECT COUNT(*) FROM match_players WHERE user_id = ?');
    $stmt->execute([$u['id']]);
    $u['matches_joined'] = (int)$stmt->fetchColumn();
}
json_out($users);