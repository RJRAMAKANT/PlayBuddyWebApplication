<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$matchId = (int)($data['matchId'] ?? 0);

$stmt = db()->prepare('SELECT * FROM matches WHERE id = ?');
$stmt->execute([$matchId]);
$match = $stmt->fetch();
if (!$match) json_out(['error' => 'Match not found'], 404);
if ((int)$match['created_by'] !== $userId) json_out(['error' => 'Not authorized'], 403);

// Get approved players (excluding creator)
$stmt = db()->prepare('
  SELECT u.id, u.name, u.email
  FROM match_players mp
  JOIN users u ON u.id = mp.user_id
  WHERE mp.match_id = ? AND mp.user_id != ?
');
$stmt->execute([$matchId, $userId]);
$approvedPlayers = $stmt->fetchAll();

// Get creator contact
$stmt = db()->prepare('SELECT name, contact FROM users WHERE id = ?');
$stmt->execute([$userId]);
$creator = $stmt->fetch();

// Delete (CASCADE cleans players + requests)
$stmt = db()->prepare('DELETE FROM matches WHERE id = ?');
$stmt->execute([$matchId]);

foreach ($approvedPlayers as $player) {
    create_notification(
        (int)$player['id'],
        'match_deleted',
        'Match deleted: ' . $match['sport'] . ' at ' . $match['location'] . ' by ' . $creator['name'],
        APP_URL . '/dashboard.php'
    );

    $subject = 'Your match was deleted — contact host to confirm';
    $contactLine = $creator['contact']
        ? "<div style='background:#fff7ed;border-left:4px solid #d97706;padding:12px;border-radius:8px;margin:16px 0'>
             <b>📞 Host contact:</b> " . htmlspecialchars($creator['contact']) . "
             <div style='font-size:13px;color:#666;margin-top:4px'>Reach out to confirm whether the game is still on.</div>
           </div>"
        : "<p style='color:#666;font-size:14px'>(Host did not share a contact.)</p>";

    $body = "
      <p style='color:#4a5568;line-height:1.6'>Hi " . htmlspecialchars($player['name']) . ",</p>
      <p style='color:#4a5568;line-height:1.6'>The following match you were approved for has been <b>deleted</b> by the host:</p>
      <div style='background:#fef2f2;border-radius:10px;padding:16px;margin:16px 0;font-size:14px'>
        <div><b>🏆</b> " . htmlspecialchars($match['sport']) . "</div>
        <div><b>🏟️</b> " . htmlspecialchars($match['location']) . ", " . htmlspecialchars($match['city']) . "</div>
        <div><b>📅</b> " . htmlspecialchars($match['match_date']) . " · " . substr($match['match_time'],0,5) . "–" . substr($match['end_time'],0,5) . "</div>
      </div>
      <p style='color:#4a5568;line-height:1.6'>Please contact <b>" . htmlspecialchars($creator['name']) . "</b> to confirm whether the game is still on:</p>
      $contactLine
    ";

    send_email($player['email'], $player['name'], $subject, email_wrapper('Match deleted', $body, 'Browse matches', APP_URL . '/dashboard.php'));
}

json_out(['success' => true, 'notified' => count($approvedPlayers)]);