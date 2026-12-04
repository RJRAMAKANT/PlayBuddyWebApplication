<?php
require_once __DIR__ . '/../helpers.php';
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$name = trim($data['name'] ?? '');
$username = trim($data['username'] ?? '');
$email = trim($data['email'] ?? '');
$contact = trim($data['contact'] ?? '');
$password = $data['password'] ?? '';
$city = trim($data['city'] ?? '');
$lat = isset($data['latitude']) ? (float)$data['latitude'] : null;
$lng = isset($data['longitude']) ? (float)$data['longitude'] : null;

if (!$name || !$username || !$email || !$contact || !$password || !$city) {
    json_out(['error' => 'All fields are required'], 400);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) json_out(['error' => 'Invalid email address'], 400);
if (strlen($password) < 6) json_out(['error' => 'Password must be at least 6 characters'], 400);
if (!preg_match('/^[0-9+\-\s]{7,20}$/', $contact)) json_out(['error' => 'Invalid contact number'], 400);

$stmt = db()->prepare('SELECT id FROM users WHERE username = ?');
$stmt->execute([$username]);
if ($stmt->fetch()) json_out(['error' => 'Username already taken'], 400);

$stmt = db()->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) json_out(['error' => 'Email already registered'], 400);

$hash = password_hash($password, PASSWORD_DEFAULT);
$verifyToken = bin2hex(random_bytes(32));

$stmt = db()->prepare('INSERT INTO users (name, username, email, contact, password, city, latitude, longitude, last_lat, last_lng, last_location_at, verify_token, verified) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), ?, 0)');
$stmt->execute([$name, $username, $email, $contact, $hash, $city, $lat, $lng, $lat, $lng, $verifyToken]);
$id = db()->lastInsertId();

$verifyLink = APP_URL . '/verify.php?token=' . $verifyToken;

$subject = 'Verify your PlayBuddy account';
$html = "
<div style='font-family:Arial,sans-serif;max-width:520px;margin:auto;background:#fff;border-radius:12px;padding:32px;border:1px solid #e2e8f0'>
  <div style='text-align:center;font-size:48px'>⚽</div>
  <h2 style='color:#2342f0;margin:15px 0;text-align:center'>Welcome to PlayBuddy, " . htmlspecialchars($name) . "!</h2>
  <p style='color:#4a5568;line-height:1.6'>Thanks for signing up. Click below to verify your email and start finding players near you.</p>
  <p style='text-align:center;margin:28px 0'>
    <a href='$verifyLink' style='background:#2342f0;color:#fff;padding:14px 32px;border-radius:999px;text-decoration:none;font-weight:600;display:inline-block'>Verify My Email</a>
  </p>
  <p style='color:#718096;font-size:13px'>Or paste this link in your browser:<br><span style='word-break:break-all'>$verifyLink</span></p>
  <hr style='border:none;border-top:1px solid #e2e8f0;margin:20px 0'>
  <p style='color:#a0aec0;font-size:12px'>If you didn't sign up, you can ignore this email.</p>
</div>
";
$mailSent = send_email($email, $name, $subject, $html);

// DO NOT auto-login — user must verify first
json_out([
    'id' => (int)$id,
    'name' => $name,
    'username' => $username,
    'email' => $email,
    'contact' => $contact,
    'city' => $city,
    'verified' => 0,
    'mail_sent' => $mailSent,
    'needs_verification' => true,
]);