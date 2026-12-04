<?php
require_once __DIR__ . '/../helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';

$stmt = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
$stmt->execute([$username, $username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    json_out(['error' => 'Invalid credentials'], 400);
}
if ((int)$user['is_admin'] !== 1) {
    json_out(['error' => 'This account does not have admin access'], 403);
}

$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['is_admin'] = true;

json_out(['id' => (int)$user['id'], 'name' => $user['name'], 'username' => $user['username']]);