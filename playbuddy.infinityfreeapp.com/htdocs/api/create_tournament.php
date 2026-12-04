<?php
require_once __DIR__ . '/../helpers.php';
$userId = require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$title = trim($data['title'] ?? '');
$sport = trim($data['sport'] ?? '');
$city = trim($data['city'] ?? '');
$location = trim($data['location'] ?? '');
$mapLink = trim($data['mapLink'] ?? '');
$startDate = $data['startDate'] ?? '';
$endDate = $data['endDate'] ?? '';
$maxTeams = (int)($data['maxTeams'] ?? 0);
$entryFee = (float)($data['entryFee'] ?? 0);
$prizeWinner = (float)($data['prizeWinner'] ?? 0);
$prizeRunner = (float)($data['prizeRunner'] ?? 0);
$rules = trim($data['rules'] ?? '');
$awards = trim($data['awards'] ?? '');
$contact = trim($data['contact'] ?? '');

if (!$title || !$sport || !$city || !$location || !$startDate || $maxTeams < 2) {
    json_out(['error' => 'Missing required fields'], 400);
}

// Date: start_date must be today or in future
if ($startDate < date('Y-m-d')) json_out(['error' => 'Start date must be today or later'], 400);
if ($endDate && $endDate < $startDate) json_out(['error' => 'End date must be on/after start date'], 400);

// Extract coords
$lat = null; $lng = null;
if ($mapLink) {
    $coords = extract_coords_from_map_link($mapLink);
    if ($coords) { $lat = $coords[0]; $lng = $coords[1]; }
}
if ($lat === null && $location && $city) {
    $geo = geoapify_geocode($location . ', ' . $city);
    if ($geo) { $lat = $geo['lat']; $lng = $geo['lng']; }
}

$stmt = db()->prepare('INSERT INTO pb_tournaments (title, sport, city, location, lat, lng, map_link, start_date, end_date, max_teams, entry_fee, prize_winner, prize_runner, rules, awards, contact, created_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
$stmt->execute([$title, $sport, $city, $location, $lat, $lng, $mapLink, $startDate, $endDate ?: null, $maxTeams, $entryFee, $prizeWinner, $prizeRunner, $rules, $awards ?: null, $contact, $userId]);
$id = db()->lastInsertId();

json_out(['success' => true, 'id' => (int)$id]);