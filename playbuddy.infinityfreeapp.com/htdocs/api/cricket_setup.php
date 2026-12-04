<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$d = json_input();
$fid = (int)($d['fixtureId'] ?? 0);
$fx = pb_load_fixture($fid);
if (!$fx) json_out(['error' => 'Match not found'], 404);
if (!can_manage_tournament($fx)) json_out(['error' => 'Not authorized'], 403);
if (!$fx['team1_id'] || !$fx['team2_id']) json_out(['error' => 'Both teams must be known first'], 400);
if ($fx['status'] === 'completed') json_out(['error' => 'This match is already completed'], 400);

$txt = function ($k, $max = 80) use ($d) {
    $v = trim((string)($d[$k] ?? ''));
    $v = function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
    return $v !== '' ? $v : null;
};
$u1 = $txt('umpire1'); $u2 = $txt('umpire2'); $u3 = $txt('thirdUmpire'); $sc = $txt('scorer');

$pdo = db();
$s = $pdo->prepare('SELECT * FROM pb_match_setup WHERE fixture_id = ?'); $s->execute([$fid]);
$setup = $s->fetch();
$b = $pdo->prepare('SELECT COUNT(*) FROM pb_balls WHERE fixture_id = ?'); $b->execute([$fid]);
$hasBalls = (int)$b->fetchColumn() > 0;

// Once scoring has begun only officials can change
if ($setup && $hasBalls) {
    $pdo->prepare('UPDATE pb_match_setup SET umpire1=?, umpire2=?, third_umpire=?, scorer=? WHERE fixture_id=?')->execute([$u1, $u2, $u3, $sc, $fid]);
    json_out(['success' => true, 'locked' => true]);
}

$overs = (int)($d['overs'] ?? 0);
if ($overs < 1 || $overs > 90) json_out(['error' => 'Overs must be between 1 and 90'], 400);
$pps = (int)($d['playersPerSide'] ?? 11);
if ($pps < 2 || $pps > 15) json_out(['error' => 'Players per side must be between 2 and 15'], 400);
$toss = (int)($d['tossWinnerTeamId'] ?? 0);
if ($toss !== (int)$fx['team1_id'] && $toss !== (int)$fx['team2_id']) json_out(['error' => 'Select the toss winner'], 400);
$dec = ($d['tossDecision'] ?? '') === 'bowl' ? 'bowl' : (($d['tossDecision'] ?? '') === 'bat' ? 'bat' : '');
if (!$dec) json_out(['error' => 'Select what the toss winner chose'], 400);

foreach ([(int)$fx['team1_id'], (int)$fx['team2_id']] as $tid) {
    $n = count(pb_squad($tid));
    if ($n < $pps) {
        $nm = $pdo->prepare('SELECT team_name FROM pb_teams WHERE id = ?'); $nm->execute([$tid]);
        json_out(['error' => $nm->fetchColumn() . ' has only ' . $n . ' player(s) in its squad but ' . $pps . ' are needed. Ask the captain to add players or lower "players per side".'], 400);
    }
}

$other = $toss === (int)$fx['team1_id'] ? (int)$fx['team2_id'] : (int)$fx['team1_id'];
$batFirst = $dec === 'bat' ? $toss : $other;
$bowlFirst = $batFirst === $toss ? $other : $toss;

$pdo->beginTransaction();
try {
    if ($setup) {
        $pdo->prepare('UPDATE pb_match_setup SET overs_limit=?, players_per_side=?, toss_winner_team_id=?, toss_decision=?, umpire1=?, umpire2=?, third_umpire=?, scorer=?, status="innings1" WHERE fixture_id=?')
            ->execute([$overs, $pps, $toss, $dec, $u1, $u2, $u3, $sc, $fid]);
    } else {
        $pdo->prepare('INSERT INTO pb_match_setup (fixture_id, tournament_id, overs_limit, players_per_side, toss_winner_team_id, toss_decision, umpire1, umpire2, third_umpire, scorer, status) VALUES (?,?,?,?,?,?,?,?,?,?,"innings1")')
            ->execute([$fid, $fx['tournament_id'], $overs, $pps, $toss, $dec, $u1, $u2, $u3, $sc]);
    }
    $pdo->prepare('DELETE FROM pb_innings WHERE fixture_id = ?')->execute([$fid]);
    $pdo->prepare('INSERT INTO pb_innings (fixture_id, innings_no, batting_team_id, bowling_team_id, status) VALUES (?,1,?,?,"live")')->execute([$fid, $batFirst, $bowlFirst]);
    $pdo->prepare('UPDATE pb_fixtures SET status = "live" WHERE id = ? AND status = "scheduled"')->execute([$fid]);
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('[PlayBuddy] cricket setup failed: ' . $e->getMessage());
    json_out(['error' => 'Could not save set-up'], 500);
}
json_out(['success' => true]);
