<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$tid = (int)($data['tournamentId'] ?? 0);

$stmt = db()->prepare('SELECT * FROM pb_tournaments WHERE id = ?');
$stmt->execute([$tid]);
$t = $stmt->fetch();
if (!$t) json_out(['error' => 'Tournament not found'], 404);
if ((int)$t['created_by'] !== $userId) json_out(['error' => 'Not authorized'], 403);
pb_delete_tournament_image($t['image'] ?? null);
try { db()->prepare('DELETE FROM pb_tournament_images WHERE tournament_id = ?')->execute([$tid]); } catch (Exception $e) {}

// Notify accepted teams
$stmt = db()->prepare('SELECT u.id, u.name, u.email, tt.team_name FROM pb_teams tt JOIN users u ON u.id = tt.captain_user_id WHERE tt.tournament_id = ? AND tt.status = "accepted"');
$stmt->execute([$tid]);
$teams = $stmt->fetchAll();

$stmt = db()->prepare('SELECT name, contact FROM users WHERE id = ?');
$stmt->execute([$userId]);
$host = $stmt->fetch();

db()->prepare('DELETE FROM pb_tournaments WHERE id = ?')->execute([$tid]);

foreach ($teams as $team) {
    create_notification(
        (int)$team['id'],
        'tournament_deleted',
        $t['title'] . ' was deleted by the host',
        APP_URL . '/dashboard.php?tab=tournaments'
    );

    $contactLine = $host['contact']
        ? "<div style='background:#fff7ed;border-left:4px solid #d97706;padding:12px;border-radius:8px;margin:16px 0'><b>📞 Host contact:</b> " . htmlspecialchars($host['contact']) . "</div>"
        : '';

    $body = "
      <p style='color:#4a5568;line-height:1.6'>Hi " . htmlspecialchars($team['name']) . ",</p>
      <p style='color:#4a5568;line-height:1.6'>The following tournament you registered for has been <b>deleted</b> by the host:</p>
      <div style='background:#fef2f2;border-radius:10px;padding:16px;margin:16px 0;font-size:14px'>
        <div><b>🏆</b> " . htmlspecialchars($t['title']) . "</div>
        <div><b>👥</b> Team: " . htmlspecialchars($team['team_name']) . "</div>
      </div>
      $contactLine
      <p style='color:#4a5568;line-height:1.6'>Please reach out to confirm.</p>
    ";
    send_email($team['email'], $team['name'], 'Tournament deleted', email_wrapper('Tournament deleted', $body));
}

json_out(['success' => true, 'notified' => count($teams)]);