<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$d = json_input();
$fid = (int)($d['fixtureId'] ?? 0);
$action = $d['action'] ?? 'ball';
$fx = pb_load_fixture($fid);
if (!$fx) json_out(['error' => 'Match not found'], 404);
if (!can_manage_tournament($fx)) json_out(['error' => 'Not authorized'], 403);
$pdo = db();

$s = $pdo->prepare('SELECT * FROM pb_match_setup WHERE fixture_id = ?'); $s->execute([$fid]);
$setup = $s->fetch();
if (!$setup) json_out(['error' => 'Complete the match set-up first'], 400);
$pps = (int)$setup['players_per_side']; $overs = (int)$setup['overs_limit'];

/* ---------------- UNDO ---------------- */
if ($action === 'undo') {
    if ($fx['status'] === 'completed') json_out(['error' => 'The result is already saved to the bracket'], 400);
    $s = $pdo->prepare('SELECT b.id, b.innings_id, i.innings_no FROM pb_balls b JOIN pb_innings i ON i.id = b.innings_id WHERE b.fixture_id = ? ORDER BY i.innings_no DESC, b.seq DESC LIMIT 1');
    $s->execute([$fid]);
    $last = $s->fetch();
    if (!$last) json_out(['error' => 'Nothing to undo'], 400);
    $pdo->beginTransaction();
    try {
        $pdo->prepare('DELETE FROM pb_balls WHERE id = ?')->execute([$last['id']]);
        $pdo->prepare('UPDATE pb_innings SET status = "live" WHERE id = ?')->execute([$last['innings_id']]);
        if ((int)$last['innings_no'] === 1) {
            $pdo->prepare('DELETE FROM pb_innings WHERE fixture_id = ? AND innings_no = 2')->execute([$fid]);
            $st = 'innings1';
        } else {
            $st = 'innings2';
        }
        $pdo->prepare('UPDATE pb_match_setup SET status = ?, winner_team_id = NULL, result_text = NULL WHERE fixture_id = ?')->execute([$st, $fid]);
        $pdo->commit();
    } catch (Exception $e) { $pdo->rollBack(); json_out(['error' => 'Could not undo'], 500); }
    json_out(['success' => true]);
}

if ($action !== 'ball') json_out(['error' => 'Unknown action'], 400);
if (!in_array($setup['status'], ['innings1', 'innings2'], true)) json_out(['error' => 'Complete the match set-up first (overs and toss)'], 400);
if ($fx['status'] === 'completed') json_out(['error' => 'This match is completed'], 400);

/* ---------------- ADD BALL ---------------- */
$s = $pdo->prepare('SELECT * FROM pb_innings WHERE fixture_id = ? AND status = "live" ORDER BY innings_no DESC LIMIT 1');
$s->execute([$fid]);
$inn = $s->fetch();
if (!$inn) json_out(['error' => 'No innings is in progress'], 400);
$innId = (int)$inn['id']; $innNo = (int)$inn['innings_no'];

$batId = (int)($d['batterId'] ?? 0); $nsId = (int)($d['nonStrikerId'] ?? 0); $bowlId = (int)($d['bowlerId'] ?? 0);
if (!$batId || !$nsId || !$bowlId) json_out(['error' => 'Select striker, non-striker and bowler'], 400);
if ($batId === $nsId) json_out(['error' => 'Striker and non-striker must be different players'], 400);

$batSquad = array_column(pb_squad((int)$inn['batting_team_id']), null, 'id');
$bowlSquad = array_column(pb_squad((int)$inn['bowling_team_id']), null, 'id');
if (!isset($batSquad[$batId]) || !isset($batSquad[$nsId])) json_out(['error' => 'Batters must belong to the batting team'], 400);
if (!isset($bowlSquad[$bowlId])) json_out(['error' => 'Bowler must belong to the bowling team'], 400);

$runsBat = (int)($d['runsBat'] ?? 0);
if ($runsBat < 0 || $runsBat > 7) json_out(['error' => 'Invalid runs'], 400);
$xt = $d['extraType'] ?? '';
if (!in_array($xt, ['', 'wide', 'noball', 'bye', 'legbye'], true)) json_out(['error' => 'Invalid extra'], 400);
$xr = (int)($d['extraRuns'] ?? 0);
if ($xt === '') { $xr = 0; }
elseif ($xt === 'wide') { if ($xr < 1 || $xr > 5) json_out(['error' => 'Wide must carry 1–5 runs'], 400); $runsBat = 0; }
elseif ($xt === 'noball') { if ($xr < 1 || $xr > 2) json_out(['error' => 'No-ball must carry 1–2 runs'], 400); }
else { if ($xr < 1 || $xr > 4) json_out(['error' => 'Byes/leg-byes must be 1–4'], 400); $runsBat = 0; }

$isW = !empty($d['isWicket']) ? 1 : 0;
$wt = null; $outId = null; $newBat = null; $fielder = null;
if ($isW) {
    $wt = $d['wicketType'] ?? '';
    if (!in_array($wt, ['bowled', 'caught', 'lbw', 'runout', 'stumped', 'hitwicket'], true)) json_out(['error' => 'Select how the batter got out'], 400);
    if ($xt === 'noball' && $wt !== 'runout') json_out(['error' => 'Only a run-out is possible on a no-ball'], 400);
    if ($xt === 'wide' && !in_array($wt, ['runout', 'stumped', 'hitwicket'], true)) json_out(['error' => 'Only run-out, stumped or hit-wicket on a wide'], 400);
    if (in_array($xt, ['bye', 'legbye'], true) && $wt !== 'runout') json_out(['error' => 'Only a run-out is possible on byes/leg-byes'], 400);
    $outId = (int)($d['outPlayerId'] ?? $batId);
    if ($wt !== 'runout') $outId = $batId;
    if ($outId !== $batId && $outId !== $nsId) json_out(['error' => 'Out player must be at the crease'], 400);
    $fielder = trim((string)($d['fielder'] ?? '')) ?: null;
    if ($fielder) $fielder = function_exists('mb_substr') ? mb_substr($fielder, 0, 80) : substr($fielder, 0, 80);
    $newBat = (int)($d['newBatterId'] ?? 0) ?: null;
}

