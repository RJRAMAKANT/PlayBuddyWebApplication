<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$matchId = (int)($data['matchId'] ?? 0);
$message = trim($data['message'] ?? '');
$contact = trim($data['contact'] ?? '');

if (!$matchId) json_out(['error' => 'Missing match id'], 400);

$stmt = db()->prepare('SELECT * FROM matches WHERE id = ?');
$stmt->execute([$matchId]);
$match = $stmt->fetch();
if (!$match) json_out(['error' => 'Match not found'], 404);
if ((int)$match['created_by'] === $userId) json_out(['error' => 'You created this match'], 400);

$stmt = db()->prepare('SELECT 1 FROM match_players WHERE match_id = ? AND user_id = ?');
$stmt->execute([$matchId, $userId]);
if ($stmt->fetch()) json_out(['error' => 'You are already in this match'], 400);

// Check if match is full
$stmt = db()->prepare('SELECT COUNT(*) FROM match_players WHERE match_id = ?');
$stmt->execute([$matchId]);
$playerCount = (int)$stmt->fetchColumn();
if ($playerCount >= (int)$match['team_size']) json_out(['error' => 'Match is already full'], 400);

$stmt = db()->prepare('SELECT 1 FROM join_requests WHERE match_id = ? AND user_id = ?');
$stmt->execute([$matchId, $userId]);
if ($stmt->fetch()) json_out(['error' => 'Request already sent'], 400);

$stmt = db()->prepare('INSERT INTO join_requests (match_id, user_id, message, contact) VALUES (?, ?, ?, ?)');
$stmt->execute([$matchId, $userId, $message, $contact]);

$stmt = db()->prepare('SELECT name, email FROM users WHERE id = ?');
$stmt->execute([$userId]);
$requester = $stmt->fetch();

$stmt = db()->prepare('SELECT name, email FROM users WHERE id = ?');
$stmt->execute([$match['created_by']]);
$creator = $stmt->fetch();

create_notification(
    (int)$match['created_by'],
    'join_request',
    $requester['name'] . ' wants to join your ' . $match['sport'] . ' match at ' . $match['location'],
    APP_URL . '/dashboard.php'
);

$subject = 'New join request for your ' . $match['sport'] . ' match';
$body = "
<p style='color:#4a5568;line-height:1.6'>Hi " . htmlspecialchars($creator['name']) . ",</p>
<p style='color:#4a5568;line-height:1.6'><b>" . htmlspecialchars($requester['name']) . "</b> has requested to join your <b>" . htmlspecialchars($match['sport']) . "</b> match:</p>
<div style='background:#f5f7f1;border-radius:10px;padding:16px;margin:16px 0;font-size:14px'>
  <div><b>🏟️</b> " . htmlspecialchars($match['location']) . ", " . htmlspecialchars($match['city']) . "</div>
  <div><b>📅</b> " . htmlspecialchars($match['match_date']) . " · " . substr($match['match_time'],0,5) . "–" . substr($match['end_time'],0,5) . "</div>
  " . ($contact ? "<div><b>📞</b> Contact: " . htmlspecialchars($contact) . "</div>" : "") . "
  " . ($message ? "<div style='margin-top:8px;font-style:italic'>\"" . htmlspecialchars($message) . "\"</div>" : "") . "
</div>
<p style='color:#4a5568;line-height:1.6'>Log in to accept or reject the request.</p>
";
send_email($creator['email'], $creator['name'], $subject, email_wrapper('New join request', $body, 'View match', APP_URL . '/dashboard.php'));

json_out(['success' => true]);