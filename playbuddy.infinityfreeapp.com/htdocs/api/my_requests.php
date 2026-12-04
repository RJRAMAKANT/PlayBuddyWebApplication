<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();

$stmt = db()->prepare('
  SELECT jr.id AS request_id, jr.status, jr.message, jr.contact, jr.created_at,
    m.id AS match_id, m.sport, m.location, m.city, m.match_date, m.match_time, m.end_time,
    m.lat, m.lng, m.team_size, u.name AS creator_name, u.contact AS creator_contact,
    (SELECT COUNT(*) FROM match_players WHERE match_id = m.id) AS player_count
  FROM join_requests jr
  JOIN matches m ON m.id = jr.match_id
  JOIN users u ON u.id = m.created_by
  WHERE jr.user_id = ?
  ORDER BY jr.created_at DESC
');
$stmt->execute([$userId]);
$rows = $stmt->fetchAll();

$stmt = db()->prepare('SELECT last_lat, last_lng FROM users WHERE id = ?');
$stmt->execute([$userId]);
$me = $stmt->fetch();

foreach ($rows as &$r) {
    $r['match_id'] = (int)$r['match_id'];
    $r['request_id'] = (int)$r['request_id'];
    $r['team_size'] = (int)$r['team_size'];
    $r['player_count'] = (int)$r['player_count'];
    $r['startTime'] = substr($r['match_time'], 0, 5);
    $r['endTime'] = substr($r['end_time'], 0, 5);
    $r['lat'] = $r['lat'] !== null ? (float)$r['lat'] : null;
    $r['lng'] = $r['lng'] !== null ? (float)$r['lng'] : null;
    $dist = get_cached_distance($userId, $r['match_id'], $me['last_lat'], $me['last_lng'], $r['lat'], $r['lng'], 'drive');
    $r['distance_km'] = $dist['distance_km'];
    $r['duration_min'] = $dist['duration_min'];
}
json_out($rows);