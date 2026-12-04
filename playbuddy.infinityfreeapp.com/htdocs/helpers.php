<?php
// PHP warnings printed into a page break every JSON reply, so log them instead of showing them
@ini_set('display_errors', '0');
require_once __DIR__ . '/config.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name(SESSION_NAME);
    // keep users logged in for 30 days (mobile apps restart often; a session-only cookie would log them out)
    @ini_set('session.gc_maxlifetime', '2592000');
    session_set_cookie_params([
        'lifetime' => 2592000,
        'path' => '/',
        'secure' => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function json_out($data, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function json_input() {
    $raw = file_get_contents('php://input');
    $data = json_decode($raw, true);
    return is_array($data) ? $data : [];
}

function require_login() {
    if (empty($_SESSION['user_id'])) json_out(['error' => 'Not authenticated'], 401);
    return $_SESSION['user_id'];
}

function current_user() {
    if (empty($_SESSION['user_id'])) return null;
    $stmt = db()->prepare('SELECT id, name, username, email, contact, city, verified FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function cleanup_old_matches() {
    $tz = new DateTimeZone('Asia/Kolkata');
    $today = (new DateTime('now', $tz))->format('Y-m-d');

    try {
        // Delete matches whose match_date is BEFORE today (i.e. yesterday and older)
        $stmt = db()->prepare('DELETE FROM matches WHERE match_date < ?');
        $stmt->execute([$today]);
        $m = $stmt->rowCount();

        // Also clean tournaments whose end/start date is before today
        $keepUntil = (new DateTime('now', $tz))->modify('-30 days')->format('Y-m-d');
        $stmt = db()->prepare('DELETE FROM pb_tournaments WHERE COALESCE(end_date, start_date) < ?');
        $stmt->execute([$keepUntil]);
        $t = $stmt->rowCount();

        if ($m > 0 || $t > 0) {
            error_log("[PlayBuddy] Cleanup: $m matches, $t tournaments deleted (today=$today)");
        }
        return $m;
    } catch (Exception $e) {
        error_log('[PlayBuddy] Cleanup failed: ' . $e->getMessage());
        return 0;
    }
}

// Runs automatically on every page load (helpers.php is required everywhere)
cleanup_old_matches();

/* =========================================================
   DISTANCE (Haversine — straight-line fallback)
   ========================================================= */
function distance_km($lat1, $lng1, $lat2, $lng2) {
    if ($lat1 === null || $lng1 === null || $lat2 === null || $lng2 === null) return null;
    $R = 6371;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat/2)**2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng/2)**2;
    return round(2 * $R * asin(sqrt($a)), 2);
}

/* =========================================================
   GEOAPIFY — Geocoding + Routing
   ========================================================= */

/* Forward geocode: place name → lat/lng */
function geoapify_geocode($query) {
    if (!$query || !defined('GEOAPIFY_KEY') || GEOAPIFY_KEY === '') return null;

    $url = 'https://api.geoapify.com/v1/geocode/search?text='
         . urlencode($query)
         . '&limit=1&apiKey=' . GEOAPIFY_KEY;

    $ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]);
    $resp = @file_get_contents($url, false, $ctx);
    if (!$resp) { error_log("Geoapify geocode failed for: $query"); return null; }

    $json = json_decode($resp, true);
    if (empty($json['features'][0]['geometry']['coordinates'])) return null;
    $coords = $json['features'][0]['geometry']['coordinates'];

    return [
        'lng' => (float)$coords[0],
        'lat' => (float)$coords[1],
        'formatted' => $json['features'][0]['properties']['formatted'] ?? $query,
    ];
}

