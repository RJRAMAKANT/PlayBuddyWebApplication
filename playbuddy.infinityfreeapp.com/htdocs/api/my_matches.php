<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();

$stmt = db()->prepare('SELECT last_lat, last_lng FROM users WHERE id = ?');
$stmt->execute([$userId]);
$me = $stmt->fetch();
$myLat = $me['last_lat'] ?? null;
$myLng = $me['last_lng'] ?? null;

$sql = 'SELECT DISTINCT m.*, u.name AS creator_name, u.contact AS creator_contact,
          (SELECT COUNT(*) FROM match_players WHERE match_id = m.id) AS player_count
        FROM matches m
        JOIN users u ON u.id = m.created_by
        LEFT JOIN match_players mp ON mp.match_id = m.id
        WHERE m.created_by = ? OR mp.user_id = ?
        ORDER BY m.match_date ASC, m.match_time ASC';
$stmt = db()->prepare($sql);
$stmt->execute([$userId, $userId]);
$matches = $stmt->fetchAll();

foreach ($matches as &$m) {
    $mid = $m['id'];
    $ps = db()->prepare('SELECT u.id, u.name FROM match_players mp JOIN users u ON u.id = mp.user_id WHERE mp.match_id = ?');
    $ps->execute([$mid]);
    $m['players'] = $ps->fetchAll();

    // MY request status
    $rs = db()->prepare('SELECT status FROM join_requests WHERE match_id = ? AND user_id = ?');
    $rs->execute([$mid, $userId]);
    $myReq = $rs->fetch();
    $m['my_request_status'] = $myReq ? $myReq['status'] : null;

    if ((int)$m['created_by'] === $userId) {
        $rs2 = db()->prepare('SELECT jr.id AS request_id, jr.user_id, u.name, jr.message, jr.contact FROM join_requests jr JOIN users u ON u.id = jr.user_id WHERE jr.match_id = ? AND jr.status = "pending"');
        $rs2->execute([$mid]);
        $m['requests'] = array_map(function($r) {
            return ['id' => (int)$r['user_id'], 'requestId' => (int)$r['request_id'], 'name' => $r['name'], 'message' => $r['message'], 'contact' => $r['contact']];
        }, $rs2->fetchAll());
    } else {
        $m['requests'] = [];
    }

    $m['id'] = (int)$m['id'];
    $m['teamSize'] = (int)$m['team_size'];
    $m['createdBy'] = (int)$m['created_by'];
    $m['date'] = $m['match_date'];
    $m['startTime'] = substr($m['match_time'], 0, 5);
    $m['endTime'] = substr($m['end_time'], 0, 5);
    $m['creatorName'] = $m['creator_name'];
    $m['lat'] = $m['lat'] !== null ? (float)$m['lat'] : null;
    $m['lng'] = $m['lng'] !== null ? (float)$m['lng'] : null;
    $dist = get_cached_distance($userId, $mid, $myLat, $myLng, $m['lat'], $m['lng'], 'drive');
    $m['distance_km'] = $dist['distance_km'];
    $m['duration_min'] = $dist['duration_min'];
}
json_out($matches);