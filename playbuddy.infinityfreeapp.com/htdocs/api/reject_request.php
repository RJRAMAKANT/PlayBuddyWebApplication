<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$requestId = (int)($data['requestId'] ?? 0);

$stmt = db()->prepare('
    SELECT jr.*, m.created_by, m.sport, m.location, m.city, m.match_date
    FROM join_requests jr
    JOIN matches m ON m.id = jr.match_id
    WHERE jr.id = ?
');
$stmt->execute([$requestId]);
$row = $stmt->fetch();
if (!$row) json_out(['error' => 'Request not found'], 404);
if ((int)$row['created_by'] !== $userId) json_out(['error' => 'Not authorized'], 403);

$stmt = db()->prepare('DELETE FROM join_requests WHERE id = ?');
$stmt->execute([$requestId]);

$stmt = db()->prepare('SELECT name, email FROM users WHERE id = ?');
$stmt->execute([$row['user_id']]);
$requester = $stmt->fetch();

create_notification(
    (int)$row['user_id'],
    'request_rejected',
    'Your request to join ' . $row['sport'] . ' at ' . $row['location'] . ' was declined',
    APP_URL . '/dashboard.php'
);

$subject = 'Update on your join request';
$body = "
<p style='color:#4a5568;line-height:1.6'>Hi " . htmlspecialchars($requester['name']) . ",</p>
<p style='color:#4a5568;line-height:1.6'>Unfortunately, the host declined your request to join this match:</p>
<div style='background:#fef2f2;border-radius:10px;padding:16px;margin:16px 0;font-size:14px'>
  <div><b>🏆</b> " . htmlspecialchars($row['sport']) . "</div>
  <div><b>🏟️</b> " . htmlspecialchars($row['location']) . ", " . htmlspecialchars($row['city']) . "</div>
  <div><b>📅</b> " . htmlspecialchars($row['match_date']) . "</div>
</div>
<p style='color:#4a5568;line-height:1.6'>Don't worry — there are plenty of other matches. Try another one!</p>
";
send_email($requester['email'], $requester['name'], $subject, email_wrapper('Request declined', $body, 'Browse matches', APP_URL . '/dashboard.php'));

json_out(['success' => true]);