/* Reverse geocode: lat/lng → place name (city) */
function geoapify_reverse($lat, $lng) {
    if ($lat === null || $lng === null) return null;
    if (!defined('GEOAPIFY_KEY') || GEOAPIFY_KEY === '') return null;

    $url = 'https://api.geoapify.com/v1/geocode/reverse?lat=' . $lat . '&lon=' . $lng
         . '&apiKey=' . GEOAPIFY_KEY;

    $ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]);
    $resp = @file_get_contents($url, false, $ctx);
    if (!$resp) return null;

    $json = json_decode($resp, true);
    if (empty($json['features'][0]['properties'])) return null;
    $p = $json['features'][0]['properties'];

    return $p['city'] ?? $p['town'] ?? $p['village'] ?? $p['county'] ?? $p['state'] ?? $p['formatted'] ?? null;
}

/* Routing: driving distance + duration between two points */
function geoapify_route($fromLat, $fromLng, $toLat, $toLng, $mode = 'drive') {
    if ($fromLat === null || $fromLng === null || $toLat === null || $toLng === null) return null;
    if (!defined('GEOAPIFY_KEY') || GEOAPIFY_KEY === '') return null;

    $url = "https://api.geoapify.com/v1/routing?waypoints={$fromLat},{$fromLng}|{$toLat},{$toLng}"
         . "&mode={$mode}&apiKey=" . GEOAPIFY_KEY;

    $ctx = stream_context_create(['http' => ['timeout' => 8, 'ignore_errors' => true]]);
    $resp = @file_get_contents($url, false, $ctx);
    if (!$resp) { error_log("Geoapify route failed: $fromLat,$fromLng → $toLat,$toLng"); return null; }

    $json = json_decode($resp, true);
    if (empty($json['features'][0]['properties'])) return null;
    $p = $json['features'][0]['properties'];

    return [
        'distance_km' => round(($p['distance'] ?? 0) / 1000, 2),
        'duration_min' => round(($p['time'] ?? 0) / 60, 1),
        'mode' => $mode,
    ];
}

