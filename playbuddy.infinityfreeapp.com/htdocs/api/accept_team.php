<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$teamId = (int)($data['teamId'] ?? 0);

$stmt = db()->prepare('
    SELECT tt.*, t.created_by, t.max_teams, t.title, t.start_date, t.location, t.city, t.entry_fee, t.contact AS host_contact,
    (SELECT COUNT(*) FROM pb_teams WHERE tournament_id = t.id AND status = "accepted") AS accepted_count
    FROM pb_teams tt JOIN pb_tournaments t ON t.id = tt.tournament_id WHERE tt.id = ?
');
$stmt->execute([$teamId]);
$row = $stmt->fetch();
if (!$row) json_out(['error' => 'Team not found'], 404);
if ((int)$row['created_by'] !== $userId) json_out(['error' => 'Not authorized'], 403);
if ($row['accepted_count'] >= $row['max_teams']) json_out(['error' => 'All slots are filled'], 400);
$st = db()->prepare('SELECT status FROM pb_tournaments WHERE id = ?'); $st->execute([$row['tournament_id']]);
if (($st->fetchColumn() ?: 'open') !== 'open') json_out(['error' => 'Fixtures are already drawn — no new teams can be accepted'], 400);

$stmt = db()->prepare('UPDATE pb_teams SET status = "accepted" WHERE id = ?');
$stmt->execute([$teamId]);

$stmt = db()->prepare('SELECT name, email FROM users WHERE id = ?');
$stmt->execute([$row['captain_user_id']]);
$captain = $stmt->fetch();

$stmt = db()->prepare('SELECT name, contact FROM users WHERE id = ?');
$stmt->execute([$userId]);
$host = $stmt->fetch();

create_notification(
    (int)$row['captain_user_id'],
    'team_accepted',
    'Your team "' . $row['team_name'] . '" was accepted for ' . $row['title'] . ' — now add your players (max 15) in My tournaments',
    APP_URL . '/dashboard.php?tab=mytournaments'
);

$contactBlock = $host['contact']
    ? "<div style='background:#ecfdf5;border-radius:10px;padding:14px;margin:16px 0;font-size:14px'><b>📞 Host contact:</b> " . htmlspecialchars($host['contact']) . "</div>"
    : '';

$subject = 'Your team is in! — ' . $row['title'];
$body = "
<p style='color:#4a5568;line-height:1.6'>Hi " . htmlspecialchars($captain['name']) . ",</p>
<p style='color:#4a5568;line-height:1.6'>🎉 Great news! Your team has been <b>accepted</b> for:</p>
<div style='background:#ecfdf5;border-radius:10px;padding:16px;margin:16px 0;font-size:14px'>
  <div><b>🏆</b> " . htmlspecialchars($row['title']) . "</div>
  <div><b>👥</b> Team: <b>" . htmlspecialchars($row['team_name']) . "</b></div>
  <div><b>📅</b> Starts " . htmlspecialchars($row['start_date']) . "</div>
  <div><b>📍</b> " . htmlspecialchars($row['location']) . ", " . htmlspecialchars($row['city']) . "</div>
  " . ($row['entry_fee'] > 0 ? "<div><b>💰</b> Entry fee: ₹" . number_format($row['entry_fee']) . "</div>" : "") . "
</div>
$contactBlock
<p style='color:#4a5568;line-height:1.6'>See you at the tournament!</p>
";
send_email($captain['email'], $captain['name'], $subject, email_wrapper('Team accepted!', $body));

json_out(['success' => true]);