<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$requestId = (int)($data['requestId'] ?? 0);

$stmt = db()->prepare('
    SELECT jr.*, m.created_by, m.team_size, m.sport, m.location, m.city, m.match_date, m.match_time, m.end_time,
      (SELECT COUNT(*) FROM match_players WHERE match_id = m.id) AS player_count
    FROM join_requests jr
    JOIN matches m ON m.id = jr.match_id
    WHERE jr.id = ?
');
$stmt->execute([$requestId]);
$row = $stmt->fetch();
if (!$row) json_out(['error' => 'Request not found'], 404);
if ((int)$row['created_by'] !== $userId) json_out(['error' => 'Not authorized'], 403);
if ($row['player_count'] >= $row['team_size']) json_out(['error' => 'Match is full'], 400);

$stmt = db()->prepare('INSERT IGNORE INTO match_players (match_id, user_id) VALUES (?, ?)');
$stmt->execute([$row['match_id'], $row['user_id']]);

$stmt = db()->prepare('UPDATE join_requests SET status = "accepted" WHERE id = ?');
$stmt->execute([$requestId]);

// Get host contact for the requester
$stmt = db()->prepare('SELECT name, contact, email FROM users WHERE id = ?');
$stmt->execute([$userId]);
$host = $stmt->fetch();

$stmt = db()->prepare('SELECT name, email FROM users WHERE id = ?');
$stmt->execute([$row['user_id']]);
$requester = $stmt->fetch();

create_notification(
    (int)$row['user_id'],
    'request_accepted',
    'Your request to join ' . $row['sport'] . ' at ' . $row['location'] . ' was ACCEPTED',
    APP_URL . '/dashboard.php'
);

$subject = 'You\'re in! Your request was accepted';
$contactBlock = $host['contact']
    ? "<div style='background:#ecfdf5;border-radius:10px;padding:14px;margin:16px 0;font-size:14px'>
         <b>📞 Host contact:</b> " . htmlspecialchars($host['contact']) . "
         <div style='font-size:12px;color:#666;margin-top:4px'>Save this number — reach out if you're running late.</div>
       </div>"
    : '';

$body = "
<p style='color:#4a5568;line-height:1.6'>Hi " . htmlspecialchars($requester['name']) . ",</p>
<p style='color:#4a5568;line-height:1.6'>🎉 Great news! Your request to join this match was accepted by <b>" . htmlspecialchars($host['name']) . "</b>:</p>
<div style='background:#ecfdf5;border-radius:10px;padding:16px;margin:16px 0;font-size:14px'>
  <div><b>🏆</b> " . htmlspecialchars($row['sport']) . "</div>
  <div><b>🏟️</b> " . htmlspecialchars($row['location']) . ", " . htmlspecialchars($row['city']) . "</div>
  <div><b>📅</b> " . htmlspecialchars($row['match_date']) . " · " . substr($row['match_time'],0,5) . "–" . substr($row['end_time'],0,5) . "</div>
</div>
$contactBlock
<p style='color:#4a5568;line-height:1.6'>See you on the field!</p>
";
send_email($requester['email'], $requester['name'], $subject, email_wrapper('Request accepted!', $body, 'View match', APP_URL . '/dashboard.php'));

json_out(['success' => true]);