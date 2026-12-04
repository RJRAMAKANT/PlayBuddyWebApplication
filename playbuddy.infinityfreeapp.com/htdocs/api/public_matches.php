<?php
require_once __DIR__ . '/../helpers.php';

$stmt = db()->query('
  SELECT m.id, m.sport, m.city, m.location, m.match_date, m.match_time, m.end_time,
         m.team_size, u.name AS creator_name,
         (SELECT COUNT(*) FROM match_players WHERE match_id = m.id) AS player_count
  FROM matches m
  JOIN users u ON u.id = m.created_by
  ORDER BY m.created_at DESC
  LIMIT 12
');
$rows = $stmt->fetchAll();

foreach ($rows as &$r) {
    $r['team_size'] = (int)$r['team_size'];
    $r['player_count'] = (int)$r['player_count'];
    $r['startTime'] = substr($r['match_time'], 0, 5);
    $r['endTime'] = substr($r['end_time'], 0, 5);
}
json_out($rows);