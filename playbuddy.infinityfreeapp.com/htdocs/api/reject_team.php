<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$teamId = (int)($data['teamId'] ?? 0);

$stmt = db()->prepare('SELECT tt.*, t.created_by, t.title FROM pb_teams tt JOIN pb_tournaments t ON t.id = tt.tournament_id WHERE tt.id = ?');
$stmt->execute([$teamId]);
$row = $stmt->fetch();
if (!$row) json_out(['error' => 'Team not found'], 404);
if ((int)$row['created_by'] !== $userId) json_out(['error' => 'Not authorized'], 403);

$stmt = db()->prepare('DELETE FROM pb_teams WHERE id = ?');
$stmt->execute([$teamId]);

$stmt = db()->prepare('SELECT name, email FROM users WHERE id = ?');
$stmt->execute([$row['captain_user_id']]);
$captain = $stmt->fetch();

create_notification(
    (int)$row['captain_user_id'],
    'team_rejected',
    'Your team "' . $row['team_name'] . '" was not accepted for ' . $row['title'],
    APP_URL . '/dashboard.php?tab=tournaments'
);

$subject = 'Tournament registration update';
$body = "
<p style='color:#4a5568;line-height:1.6'>Hi " . htmlspecialchars($captain['name']) . ",</p>
<p style='color:#4a5568;line-height:1.6'>Unfortunately, your team was not accepted for this tournament:</p>
<div style='background:#fef2f2;border-radius:10px;padding:16px;margin:16px 0;font-size:14px'>
  <div><b>🏆</b> " . htmlspecialchars($row['title']) . "</div>
  <div><b>👥</b> Team: <b>" . htmlspecialchars($row['team_name']) . "</b></div>
</div>
<p style='color:#4a5568;line-height:1.6'>Maybe next time!</p>
";
send_email($captain['email'], $captain['name'], $subject, email_wrapper('Registration update', $body));

json_out(['success' => true]);