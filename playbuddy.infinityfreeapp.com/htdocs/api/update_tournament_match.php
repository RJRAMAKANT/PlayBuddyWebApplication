<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$mid = (int)($data['matchId'] ?? 0);

$stmt = db()->prepare('SELECT m.*, t.created_by, t.title, t.start_date, t.end_date, t.location AS t_location
                       FROM pb_fixtures m JOIN pb_tournaments t ON t.id = m.tournament_id WHERE m.id = ?');
$stmt->execute([$mid]);
$m = $stmt->fetch();
if (!$m) json_out(['error' => 'Match not found'], 404);
if (!can_manage_tournament($m)) json_out(['error' => 'Not authorized'], 403);
if ($m['status'] === 'bye') json_out(['error' => 'This is a bye — the team advances automatically'], 400);

$tid = (int)$m['tournament_id'];
$sets = []; $vals = [];

/* ---------- schedule ---------- */
if (array_key_exists('date', $data)) {
    $d = trim((string)$data['date']);
    if ($d !== '') {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) json_out(['error' => 'Invalid date'], 400);
        if ($d < $m['start_date']) json_out(['error' => 'Match date cannot be before the tournament start date (' . $m['start_date'] . ')'], 400);
        if ($m['end_date'] && $d > $m['end_date']) json_out(['error' => 'Match date cannot be after the tournament end date (' . $m['end_date'] . ')'], 400);
    }
    $sets[] = 'scheduled_date = ?'; $vals[] = $d !== '' ? $d : null;
}
if (array_key_exists('time', $data)) {
    $tm = trim((string)$data['time']);
    if ($tm !== '' && !preg_match('/^\d{2}:\d{2}$/', $tm)) json_out(['error' => 'Invalid time'], 400);
    $sets[] = 'scheduled_time = ?'; $vals[] = $tm !== '' ? $tm . ':00' : null;
}
if (array_key_exists('venue', $data)) {
    $v = (function_exists('mb_substr') ? mb_substr(trim((string)$data['venue']), 0, 190) : substr(trim((string)$data['venue']), 0, 190));
    $sets[] = 'venue = ?'; $vals[] = $v !== '' ? $v : null;
}
$scheduleChanged = (bool)$sets;

/* ---------- result ---------- */
$resultSaved = false; $winnerId = null; $loserId = null;
if (isset($data['score1']) && $data['score1'] !== '' && isset($data['score2']) && $data['score2'] !== '') {
    $s1 = (int)$data['score1']; $s2 = (int)$data['score2'];
    if ($s1 < 0 || $s2 < 0) json_out(['error' => 'Scores cannot be negative'], 400);
    if (!$m['team1_id'] || !$m['team2_id']) json_out(['error' => 'Both teams must be known before saving a result'], 400);

    $t1 = (int)$m['team1_id']; $t2 = (int)$m['team2_id'];
    $picked = (int)($data['winnerTeamId'] ?? 0);
    if ($picked && $picked !== $t1 && $picked !== $t2) json_out(['error' => 'Winner must be one of the two teams'], 400);

    if ($s1 > $s2)      $winnerId = $t1;
    elseif ($s2 > $s1)  $winnerId = $t2;
    elseif ($picked)    $winnerId = $picked;                  // tie → host picks (penalties / super over / toss)
    else json_out(['error' => 'Scores are level — choose the winner (e.g. penalties / super over)'], 400);

    // If the scores say one team won, a conflicting manual pick is ignored (scores win).
    $loserId = $winnerId === $t1 ? $t2 : $t1;

    // Changing a result is blocked once the next match has been played
    if ($m['next_match_id']) {
        $n = db()->prepare('SELECT status FROM pb_fixtures WHERE id = ?');
        $n->execute([$m['next_match_id']]);
        $next = $n->fetch();
        if ($next && $next['status'] === 'completed' && (int)$m['winner_team_id'] !== $winnerId) {
            json_out(['error' => 'The next round match already has a result. Winner of this match cannot be changed.'], 400);
        }
    }
    $sets[] = 'score1 = ?'; $vals[] = $s1;
    $sets[] = 'score2 = ?'; $vals[] = $s2;
    $sets[] = 'winner_team_id = ?'; $vals[] = $winnerId;
    $sets[] = 'status = ?'; $vals[] = 'completed';
    $resultSaved = true;
} elseif (($data['status'] ?? '') === 'live' && $m['status'] !== 'completed') {
    $sets[] = 'status = ?'; $vals[] = 'live';
}

