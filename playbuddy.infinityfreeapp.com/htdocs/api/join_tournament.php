<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$tid = (int)($data['tournamentId'] ?? 0);
$teamName = trim($data['teamName'] ?? '');
$teamSize = (int)($data['teamSize'] ?? 0);
$players = trim($data['players'] ?? '');
$contact = trim($data['contact'] ?? '');
$message = trim($data['message'] ?? '');

if (!$tid || !$teamName || $teamSize < 2) json_out(['error' => 'Team name and size (≥2) required'], 400);

$stmt = db()->prepare('SELECT * FROM pb_tournaments WHERE id = ?');
$stmt->execute([$tid]);
$t = $stmt->fetch();
if (!$t) json_out(['error' => 'Tournament not found'], 404);
if ((int)$t['created_by'] === $userId) json_out(['error' => 'You are the host'], 400);
if (($t['status'] ?? 'open') !== 'open') json_out(['error' => 'Registrations are closed — fixtures are already drawn'], 400);

// Check if already a team
$stmt = db()->prepare('SELECT 1 FROM pb_teams WHERE tournament_id = ? AND captain_user_id = ?');
$stmt->execute([$tid, $userId]);
if ($stmt->fetch()) json_out(['error' => 'You already registered a team'], 400);

// Check slots
$stmt = db()->prepare('SELECT COUNT(*) FROM pb_teams WHERE tournament_id = ? AND status = "accepted"');
$stmt->execute([$tid]);
$accepted = (int)$stmt->fetchColumn();
if ($accepted >= (int)$t['max_teams']) json_out(['error' => 'All slots are filled'], 400);

$stmt = db()->prepare('INSERT INTO pb_teams (tournament_id, captain_user_id, team_name, team_size, players, contact, message) VALUES (?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([$tid, $userId, $teamName, $teamSize, $players, $contact, $message]);

// Notify host
$stmt = db()->prepare('SELECT name, email FROM users WHERE id = ?');
$stmt->execute([$userId]);
$captain = $stmt->fetch();

$stmt = db()->prepare('SELECT name, email FROM users WHERE id = ?');
$stmt->execute([$t['created_by']]);
$host = $stmt->fetch();

create_notification(
    (int)$t['created_by'],
    'team_request',
    $captain['name'] . ' registered team "' . $teamName . '" for ' . $t['title'],
    APP_URL . '/dashboard.php?tab=tournaments'
);

$subject = 'New team request for ' . $t['title'];
$body = "
<p style='color:#4a5568;line-height:1.6'>Hi " . htmlspecialchars($host['name']) . ",</p>
<p style='color:#4a5568;line-height:1.6'><b>" . htmlspecialchars($captain['name']) . "</b> has registered a team for your tournament:</p>
<div style='background:#f5f7f1;border-radius:10px;padding:16px;margin:16px 0;font-size:14px'>
  <div><b>🏆</b> " . htmlspecialchars($t['title']) . "</div>
  <div><b>👥</b> Team: <b>" . htmlspecialchars($teamName) . "</b> (" . $teamSize . " players)</div>
  " . ($players ? "<div><b>🎽</b> " . htmlspecialchars($players) . "</div>" : "") . "
  " . ($contact ? "<div><b>📞</b> " . htmlspecialchars($contact) . "</div>" : "") . "
  " . ($message ? "<div style='font-style:italic;margin-top:6px'>\"" . htmlspecialchars($message) . "\"</div>" : "") . "
</div>
<p style='color:#4a5568;line-height:1.6'>Log in to accept or reject this team.</p>
";
send_email($host['email'], $host['name'], $subject, email_wrapper('New team request', $body, 'Review request', APP_URL . '/dashboard.php?tab=tournaments'));

json_out(['success' => true]);