<?php
require_once __DIR__ . '/../helpers.php';
require_login();

$fid = (int)($_GET['fixtureId'] ?? 0);
$fx = pb_load_fixture($fid);
if (!$fx) json_out(['error' => 'Match not found'], 404);

$names = [];
$ids = array_values(array_filter([(int)$fx['team1_id'], (int)$fx['team2_id']]));
foreach ($ids as $tid) {
    $s = db()->prepare('SELECT team_name FROM pb_teams WHERE id = ?'); $s->execute([$tid]);
    $names[$tid] = $s->fetchColumn();
}
$team = function ($tid) use ($names) { return $tid ? ['id' => (int)$tid, 'name' => $names[(int)$tid] ?? 'Team'] : null; };

$s = db()->prepare('SELECT * FROM pb_match_setup WHERE fixture_id = ?'); $s->execute([$fid]);
$setup = $s->fetch() ?: null;
if ($setup) {
    foreach (['id','fixture_id','tournament_id','overs_limit','players_per_side','toss_winner_team_id','winner_team_id'] as $k) if ($setup[$k] !== null) $setup[$k] = (int)$setup[$k];
}

$s = db()->prepare('SELECT * FROM pb_innings WHERE fixture_id = ? ORDER BY innings_no'); $s->execute([$fid]);
$innings = array_map(function ($i) {
    return ['id' => (int)$i['id'], 'innings_no' => (int)$i['innings_no'], 'batting_team_id' => (int)$i['batting_team_id'], 'bowling_team_id' => (int)$i['bowling_team_id'], 'status' => $i['status']];
}, $s->fetchAll());

$s = db()->prepare('SELECT * FROM pb_balls WHERE fixture_id = ? ORDER BY innings_id, seq'); $s->execute([$fid]);
$balls = array_map(function ($b) {
    foreach (['id','innings_id','seq','over_no','ball_in_over','batter_id','non_striker_id','bowler_id','runs_bat','extra_runs','is_wicket'] as $k) $b[$k] = (int)$b[$k];
    foreach (['out_player_id','new_batter_id'] as $k) if ($b[$k] !== null) $b[$k] = (int)$b[$k];
    unset($b['fixture_id'], $b['created_at']);
    return $b;
}, $s->fetchAll());

$players = [];
foreach ($ids as $tid) $players[$tid] = pb_squad($tid);

json_out([
    'fixture' => [
        'id' => (int)$fx['id'], 'tournament_id' => (int)$fx['tournament_id'], 'title' => $fx['title'], 'sport' => $fx['sport'],
        'status' => $fx['status'], 'round_no' => (int)$fx['round_no'], 'match_no' => (int)$fx['match_no'],
        'team1' => $team($fx['team1_id']), 'team2' => $team($fx['team2_id']),
        'scheduled_date' => $fx['scheduled_date'], 'scheduled_time' => $fx['scheduled_time'] ? substr($fx['scheduled_time'], 0, 5) : null,
        'venue' => $fx['venue'] ?: $fx['t_location'],
    ],
    'setup' => $setup, 'innings' => $innings, 'balls' => $balls, 'players' => $players,
    'can_manage' => can_manage_tournament($fx),
]);
