<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();

$sport = $_GET['sport'] ?? '';
$city = $_GET['city'] ?? '';
$date = $_GET['date'] ?? '';

$stmt = db()->prepare('SELECT last_lat, last_lng FROM users WHERE id = ?');
$stmt->execute([$userId]);
$me = $stmt->fetch();
$myLat = $me['last_lat'] ?? null;
$myLng = $me['last_lng'] ?? null;

$sql = 'SELECT m.*, u.name AS creator_name, u.contact AS creator_contact,
          (SELECT COUNT(*) FROM match_players WHERE match_id = m.id) AS player_count
        FROM matches m
        JOIN users u ON u.id = m.created_by
        WHERE 1=1';
$params = [];
if ($sport) { $sql .= ' AND m.sport LIKE ?'; $params[] = '%' . $sport . '%'; }
if ($city)  { $sql .= ' AND m.city LIKE ?'; $params[] = '%' . $city . '%'; }
if ($date)  { $sql .= ' AND m.match_date = ?'; $params[] = $date; }
$sql .= ' ORDER BY m.match_date ASC, m.match_time ASC';

$stmt = db()->prepare($sql);
$stmt->execute($params);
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
        $rs2 = db()->prepare('SELECT jr.id, jr.user_id AS id_user, u.name, jr.message, jr.contact FROM join_requests jr JOIN users u ON u.id = jr.user_id WHERE jr.match_id = ? AND jr.status = "pending"');
        $rs2->execute([$mid]);
        $reqs = $rs2->fetchAll();
        $m['requests'] = array_map(function($r) {
            return ['id' => (int)$r['id_user'], 'requestId' => (int)$r['id'], 'name' => $r['name'], 'message' => $r['message'], 'contact' => $r['contact']];
        }, $reqs);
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

usort($matches, function($a, $b) {
    $da = $a['distance_km'] ?? 99999;
    $db = $b['distance_km'] ?? 99999;
    if (abs($da - $db) > 0.01) return $da <=> $db;
    return strcmp($a['date'] . $a['startTime'], $b['date'] . $b['startTime']);
});

json_out($matches);