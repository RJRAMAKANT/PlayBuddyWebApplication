<?php
require_once __DIR__ . '/../helpers.php';
require_admin();

/* ─── Chart 1: Signups over last 14 days ─── */
$rows = db()->query('
  SELECT DATE(created_at) AS d, COUNT(*) AS c
  FROM users
  WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
  GROUP BY DATE(created_at)
  ORDER BY d
')->fetchAll();

$signupsMap = [];
foreach ($rows as $r) $signupsMap[$r['d']] = (int)$r['c'];

$signupDates = [];
$signupCounts = [];
for ($i = 13; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $signupDates[] = date('d M', strtotime($date));
    $signupCounts[] = $signupsMap[$date] ?? 0;
}

/* ─── Chart 2: Verification split ─── */
$verified = (int)db()->query('SELECT COUNT(*) FROM users WHERE verified = 1')->fetchColumn();
$unverified = (int)db()->query('SELECT COUNT(*) FROM users WHERE verified = 0')->fetchColumn();

/* ─── Chart 3: Matches by sport (top 8) ─── */
$rows = db()->query('
  SELECT sport, COUNT(*) AS c
  FROM matches
  GROUP BY sport
  ORDER BY c DESC
  LIMIT 8
')->fetchAll();

$matchSports = [];
foreach ($rows as $r) {
    $sport = preg_replace('/^[\p{Emoji}\s]+/u', '', $r['sport']);
    $matchSports[] = ['sport' => $sport ?: $r['sport'], 'count' => (int)$r['c']];
}

/* ─── Chart 4: Tournaments by sport (top 8) ─── */
$rows = db()->query('
  SELECT sport, COUNT(*) AS c
  FROM pb_tournaments
  GROUP BY sport
  ORDER BY c DESC
  LIMIT 8
')->fetchAll();

$tournSports = [];
foreach ($rows as $r) {
    $sport = preg_replace('/^[\p{Emoji}\s]+/u', '', $r['sport']);
    $tournSports[] = ['sport' => $sport ?: $r['sport'], 'count' => (int)$r['c']];
}

/* ─── Chart 5: Match activity over last 14 days ─── */
$rows = db()->query('
  SELECT DATE(created_at) AS d, COUNT(*) AS c
  FROM matches
  WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY)
  GROUP BY DATE(created_at)
  ORDER BY d
')->fetchAll();

$matchMap = [];
foreach ($rows as $r) $matchMap[$r['d']] = (int)$r['c'];

$matchCounts = [];
for ($i = 13; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $matchCounts[] = $matchMap[$date] ?? 0;
}

/* ─── Chart 6: Top 5 hosts ─── */
$rows = db()->query('
  SELECT u.name, COUNT(m.id) AS c
  FROM users u
  JOIN matches m ON m.created_by = u.id
  GROUP BY u.id
  ORDER BY c DESC
  LIMIT 5
')->fetchAll();

$topHosts = [];
foreach ($rows as $r) {
    $topHosts[] = ['name' => $r['name'], 'count' => (int)$r['c']];
}

json_out([
    'signups' => ['labels' => $signupDates, 'data' => $signupCounts],
    'matchesOverTime' => ['labels' => $signupDates, 'data' => $matchCounts],
    'verification' => ['verified' => $verified, 'unverified' => $unverified],
    'matchSports' => $matchSports,
    'tournSports' => $tournSports,
    'topHosts' => $topHosts,
]);