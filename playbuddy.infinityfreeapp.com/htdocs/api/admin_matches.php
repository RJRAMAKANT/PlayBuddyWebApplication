<?php
require_once __DIR__ . '/../helpers.php';
require_admin();

$stmt = db()->query('
  SELECT m.*, u.name AS creator_name, u.email AS creator_email,
    (SELECT COUNT(*) FROM match_players WHERE match_id = m.id) AS player_count
  FROM matches m
  JOIN users u ON u.id = m.created_by
  ORDER BY m.created_at DESC
  LIMIT 200
');
$rows = $stmt->fetchAll();
foreach ($rows as &$m) {
    $m['id'] = (int)$m['id'];
    $m['team_size'] = (int)$m['team_size'];
    $m['player_count'] = (int)$m['player_count'];
    $m['created_by'] = (int)$m['created_by'];
    $m['lat'] = $m['lat'] !== null ? (float)$m['lat'] : null;
    $m['lng'] = $m['lng'] !== null ? (float)$m['lng'] : null;
}
json_out($rows);