<?php
require_once __DIR__ . '/../helpers.php';

$stmt = db()->query('SELECT COUNT(*) FROM users WHERE verified = 1');
$users = (int)$stmt->fetchColumn();

$stmt = db()->query('SELECT COUNT(*) FROM matches');
$matches = (int)$stmt->fetchColumn();

$stmt = db()->query('SELECT COUNT(*) FROM match_players');
$players = (int)$stmt->fetchColumn();

json_out([
    'users' => $users,
    'matches' => $matches,
    'players' => $players,
]);