// Replay existing balls to know legal count, outs, last bowler
$s = $pdo->prepare('SELECT * FROM pb_balls WHERE innings_id = ? ORDER BY seq'); $s->execute([$innId]);
$prev = $s->fetchAll();
$legal = 0; $outs = []; $lastBowler = null; $prevOverBowler = null; $seq = 0; $wk = 0; $runs = 0;
foreach ($prev as $b) {
    $isLegal = !in_array($b['extra_type'], ['wide', 'noball'], true);
    if ($isLegal) $legal++;
    $runs += (int)$b['runs_bat'] + (int)$b['extra_runs'];
    if ((int)$b['is_wicket'] === 1) { $wk++; $outs[(int)$b['out_player_id']] = true; }
    $lastBowler = (int)$b['bowler_id']; $seq = (int)$b['seq'];
}
if ($legal >= $overs * 6) json_out(['error' => 'This innings is already complete'], 400);
if (isset($outs[$batId]) || isset($outs[$nsId])) json_out(['error' => 'A dismissed batter cannot bat again'], 400);

$isLegalNow = !in_array($xt, ['wide', 'noball'], true);
$overNo = intdiv($legal, 6); $ballIn = ($legal % 6) + 1;

// bowler rules: one bowler per over; the next over cannot be bowled by the same bowler
$thisOver = array_values(array_filter($prev, function ($b) use ($overNo) { return (int)$b['over_no'] === $overNo; }));
if ($thisOver) {
    if ((int)$thisOver[0]['bowler_id'] !== $bowlId) json_out(['error' => 'The bowler cannot change in the middle of an over'], 400);
} elseif ($prev) {
    $last = end($prev);
    if ((int)$last['bowler_id'] === $bowlId) json_out(['error' => 'The same bowler cannot bowl two overs in a row'], 400);
}

// new batter validation
$wkAfter = $wk + $isW;
$legalAfter = $legal + ($isLegalNow ? 1 : 0);
$runsAfter = $runs + $runsBat + $xr;
$target = null;
if ($innNo === 2) {
    $t1 = $pdo->prepare('SELECT id FROM pb_innings WHERE fixture_id = ? AND innings_no = 1'); $t1->execute([$fid]);
    $i1 = (int)$t1->fetchColumn();
    $target = cricket_innings_totals($i1)['runs'];
}
$allOut = $wkAfter >= $pps - 1;
$oversDone = $legalAfter >= $overs * 6;
$chased = ($target !== null && $runsAfter > $target);
$inningsDone = $allOut || $oversDone || $chased;
if ($isW && !$inningsDone) {
    if (!$newBat) json_out(['error' => 'Select the incoming batter'], 400);
    if (!isset($batSquad[$newBat])) json_out(['error' => 'Incoming batter must belong to the batting team'], 400);
    $outs2 = $outs + [$outId => true];
    if (isset($outs2[$newBat]) || $newBat === $batId || $newBat === $nsId) json_out(['error' => 'Choose a batter who has not batted yet'], 400);
}
if ($isW && $inningsDone) $newBat = null;

$pdo->beginTransaction();
try {
    $pdo->prepare('INSERT INTO pb_balls (innings_id, fixture_id, seq, over_no, ball_in_over, batter_id, non_striker_id, bowler_id, runs_bat, extra_type, extra_runs, is_wicket, wicket_type, out_player_id, fielder, new_batter_id)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')
        ->execute([$innId, $fid, $seq + 1, $overNo, $ballIn, $batId, $nsId, $bowlId, $runsBat, $xt ?: null, $xr, $isW, $wt, $outId, $fielder, $newBat]);

    $matchDone = false; $result = null;
    if ($inningsDone) {
        $pdo->prepare('UPDATE pb_innings SET status = "done" WHERE id = ?')->execute([$innId]);
        if ($innNo === 1) {
            $pdo->prepare('INSERT INTO pb_innings (fixture_id, innings_no, batting_team_id, bowling_team_id, status) VALUES (?,2,?,?,"live")')
                ->execute([$fid, $inn['bowling_team_id'], $inn['batting_team_id']]);
            $pdo->prepare('UPDATE pb_match_setup SET status = "innings2" WHERE fixture_id = ?')->execute([$fid]);
        } else {
            $matchDone = true;
            $nm = function ($tid) use ($pdo) { $q = $pdo->prepare('SELECT team_name FROM pb_teams WHERE id = ?'); $q->execute([$tid]); return $q->fetchColumn(); };
            $first = ['id' => (int)$inn['bowling_team_id'], 'name' => $nm($inn['bowling_team_id'])];
            $chase = ['id' => (int)$inn['batting_team_id'], 'name' => $nm($inn['batting_team_id'])];
            $result = cricket_result($first, $target, $chase, $runsAfter, $wkAfter, $pps);
            $pdo->prepare('UPDATE pb_match_setup SET status = "done", winner_team_id = ?, result_text = ? WHERE fixture_id = ?')
                ->execute([$result['winner'], $result['text'], $fid]);
        }
    }
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('[PlayBuddy] ball failed: ' . $e->getMessage());
    json_out(['error' => 'Could not save the ball'], 500);
}

json_out(['success' => true, 'inningsDone' => $inningsDone, 'matchDone' => $matchDone, 'result' => $result]);
