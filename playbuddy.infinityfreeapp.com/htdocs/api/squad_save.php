<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$teamId = (int)($data['teamId'] ?? 0);
$list = $data['players'] ?? [];
if (!is_array($list)) json_out(['error' => 'Invalid players'], 400);

$s = db()->prepare('SELECT tt.*, t.created_by, t.title FROM pb_teams tt JOIN pb_tournaments t ON t.id = tt.tournament_id WHERE tt.id = ?');
$s->execute([$teamId]);
$team = $s->fetch();
if (!$team) json_out(['error' => 'Team not found'], 404);
if ((int)$team['captain_user_id'] !== (int)$userId && (int)$team['created_by'] !== (int)$userId && !is_admin()) json_out(['error' => 'Only the team captain can edit this squad'], 403);
if ($team['status'] !== 'accepted') json_out(['error' => 'The host has not accepted this team yet'], 400);
if (count($list) > 15) json_out(['error' => 'A squad can have at most 15 players'], 400);
if (count($list) < 1) json_out(['error' => 'Add at least one player'], 400);

$roles = ['Player','Batter','Bowler','All-rounder','Wicket-keeper','Goalkeeper','Defender','Midfielder','Forward'];
$clean = []; $seenNames = []; $seenJersey = [];
foreach ($list as $p) {
    $name = trim((string)($p['name'] ?? ''));
    if ($name === '') continue;
    $name = function_exists('mb_substr') ? mb_substr($name, 0, 60) : substr($name, 0, 60);
    $key = strtolower($name);
    if (isset($seenNames[$key])) json_out(['error' => 'Duplicate player name: ' . $name], 400);
    $seenNames[$key] = true;
    $role = in_array($p['role'] ?? '', $roles, true) ? $p['role'] : 'Player';
    $j = (isset($p['jersey']) && $p['jersey'] !== '' && $p['jersey'] !== null) ? (int)$p['jersey'] : null;
    if ($j !== null) {
        if ($j < 0 || $j > 999) json_out(['error' => 'Jersey number must be 0–999'], 400);
        if (isset($seenJersey[$j])) json_out(['error' => 'Jersey number ' . $j . ' is used twice'], 400);
        $seenJersey[$j] = true;
    }
    $clean[] = ['id' => (int)($p['id'] ?? 0), 'name' => $name, 'role' => $role, 'jersey' => $j, 'captain' => !empty($p['captain']) ? 1 : 0];
}
if (!$clean) json_out(['error' => 'Add at least one player'], 400);
$caps = array_sum(array_column($clean, 'captain'));
if ($caps > 1) json_out(['error' => 'Only one captain can be selected'], 400);

$pdo = db();
$old = $pdo->prepare('SELECT id, name FROM pb_players WHERE team_id = ?');
$old->execute([$teamId]);
$oldRows = $old->fetchAll();
$oldIds = array_map('intval', array_column($oldRows, 'id'));
$keepIds = array_filter(array_column($clean, 'id'));

// players removed from the list: block if they already appear in a scorecard
$removed = array_diff($oldIds, $keepIds);
foreach ($removed as $rid) {
    $c = $pdo->prepare('SELECT COUNT(*) FROM pb_balls WHERE ? IN (batter_id, non_striker_id, bowler_id, out_player_id, new_batter_id)');
    $c->execute([$rid]);
    if ((int)$c->fetchColumn() > 0) {
        $nm = ''; foreach ($oldRows as $r) if ((int)$r['id'] === $rid) $nm = $r['name'];
        json_out(['error' => $nm . ' has already played a scored match and cannot be removed'], 400);
    }
}

$pdo->beginTransaction();
try {
    foreach ($removed as $rid) $pdo->prepare('DELETE FROM pb_players WHERE id = ? AND team_id = ?')->execute([$rid, $teamId]);
    foreach ($clean as $p) {
        if ($p['id'] && in_array($p['id'], $oldIds, true)) {
            $pdo->prepare('UPDATE pb_players SET name = ?, role = ?, jersey_no = ?, is_captain = ? WHERE id = ? AND team_id = ?')
                ->execute([$p['name'], $p['role'], $p['jersey'], $p['captain'], $p['id'], $teamId]);
        } else {
            $pdo->prepare('INSERT INTO pb_players (tournament_id, team_id, name, role, jersey_no, is_captain) VALUES (?,?,?,?,?,?)')
                ->execute([$team['tournament_id'], $teamId, $p['name'], $p['role'], $p['jersey'], $p['captain']]);
        }
    }
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('[PlayBuddy] squad save failed: ' . $e->getMessage());
    json_out(['error' => 'Could not save squad'], 500);
}

if (!$oldIds) {
    create_notification((int)$team['created_by'], 'squad_ready', 'Team "' . $team['team_name'] . '" submitted its squad (' . count($clean) . ' players) for ' . $team['title'], APP_URL . '/dashboard.php?tab=mytournaments');
}
json_out(['success' => true, 'players' => pb_squad($teamId)]);
