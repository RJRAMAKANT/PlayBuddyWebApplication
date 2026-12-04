<?php
require_once __DIR__ . '/../helpers.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') json_out(['error' => 'Method not allowed'], 405);

$data = json_input();
$type = $data['type'] ?? '';
$id = (int)($data['id'] ?? 0);
if (!$type || !$id) json_out(['error' => 'Missing type/id'], 400);

switch ($type) {
    case 'user':
        // Prevent deleting yourself
        if ($id === (int)$_SESSION['user_id']) json_out(['error' => 'Cannot delete your own account'], 400);
        db()->prepare('DELETE FROM pb_teams WHERE captain_user_id = ?')->execute([$id]);
        db()->prepare('DELETE FROM pb_tournaments WHERE created_by = ?')->execute([$id]);
        db()->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
        break;
    case 'match':
        db()->prepare('DELETE FROM matches WHERE id = ?')->execute([$id]);
        break;
    case 'tournament':
        db()->prepare('DELETE FROM pb_tournaments WHERE id = ?')->execute([$id]);
        break;
    default:
        json_out(['error' => 'Invalid type'], 400);
}
json_out(['success' => true]);