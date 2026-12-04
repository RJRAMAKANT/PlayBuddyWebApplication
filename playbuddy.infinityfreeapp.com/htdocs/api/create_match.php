<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$sport = trim($data['sport'] ?? '');
$city = trim($data['city'] ?? '');
$location = trim($data['location'] ?? '');
$mapLink = trim($data['mapLink'] ?? '');
$date = $data['date'] ?? '';
$startTime = $data['startTime'] ?? '';
$endTime = $data['endTime'] ?? '';
$teamSize = (int)($data['teamSize'] ?? 0);
$notes = trim($data['notes'] ?? '');
$contact = trim($data['creatorContact'] ?? '');

if (!$sport || !$city || !$location || !$date || !$startTime || !$endTime || $teamSize < 2) {
    json_out(['error' => 'Missing required fields'], 400);
}
if ($endTime <= $startTime) {
    json_out(['error' => 'End time must be after start time'], 400);
}

// ===== DATE VALIDATION (fixed) =====
// Use server-local "today" but compare as strings to avoid timezone confusion
$todayStr    = date('Y-m-d');
$tomorrowStr = date('Y-m-d', strtotime('+1 day'));
$yesterdayStr = date('Y-m-d', strtotime('-1 day'));

$validDates = [$todayStr, $tomorrowStr, $yesterdayStr]; // yesterday allowed (IST vs UTC diff)

if (!in_array($date, $validDates, true)) {
    json_out(['error' => "Match date must be today ({$todayStr}) or tomorrow ({$tomorrowStr}). You sent: {$date}"], 400);
}
// ===== END DATE VALIDATION =====

$lat = null; $lng = null;
if ($mapLink) {
    $coords = extract_coords_from_map_link($mapLink);
    if ($coords) { $lat = $coords[0]; $lng = $coords[1]; }
}
if (isset($data['lat']) && isset($data['lng']) && $data['lat'] !== '' && $data['lng'] !== '') {
    $lat = (float)$data['lat'];
    $lng = (float)$data['lng'];
}
// Fallback: geocode "location, city" via Geoapify
if ($lat === null && $lng === null && $location && $city) {
    $geo = geoapify_geocode($location . ', ' . $city);
    if ($geo) { $lat = $geo['lat']; $lng = $geo['lng']; }
}

$stmt = db()->prepare('INSERT INTO matches (sport, city, location, lat, lng, map_link, match_date, match_time, end_time, team_size, notes, created_by, creator_contact) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([$sport, $city, $location, $lat, $lng, $mapLink, $date, $startTime, $endTime, $teamSize, $notes, $userId, $contact]);
$matchId = db()->lastInsertId();

$stmt = db()->prepare('INSERT INTO match_players (match_id, user_id) VALUES (?, ?)');
$stmt->execute([$matchId, $userId]);

json_out(['success' => true, 'id' => (int)$matchId]);