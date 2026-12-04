<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$tid = (int)($data['tournamentId'] ?? 0);

$stmt = db()->prepare('SELECT * FROM pb_tournaments WHERE id = ?');
$stmt->execute([$tid]);
$t = $stmt->fetch();
if (!$t) json_out(['error' => 'Tournament not found'], 404);
if (!can_manage_tournament($t)) json_out(['error' => 'Not authorized'], 403);

// Cannot regenerate once any real result is saved
$stmt = db()->prepare('SELECT COUNT(*) FROM pb_fixtures WHERE tournament_id = ? AND status = "completed"');
$stmt->execute([$tid]);
if ((int)$stmt->fetchColumn() > 0) json_out(['error' => 'Results are already saved, so the bracket cannot be regenerated'], 400);

$stmt = db()->prepare('SELECT id FROM pb_teams WHERE tournament_id = ? AND status = "accepted"');
$stmt->execute([$tid]);
$teamIds = array_map('intval', array_column($stmt->fetchAll(), 'id'));
if (count($teamIds) < 2) json_out(['error' => 'At least 2 accepted teams are needed to create the bracket'], 400);

$pdo = db();
$pdo->beginTransaction();
try {
    $rounds = build_bracket($tid, $teamIds);
    $pdo->prepare('UPDATE pb_tournaments SET status = "ongoing", winner_team_id = NULL, runner_team_id = NULL WHERE id = ?')->execute([$tid]);
    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log('[PlayBuddy] bracket failed: ' . $e->getMessage());
    json_out(['error' => 'Could not create bracket'], 500);
}

// Notify every captain
$stmt = $pdo->prepare('SELECT captain_user_id FROM pb_teams WHERE tournament_id = ? AND status = "accepted"');
$stmt->execute([$tid]);
foreach ($stmt->fetchAll() as $c) {
    create_notification((int)$c['captain_user_id'], 'bracket_ready',
        'Fixtures are out for ' . $t['title'] . ' — check your first match!',
        APP_URL . '/dashboard.php?tab=tournaments');
}

json_out(['success' => true, 'rounds' => $rounds, 'teams' => count($teamIds)]);
