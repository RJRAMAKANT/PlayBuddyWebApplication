<?php
require_once __DIR__ . '/../helpers.php';
require_admin();

$stats = [];
$stats['total_users'] = (int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$stats['verified_users'] = (int)db()->query('SELECT COUNT(*) FROM users WHERE verified = 1')->fetchColumn();
$stats['total_matches'] = (int)db()->query('SELECT COUNT(*) FROM matches')->fetchColumn();
$stats['total_tournaments'] = (int)db()->query('SELECT COUNT(*) FROM pb_tournaments')->fetchColumn();
$stats['total_teams'] = (int)db()->query('SELECT COUNT(*) FROM pb_teams WHERE status = "accepted"')->fetchColumn();
$stats['pending_requests'] = (int)db()->query('SELECT COUNT(*) FROM join_requests WHERE status = "pending"')->fetchColumn();
$stats['pending_teams'] = (int)db()->query('SELECT COUNT(*) FROM pb_teams WHERE status = "pending"')->fetchColumn();

// Recent signups (last 7 days)
$stats['new_users_week'] = (int)db()->query('SELECT COUNT(*) FROM users WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)')->fetchColumn();

json_out($stats);