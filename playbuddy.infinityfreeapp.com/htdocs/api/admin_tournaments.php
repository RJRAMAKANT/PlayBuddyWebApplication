<?php
require_once __DIR__ . '/../helpers.php';
require_admin();

$stmt = db()->query('
  SELECT t.*, u.name AS host_name, u.email AS host_email,
    (SELECT COUNT(*) FROM pb_teams WHERE tournament_id = t.id AND status = "accepted") AS teams_joined,
    (SELECT COUNT(*) FROM pb_teams WHERE tournament_id = t.id AND status = "pending") AS pending_count,
    (SELECT team_name FROM pb_teams WHERE id = t.winner_team_id) AS winner_name,
    (SELECT team_name FROM pb_teams WHERE id = t.runner_team_id) AS runner_name
  FROM pb_tournaments t
  JOIN users u ON u.id = t.created_by
  ORDER BY t.created_at DESC
  LIMIT 200
');
$rows = $stmt->fetchAll();
foreach ($rows as &$t) {
    $t['id'] = (int)$t['id'];
    $t['max_teams'] = (int)$t['max_teams'];
    $t['teams_joined'] = (int)$t['teams_joined'];
    $t['pending_count'] = (int)$t['pending_count'];
    $t['created_by'] = (int)$t['created_by'];
    $t['entry_fee'] = (float)$t['entry_fee'];
    $t['prize_winner'] = (float)$t['prize_winner'];
    $t['prize_runner'] = (float)$t['prize_runner'];
}
json_out($rows);