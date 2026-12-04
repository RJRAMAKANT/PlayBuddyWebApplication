<?php
require_once __DIR__ . '/../helpers.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$userId = (int)($data['userId'] ?? 0);
if (!$userId) json_out(['error' => 'Missing userId'], 400);

$stmt = db()->prepare('SELECT verified FROM users WHERE id = ?');
$stmt->execute([$userId]);
$u = $stmt->fetch();
if (!$u) json_out(['error' => 'User not found'], 404);

$newValue = (int)$u['verified'] === 1 ? 0 : 1;
$stmt = db()->prepare('UPDATE users SET verified = ? WHERE id = ?');
$stmt->execute([$newValue, $userId]);

json_out(['success' => true, 'verified' => $newValue]);