/* Cached driving distance — 12h cache in DB, falls back to Haversine */
function get_cached_distance($userId, $matchId, $fromLat, $fromLng, $toLat, $toLng, $mode = 'drive') {
    // No coords → return null
    if ($fromLat === null || $fromLng === null || $toLat === null || $toLng === null) {
        return ['distance_km' => null, 'duration_min' => null, 'source' => 'none'];
    }

    // 1. Cache lookup
    $stmt = db()->prepare('SELECT distance_km, duration_min, cached_at FROM distance_cache WHERE user_id = ? AND match_id = ?');
    $stmt->execute([$userId, $matchId]);
    $row = $stmt->fetch();

    if ($row) {
        $age = time() - strtotime($row['cached_at'] . ' UTC');
        if ($age < 43200) { // 12 hours
            return [
                'distance_km' => (float)$row['distance_km'],
                'duration_min' => $row['duration_min'] !== null ? (float)$row['duration_min'] : null,
                'source' => 'cache',
            ];
        }
    }

    // 2. Call Geoapify
    $route = geoapify_route($fromLat, $fromLng, $toLat, $toLng, $mode);

    if (!$route) {
        // Fallback to straight-line, don't cache (retry next time)
        return [
            'distance_km' => distance_km($fromLat, $fromLng, $toLat, $toLng),
            'duration_min' => null,
            'source' => 'haversine',
        ];
    }

    // 3. Store in cache
    $stmt = db()->prepare('
        INSERT INTO distance_cache (user_id, match_id, distance_km, duration_min)
        VALUES (?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
          distance_km = VALUES(distance_km),
          duration_min = VALUES(duration_min),
          cached_at = NOW()
    ');
    $stmt->execute([$userId, $matchId, $route['distance_km'], $route['duration_min']]);

    return [
        'distance_km' => $route['distance_km'],
        'duration_min' => $route['duration_min'],
        'source' => 'geoapify',
    ];
}

/* =========================================================
   PARSE COORDS FROM GOOGLE MAPS LINK
   ========================================================= */
function extract_coords_from_map_link($url) {
    if (!$url) return null;

    // 1. Direct coord patterns
    if (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $url, $m)) return [(float)$m[1], (float)$m[2]];
    if (preg_match('/[?&](?:q|ll|query)=(-?\d+\.\d+),(-?\d+\.\d+)/', $url, $m)) return [(float)$m[1], (float)$m[2]];
    if (preg_match('/[?&]destination=(-?\d+\.\d+),(-?\d+\.\d+)/', $url, $m)) return [(float)$m[1], (float)$m[2]];

    // 2. Try extracting place name from URL and geocoding via Geoapify
    $candidates = [];

    if (preg_match('#/maps/place/([^/@?]+)#', $url, $m)) {
        $candidates[] = urldecode(str_replace('+', ' ', $m[1]));
    }
    if (preg_match('/[?&](?:q|query)=([^&]+)/', $url, $m)) {
        $candidates[] = urldecode(str_replace('+', ' ', $m[1]));
    }
    if (preg_match('#/maps/search/([^/@?]+)#', $url, $m)) {
        $candidates[] = urldecode(str_replace('+', ' ', $m[1]));
    }

    foreach ($candidates as $q) {
        $q = trim($q);
        if (!$q) continue;
        $geo = geoapify_geocode($q);
        if ($geo) return [$geo['lat'], $geo['lng']];
    }

    return null;
}

/* =========================================================
   EMAIL VIA GMAIL SMTP OVER SSL (port 465)
   ========================================================= */
function send_email($to, $toName, $subject, $htmlBody) {
    $host = SMTP_HOST;
    $port = 465;
    $user = SMTP_USER;
    $pass = SMTP_PASS;
    $from = SMTP_FROM;
    $fromName = SMTP_FROM_NAME;

    $ctx = stream_context_create([
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false, 'allow_self_signed' => true]
    ]);

    $socket = @stream_socket_client('ssl://' . $host . ':' . $port, $errno, $errstr, 20, STREAM_CLIENT_CONNECT, $ctx);
    if (!$socket) { error_log("SMTP connect failed: $errstr ($errno)"); return false; }
    stream_set_timeout($socket, 20);

    $read = function() use ($socket) {
        $data = '';
        while (($line = fgets($socket, 515)) !== false) {
            $data .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $data;
    };
    $write = function($cmd) use ($socket) { fwrite($socket, $cmd . "\r\n"); };

    $greeting = $read();
    if (strpos($greeting, '220') === false) { error_log("SMTP greeting failed: $greeting"); fclose($socket); return false; }

    $hostname = $_SERVER['SERVER_NAME'] ?? 'localhost';
    $write("EHLO $hostname"); $read();
    $write("AUTH LOGIN"); $read();
    $write(base64_encode($user)); $read();
    $write(base64_encode($pass));
    $authResp = $read();
    if (strpos($authResp, '235') === false) { error_log("SMTP auth failed: $authResp"); fclose($socket); return false; }

    $write("MAIL FROM:<$from>"); $read();
    $write("RCPT TO:<$to>"); $read();
    $write("DATA"); $read();

    $headers = "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$from>\r\n";
    $headers .= "To: =?UTF-8?B?" . base64_encode($toName) . "?= <$to>\r\n";
    $headers .= "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= "Content-Type: text/html; charset=UTF-8\r\n";
    $headers .= "Content-Transfer-Encoding: base64\r\n";
    $headers .= "Date: " . date('r') . "\r\n";
    $headers .= "Message-ID: <" . bin2hex(random_bytes(8)) . "@$hostname>\r\n";

    $body = chunk_split(base64_encode($htmlBody));
    $write($headers . "\r\n" . $body . ".");
    $sendResp = $read();
    $write("QUIT");
    fclose($socket);
    $ok = strpos($sendResp, '250') !== false;
    if (!$ok) error_log("SMTP send failed: $sendResp");
    return $ok;
}

/* =========================================================
   NOTIFICATIONS
   ========================================================= */
function create_notification($userId, $type, $message, $link = null) {
    $stmt = db()->prepare('INSERT INTO notifications (user_id, type, message, link) VALUES (?, ?, ?, ?)');
    $stmt->execute([$userId, $type, $message, $link]);
}

/* =========================================================
   EMAIL WRAPPER
   ========================================================= */
function email_wrapper($title, $bodyHtml, $ctaText = null, $ctaLink = null) {
    $cta = '';
    if ($ctaText && $ctaLink) {
        $cta = "<p style='text-align:center;margin:28px 0'><a href='$ctaLink' style='background:#2342f0;color:#fff;padding:14px 32px;border-radius:999px;text-decoration:none;font-weight:600;display:inline-block'>$ctaText</a></p>";
    }
    return "
<div style='font-family:Arial,sans-serif;max-width:520px;margin:auto;background:#fff;border-radius:12px;padding:32px;border:1px solid #e2e8f0'>
  <div style='text-align:center;font-size:48px'>⚽</div>
  <h2 style='color:#2342f0;margin:15px 0;text-align:center'>$title</h2>
  $bodyHtml
  $cta
  <hr style='border:none;border-top:1px solid #e2e8f0;margin:20px 0'>
  <p style='color:#a0aec0;font-size:12px;text-align:center'>PlayBuddy — Find sports opponents near you</p>
</div>";
}


/* ===== Tournament cleanup ===== */
// (Tournament cleanup is handled in cleanup_old_matches(): finished tournaments are kept 30 days so winners stay visible.)



/* ===== Admin guard ===== */
function require_admin() {
    if (empty($_SESSION['user_id'])) json_out(['error' => 'Not authenticated'], 401);
    $stmt = db()->prepare('SELECT is_admin FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $u = $stmt->fetch();
    if (!$u || (int)$u['is_admin'] !== 1) json_out(['error' => 'Admin access required'], 403);
    return $_SESSION['user_id'];
}

function is_admin() {
    if (empty($_SESSION['user_id'])) return false;
    $stmt = db()->prepare('SELECT is_admin FROM users WHERE id = ?');
    $stmt->execute([$_SESSION['user_id']]);
    $u = $stmt->fetch();
    return $u && (int)$u['is_admin'] === 1;
}

/* =========================================================
   TOURNAMENT BRACKET (single-elimination, byes supported)
   ========================================================= */
function can_manage_tournament($t) {
    if (empty($_SESSION['user_id'])) return false;
    return (int)$t['created_by'] === (int)$_SESSION['user_id'] || is_admin();
}

function bracket_round_name($round, $totalRounds) {
    $left = $totalRounds - $round;
    if ($left === 0) return 'Final';
    if ($left === 1) return 'Semi-final';
    if ($left === 2) return 'Quarter-final';
    return 'Round of ' . (int)pow(2, $left + 1);
}

/* Standard seeding order for a bracket of $size slots (size = power of 2) */
function bracket_seed_order($size) {
    $order = [1];
    while (count($order) < $size) {
        $n = count($order) * 2;
        $next = [];
        foreach ($order as $s) { $next[] = $s; $next[] = $n + 1 - $s; }
        $order = $next;
    }
    return $order;
}

/* Builds the match plan (pure function, easy to test).
   Returns ['rounds'=>R, 'matches'=>[ [round,no,team1,team2], ... ]] for round 1 only + structure sizes. */
function bracket_plan(array $teamIds) {
    $n = count($teamIds);
    $size = 1; while ($size < $n) $size *= 2;
    $rounds = (int)round(log($size, 2));
    $order = bracket_seed_order($size);
    $first = [];
    for ($i = 0; $i < $size; $i += 2) {
        $a = $order[$i]; $b = $order[$i + 1];
        $first[] = [$a <= $n ? $teamIds[$a - 1] : null, $b <= $n ? $teamIds[$b - 1] : null];
    }
    return ['size' => $size, 'rounds' => $rounds, 'first' => $first];
}

/* Creates all matches for a tournament from its accepted teams. Wipes any old bracket. */
function build_bracket($tid, array $teamIds) {
    $pdo = db();
    shuffle($teamIds);
    $plan = bracket_plan($teamIds);
    $R = $plan['rounds'];

    $pdo->prepare('DELETE FROM pb_fixtures WHERE tournament_id = ?')->execute([$tid]);

    $ins = $pdo->prepare('INSERT INTO pb_fixtures (tournament_id, round_no, match_no, team1_id, team2_id, next_match_id, next_slot, status) VALUES (?,?,?,?,?,?,?,?)');
    $ids = []; // $ids[round][matchIndex] = id

    // insert from final backwards so next_match_id is known
    for ($r = $R; $r >= 1; $r--) {
        $count = (int)($plan['size'] / pow(2, $r));
        for ($i = 0; $i < $count; $i++) {
            $nextId = null; $slot = null;
            if ($r < $R) { $nextId = $ids[$r + 1][intdiv($i, 2)]; $slot = ($i % 2) + 1; }
            $t1 = null; $t2 = null; $status = 'scheduled';
            if ($r === 1) {
                [$t1, $t2] = $plan['first'][$i];
                if ($t1 === null || $t2 === null) $status = 'bye';
            }
            $ins->execute([$tid, $r, $i + 1, $t1, $t2, $nextId, $slot, $status]);
            $ids[$r][$i] = (int)$pdo->lastInsertId();
        }
    }

    // auto-advance byes
    $byes = $pdo->prepare('SELECT * FROM pb_fixtures WHERE tournament_id = ? AND status = "bye"');
    $byes->execute([$tid]);
    foreach ($byes->fetchAll() as $m) {
        $w = $m['team1_id'] ?: $m['team2_id'];
        $pdo->prepare('UPDATE pb_fixtures SET winner_team_id = ? WHERE id = ?')->execute([$w, $m['id']]);
        if ($m['next_match_id']) {
            $col = ((int)$m['next_slot'] === 1) ? 'team1_id' : 'team2_id';
            $pdo->prepare("UPDATE pb_fixtures SET $col = ? WHERE id = ?")->execute([$w, $m['next_match_id']]);
        }
    }
    return $R;
}

function team_captain_ids($tid, array $teamIds) {
    $teamIds = array_values(array_filter($teamIds));
    if (!$teamIds) return [];
    $in = implode(',', array_fill(0, count($teamIds), '?'));
    $stmt = db()->prepare("SELECT captain_user_id FROM pb_teams WHERE tournament_id = ? AND id IN ($in)");
    $stmt->execute(array_merge([$tid], $teamIds));
    return array_map('intval', array_column($stmt->fetchAll(), 'captain_user_id'));
}

/* =========================================================
   SQUADS + CRICKET
   ========================================================= */
function pb_squad($teamId) {
    pb_ensure_scoring_tables();
    $s = db()->prepare('SELECT id, team_id, name, role, jersey_no, is_captain FROM pb_players WHERE team_id = ? ORDER BY is_captain DESC, jersey_no IS NULL, jersey_no, id');
    $s->execute([$teamId]);
    return array_map(function ($p) {
        return ['id' => (int)$p['id'], 'team_id' => (int)$p['team_id'], 'name' => $p['name'], 'role' => $p['role'],
                'jersey_no' => $p['jersey_no'] !== null ? (int)$p['jersey_no'] : null, 'is_captain' => (int)$p['is_captain'] === 1];
    }, $s->fetchAll());
}

function pb_load_fixture($fid) {
    pb_ensure_scoring_tables();
    $s = db()->prepare('SELECT f.*, t.created_by, t.title, t.sport, t.location AS t_location FROM pb_fixtures f JOIN pb_tournaments t ON t.id = f.tournament_id WHERE f.id = ?');
    $s->execute([$fid]);
    return $s->fetch();
}

function cricket_innings_totals($inningsId) {
    $s = db()->prepare('SELECT COALESCE(SUM(runs_bat + extra_runs),0) AS runs, COALESCE(SUM(is_wicket),0) AS wk,
                        COALESCE(SUM(CASE WHEN extra_type IN ("wide","noball") THEN 0 ELSE 1 END),0) AS legal FROM pb_balls WHERE innings_id = ?');
    $s->execute([$inningsId]);
    $r = $s->fetch();
    return ['runs' => (int)$r['runs'], 'wk' => (int)$r['wk'], 'legal' => (int)$r['legal']];
}

function cricket_overs_text($legal) { return intdiv($legal, 6) . '.' . ($legal % 6); }

/* Result text for a finished cricket match (pure function) */
function cricket_result($t1, $t1runs, $t2, $t2runs, $t2wk, $pps) {
    // $t1 = team that batted first, $t2 = chasing team (arrays with id, name)
    if ($t2runs > $t1runs) {
        $w = max(0, ($pps - 1) - $t2wk);
        return ['winner' => $t2['id'], 'text' => $t2['name'] . ' won by ' . $w . ' wicket' . ($w === 1 ? '' : 's')];
    }
    if ($t1runs > $t2runs) {
        $r = $t1runs - $t2runs;
        return ['winner' => $t1['id'], 'text' => $t1['name'] . ' won by ' . $r . ' run' . ($r === 1 ? '' : 's')];
    }
    return ['winner' => null, 'text' => 'Match tied'];
}

/* =========================================================
   TOURNAMENT IMAGE (banner / poster uploaded by the host)
   ========================================================= */
// Adds pb_tournaments.image the first time it is needed, so no manual SQL step is required.
function pb_ensure_image_col() {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        $c = db()->query("SHOW COLUMNS FROM pb_tournaments LIKE 'image'")->fetch();
        if (!$c) db()->exec('ALTER TABLE pb_tournaments ADD COLUMN image VARCHAR(255) NULL');
    } catch (Exception $e) {
        error_log('[PlayBuddy] could not ensure image column: ' . $e->getMessage());
    }
}

function pb_tournament_image_dir() { return __DIR__ . '/uploads/tournaments'; }

// Delete a stored banner file (only files that live inside uploads/tournaments)
function pb_delete_tournament_image($rel) {
    if (!$rel) return;
    $file = basename($rel);
    $path = pb_tournament_image_dir() . '/' . $file;
    if (preg_match('/^t\d+_[a-f0-9]+\.(jpg|png|webp|gif)$/', $file) && is_file($path)) @unlink($path);
}

/* Creates the player/cricket tables on first use so no manual SQL import is needed. */
function pb_ensure_scoring_tables() {
    static $done = false;
    if ($done) return;
    $done = true;
    $sqls = [
        'CREATE TABLE IF NOT EXISTS pb_players ( id INT AUTO_INCREMENT PRIMARY KEY, tournament_id INT NOT NULL, team_id INT NOT NULL, name VARCHAR(60) NOT NULL, role VARCHAR(20) NOT NULL DEFAULT \'Player\', jersey_no SMALLINT NULL, is_captain TINYINT(1) NOT NULL DEFAULT 0, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_pl_team (team_id), KEY idx_pl_t (tournament_id) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS pb_match_setup ( id INT AUTO_INCREMENT PRIMARY KEY, fixture_id INT NOT NULL, tournament_id INT NOT NULL, overs_limit SMALLINT NULL, players_per_side TINYINT NOT NULL DEFAULT 11, toss_winner_team_id INT NULL, toss_decision VARCHAR(4) NULL, umpire1 VARCHAR(80) NULL, umpire2 VARCHAR(80) NULL, third_umpire VARCHAR(80) NULL, scorer VARCHAR(80) NULL, status VARCHAR(12) NOT NULL DEFAULT \'setup\', winner_team_id INT NULL, result_text VARCHAR(190) NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP, UNIQUE KEY uq_setup_fixture (fixture_id) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS pb_innings ( id INT AUTO_INCREMENT PRIMARY KEY, fixture_id INT NOT NULL, innings_no TINYINT NOT NULL, batting_team_id INT NOT NULL, bowling_team_id INT NOT NULL, status VARCHAR(8) NOT NULL DEFAULT \'live\', UNIQUE KEY uq_inn (fixture_id, innings_no) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
        'CREATE TABLE IF NOT EXISTS pb_balls ( id INT AUTO_INCREMENT PRIMARY KEY, innings_id INT NOT NULL, fixture_id INT NOT NULL, seq INT NOT NULL, over_no SMALLINT NOT NULL, ball_in_over TINYINT NOT NULL, batter_id INT NOT NULL, non_striker_id INT NOT NULL, bowler_id INT NOT NULL, runs_bat TINYINT NOT NULL DEFAULT 0, extra_type VARCHAR(8) NULL, extra_runs TINYINT NOT NULL DEFAULT 0, is_wicket TINYINT(1) NOT NULL DEFAULT 0, wicket_type VARCHAR(16) NULL, out_player_id INT NULL, fielder VARCHAR(80) NULL, new_batter_id INT NULL, created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP, KEY idx_ball_inn (innings_id, seq), KEY idx_ball_fx (fixture_id) ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4',
    ];
    foreach ($sqls as $q) { try { db()->exec($q); } catch (Exception $e) { error_log('[PlayBuddy] ensure table: ' . $e->getMessage()); } }
}

/* =========================================================
   TOURNAMENT IMAGE HELPERS (upload fallback + safe decoding)
   ========================================================= */
// Stores images in the database when the uploads/ folder cannot be written (some free hosts).
function pb_ensure_image_table() {
    static $done = false;
    if ($done) return;
    $done = true;
    try {
        db()->exec('CREATE TABLE IF NOT EXISTS pb_tournament_images ( tournament_id INT NOT NULL PRIMARY KEY, mime VARCHAR(30) NOT NULL, data MEDIUMBLOB NOT NULL, updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
    } catch (Exception $e) { error_log('[PlayBuddy] image table: ' . $e->getMessage()); }
}

function pb_php_bytes($v) {
    $v = trim((string)$v);
    if ($v === '' || $v === '-1') return PHP_INT_MAX;
    $n = (float)$v;
    $u = strtolower(substr($v, -1));
    if ($u === 'g') $n *= 1073741824; elseif ($u === 'm') $n *= 1048576; elseif ($u === 'k') $n *= 1024;
    return (int)$n;
}

// true when GD can safely decode an image of this size within the memory limit
function pb_gd_can_decode($w, $h) {
    if (!function_exists('imagecreatefromstring')) return false;
    $limit = pb_php_bytes(ini_get('memory_limit'));
    if ($limit === PHP_INT_MAX) return true;
    $need = (int)($w * $h * 5.5) + 8 * 1048576;
    return ($need + memory_get_usage(true)) < $limit;
}

// Reads the EXIF orientation of a JPEG and rotates the GD image so phone photos are upright.
function pb_exif_rotate($img, $path) {
    if (!function_exists('exif_read_data') || !function_exists('imagerotate')) return $img;
    $ex = @exif_read_data($path);
    $o = is_array($ex) ? ($ex['Orientation'] ?? 1) : 1;
    $deg = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
    if ($deg) { $r = @imagerotate($img, $deg, 0); if ($r) { imagedestroy($img); return $r; } }
    return $img;
}


/* =========================================================
   CACHE-BUSTING: every CSS/JS link gets ?v=<file modified time>, so a new upload is used immediately.
   pb_build_id() changes whenever any site file changes; the app compares it and clears its old cache by itself.
   ========================================================= */
function pb_asset($file) {
    $p = __DIR__ . '/' . $file;
    return $file . '?v=' . (is_file($p) ? filemtime($p) : time());
}
function pb_build_id() {
    $m = 0;
    foreach (['index.php', 'dashboard.php', 'admin.php', 'pb-app.js', 'pb-app.css', 'pb-ui.js', 'pb-scorer.js', 'pb-cricket.js', 'sw.js'] as $f) {
        $p = __DIR__ . '/' . $f;
        if (is_file($p)) $m = max($m, filemtime($p));
    }
    return base_convert((string)$m, 10, 36);
}
if (!headers_sent()) { header('Cache-Control: no-cache, must-revalidate'); }
