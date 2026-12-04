<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$name = trim($data['name'] ?? '');
$contact = trim($data['contact'] ?? '');
$city = trim($data['city'] ?? '');

if (!$name || !$contact || !$city) json_out(['error' => 'All fields required'], 400);

$stmt = db()->prepare('UPDATE users SET name = ?, contact = ?, city = ? WHERE id = ?');
$stmt->execute([$name, $contact, $city, $userId]);

json_out(['success' => true]);