/* ---------- scorecard details (optional) ---------- */
$card = [];
foreach (['breakdown1' => 255, 'breakdown2' => 255, 'mom' => 120, 'summary' => 500] as $k => $max) {
    if (array_key_exists($k, $data)) {
        $v = trim((string)$data[$k]);
        $card[$k] = function_exists('mb_substr') ? mb_substr($v, 0, $max) : substr($v, 0, $max);
    }
}
if (array_key_exists('officials', $data)) {
    $of = trim((string)$data['officials']);
    $of = function_exists('mb_substr') ? mb_substr($of, 0, 80) : substr($of, 0, 80);
    $q = db()->prepare('INSERT INTO pb_match_setup (fixture_id, tournament_id, umpire1) VALUES (?,?,?) ON DUPLICATE KEY UPDATE umpire1 = VALUES(umpire1)');
    $q->execute([$mid, $tid, $of !== '' ? $of : null]);
}
if ($card && !array_filter($card, function ($v) { return $v !== ''; }) && $m['status'] !== 'completed' && !$resultSaved) $card = [];
if (!$sets && !$card) json_out(['error' => 'Nothing to update'], 400);

$pdo = db();
$pdo->beginTransaction();
try {
    if ($sets) {
        $vals[] = $mid;
        $pdo->prepare('UPDATE pb_fixtures SET ' . implode(', ', $sets) . ' WHERE id = ?')->execute($vals);
    }
    if ($card) {
        $pdo->prepare('INSERT INTO pb_scorecards (fixture_id, tournament_id, breakdown1, breakdown2, man_of_match, summary, updated_by)
                       VALUES (?,?,?,?,?,?,?)
                       ON DUPLICATE KEY UPDATE breakdown1 = VALUES(breakdown1), breakdown2 = VALUES(breakdown2),
                         man_of_match = VALUES(man_of_match), summary = VALUES(summary), updated_by = VALUES(updated_by)')
            ->execute([$mid, $tid, $card['breakdown1'] ?? null, $card['breakdown2'] ?? null, $card['mom'] ?? null, $card['summary'] ?? null, $userId]);
    }

    if ($resultSaved) {
        if ($m['next_match_id']) {
            $col = ((int)$m['next_slot'] === 1) ? 'team1_id' : 'team2_id';
            $pdo->prepare("UPDATE pb_fixtures SET $col = ? WHERE id = ?")->execute([$winnerId, $m['next_match_id']]);
        } else {
            // This is the final
            $pdo->prepare('UPDATE pb_tournaments SET winner_team_id = ?, runner_team_id = ?, status = "completed" WHERE id = ?')
                ->execute([$winnerId, $loserId, $tid]);
        }
    }
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('[PlayBuddy] match update failed: ' . $e->getMessage());
    json_out(['error' => 'Could not save'], 500);
}

/* ---------- notifications to the two captains ---------- */
$caps = team_captain_ids($tid, [$m['team1_id'], $m['team2_id']]);
$msg = null;
if ($resultSaved) {
    $msg = 'Result updated in ' . $m['title'] . ' (' . $s1 . ' – ' . $s2 . ')';
} elseif ($scheduleChanged) {
    $msg = 'Match schedule updated in ' . $m['title'];
}
if ($msg) foreach ($caps as $c) {
    if ($c !== (int)$userId) create_notification($c, 'tournament_match', $msg, APP_URL . '/dashboard.php?tab=tournaments');
}

// Everyone who plays the next round is told too
if ($resultSaved && $m['next_match_id']) {
    $caps2 = team_captain_ids($tid, [$winnerId]);
    foreach ($caps2 as $c) {
        create_notification($c, 'tournament_advance', 'Your team advanced to the next round of ' . $m['title'] . '!', APP_URL . '/dashboard.php?tab=tournaments');
    }
}

json_out(['success' => true, 'winner_team_id' => $winnerId]);
