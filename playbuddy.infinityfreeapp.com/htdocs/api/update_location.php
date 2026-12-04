<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$lat = isset($data['lat']) ? (float)$data['lat'] : null;
$lng = isset($data['lng']) ? (float)$data['lng'] : null;

if ($lat === null || $lng === null) json_out(['error' => 'Missing coords'], 400);

$stmt = db()->prepare('UPDATE users SET last_lat = ?, last_lng = ?, last_location_at = NOW() WHERE id = ?');
$stmt->execute([$lat, $lng, $userId]);

json_out(['success' => true]);