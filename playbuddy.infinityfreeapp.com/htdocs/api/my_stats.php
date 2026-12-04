<?php
// Numbers for the user's own dashboard: tournaments / matches hosted, joined and played.
ini_set('display_errors', '0');
require_once __DIR__ . '/../helpers.php';
$uid = require_login();
$one = function ($sql, $args = []) { try { $s = db()->prepare($sql); $s->execute($args); return (int)$s->fetchColumn(); } catch (Exception $e) { return 0; } };
$all = function ($sql, $args = []) { try { $s = db()->prepare($sql); $s->execute($args); return $s->fetchAll(); } catch (Exception $e) { return []; } };

$out = [];
// ----- matches -----
$out['matches_hosted'] = $one('SELECT COUNT(*) FROM matches WHERE created_by = ?', [$uid]);
$joinedSql = 'FROM matches m WHERE (m.created_by = ? OR EXISTS (SELECT 1 FROM match_players mp WHERE mp.match_id = m.id AND mp.user_id = ?))';
$out['matches_played'] = $one('SELECT COUNT(*) ' . $joinedSql . ' AND m.match_date < CURDATE()', [$uid, $uid]);
$out['matches_upcoming'] = $one('SELECT COUNT(*) ' . $joinedSql . ' AND m.match_date >= CURDATE()', [$uid, $uid]);
$out['matches_joined'] = $one('SELECT COUNT(DISTINCT mp.match_id) FROM match_players mp JOIN matches m ON m.id = mp.match_id WHERE mp.user_id = ? AND m.created_by <> ?', [$uid, $uid]);
$out['requests_sent'] = $one('SELECT COUNT(*) FROM join_requests WHERE user_id = ?', [$uid]);
$out['requests_accepted'] = $one("SELECT COUNT(*) FROM join_requests WHERE user_id = ? AND status = 'accepted'", [$uid]);
// ----- tournaments -----
$out['tournaments_hosted'] = $one('SELECT COUNT(*) FROM pb_tournaments WHERE created_by = ?', [$uid]);
$out['tournaments_live'] = $one("SELECT COUNT(*) FROM pb_tournaments WHERE created_by = ? AND status = 'ongoing'", [$uid]);
$out['tournaments_done'] = $one("SELECT COUNT(*) FROM pb_tournaments WHERE created_by = ? AND status = 'completed'", [$uid]);
$out['tournaments_joined'] = $one("SELECT COUNT(*) FROM pb_teams WHERE captain_user_id = ? AND status = 'accepted'", [$uid]);
$out['tournaments_pending'] = $one("SELECT COUNT(*) FROM pb_teams WHERE captain_user_id = ? AND status = 'pending'", [$uid]);
$out['teams_in_my_tournaments'] = $one("SELECT COUNT(*) FROM pb_teams t JOIN pb_tournaments x ON x.id = t.tournament_id WHERE x.created_by = ? AND t.status = 'accepted'", [$uid]);
// ----- favourite sports (hosted + played + tournaments) -----
$out['sports'] = $all('SELECT sport, COUNT(*) c FROM (
        SELECT m.sport FROM matches m WHERE m.created_by = ? OR EXISTS (SELECT 1 FROM match_players mp WHERE mp.match_id = m.id AND mp.user_id = ?)
        UNION ALL SELECT sport FROM pb_tournaments WHERE created_by = ?
    ) z GROUP BY sport ORDER BY c DESC LIMIT 5', [$uid, $uid, $uid]);
// ----- recent hosted -----
$out['recent_matches'] = $all('SELECT id, sport, location, city, match_date FROM matches WHERE created_by = ? ORDER BY match_date DESC, id DESC LIMIT 5', [$uid]);
$out['recent_tournaments'] = $all('SELECT id, title, sport, city, start_date, status FROM pb_tournaments WHERE created_by = ? ORDER BY id DESC LIMIT 5', [$uid]);
$out['member_since'] = (function () use ($uid) { try { $s = db()->prepare('SELECT created_at FROM users WHERE id = ?'); $s->execute([$uid]); $v = $s->fetchColumn(); return $v ? substr($v, 0, 10) : null; } catch (Exception $e) { return null; } })();
json_out($out);
