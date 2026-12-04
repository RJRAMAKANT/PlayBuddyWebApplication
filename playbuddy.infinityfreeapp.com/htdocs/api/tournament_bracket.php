<?php
require_once __DIR__ . '/../helpers.php';
require_login();

$id = (int)($_GET['id'] ?? 0);
if (!$id) json_out(['error' => 'Missing id'], 400);

$stmt = db()->prepare('SELECT t.*, u.name AS host_name FROM pb_tournaments t JOIN users u ON u.id = t.created_by WHERE t.id = ?');
$stmt->execute([$id]);
$t = $stmt->fetch();
if (!$t) json_out(['error' => 'Not found'], 404);

$stmt = db()->prepare('SELECT id, team_name, team_size FROM pb_teams WHERE tournament_id = ? AND status = "accepted" ORDER BY id');
$stmt->execute([$id]);
$teams = $stmt->fetchAll();
$names = [];
foreach ($teams as &$tm) { $tm['id'] = (int)$tm['id']; $tm['team_size'] = (int)$tm['team_size']; $names[$tm['id']] = $tm['team_name']; }
unset($tm);

$stmt = db()->prepare('SELECT * FROM pb_fixtures WHERE tournament_id = ? ORDER BY round_no, match_no');
$stmt->execute([$id]);
$rows = $stmt->fetchAll();

$sc = db()->prepare('SELECT * FROM pb_scorecards WHERE tournament_id = ?');
$sc->execute([$id]);
$cards = [];
foreach ($sc->fetchAll() as $c) $cards[(int)$c['fixture_id']] = $c;

$su = db()->prepare('SELECT * FROM pb_match_setup WHERE tournament_id = ?');
$su->execute([$id]);
$setups = [];
foreach ($su->fetchAll() as $x) $setups[(int)$x['fixture_id']] = $x;

$squads = [];
foreach ($teams as $tm0) $squads[$tm0['id']] = pb_squad($tm0['id']);
$mine = db()->prepare('SELECT id FROM pb_teams WHERE tournament_id = ? AND captain_user_id = ? AND status = "accepted"');
$mine->execute([$id, $_SESSION['user_id']]);
$myTeamIds = array_map('intval', array_column($mine->fetchAll(), 'id'));

$rounds = 0;
foreach ($rows as $r) $rounds = max($rounds, (int)$r['round_no']);

$team = function ($tid) use ($names) {
    if (!$tid) return null;
    return ['id' => (int)$tid, 'name' => $names[(int)$tid] ?? 'Team'];
};

$matches = array_map(function ($r) use ($team, $rounds, $cards, $setups) {
    $c = $cards[(int)$r['id']] ?? null;
    $su = $setups[(int)$r['id']] ?? null;
    return [
        'id'             => (int)$r['id'],
        'round_no'       => (int)$r['round_no'],
        'round_name'     => bracket_round_name((int)$r['round_no'], $rounds),
        'match_no'       => (int)$r['match_no'],
        'team1'          => $team($r['team1_id']),
        'team2'          => $team($r['team2_id']),
        'score1'         => $r['score1'] !== null ? (int)$r['score1'] : null,
        'score2'         => $r['score2'] !== null ? (int)$r['score2'] : null,
        'winner_team_id' => $r['winner_team_id'] ? (int)$r['winner_team_id'] : null,
        'scheduled_date' => $r['scheduled_date'],
        'scheduled_time' => $r['scheduled_time'] ? substr($r['scheduled_time'], 0, 5) : null,
        'venue'          => $r['venue'],
        'status'         => $r['status'],
        'breakdown1'     => $c['breakdown1'] ?? null,
        'breakdown2'     => $c['breakdown2'] ?? null,
        'setup_status'   => $su['status'] ?? null,
        'officials'      => $su ? trim(implode(', ', array_filter([$su['umpire1'] ?? null, $su['umpire2'] ?? null]))) : null,
        'result_text'    => $su['result_text'] ?? null,
        'mom'            => $c['man_of_match'] ?? null,
        'summary'        => $c['summary'] ?? null,
    ];
}, $rows);

$winnerId = !empty($t['winner_team_id']) ? (int)$t['winner_team_id'] : null;
$runnerId = !empty($t['runner_team_id']) ? (int)$t['runner_team_id'] : null;

json_out([
    'tournament' => [
        'id'           => (int)$t['id'],
        'title'        => $t['title'],
        'sport'        => $t['sport'],
        'host_name'    => $t['host_name'],
        'start_date'   => $t['start_date'],
        'end_date'     => $t['end_date'],
        'status'       => $t['status'] ?? 'open',
        'prize_winner' => (float)$t['prize_winner'],
        'prize_runner' => (float)$t['prize_runner'],
        'awards'       => $t['awards'] ?? '',
        'rules'        => $t['rules'],
        'winner'       => $team($winnerId),
        'runner'       => $team($runnerId),
    ],
    'teams'      => $teams,
    'squads'     => (object)$squads,
    'my_team_ids'=> $myTeamIds,
    'matches'    => $matches,
    'rounds'     => $rounds,
    'can_manage' => can_manage_tournament($t),
]);
