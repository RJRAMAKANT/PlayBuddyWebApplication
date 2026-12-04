<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
pb_ensure_image_col();

$id = (int)($_GET['id'] ?? 0);
if (!$id) json_out(['error' => 'Missing id'], 400);

$stmt = db()->prepare('SELECT t.*, u.name AS host_name FROM pb_tournaments t JOIN users u ON u.id = t.created_by WHERE t.id = ?');
$stmt->execute([$id]);
$t = $stmt->fetch();
if (!$t) json_out(['error' => 'Not found'], 404);

$stmt = db()->prepare('SELECT tt.id, tt.team_name, tt.team_size, tt.captain_user_id, u.name AS captain_name FROM pb_teams tt JOIN users u ON u.id = tt.captain_user_id WHERE tt.tournament_id = ? AND tt.status = "accepted"');
$stmt->execute([$id]);
$t['accepted_teams'] = array_map(function ($x) use ($userId) {
    $x['id'] = (int)$x['id'];
    $x['players'] = pb_squad($x['id']);
    $x['is_mine'] = (int)$x['captain_user_id'] === (int)$userId;
    unset($x['captain_user_id']);
    return $x;
}, $stmt->fetchAll());

$stmt = db()->prepare('SELECT COUNT(*) FROM pb_teams WHERE tournament_id = ? AND status = "accepted"');
$stmt->execute([$id]);
$t['teams_joined'] = (int)$stmt->fetchColumn();

$t['id'] = (int)$t['id'];
$t['status'] = $t['status'] ?? 'open';
$wn = db()->prepare('SELECT team_name FROM pb_teams WHERE id = ?');
$t['winner_name'] = null; $t['runner_name'] = null;
if (!empty($t['winner_team_id'])) { $wn->execute([$t['winner_team_id']]); $t['winner_name'] = $wn->fetchColumn() ?: null; }
if (!empty($t['runner_team_id'])) { $wn->execute([$t['runner_team_id']]); $t['runner_name'] = $wn->fetchColumn() ?: null; }
$t['max_teams'] = (int)$t['max_teams'];
$t['created_by'] = (int)$t['created_by'];
$t['entry_fee'] = (float)$t['entry_fee'];
$t['prize_winner'] = (float)$t['prize_winner'];
$t['prize_runner'] = (float)$t['prize_runner'];

json_out($t);