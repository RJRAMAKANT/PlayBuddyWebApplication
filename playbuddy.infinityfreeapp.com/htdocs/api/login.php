<?php
require_once __DIR__ . '/../helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$username = trim($data['username'] ?? '');
$password = $data['password'] ?? '';
$lat = isset($data['latitude']) ? (float)$data['latitude'] : null;
$lng = isset($data['longitude']) ? (float)$data['longitude'] : null;

$stmt = db()->prepare('SELECT * FROM users WHERE username = ? OR email = ?');
$stmt->execute([$username, $username]);
$user = $stmt->fetch();

if (!$user || !password_verify($password, $user['password'])) {
    json_out(['error' => 'Invalid credentials'], 400);
}

if ((int)$user['verified'] !== 1) {
    json_out([
        'error' => 'Please verify your email first. Check your inbox (and spam folder) for the verification link.',
        'needs_verification' => true
    ], 403);
}

if ($lat !== null && $lng !== null) {
    $stmt = db()->prepare('UPDATE users SET last_lat = ?, last_lng = ?, last_location_at = NOW() WHERE id = ?');
    $stmt->execute([$lat, $lng, $user['id']]);
} else if ($user['latitude'] !== null && $user['longitude'] !== null) {
    $stmt = db()->prepare('UPDATE users SET last_lat = ?, last_lng = ?, last_location_at = NOW() WHERE id = ?');
    $stmt->execute([$user['latitude'], $user['longitude'], $user['id']]);
}

$_SESSION['user_id'] = (int)$user['id'];
json_out([
    'id' => (int)$user['id'],
    'name' => $user['name'],
    'username' => $user['username'],
    'email' => $user['email'],
    'contact' => $user['contact'],
    'city' => $user['city'],
    'verified' => 1,
]);