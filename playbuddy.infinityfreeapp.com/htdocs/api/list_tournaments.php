<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
pb_ensure_image_col();

$sport = $_GET['sport'] ?? '';
$city = $_GET['city'] ?? '';

$stmt = db()->prepare('SELECT last_lat, last_lng FROM users WHERE id = ?');
$stmt->execute([$userId]);
$me = $stmt->fetch();
$myLat = $me['last_lat'] ?? null;
$myLng = $me['last_lng'] ?? null;

$sql = 'SELECT t.*, u.name AS host_name,
    (SELECT COUNT(*) FROM pb_teams WHERE tournament_id = t.id AND status = "accepted") AS teams_joined,
    (SELECT team_name FROM pb_teams WHERE id = t.winner_team_id) AS winner_name,
    (SELECT team_name FROM pb_teams WHERE id = t.runner_team_id) AS runner_name
    FROM pb_tournaments t JOIN users u ON u.id = t.created_by WHERE 1=1';
$params = [];
if ($sport) { $sql .= ' AND t.sport LIKE ?'; $params[] = '%' . $sport . '%'; }
if ($city)  { $sql .= ' AND t.city LIKE ?'; $params[] = '%' . $city . '%'; }
$sql .= ' ORDER BY t.start_date ASC';
$stmt = db()->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

foreach ($rows as &$t) {
    $tid = $t['id'];

    // MY team status
    $rs = db()->prepare('SELECT status, team_name FROM pb_teams WHERE tournament_id = ? AND captain_user_id = ?');
    $rs->execute([$tid, $userId]);
    $myTeam = $rs->fetch();
    $t['my_team_status'] = $myTeam ? $myTeam['status'] : null;
    $t['my_team_name'] = $myTeam ? $myTeam['team_name'] : null;

    // All accepted teams
    $ts = db()->prepare('SELECT tt.id, tt.team_name, tt.team_size, u.name AS captain_name FROM pb_teams tt JOIN users u ON u.id = tt.captain_user_id WHERE tt.tournament_id = ? AND tt.status = "accepted"');
    $ts->execute([$tid]);
    $t['accepted_teams'] = $ts->fetchAll();

    // Pending requests (for host only)
    if ((int)$t['created_by'] === $userId) {
        $ps = db()->prepare('SELECT tt.*, u.name AS captain_name, u.email AS captain_email FROM pb_teams tt JOIN users u ON u.id = tt.captain_user_id WHERE tt.tournament_id = ? AND tt.status = "pending"');
        $ps->execute([$tid]);
        $t['pending_teams'] = $ps->fetchAll();
    } else {
        $t['pending_teams'] = [];
    }

    $t['id'] = (int)$t['id'];
    $t['max_teams'] = (int)$t['max_teams'];
    $t['teams_joined'] = (int)$t['teams_joined'];
    $t['created_by'] = (int)$t['created_by'];
    $t['entry_fee'] = (float)$t['entry_fee'];
    $t['prize_winner'] = (float)$t['prize_winner'];
    $t['prize_runner'] = (float)$t['prize_runner'];
    $t['lat'] = $t['lat'] !== null ? (float)$t['lat'] : null;
    $t['lng'] = $t['lng'] !== null ? (float)$t['lng'] : null;
    $t['distance_km'] = distance_km($myLat, $myLng, $t['lat'], $t['lng']);
}
json_out($rows);