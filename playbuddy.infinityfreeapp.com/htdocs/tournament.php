<?php
// Public, search-engine friendly page for one tournament:  tournament.php?id=5
ini_set('display_errors', '0');
require_once __DIR__ . '/helpers.php';
$base = rtrim(defined('APP_URL') ? APP_URL : 'https://ramakantagahan.free.je', '/');
$id = (int)(isset($_GET['id']) ? $_GET['id'] : 0);
$t = null;
try {
    $st = db()->prepare('SELECT t.*, u.name AS host_name,
        (SELECT COUNT(*) FROM pb_teams WHERE tournament_id = t.id AND status = "accepted") AS teams_joined
        FROM pb_tournaments t JOIN users u ON u.id = t.created_by WHERE t.id = ?');
    $st->execute([$id]);
    $t = $st->fetch();
} catch (Exception $e) {}
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
if (!$t) {
    http_response_code(404);
    echo '<!DOCTYPE html><meta charset="utf-8"><meta name="robots" content="noindex"><title>Tournament not found — PlayBuddy</title><body style="font-family:system-ui;text-align:center;padding:3rem"><h1>Tournament not found</h1><p><a href="index.php">Go to PlayBuddy home</a></p>';
    exit;
}
$sport = trim(preg_replace('/^[^\p{L}\p{N}]+/u', '', (string)$t['sport']));
$title = $t['title'] . ' — ' . $sport . ' tournament in ' . $t['city'] . ' | PlayBuddy';
$fee = ((float)$t['entry_fee'] > 0) ? '₹' . number_format((float)$t['entry_fee']) : 'Free entry';
$desc = $t['title'] . ': ' . $sport . ' tournament in ' . $t['city'] . ' starting ' . $t['start_date'] . '. ' . $fee . '. Winner prize ' . ((float)$t['prize_winner'] > 0 ? '₹' . number_format((float)$t['prize_winner']) : 'TBA') . '. Register your team on PlayBuddy.';
$desc = function_exists("mb_substr") ? mb_substr($desc, 0, 300) : substr($desc, 0, 300);
$url = $base . '/tournament.php?id=' . (int)$t['id'];
$img = !empty($t['image']) ? $base . '/api/tournament_image.php?id=' . (int)$t['id'] : $base . '/icons/share-1200x630.png';
$ld = [
    '@context' => 'https://schema.org', '@type' => 'SportsEvent', 'name' => $t['title'], 'sport' => $sport,
    'description' => $desc, 'startDate' => $t['start_date'], 'url' => $url, 'image' => $img,
    'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
    'location' => ['@type' => 'Place', 'name' => $t['location'], 'address' => ['@type' => 'PostalAddress', 'addressLocality' => $t['city'], 'addressCountry' => 'IN']],
    'organizer' => ['@type' => 'Person', 'name' => $t['host_name']],
    'offers' => ['@type' => 'Offer', 'price' => (string)(float)$t['entry_fee'], 'priceCurrency' => 'INR', 'url' => $url, 'availability' => 'https://schema.org/InStock'],
];
if (!empty($t['end_date'])) $ld['endDate'] = $t['end_date'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title><?= h($title) ?></title>
<meta name="description" content="<?= h($desc) ?>">
<link rel="canonical" href="<?= h($url) ?>">
<meta name="robots" content="index,follow,max-image-preview:large">
<meta property="og:type" content="website"><meta property="og:site_name" content="PlayBuddy">
<meta property="og:title" content="<?= h($title) ?>"><meta property="og:description" content="<?= h($desc) ?>">
<meta property="og:url" content="<?= h($url) ?>"><meta property="og:image" content="<?= h($img) ?>">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:title" content="<?= h($title) ?>"><meta name="twitter:image" content="<?= h($img) ?>">
<meta name="theme-color" content="#4326d8">
<link rel="icon" type="image/png" href="icons/favicon-32.png">
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?></script>
<style>
:root{color-scheme:light dark;--bg:#f2f3fb;--card:#fff;--ink:#161a2e;--muted:#5d647c;--line:rgba(22,26,46,.12);--court:#4326d8}
@media(prefers-color-scheme:dark){:root{--bg:#0b0d26;--card:#14173f;--ink:#f1f2ff;--muted:#a2a6d4;--line:rgba(255,255,255,.12);--court:#8b6cff}}
*{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--ink);font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;line-height:1.55}
header{display:flex;align-items:center;gap:.6rem;padding:.8rem 1rem;max-width:860px;margin:0 auto}
header a{display:flex;align-items:center;gap:.5rem;color:inherit;text-decoration:none;font-weight:800;font-size:1.2rem}
header img{width:34px;height:34px;border-radius:9px}
main{max-width:860px;margin:0 auto;padding:0 1rem 3rem}
.hero{border-radius:20px;overflow:hidden;background:linear-gradient(135deg,#4326d8,#6a48f0);color:#fff;margin-bottom:1rem}
.hero img{display:block;width:100%;max-height:380px;object-fit:cover}
.hero div{padding:1.2rem 1.3rem}
h1{margin:0 0 .3rem;font-size:clamp(1.5rem,5vw,2.1rem);line-height:1.15}
.card{background:var(--card);border:1px solid var(--line);border-radius:18px;padding:1.1rem 1.2rem;margin-bottom:1rem}
dl{display:grid;grid-template-columns:auto 1fr;gap:.5rem 1rem;margin:0}dt{color:var(--muted)}dd{margin:0;font-weight:700}
.cta{display:flex;gap:.6rem;flex-wrap:wrap;margin-top:.8rem}
.btn{display:inline-block;padding:.8rem 1.3rem;border-radius:999px;font-weight:800;text-decoration:none;background:var(--court);color:#fff}
.btn.alt{background:transparent;color:var(--ink);border:1.5px solid var(--line)}
footer{text-align:center;color:var(--muted);font-size:.85rem;padding:1rem}
</style>
</head>
<body>
<header><a href="index.php"><img src="icons/icon-192.png" alt="PlayBuddy logo"><span>PlayBuddy</span></a></header>
<main>
  <article>
    <div class="hero">
      <?php if (!empty($t['image'])): ?><img src="api/tournament_image.php?id=<?= (int)$t['id'] ?>" alt="<?= h($t['title']) ?> poster" width="860" height="380"><?php endif; ?>
      <div><h1><?= h($t['title']) ?></h1><div><?= h($sport) ?> tournament · <?= h($t['city']) ?> · Hosted by <?= h($t['host_name']) ?></div></div>
    </div>
    <section class="card" aria-label="Tournament details">
      <dl>
        <dt>📅 Dates</dt><dd><?= h($t['start_date']) ?><?= !empty($t['end_date']) ? ' → ' . h($t['end_date']) : '' ?></dd>
        <dt>📍 Venue</dt><dd><?= h($t['location']) ?>, <?= h($t['city']) ?></dd>
        <dt>💰 Entry fee</dt><dd><?= h($fee) ?></dd>
        <dt>🥇 Winner prize</dt><dd><?= (float)$t['prize_winner'] > 0 ? '₹' . number_format((float)$t['prize_winner']) : '—' ?></dd>
        <dt>🥈 Runner-up prize</dt><dd><?= (float)$t['prize_runner'] > 0 ? '₹' . number_format((float)$t['prize_runner']) : '—' ?></dd>
        <dt>👥 Teams</dt><dd><?= (int)$t['teams_joined'] ?> / <?= (int)$t['max_teams'] ?> registered</dd>
      </dl>
    </section>
    <?php if (!empty($t['awards'])): ?><section class="card"><h2>🏅 Awards</h2><p><?= nl2br(h($t['awards'])) ?></p></section><?php endif; ?>
    <?php if (!empty($t['rules'])): ?><section class="card"><h2>📜 Rules</h2><p><?= nl2br(h($t['rules'])) ?></p></section><?php endif; ?>
    <section class="card">
      <h2>Join this tournament</h2>
      <p>Create a free PlayBuddy account, send a join request as team captain, and follow live scores and the knockout bracket.</p>
      <div class="cta"><a class="btn" href="index.php">Register your team</a><a class="btn alt" href="index.php">See more matches</a></div>
    </section>
  </article>
</main>
<footer>PlayBuddy — find opponents, host tournaments, score matches live. Developed by Ramakanta Gahan.</footer>
</body>
</html>
