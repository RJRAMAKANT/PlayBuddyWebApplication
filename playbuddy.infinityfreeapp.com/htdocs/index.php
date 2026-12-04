<?php
require_once __DIR__ . '/helpers.php';
// "Get the app" button: local file in downloads/ or a full https:// link (see config.php)
$apkPath = defined('APK_PATH') ? APK_PATH : 'downloads/PlayBuddy.apk';
require_once __DIR__ . '/api/app_lib.php';
$__lv = pb_latest_version();
$apkOk = $__lv ? true : (preg_match('#^https?://#i', $apkPath) || is_file(__DIR__ . '/' . $apkPath));
$apkVer = $__lv ? $__lv['version_name'] : (defined('APK_VERSION') ? APK_VERSION : '1.0');
$playUrl = defined('PLAY_STORE_URL') ? PLAY_STORE_URL : '';
$iosUrl = defined('IOS_APP_URL') ? IOS_APP_URL : '';
?>
<!DOCTYPE html>
<html lang="en" data-page="index">
<head>
<meta charset="UTF-8" />
<meta name="pb-build" content="<?= pb_build_id() ?>" />
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
<meta name="theme-color" content="#2342f0" />
<meta name="mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-title" content="PlayBuddy" />
<meta name="description" content="PlayBuddy helps you find sports opponents near you, join or host tournaments with brackets and prizes, and score cricket, football, badminton and more live. Free to use — Android app available." />
<meta name="keywords" content="find opponents, sports matches near me, cricket match finder, host tournament, tournament bracket, live cricket scoring, badminton partner, football team finder, PlayBuddy" />
<meta name="robots" content="index,follow,max-image-preview:large" />
<link rel="canonical" href="<?= htmlspecialchars(rtrim(defined('APP_URL') ? APP_URL : 'https://ramakantagahan.free.je', '/'), ENT_QUOTES) ?>/" />
<meta property="og:type" content="website" />
<meta property="og:site_name" content="PlayBuddy" />
<meta property="og:title" content="PlayBuddy — Find Sports Opponents, Host Tournaments &amp; Live Scoring" />
<meta property="og:description" content="Post a match, find opponents nearby, run tournaments and score live. Cricket, football, badminton and more." />
<meta property="og:url" content="<?= htmlspecialchars(rtrim(defined('APP_URL') ? APP_URL : 'https://ramakantagahan.free.je', '/'), ENT_QUOTES) ?>/" />
<meta property="og:image" content="<?= htmlspecialchars(rtrim(defined('APP_URL') ? APP_URL : 'https://ramakantagahan.free.je', '/'), ENT_QUOTES) ?>/icons/share-1200x630.png" />
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="PlayBuddy — Find Sports Opponents Near You" />
<meta name="twitter:image" content="<?= htmlspecialchars(rtrim(defined('APP_URL') ? APP_URL : 'https://ramakantagahan.free.je', '/'), ENT_QUOTES) ?>/icons/share-1200x630.png" />
<script type="application/ld+json"><?php
$__b = rtrim(defined('APP_URL') ? APP_URL : 'https://ramakantagahan.free.je', '/');
echo json_encode(['@context' => 'https://schema.org', '@graph' => [
  ['@type' => 'WebSite', 'name' => 'PlayBuddy', 'url' => $__b . '/'],
  ['@type' => 'Organization', 'name' => 'PlayBuddy', 'url' => $__b . '/', 'logo' => $__b . '/icons/icon-512.png', 'founder' => ['@type' => 'Person', 'name' => 'Ramakanta Gahan']],
  ['@type' => 'MobileApplication', 'name' => 'PlayBuddy', 'operatingSystem' => 'ANDROID, IOS', 'applicationCategory' => 'SportsApplication', 'image' => $__b . '/icons/icon-512.png', 'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'INR']],
  ['@type' => 'FAQPage', 'mainEntity' => [
    ['@type' => 'Question', 'name' => 'What is PlayBuddy?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'PlayBuddy is a free website and app to find sports opponents near you, host tournaments with brackets and prizes, and score matches live.']],
    ['@type' => 'Question', 'name' => 'Which sports does PlayBuddy support?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Cricket, football, badminton, volleyball, table tennis, tennis, hockey, basketball, kabaddi and more.']],
    ['@type' => 'Question', 'name' => 'How do I host a tournament?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Create a free account, open Tournaments, add the details and prizes, accept teams, then generate the knockout bracket and score matches live.']],
    ['@type' => 'Question', 'name' => 'Is there a PlayBuddy mobile app?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'Yes. Download the Android app from the home page, or add PlayBuddy to your home screen on iPhone.']],
    ['@type' => 'Question', 'name' => 'Does PlayBuddy cost anything?', 'acceptedAnswer' => ['@type' => 'Answer', 'text' => 'No. Finding opponents, hosting tournaments and live scoring are free.']],
  ]],
]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?></script>
<link rel="manifest" href="manifest.webmanifest" />
<link rel="apple-touch-icon" href="icons/apple-touch-icon.png" />
<script>(function(){try{var t=localStorage.getItem('pb_theme');if(t!=='light'&&t!=='dark')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t)}catch(e){document.documentElement.setAttribute('data-theme','light')}})();</script>
<title>PlayBuddy — Find Sports Opponents, Host Tournaments &amp; Live Cricket Scoring</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
:root {
  --court: #2342f0;
  --court-deep: #12207a;
  --court-pale: #e5eaff;
  --ball: #d6f23b;
  --ball-deep: #b7d118;
  --turf: #0f7a56;
  --chalk: #f5f7f1;
  --paper: #ffffff;
  --ink: #161a2e;
  --muted: #5d647c;
  --line: #dde2d6;
  --danger: #d93a30;
  --ok: #0f7a56;
  --warning: #d97706;
  --gold: #b45309;
  --r-sm: 10px;
  --r-md: 16px;
  --r-lg: 24px;
  --shadow: 0 1px 2px rgba(18, 32, 122, .06), 0 8px 24px -12px rgba(18, 32, 122, .18);
  --shadow-lg: 0 30px 60px -20px rgba(18, 32, 122, .25);
  --font-display: "Bricolage Grotesque", system-ui, sans-serif;
  --font-body: "Manrope", system-ui, sans-serif;
}
*, *::before, *::after { box-sizing: border-box; }
html { scroll-behavior: smooth; }
body {
  margin: 0;
  font-family: var(--font-body);
  font-size: 16px;
  line-height: 1.55;
  color: var(--ink);
  background: var(--chalk);
  -webkit-font-smoothing: antialiased;
  overflow-x: hidden;
}
h1, h2, h3, h4 { font-family: var(--font-display); line-height: 1.1; margin: 0; letter-spacing: -.02em; }
p { margin: 0; }
.hidden { display: none !important; }
:focus-visible { outline: 3px solid var(--ball-deep); outline-offset: 2px; }

.btn {
  font: 700 .95rem var(--font-body);
  display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
  padding: .7rem 1.2rem;
  border-radius: 999px;
  border: 1.5px solid var(--line);
  background: var(--paper);
  color: var(--ink);
  cursor: pointer;
  transition: transform .15s ease, box-shadow .15s ease, background .15s ease, border-color .15s ease;
  text-decoration: none;
}
.btn:hover { transform: translateY(-2px); box-shadow: 0 8px 18px -10px rgba(18, 32, 122, .45); }
.btn:active { transform: translateY(0) scale(.98); }
.btn.primary { background: var(--court); border-color: var(--court); color: #fff; }
.btn.primary:hover { background: var(--court-deep); border-color: var(--court-deep); }
.btn.ghost { background: transparent; }
.btn.small { padding: .45rem .95rem; font-size: .85rem; }
.btn.lg { padding: .95rem 1.7rem; font-size: 1.02rem; }
.btn:disabled { opacity: .55; cursor: not-allowed; transform: none; box-shadow: none; }

input, select, textarea {
  width: 100%;
  font: 500 .95rem var(--font-body);
  color: var(--ink);
  background: var(--chalk);
  border: 1.5px solid var(--line);
  border-radius: var(--r-sm);
  padding: .75rem .9rem;
  transition: border-color .15s ease, box-shadow .15s ease, background .15s ease;
}
textarea { resize: vertical; min-height: 84px; }
input::placeholder, textarea::placeholder { color: #8d93a8; }
input:focus, select:focus, textarea:focus {
  outline: none; background: #fff;
  border-color: var(--court);
  box-shadow: 0 0 0 4px rgba(35, 66, 240, .14);
}
.logo { font-family: var(--font-display); font-weight: 800; font-size: 1.4rem; letter-spacing: -.03em; }

/* ═══════ LANDING ═══════ */
#landing { position: relative; }
.nav {
  position: absolute; inset: 0 0 auto 0; z-index: 5;
  display: flex; align-items: center; justify-content: space-between;
  padding: 1.1rem clamp(1rem, 4vw, 3rem);
  color: #fff;
}
.nav-actions { display: flex; gap: .6rem; align-items: center; }
.nav .btn.ghost { color: #fff; border-color: rgba(255, 255, 255, .45); }
.nav .btn.ghost:hover { background: rgba(255, 255, 255, .12); }
.nav .btn.primary { background: var(--ball); border-color: var(--ball); color: var(--ink); }
.nav .btn.primary:hover { background: #e6ff55; border-color: #e6ff55; }

.hero {
  position: relative; overflow: hidden;
  background: var(--court); color: #fff;
  min-height: min(100svh, 860px);
  display: grid; align-items: center;
  padding: 7rem clamp(1rem, 4vw, 3rem) 4rem;
  isolation: isolate;
}
.hero::after {
  content: ""; position: absolute; z-index: -1; inset: 0;
  background:
    radial-gradient(60% 70% at 85% 10%, rgba(255, 255, 255, .16), transparent 60%),
    radial-gradient(50% 60% at 0% 100%, rgba(18, 32, 122, .55), transparent 70%);
}
.court { position: absolute; inset: 0; z-index: -1; width: 100%; height: 100%; }
.court .ln {
  fill: none; stroke: rgba(255, 255, 255, .28); stroke-width: 3;
  stroke-dasharray: 1; stroke-dashoffset: 1;
  animation: draw 1.8s cubic-bezier(.6, .1, .2, 1) forwards;
}
.court .ln:nth-child(2) { animation-delay: .15s; }
.court .ln:nth-child(3) { animation-delay: .3s; }
.court .ln:nth-child(4) { animation-delay: .45s; }
.court .ln:nth-child(5) { animation-delay: .6s; }
@keyframes draw { to { stroke-dashoffset: 0; } }

/* ═══════ SPORTS SCENES ═══════ */
.scene { position: absolute; z-index: 2; pointer-events: none; filter: drop-shadow(0 8px 20px rgba(0, 0, 0, .28)); opacity: .95; }
.person { position: relative; width: 36px; height: 62px; }
.person .head { position: absolute; top: 0; left: 50%; transform: translateX(-50%); width: 16px; height: 16px; border-radius: 50%; background: #ffd6a5; border: 2px solid rgba(0, 0, 0, .15); }
.person .body { position: absolute; top: 18px; left: 50%; transform: translateX(-50%); width: 20px; height: 26px; border-radius: 6px; }
.person-red .body { background: #b91c1c; }
.person .arm, .person .leg { position: absolute; border-radius: 4px; }
.person .arm { top: 20px; width: 7px; height: 20px; background: #ffd6a5; border: 1px solid rgba(0, 0, 0, .1); transform-origin: top center; }
.person .arm-left { left: 2px; }
.person .arm-right { right: 2px; }
.person .leg { top: 42px; width: 8px; height: 18px; background: #1f2937; }
.person .leg-left { left: 50%; margin-left: -11px; }
.person .leg-right { left: 50%; margin-left: 3px; }

.scene-football { top: 22%; right: 8%; width: 80px; height: 120px; }
.fb-ball {
  position: absolute; left: 50%; top: 0; transform: translateX(-50%);
  font-size: 2.4rem; will-change: transform;
  animation: fb-dribble 1.6s cubic-bezier(.45, .05, .55, .95) infinite;
}
@keyframes fb-dribble {
  0%   { transform: translate(-50%, 0)   rotate(0deg); }
  50%  { transform: translate(-50%, 70px) rotate(180deg); }
  100% { transform: translate(-50%, 0)   rotate(360deg); }
}
.fb-shadow {
  position: absolute; left: 50%; top: 82px; transform: translateX(-50%);
  width: 32px; height: 8px; border-radius: 50%;
  background: rgba(0, 0, 0, .4); filter: blur(5px);
  animation: fb-shadow 1.6s cubic-bezier(.45, .05, .55, .95) infinite;
}
@keyframes fb-shadow {
  0%, 100% { transform: translateX(-50%) scale(1); opacity: .45; }
  50%      { transform: translateX(-50%) scale(1.25); opacity: .25; }
}

.scene-basketball { top: 55%; left: 6%; width: 220px; height: 130px; }
.bk-player { position: absolute; left: 0; bottom: 0; }
.bk-player .person .arm-right { animation: bb-shoot 2.6s cubic-bezier(.5, 0, .5, 1) infinite; }
@keyframes bb-shoot {
  0%, 55%   { transform: rotate(0deg); }
  65%       { transform: rotate(-115deg); }
  78%, 100% { transform: rotate(0deg); }
}
.bk-ball {
  position: absolute; left: 32px; bottom: 62px; font-size: 1.6rem; opacity: 0;
  will-change: transform;
  animation: bb-arc 2.6s cubic-bezier(.3, 0, .6, 1) infinite;
}
@keyframes bb-arc {
  0%, 55%   { transform: translate(0, 0) scale(1); opacity: 0; }
  58%       { transform: translate(0, 0) scale(1); opacity: 1; }
  68%       { transform: translate(60px, -55px) scale(1); opacity: 1; }
  78%       { transform: translate(120px, -65px) scale(.95); opacity: 1; }
  85%       { transform: translate(152px, -30px) scale(.85); opacity: 1; }
  90%       { transform: translate(152px, 10px) scale(.7); opacity: 1; }
  94%       { transform: translate(152px, 35px) scale(.5); opacity: 0; }
  100%      { transform: translate(0, 0) scale(1); opacity: 0; }
}
.bk-hoop { position: absolute; right: 30px; bottom: 25px; width: 70px; height: 100px; }
.bk-backboard {
  position: absolute; right: 0; bottom: 0; width: 5px; height: 60px;
  background: rgba(255, 255, 255, .9); border-radius: 2px;
  box-shadow: 0 0 8px rgba(255, 255, 255, .5);
}
.bk-backboard::before {
  content: ''; position: absolute; bottom: 30px; left: -35px;
  width: 35px; height: 24px;
  border: 3px solid rgba(255, 255, 255, .85); border-right: none;
  border-radius: 3px 0 0 3px;
}
.bk-rim {
  position: absolute; right: -18px; bottom: 48px; width: 26px; height: 5px;
  background: #ea580c; border-radius: 50%;
  box-shadow: 0 3px 8px rgba(234, 88, 12, .6);
  animation: rim-shake 2.6s cubic-bezier(.5, 0, .5, 1) infinite;
}
@keyframes rim-shake {
  0%, 85%, 100% { transform: translate(0, 0); }
  88%           { transform: translate(-2px, 1px); }
  91%           { transform: translate(2px, -1px); }
  94%           { transform: translate(0, 0); }
}
.bk-net {
  position: absolute; right: -14px; bottom: 12px; width: 18px; height: 36px;
  background:
    repeating-linear-gradient(0deg, transparent 0 6px, rgba(255, 255, 255, .6) 6px 7px),
    repeating-linear-gradient(90deg, transparent 0 5px, rgba(255, 255, 255, .6) 5px 6px);
  clip-path: polygon(0 0, 100% 0, 78% 100%, 22% 100%);
  opacity: .75; transform-origin: top center;
  animation: net-sway 2.6s cubic-bezier(.5, 0, .5, 1) infinite;
}
@keyframes net-sway {
  0%, 85%   { transform: skewX(0deg); }
  90%       { transform: skewX(6deg); }
  94%       { transform: skewX(-4deg); }
  100%      { transform: skewX(0deg); }
}

@media (max-width: 900px) {
  .scene-basketball { display: none; }
  .scene-football { right: 12%; }
}
@media (max-width: 600px) { .scene { opacity: .5; } }
@media (prefers-reduced-motion: reduce) {
  .scene *, .scene { animation-duration: .01ms !important; animation-iteration-count: 1 !important; }
}

/* ═══════ HERO CONTENT ═══════ */
.hero-inner {
  width: 100%; max-width: 1200px; margin: 0 auto;
  display: grid; gap: 3rem; align-items: center; grid-template-columns: 1fr;
  position: relative; z-index: 3;
}
.hero-content { max-width: 600px; }
.hero h1 {
  font-size: clamp(2.6rem, 7vw, 5.2rem);
  font-weight: 800; letter-spacing: -.04em; line-height: .98;
}
.hero-content > p {
  margin-top: 1.4rem; font-size: clamp(1rem, 1.6vw, 1.15rem);
  max-width: 48ch; color: rgba(255, 255, 255, .86);
}
.hero-cta { display: flex; flex-wrap: wrap; gap: .8rem; margin-top: 2rem; }
.hero .btn.primary { background: var(--ball); border-color: var(--ball); color: var(--ink); }
.hero .btn.primary:hover { background: #e6ff55; border-color: #e6ff55; }
.hero .btn.ghost { color: #fff; border-color: rgba(255, 255, 255, .5); }
.hero .btn.ghost:hover { background: rgba(255, 255, 255, .12); }
.hero-note { margin-top: 1.2rem; font-size: .92rem; color: rgba(255, 255, 255, .7); }

.hero h1, .hero-content > p, .hero-cta, .hero-note {
  opacity: 0; transform: translateY(22px);
  animation: rise .8s cubic-bezier(.2, .8, .2, 1) forwards;
}
.hero h1 { animation-delay: .5s; }
.hero-content > p { animation-delay: .7s; }
.hero-cta { animation-delay: .85s; }
.hero-note { animation-delay: 1s; }
@keyframes rise { to { opacity: 1; transform: none; } }

.tickets { display: grid; gap: 1rem; max-width: 420px; width: 100%; justify-self: center; }
.ticket {
  background: var(--paper); color: var(--ink);
  border-radius: var(--r-md); padding: 1rem 1.1rem;
  display: grid; grid-template-columns: auto 1fr auto; gap: .2rem .9rem; align-items: center;
  box-shadow: 0 24px 40px -22px rgba(7, 14, 70, .7);
  opacity: 0; transform: translateY(-40px) rotate(var(--tilt, 0deg));
  animation: drop .9s cubic-bezier(.3, 1.4, .5, 1) forwards;
}
.ticket.t1 { --tilt: -2deg; animation-delay: 1.1s; }
.ticket.t2 { --tilt: 1.5deg; animation-delay: 1.3s; margin-left: 1.5rem; }
.ticket.t3 { --tilt: -1deg; animation-delay: 1.5s; }
@keyframes drop { to { opacity: 1; transform: translateY(0) rotate(var(--tilt, 0deg)); } }
.ticket .t-sport { grid-row: span 2; width: 48px; height: 48px; border-radius: 14px; display: grid; place-items: center; font-size: 1.5rem; background: var(--court-pale); }
.ticket strong { font-family: var(--font-display); font-size: 1.05rem; }
.ticket .t-when { font-size: .85rem; color: var(--muted); grid-column: 2; }
.ticket .t-dist { grid-row: 1; grid-column: 3; font-weight: 700; font-size: .8rem; background: var(--ball); padding: .2rem .6rem; border-radius: 999px; }
.ticket .t-bar { grid-column: 1 / -1; margin-top: .6rem; display: grid; gap: .3rem; font-size: .8rem; color: var(--muted); }
.ticket .t-bar i { display: block; height: 6px; border-radius: 6px; background: var(--chalk); overflow: hidden; }
.ticket .t-bar i b { display: block; height: 100%; width: var(--fill); background: var(--turf); border-radius: 6px; }

/* ═══════ STATS ═══════ */
.stats-bar {
  max-width: 1200px; margin: 0 auto;
  padding: 2.5rem clamp(1rem, 4vw, 3rem) 1rem;
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.2rem;
}
.stat-box {
  background: linear-gradient(135deg, var(--paper), #f8fafc);
  border: 1.5px solid var(--line);
  border-radius: var(--r-lg);
  padding: 1.5rem;
  text-align: center;
  position: relative;
  overflow: hidden;
  transition: transform .3s, box-shadow .3s;
}
.stat-box::before {
  content: '';
  position: absolute; top: 0; left: 0; right: 0; height: 4px;
  background: linear-gradient(90deg, var(--court), var(--ball), var(--turf));
}
.stat-box:hover {
  transform: translateY(-4px);
  box-shadow: 0 20px 40px -20px rgba(35, 66, 240, .3);
}
.stat-icon { font-size: 2rem; margin-bottom: .5rem; display: inline-block; animation: statIconPulse 3s ease-in-out infinite; }
@keyframes statIconPulse { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.12); } }
.stat-number {
  font-family: var(--font-display);
  font-size: clamp(2rem, 5vw, 3rem);
  font-weight: 800;
  color: var(--court);
  line-height: 1;
  letter-spacing: -.03em;
}
.stat-label {
  font-size: .85rem; color: var(--muted); font-weight: 700;
  text-transform: uppercase; letter-spacing: .08em; margin-top: .5rem;
}

/* ═══════ FIND OPPONENT CTA ═══════ */
.find-opponent {
  max-width: 1200px;
  margin: 3rem auto 0;
  padding: 0 clamp(1rem, 4vw, 3rem);
}
.fo-card {
  position: relative;
  background: linear-gradient(135deg, #2342f0 0%, #12207a 100%);
  border-radius: 32px;
  padding: clamp(2rem, 5vw, 3.5rem);
  overflow: hidden;
  color: #fff;
  display: grid;
  grid-template-columns: 1fr;
  gap: 2.5rem;
  box-shadow: 0 40px 80px -30px rgba(35, 66, 240, .55);
  isolation: isolate;
}
.fo-card::before {
  content: '';
  position: absolute; inset: 0; z-index: -1;
  background:
    radial-gradient(50% 60% at 90% 15%, rgba(214, 242, 59, .3), transparent 60%),
    radial-gradient(50% 50% at 5% 95%, rgba(217, 70, 239, .25), transparent 60%),
    repeating-linear-gradient(45deg, transparent 0 60px, rgba(255,255,255,.03) 60px 61px);
}
.fo-card::after {
  content: '';
  position: absolute;
  width: 500px; height: 500px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(214, 242, 59, .2), transparent 70%);
  top: -200px; right: -150px;
  z-index: -1;
  animation: foPulse 6s ease-in-out infinite;
}
@keyframes foPulse {
  0%, 100% { transform: scale(1); opacity: .8; }
  50% { transform: scale(1.15); opacity: 1; }
}
@media (min-width: 800px) {
  .fo-card {
    grid-template-columns: 1.15fr .85fr;
    align-items: center;
  }
}
.fo-badge {
  display: inline-flex; align-items: center; gap: .5rem;
  background: rgba(214, 242, 59, .18);
  border: 1px solid rgba(214, 242, 59, .4);
  padding: .4rem 1rem; border-radius: 999px;
  font-size: .82rem; font-weight: 700;
  color: var(--ball); margin-bottom: 1.25rem;
  letter-spacing: .02em;
}
.fo-badge::before {
  content: '';
  width: 8px; height: 8px;
  border-radius: 50%;
  background: var(--ball);
  box-shadow: 0 0 0 0 rgba(214, 242, 59, .6);
  animation: livePulse 2s infinite;
}
.fo-card h2 {
  font-size: clamp(1.7rem, 4.2vw, 2.8rem);
  line-height: 1.05;
  letter-spacing: -.035em;
  margin-bottom: 1.1rem;
}
.fo-card h2 .grad {
  background: linear-gradient(135deg, #d6f23b 0%, #f093fb 100%);
  -webkit-background-clip: text;
  background-clip: text;
  -webkit-text-fill-color: transparent;
}
.fo-card p {
  color: rgba(255, 255, 255, .88);
  max-width: 48ch;
  margin-bottom: 2rem;
  font-size: 1.02rem;
  line-height: 1.65;
}
.fo-actions { display: flex; gap: .8rem; flex-wrap: wrap; }
.fo-actions .btn.primary {
  background: var(--ball);
  border-color: var(--ball);
  color: var(--ink);
}
.fo-actions .btn.primary:hover { background: #e6ff55; border-color: #e6ff55; }
.fo-actions .btn.ghost {
  color: #fff;
  border-color: rgba(255, 255, 255, .55);
  background: rgba(255, 255, 255, .06);
}
.fo-actions .btn.ghost:hover { background: rgba(255, 255, 255, .15); }

.fo-visual { position: relative; min-height: 280px; display: grid; place-items: center; }
.fo-mock {
  position: relative;
  background: rgba(255, 255, 255, .97);
  border-radius: 22px;
  padding: 1.35rem 1.4rem;
  width: 100%; max-width: 340px;
  color: var(--ink);
  box-shadow: 0 30px 60px -20px rgba(0, 0, 0, .5);
  transform: rotate(-3deg);
  animation: mockFloat 4s ease-in-out infinite;
}
@keyframes mockFloat {
  0%, 100% { transform: rotate(-3deg) translateY(0); }
  50%      { transform: rotate(-3deg) translateY(-10px); }
}
.fo-mock .fm-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: .8rem; }
.fo-mock .fm-title { font-family: var(--font-display); font-size: 1.1rem; font-weight: 800; display: flex; align-items: center; gap: .45rem; }
.fo-mock .fm-tag { font-size: .68rem; font-weight: 800; padding: .22rem .6rem; border-radius: 999px; background: var(--ball); color: var(--ink); letter-spacing: .04em; }
.fo-mock .fm-rows { display: flex; flex-direction: column; gap: .55rem; margin-bottom: .8rem; }
.fo-mock .fm-row { display: flex; align-items: center; gap: .55rem; font-size: .88rem; color: var(--muted); }
.fo-mock .fm-row strong { color: var(--ink); font-weight: 700; }
.fo-mock .fm-bar { height: 8px; background: var(--chalk); border-radius: 999px; overflow: hidden; margin-bottom: .8rem; }
.fo-mock .fm-bar > div {
  height: 100%; width: 72%;
  background: linear-gradient(90deg, var(--turf), var(--ball));
  border-radius: 999px;
  animation: mockFill 3s ease-in-out infinite;
}
@keyframes mockFill {
  0%, 100% { width: 60%; }
  50%      { width: 78%; }
}
.fo-mock .fm-btn {
  display: block; width: 100%; text-align: center;
  background: var(--court); color: #fff;
  padding: .55rem; border-radius: 999px;
  font-weight: 700; font-size: .88rem;
}
.fo-chip {
  position: absolute;
  background: rgba(255, 255, 255, .95);
  color: var(--ink);
  padding: .4rem .8rem;
  border-radius: 999px;
  font-size: .78rem; font-weight: 700;
  display: inline-flex; align-items: center; gap: .35rem;
  box-shadow: 0 12px 30px -10px rgba(0, 0, 0, .4);
}
.fo-chip.c1 { top: -8px; left: -20px; animation: chipFloat 3.5s ease-in-out infinite; }
.fo-chip.c2 { bottom: 20px; right: -24px; animation: chipFloat 3.5s ease-in-out infinite .6s; }
.fo-chip.c3 { top: 40%; right: -30px; animation: chipFloat 3.5s ease-in-out infinite 1.2s; }
@keyframes chipFloat {
  0%, 100% { transform: translateY(0); }
  50%      { transform: translateY(-8px); }
}
@media (max-width: 800px) {
  .fo-visual { min-height: 220px; }
  .fo-chip.c1 { left: 0; }
  .fo-chip.c2 { right: 0; }
  .fo-chip.c3 { display: none; }
}

/* ═══════════════════════════════════════════════════════════
   MARQUEE — both matches & tournaments
   ═══════════════════════════════════════════════════════════ */
.marquee-section {
  max-width: 1200px;
  margin: 3rem auto 0;
  padding: 1rem 0 3rem;
  overflow: hidden;
  position: relative;
}
.marquee-section::before,
.marquee-section::after {
  content: '';
  position: absolute;
  top: 0; bottom: 0;
  width: 100px;
  z-index: 5;
  pointer-events: none;
}
.marquee-section::before { left: 0; background: linear-gradient(90deg, var(--chalk), transparent); }
.marquee-section::after { right: 0; background: linear-gradient(270deg, var(--chalk), transparent); }

.marquee-head {
  padding: 0 clamp(1rem, 4vw, 3rem) 1.4rem;
  display: flex; align-items: center; gap: .75rem;
}
.marquee-head h2 { font-size: clamp(1.4rem, 3vw, 2rem); }
.marquee-head .live-dot {
  width: 10px; height: 10px; background: var(--turf); border-radius: 50%;
  box-shadow: 0 0 0 0 rgba(15, 122, 86, .5);
  animation: livePulse 2s infinite;
}
@keyframes livePulse {
  0%, 100% { box-shadow: 0 0 0 0 rgba(15, 122, 86, .5); }
  50% { box-shadow: 0 0 0 10px rgba(15, 122, 86, 0); }
}

.marquee-viewport { width: 100%; overflow: hidden; }
.marquee-inner {
  display: flex;
  width: max-content;
  animation: marqueeScroll linear infinite;
  will-change: transform;
}
.marquee-inner:hover { animation-play-state: paused; }
.marquee-group { display: flex; }
.marquee-card { margin-right: 1rem; flex-shrink: 0; }

@keyframes marqueeScroll {
  from { transform: translateX(0); }
  to   { transform: translateX(-50%); }
}

.marquee-card {
  width: 300px;
  background: var(--paper);
  border: 1.5px solid var(--line);
  border-radius: var(--r-md);
  padding: 1rem 1.1rem;
  display: flex; flex-direction: column; gap: .5rem;
  position: relative;
  overflow: hidden;
  transition: transform .2s, border-color .2s;
}
.marquee-card::before {
  content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 5px;
  background: var(--court);
}
.marquee-card:hover { transform: translateY(-3px); border-color: var(--court); }
.marquee-card h4 { font-size: 1.05rem; display: flex; align-items: center; gap: .5rem; }
.marquee-card .chips { display: flex; flex-wrap: wrap; gap: .3rem; }
.marquee-card .chip {
  display: inline-flex; align-items: center; gap: .3rem;
  font: 700 .68rem var(--font-body);
  padding: .22rem .55rem; border-radius: 999px; border: 1px solid;
}
.marquee-card .chip.time { background: var(--court-pale); color: var(--court); border-color: #c7d2fe; }
.marquee-card .chip.date { background: #fdf4ff; color: #a21caf; border-color: #f5d0fe; }
.marquee-card .chip.city { background: #ecfeff; color: #0e7490; border-color: #a5f3fc; }
.marquee-card .chip.full { background: #fef2f2; color: var(--danger); border-color: #fecaca; }
.marquee-card p { font-size: .85rem; color: var(--muted); }
.marquee-card p strong { color: var(--ink); font-weight: 700; }
.marquee-card .mini-progress {
  height: 6px; background: var(--chalk); border-radius: 999px;
  overflow: hidden; margin-top: .25rem;
}
.marquee-card .mini-progress > div {
  height: 100%;
  background: linear-gradient(90deg, var(--turf), var(--ball));
  border-radius: 999px;
  transition: width .5s;
}
.marquee-empty {
  padding: 2rem; text-align: center; color: var(--muted);
  background: var(--paper); border: 1.5px dashed var(--line);
  border-radius: var(--r-md); margin: 0 1rem; width: 100%;
}

/* ═══════ DUMMY CARD STYLING ═══════ */
.marquee-card.dummy {
  opacity: .85;
  border-style: dashed;
}
.marquee-card.dummy::after {
  content: '';
  position: absolute;
  inset: 0;
  background: repeating-linear-gradient(
    45deg,
    transparent 0 20px,
    rgba(99, 102, 241, .04) 20px 22px
  );
  pointer-events: none;
  border-radius: inherit;
}
.chip.sample {
  background: linear-gradient(135deg, #e0e7ff, #c7d2fe);
  color: #4338ca;
  border-color: #a5b4fc;
  font-weight: 800;
  letter-spacing: .04em;
}
.tournament-marquee .chip.sample {
  background: linear-gradient(135deg, #fef3c7, #fde68a);
  color: #92400e;
  border-color: #fcd34d;
}

/* ═══════ TOURNAMENT MARQUEE THEME ═══════ */
.marquee-head .live-dot.gold {
  background: linear-gradient(135deg, #f59e0b, #b45309);
  box-shadow: 0 0 0 0 rgba(180, 83, 9, .5);
  animation: livePulseGold 2s infinite;
}
@keyframes livePulseGold {
  0%, 100% { box-shadow: 0 0 0 0 rgba(180, 83, 9, .55); }
  50% { box-shadow: 0 0 0 10px rgba(180, 83, 9, 0); }
}
.tournament-marquee .marquee-card {
  width: 340px;
  border-color: #fcd34d;
}
.tournament-marquee .marquee-card::before {
  background: linear-gradient(180deg, #f59e0b, #b45309);
  width: 6px;
}
.tournament-marquee .marquee-card:hover {
  border-color: #f59e0b;
  box-shadow: 0 12px 30px -14px rgba(180, 83, 9, .55);
}
.tm-strip {
  background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%);
  border-radius: 12px;
  padding: .65rem .85rem;
  color: #fff;
  margin-bottom: .55rem;
  position: relative;
  overflow: hidden;
}
.tm-strip.has-img::after { display: none; }
.tm-strip::after {
  content: '🏆';
  position: absolute;
  right: -10px;
  top: -12px;
  font-size: 3.4rem;
  opacity: .18;
  transform: rotate(15deg);
}
.tm-strip .tm-title {
  font-family: var(--font-display);
  font-size: 1.05rem;
  font-weight: 800;
  line-height: 1.2;
  position: relative;
  z-index: 1;
}
.tm-strip .tm-sport {
  font-size: .75rem;
  font-weight: 700;
  opacity: .9;
  position: relative;
  z-index: 1;
  margin-top: .1rem;
}
.tm-prizes {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: .45rem;
  margin: .35rem 0 .15rem;
}
.tm-prize {
  background: linear-gradient(135deg, #fffbeb, #fef3c7);
  border: 1px solid #fcd34d;
  border-radius: 10px;
  padding: .45rem .5rem;
  text-align: center;
}
.tm-prize.silver {
  background: linear-gradient(135deg, #f8fafc, #f1f5f9);
  border-color: #cbd5e1;
}
.tm-prize .tp-label {
  font-size: .62rem;
  font-weight: 800;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: .06em;
}
.tm-prize .tp-value {
  font-family: var(--font-display);
  font-size: .95rem;
  font-weight: 800;
  color: #b45309;
  margin-top: .1rem;
}
.tm-prize.silver .tp-value { color: #475569; }
.tm-slots {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: .76rem;
  font-weight: 700;
  color: var(--muted);
  margin-top: .35rem;
}
.tm-slots .ts-count {
  color: var(--ink);
  font-family: var(--font-display);
  font-size: .92rem;
}
.tm-bar {
  height: 6px;
  background: var(--chalk);
  border-radius: 999px;
  overflow: hidden;
  margin-top: .3rem;
}
.tm-bar > div {
  height: 100%;
  background: linear-gradient(90deg, #f59e0b, #b45309);
  border-radius: 999px;
  transition: width .6s cubic-bezier(.4, 0, .2, 1);
}
.tm-host {
  font-size: .82rem;
  color: var(--muted);
  margin-top: .35rem;
}
.tm-host strong { color: var(--ink); }

/* ═══════ FEATURES ═══════ */
.features {
  max-width: 1200px; margin: 0 auto;
  padding: clamp(3rem, 8vw, 6rem) clamp(1rem, 4vw, 3rem);
  display: grid; gap: 1rem; grid-template-columns: repeat(12, 1fr);
}
.features-title { grid-column: 1 / -1; font-size: clamp(1.8rem, 4vw, 3rem); max-width: 18ch; margin-bottom: 1rem; }
.feature-card {
  grid-column: span 12; padding: 1.8rem;
  border-radius: var(--r-lg); background: var(--paper);
  border: 1px solid var(--line);
  display: flex; flex-direction: column; gap: .7rem;
  min-height: 220px; transition: transform .25s ease;
}
.feature-card:hover { transform: translateY(-4px); }
.feature-card .fc-icon {
  width: 56px; height: 56px; border-radius: 18px; display: grid; place-items: center;
  font-size: 1.7rem; background: var(--chalk);
}
.feature-card h3 { font-size: 1.5rem; margin-top: auto; }
.feature-card p { color: var(--muted); max-width: 40ch; }
.feature-card:nth-of-type(1) { background: var(--turf); border-color: var(--turf); color: #fff; }
.feature-card:nth-of-type(1) p { color: rgba(255, 255, 255, .85); }
.feature-card:nth-of-type(1) .fc-icon { background: rgba(255, 255, 255, .16); }
.feature-card:nth-of-type(4) { background: var(--court-pale); border-color: transparent; }
.feature-card:nth-of-type(4) .fc-icon { background: #fff; }

@media (min-width: 760px) {
  .feature-card:nth-of-type(1) { grid-column: span 7; }
  .feature-card:nth-of-type(2) { grid-column: span 5; }
  .feature-card:nth-of-type(3) { grid-column: span 5; }
  .feature-card:nth-of-type(4) { grid-column: span 7; }
}
.landing-footer { text-align: center; padding: 2rem 1rem 3rem; color: var(--muted); font-size: .9rem; }
@media (min-width: 960px) { .hero-inner { grid-template-columns: 1.1fr .9fr; } }
@media (max-width: 959px) {
  .hero { padding-top: 6.5rem; }
  .ticket.t3 { display: none; }
  .ticket.t2 { margin-left: 0; }
}

/* ═══════ MODALS ═══════ */
.modal {
  position: fixed; inset: 0; z-index: 100;
  display: grid; place-items: center; padding: 1rem;
  background: rgba(14, 20, 62, .6);
  backdrop-filter: blur(6px); -webkit-backdrop-filter: blur(6px);
  animation: fade .2s ease both; overflow-y: auto;
}
.modal.hidden { display: none !important; }
.modal-content {
  position: relative; width: 100%; max-width: 440px;
  background: var(--paper); border-radius: var(--r-lg);
  padding: 1.8rem;
  box-shadow: 0 40px 80px -30px rgba(7, 14, 70, .8);
  animation: pop .35s cubic-bezier(.2, 1.2, .4, 1) both;
  margin: auto;
}
.modal-content h3 { font-size: 1.5rem; margin-bottom: 1rem; padding-right: 2rem; }
.modal-content form { display: grid; gap: .7rem; }
.modal-content > input, .modal-content > textarea { margin-bottom: .7rem; }
.modal-close {
  position: absolute; top: .9rem; right: .9rem;
  width: 36px; height: 36px; border-radius: 50%;
  border: none; background: var(--chalk); color: var(--ink);
  font-size: 1.4rem; line-height: 1; cursor: pointer;
  transition: transform .2s ease, background .2s ease;
}
.modal-close:hover { background: var(--court-pale); transform: rotate(90deg); }
@keyframes fade { from { opacity: 0; } to { opacity: 1; } }
@keyframes pop { from { opacity: 0; transform: translateY(18px) scale(.96); } to { opacity: 1; transform: none; } }

.tabs {
  display: grid; grid-template-columns: 1fr 1fr; gap: 4px;
  padding: 4px; margin: 0 2.5rem 1.2rem 0;
  background: var(--chalk); border-radius: 999px;
}
.tab {
  font: 700 .92rem var(--font-body);
  padding: .6rem; border: none; border-radius: 999px;
  background: transparent; color: var(--muted); cursor: pointer;
  transition: background .2s ease, color .2s ease, box-shadow .2s ease;
}
.tab.active { background: var(--paper); color: var(--court); box-shadow: 0 2px 8px rgba(18, 32, 122, .15); }
.loc-status {
  font-size: .85rem; font-weight: 600; color: var(--muted);
  padding: .6rem .9rem; border-radius: var(--r-sm); background: var(--chalk);
  display: block; text-align: center;
}
.loc-status.ok { color: var(--ok); background: #ecfdf5; }
.loc-status.err { color: var(--danger); background: #fef2f2; }
.hint { font-size: .85rem; color: var(--muted); text-align: center; margin-top: .35rem; }

.msg { min-height: 1.3rem; margin-top: .8rem; font-size: .9rem; font-weight: 600; }
.msg.error { color: var(--danger); }
.msg.success { color: var(--ok); }

.verify-box {
  background: #ecfdf5; border: 1.5px solid #a7f3d0;
  border-radius: var(--r-md); padding: 1rem; margin-top: 1rem;
  font-size: .9rem; color: var(--ink);
}
.verify-box strong { color: var(--ok); display: block; margin-bottom: .35rem; }

/* ═══════ RESPONSIVE POLISH ═══════ */
html, body { max-width: 100%; overflow-x: hidden; }
@media (min-width: 1600px) {
  .hero-inner, .stats-bar, .find-opponent, .marquee-section, .features {
    max-width: 1320px;
  }
}
@media (max-width: 900px) {
  .hero { padding: 6rem 1.25rem 3rem; }
  .hero-content > p { font-size: 1rem; }
  .hero h1 { font-size: clamp(2.2rem, 8vw, 3.5rem); }
  .stats-bar {
    padding: 2rem 1rem 1rem;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: .85rem;
  }
  .stat-box { padding: 1.25rem 1rem; }
  .stat-number { font-size: clamp(1.6rem, 5vw, 2.2rem); }
  .stat-label { font-size: .75rem; }
  .find-opponent { padding: 0 1rem; margin-top: 2rem; }
  .fo-card { padding: 2rem 1.5rem; border-radius: 24px; gap: 2rem; }
  .fo-card h2 { font-size: clamp(1.5rem, 5vw, 2rem); }
  .fo-mock { transform: rotate(0); animation: none; }
  .marquee-section { margin-top: 2rem; padding-bottom: 2rem; }
  .marquee-head { padding: 0 1rem 1rem; }
  .marquee-head h2 { font-size: 1.25rem; }
  .marquee-section::before, .marquee-section::after { width: 60px; }
  .marquee-card { width: 260px; }
  .tournament-marquee .marquee-card { width: 290px; }
  .features { padding: 3rem 1rem; }
  .features-title { font-size: clamp(1.5rem, 5vw, 2rem); }
  .ticket { padding: .85rem .95rem; }
  .ticket .t-sport { width: 42px; height: 42px; font-size: 1.3rem; }
  .ticket strong { font-size: .95rem; }
  .ticket .t-when { font-size: .78rem; }
}
@media (max-width: 640px) {
  .nav { padding: .85rem 1rem; }
  .logo { font-size: 1.15rem; }
  .nav-actions { gap: .35rem; }
  .nav .btn { padding: .55rem .9rem; font-size: .85rem; }
  .hero { min-height: auto; padding: 5.5rem 1rem 2.5rem; }
  .hero h1 { font-size: clamp(1.9rem, 9vw, 2.6rem); line-height: 1.05; }
  .hero-content > p { font-size: .95rem; margin-top: 1rem; }
  .hero-cta { flex-direction: column; gap: .55rem; margin-top: 1.5rem; }
  .hero-cta .btn { width: 100%; justify-content: center; padding: .85rem 1.2rem; }
  .hero-note { font-size: .82rem; margin-top: 1rem; }
  .scene-football { top: 8%; right: 5%; }
  .fb-ball { font-size: 1.8rem; }
  .fb-shadow { width: 22px; height: 5px; }
  .tickets { gap: .75rem; }
  .ticket.t2 { margin-left: 0; }
  .ticket .t-bar { font-size: .72rem; }
  .stats-bar { grid-template-columns: 1fr; padding: 1.5rem .75rem .5rem; }
  .stat-box {
    padding: 1rem;
    display: flex;
    align-items: center;
    gap: .85rem;
    text-align: left;
  }
  .stat-box .stat-icon { margin-bottom: 0; font-size: 1.6rem; flex-shrink: 0; }
  .stat-box .stat-number { font-size: 1.75rem; line-height: 1; }
  .stat-box .stat-label { margin-top: 0; font-size: .7rem; }
  .find-opponent { padding: 0 .75rem; }
  .fo-card { padding: 1.5rem 1.15rem; border-radius: 20px; gap: 1.5rem; }
  .fo-card h2 { font-size: 1.4rem; letter-spacing: -.03em; }
  .fo-card p { font-size: .92rem; }
  .fo-badge { font-size: .72rem; padding: .3rem .75rem; }
  .fo-actions { flex-direction: column; }
  .fo-actions .btn { width: 100%; justify-content: center; }
  .fo-visual { min-height: auto; padding: 1rem 0; }
  .fo-mock { padding: 1rem; max-width: 100%; }
  .fo-mock .fm-title { font-size: .95rem; }
  .fo-mock .fm-row { font-size: .8rem; }
  .fo-chip.c1 { top: -6px; left: 0; font-size: .68rem; padding: .3rem .65rem; }
  .fo-chip.c2 { bottom: 6px; right: 0; font-size: .68rem; padding: .3rem .65rem; }
  .fo-chip.c3 { display: none; }
  .marquee-section::before, .marquee-section::after { width: 40px; }
  .marquee-head { padding: 0 .75rem .85rem; }
  .marquee-head h2 { font-size: 1.15rem; }
  .marquee-card { width: 240px; padding: .85rem .9rem; }
  .tournament-marquee .marquee-card { width: 270px; }
  .features { padding: 2.5rem .75rem; gap: .75rem; }
  .feature-card { padding: 1.35rem; min-height: auto; }
  .feature-card .fc-icon { width: 46px; height: 46px; font-size: 1.4rem; border-radius: 14px; }
  .feature-card h3 { font-size: 1.2rem; }
  .feature-card p { font-size: .88rem; }
  .modal { padding: .75rem; }
  .modal-content { padding: 1.5rem 1.25rem; border-radius: 18px; }
  .modal-content h3 { font-size: 1.25rem; }
  .tabs { margin-right: 2rem; }
  .tab { font-size: .85rem; padding: .55rem; }
  .landing-footer { font-size: .82rem; padding: 1.5rem .75rem 2rem; }
}
@media (max-width: 400px) {
  .hero h1 { font-size: 1.75rem; }
  .stat-box { padding: .85rem; }
  .stat-box .stat-number { font-size: 1.5rem; }
  .marquee-card { width: 220px; }
  .tournament-marquee .marquee-card { width: 250px; }
  .fo-card h2 { font-size: 1.25rem; }
}
@media (max-height: 500px) and (orientation: landscape) {
  .hero { min-height: auto; padding: 5rem 1rem 2rem; }
  .scene-football, .scene-basketball { display: none; }
}
/* ===== PlayBuddy footer ===== */
.pb-footer { margin-top: 3rem; position: relative; overflow: hidden; color: #cfd2ff; font-family: inherit;
  background: radial-gradient(70% 140% at 85% 0%, rgba(139,108,255,.35), transparent 60%), radial-gradient(50% 120% at 0% 100%, rgba(214,242,59,.12), transparent 60%), #0a0c28;
  border-top: 1px solid rgba(255,255,255,.1); }
.pb-footer::before { content: ''; position: absolute; inset: 0; background: repeating-linear-gradient(135deg, transparent 0 26px, rgba(255,255,255,.025) 26px 27px); pointer-events: none; }
.pb-footer .pbf-in { position: relative; max-width: 1100px; margin: 0 auto; padding: 2.4rem 1.2rem 1.6rem; display: grid; gap: 1.6rem; grid-template-columns: 1.4fr 1fr 1fr; }
.pb-footer .pbf-logo { font-weight: 800; font-size: 1.5rem; color: #fff; letter-spacing: -.02em; }
.pb-footer .pbf-logo span { color: #d6f23b; }
.pb-footer p { margin: .5rem 0 0; font-size: .88rem; line-height: 1.6; color: #a9acd8; }
.pb-footer h5 { margin: 0 0 .7rem; font-size: .72rem; letter-spacing: .16em; text-transform: uppercase; color: #ffb02e; }
.pb-footer ul { list-style: none; margin: 0; padding: 0; display: grid; gap: .45rem; font-size: .88rem; }
.pb-footer li { color: #cfd2ff; }
.pb-footer .pbf-bar { position: relative; border-top: 1px solid rgba(255,255,255,.08); padding: 1rem 1.2rem 1.3rem; text-align: center; font-size: .85rem; color: #a9acd8; }
.pb-footer .pbf-dev { display: inline-block; margin-top: .2rem; padding: .35rem .9rem; border-radius: 999px; background: linear-gradient(90deg, rgba(139,108,255,.25), rgba(214,242,59,.18)); border: 1px solid rgba(255,255,255,.14); color: #fff; font-weight: 700; }
.pb-footer .pbf-dev b { color: #d6f23b; }
@media (max-width: 720px) { .pb-footer .pbf-in { grid-template-columns: 1fr; padding-top: 1.8rem; } }

/* ---- FAQ section ---- */
.pb-faq { padding: clamp(2.2rem, 5vw, 4rem) clamp(1rem, 4vw, 3rem); background: var(--chalk, #f3f5ee); color: var(--ink, #161a2e); }
.pb-faq-in { max-width: 780px; margin: 0 auto; }
.pb-faq h2 { font-family: var(--font-display, system-ui); font-weight: 800; font-size: clamp(1.6rem, 4vw, 2.3rem); letter-spacing: -.02em; margin: 0 0 1.2rem; text-align: center; color: var(--ink, #161a2e); }
.pb-faq details { background: var(--paper, #fff); border: 1px solid var(--line, rgba(22,26,46,.12)); border-radius: 16px; padding: 0; margin: 0 0 .7rem; box-shadow: 0 1px 2px rgba(18,32,122,.05); transition: border-color .2s ease, box-shadow .2s ease; overflow: hidden; }
.pb-faq details[open] { border-color: var(--court, #4326d8); box-shadow: 0 10px 26px -16px rgba(67,38,216,.45); }
.pb-faq summary { list-style: none; cursor: pointer; display: flex; align-items: center; justify-content: space-between; gap: 1rem; padding: 1rem 1.2rem; font-weight: 800; font-size: 1.02rem; color: var(--ink, #161a2e); }
.pb-faq summary::-webkit-details-marker { display: none; }
.pb-faq summary::after { content: "+"; flex: 0 0 auto; width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center; font-size: 1.3rem; font-weight: 700; line-height: 1; background: rgba(67,38,216,.1); color: var(--court, #4326d8); transition: transform .25s ease, background .2s ease; }
.pb-faq details[open] summary::after { content: "\2212"; background: var(--court, #4326d8); color: #fff; }
.pb-faq p { margin: 0; padding: 0 1.2rem 1.1rem; color: var(--muted, #5d647c); line-height: 1.65; font-size: .98rem; }
</style>
<link rel="icon" href="/favicon.ico" sizes="any" />
<link rel="icon" type="image/png" sizes="48x48" href="/icons/favicon-48.png" />
<link rel="icon" type="image/png" sizes="96x96" href="/icons/favicon-96.png" />
<link rel="icon" type="image/png" sizes="32x32" href="/icons/favicon-32.png" />
<link rel="stylesheet" href="<?= pb_asset('pb-app.css') ?>" />
<script src="<?= pb_asset('pb-ui.js') ?>"></script>
</head>
<body>

<div id="landing">
  <section class="pb-app-welcome" id="appWelcome" aria-label="Welcome">
    <div class="aw-top">
      <img src="icons/icon-512.png" alt="PlayBuddy" />
      <h1>Play<b>Buddy</b></h1>
      <p>Find opponents. Host tournaments.<br>Score matches live.</p>
    </div>
    <div class="aw-feats">
      <div><i>🔍</i><span>Find players &amp; matches near you</span></div>
      <div><i>🏆</i><span>Host tournaments with brackets &amp; prizes</span></div>
      <div><i>🏏</i><span>Live ball-by-ball scoring</span></div>
    </div>
    <div class="aw-btns">
      <button class="aw-primary" type="button" data-open="signup">Create free account</button>
      <button class="aw-secondary" type="button" data-open="login">I already have an account</button>
      <small>Developed by Ramakanta Gahan</small>
    </div>
  </section>

  <nav class="pb-nav" id="pbNav" aria-label="Main">
    <button class="pb-icon-btn pb-burger" id="pbBurger" aria-label="Open menu">☰</button>
    <a class="pb-brand" href="index.php?home=1" data-home aria-label="PlayBuddy home"><img src="icons/icon-192.png" alt="" /><span>Play<b>Buddy</b></span></a>
    <div class="pb-links" id="pbLinks">
      <a href="#home" data-spy="home">Home</a>
      <a href="#matches" data-spy="matches">Matches</a>
      <a href="#tournaments" data-spy="tournaments">Tournaments</a>
      <a href="#features" data-spy="features">Features</a>
      <a href="#get-app" data-spy="get-app" class="pb-hide-in-app">Get the App</a>
    </div>
    <div class="pb-nav-right">
      <button class="pb-icon-btn" data-pb-theme-toggle type="button" aria-label="Toggle theme">🌙</button>
      <span id="navAuth" style="display:contents">
        <button class="btn ghost" data-open="login">Login</button>
        <button class="btn primary" data-open="signup">Get Started</button>
      </span>
    </div>
  </nav>
  <div class="pb-menu-ov" id="pbMenuOv"></div>
  <aside class="pb-menu" id="pbMenu" aria-label="Menu">
    <div class="pb-menu-head"><img src="icons/icon-192.png" alt="" /><div>Play<span style="color:#d6f23b">Buddy</span><small>Find opponents · Run tournaments</small></div></div>
    <nav>
      <a href="#home" data-menu-link><span>🏠</span> Home</a>
      <a href="#matches" data-menu-link><span>⚽</span> Matches near you</a>
      <a href="#tournaments" data-menu-link><span>🏆</span> Tournaments</a>
      <a href="#features" data-menu-link><span>✨</span> Features</a>
      <a href="#get-app" data-menu-link class="pb-hide-in-app"><span>📲</span> Get the app</a>
      <button type="button" data-pb-theme-toggle data-pb-label><span>🌙</span> Dark mode</button>
      <button type="button" data-pb-share><span>🔗</span> Share PlayBuddy</button>
    </nav>
    <div class="pb-menu-foot" id="menuAuth">
      <button class="btn primary" data-open="signup">Create free account</button>
      <button class="btn" data-open="login" style="background:transparent;color:#fff;border-color:rgba(255,255,255,.3)">Login</button>
      <div>Developed by <b style="color:#d6f23b">Ramakanta Gahan</b></div>
    </div>
  </aside>

  <section class="hero" id="home">
    <div class="scene scene-football" aria-hidden="true">
      <div class="fb-ball">⚽</div>
      <div class="fb-shadow"></div>
    </div>

    <div class="scene scene-basketball" aria-hidden="true">
      <div class="bk-player">
        <div class="person person-red">
          <div class="head"></div>
          <div class="body"></div>
          <div class="arm arm-left"></div>
          <div class="arm arm-right"></div>
          <div class="leg leg-left"></div>
          <div class="leg leg-right"></div>
        </div>
      </div>
      <div class="bk-ball">🏀</div>
      <div class="bk-hoop">
        <div class="bk-backboard"></div>
        <div class="bk-rim"></div>
        <div class="bk-net"></div>
      </div>
    </div>

    <svg class="court" viewBox="0 0 1200 700" preserveAspectRatio="xMidYMid slice" aria-hidden="true">
      <rect class="ln" pathLength="1" x="60" y="90" width="1080" height="520" rx="6" />
      <path class="ln" pathLength="1" d="M600 90 V610" />
      <circle class="ln" pathLength="1" cx="600" cy="350" r="95" />
      <rect class="ln" pathLength="1" x="60" y="220" width="190" height="260" />
      <rect class="ln" pathLength="1" x="950" y="220" width="190" height="260" />
      <g class="ball">
        <circle r="15" fill="#d6f23b" />
        <path d="M-12 -8 Q0 0 -12 8 M12 -8 Q0 0 12 8" fill="none" stroke="#161a2e" stroke-opacity=".35" stroke-width="2" />
        <animateMotion dur="6s" repeatCount="indefinite" calcMode="spline" keySplines="0.4 0 0.6 1; 0.4 0 0.6 1; 0.4 0 0.6 1" keyTimes="0;.3;.6;1"
          path="M-40 560 Q150 60 340 560 Q480 240 620 560 Q720 380 820 560 Q1000 60 1240 560" />
      </g>
    </svg>

    <div class="hero-inner">
      <div class="hero-content">
        <h1>Find your game.<br>Find your players.</h1>
        <p>Post a match, get join requests from players nearby, and be on the pitch today. Cricket, football, badminton and nine more sports.</p>
        <div class="hero-cta">
          <button class="btn primary lg" data-open="signup">Start playing free</button>
          <button class="btn ghost lg" data-open="login">I already have an account</button>
          <a class="btn ghost lg pb-hide-in-app" href="#get-app">📲 Get the app</a>
        </div>
        <p class="hero-note">Free to use. No ads between you and the game.</p>
      </div>

      <div class="tickets" aria-hidden="true">
        <article class="ticket t1">
          <div class="t-sport">🏏</div>
          <strong>Cricket, 11 a side</strong>
          <span class="t-dist">0.8 km</span>
          <span class="t-when">Sat, 6:30 PM at Sector 5 Ground</span>
          <div class="t-bar"><span>7 of 11 players joined</span><i><b style="--fill:64%"></b></i></div>
        </article>
        <article class="ticket t2">
          <div class="t-sport">🏸</div>
          <strong>Badminton doubles</strong>
          <span class="t-dist">1.4 km</span>
          <span class="t-when">Today, 7:00 PM at Indoor Arena</span>
          <div class="t-bar"><span>3 of 4 players joined</span><i><b style="--fill:75%"></b></i></div>
        </article>
        <article class="ticket t3">
          <div class="t-sport">⚽</div>
          <strong>Football 7s</strong>
          <span class="t-dist">2.1 km</span>
          <span class="t-when">Sun, 7:00 AM at City Turf</span>
          <div class="t-bar"><span>9 of 14 players joined</span><i><b style="--fill:64%"></b></i></div>
        </article>
      </div>
    </div>
  </section>

  <section class="stats-bar" aria-label="PlayBuddy stats">
    <div class="stat-box">
      <div class="stat-icon">👥</div>
      <div class="stat-number" id="statUsers" data-target="0">0</div>
      <div class="stat-label">Registered Players</div>
    </div>
    <div class="stat-box">
      <div class="stat-icon">🏆</div>
      <div class="stat-number" id="statMatches" data-target="0">0</div>
      <div class="stat-label">Matches Posted</div>
    </div>
    <div class="stat-box">
      <div class="stat-icon">🤝</div>
      <div class="stat-number" id="statPlayers" data-target="0">0</div>
      <div class="stat-label">Game Joins</div>
    </div>
  </section>

  <section class="find-opponent" id="matches">
    <div class="fo-card">
      <div class="fo-content">
        <span class="fo-badge">Smart Matchmaking</span>
        <h2>Find an opponent <span class="grad">for your next match</span></h2>
        <p>From casual Sunday cricket to competitive football 7s — discover players in your city, request to join, and be on the field today.</p>
        <div class="fo-actions">
          <button class="btn primary lg" data-open="signup">Post a match</button>
          <button class="btn ghost lg" data-open="signup">Browse nearby games</button>
        </div>
      </div>

      <div class="fo-visual">
        <div class="fo-mock">
          <div class="fm-head">
            <div class="fm-title">🏏 Cricket, 11 a side</div>
            <span class="fm-tag">2 km</span>
          </div>
          <div class="fm-rows">
            <div class="fm-row">📍 <strong>Bagluru Arena</strong>, Bangalore</div>
            <div class="fm-row">⏰ <strong>Today 6:30 PM</strong> · 2 hours</div>
            <div class="fm-row">👤 Host: <strong>Ramakanta Gahan</strong></div>
          </div>
          <div class="fm-bar"><div></div></div>
          <div class="fm-btn">Request to Join →</div>
        </div>

        <span class="fo-chip c1">⚡ Instant match</span>
        <span class="fo-chip c2">📧 Verified players</span>
        <span class="fo-chip c3">🗺️ Nearby first</span>
      </div>
    </div>
  </section>

  <section class="marquee-section">
    <div class="marquee-head">
      <span class="live-dot"></span>
      <h2>Upcoming Matches</h2>
    </div>
    <div class="marquee-viewport">
      <div class="marquee-inner" id="marqueeInner">
        <div class="marquee-empty">Loading matches...</div>
      </div>
    </div>
  </section>

  <section class="marquee-section tournament-marquee" id="tournaments">
    <div class="marquee-head">
      <span class="live-dot gold"></span>
      <h2>🏆 Upcoming Tournaments</h2>
    </div>
    <div class="marquee-viewport">
      <div class="marquee-inner" id="tournMarqueeInner">
        <div class="marquee-empty">Loading tournaments...</div>
      </div>
    </div>
  </section>

  <section class="features" id="features">
    <h2 class="features-title">Everything you need to get a game going</h2>
    <div class="feature-card">
      <div class="fc-icon">📍</div>
      <h3>Nearby matches</h3>
      <p>Matches are sorted by distance from your location, so the closest game is always first in the list.</p>
    </div>
    <div class="feature-card">
      <div class="fc-icon">⚡</div>
      <h3>Quick matchmaking</h3>
      <p>Post a match for today or tomorrow and get requests from players within minutes.</p>
    </div>
    <div class="feature-card">
      <div class="fc-icon">🔒</div>
      <h3>Verified players</h3>
      <p>Email verification keeps the community real. Real people, real games.</p>
    </div>
    <div class="feature-card">
      <div class="fc-icon">🗺️</div>
      <h3>Maps built in</h3>
      <p>Paste a Google Maps link when you post and players see exactly where to turn up.</p>
    </div>
  </section>

  <section class="pb-faq" id="faq" aria-labelledby="faqTitle">
    <div class="pb-faq-in">
      <h2 id="faqTitle">Frequently asked questions</h2>
      <details><summary>What is PlayBuddy?</summary><p>PlayBuddy is a free website and app to find sports opponents near you, host tournaments with brackets and prizes, and score matches live.</p></details>
      <details><summary>Which sports does PlayBuddy support?</summary><p>Cricket, football, badminton, volleyball, table tennis, tennis, hockey, basketball, kabaddi and more.</p></details>
      <details><summary>How do I host a tournament?</summary><p>Create a free account, open Tournaments, add the details and prizes, accept teams, then generate the knockout bracket and score matches live.</p></details>
      <details><summary>Is there a PlayBuddy mobile app?</summary><p>Yes. Download the Android app from the home page, or add PlayBuddy to your home screen on iPhone.</p></details>
      <details><summary>Does PlayBuddy cost anything?</summary><p>No. Finding opponents, hosting tournaments and live scoring are free.</p></details>
    </div>
  </section>

  <section class="pb-get-app pb-hide-in-app" id="get-app" aria-labelledby="gaTitle">
    <div class="pb-ga-in">
      <div>
        <h2 id="gaTitle">Take PlayBuddy <em>in your pocket</em></h2>
        <p>Install the PlayBuddy app for a faster, full-screen experience — find opponents, host tournaments and score matches live, just like a real Android app.</p>
        <div class="pb-ga-btns">
          <?php if ($apkOk): ?>
            <a class="pb-btn pb-btn-lime" href="download_app.php?src=web" data-pb-apk>⬇️ Download Android app</a>
          <?php else: ?>
            <a class="pb-btn pb-btn-lime" href="#" data-pb-apk-missing aria-disabled="true" title="APK not uploaded yet">⬇️ Android app — coming soon</a>
          <?php endif; ?>
          <?php if ($playUrl): ?><a class="pb-btn pb-btn-lime" href="<?= htmlspecialchars($playUrl, ENT_QUOTES) ?>" target="_blank" rel="noopener">▶ Get it on Google Play</a><?php endif; ?>
          <?php if ($iosUrl): ?><a class="pb-btn pb-btn-lime" href="<?= htmlspecialchars($iosUrl, ENT_QUOTES) ?>" target="_blank" rel="noopener"> Download on the App Store</a><?php endif; ?>
          <button class="pb-btn pb-btn-ghost" type="button" data-pb-install>📲 Install on this device</button>
        </div>
        <ul class="pb-ga-perks"><li>⚡ Opens instantly</li><li>🔔 Full-screen, no browser bars</li><li>🏏 Live scoring</li><li>🆓 Free</li></ul>
        <p class="pb-ga-note"><?php if ($apkOk): ?>Version <?= htmlspecialchars($apkVer) ?> · Android 6.0+. After downloading, open the file and tap <b>Install</b> (allow “Install unknown apps” if asked). <?php endif; ?>iPhone: open in Safari → Share → <b>Add to Home Screen</b>.</p>
      </div>
      <div class="pb-phone" aria-hidden="true">
        <div class="pb-phone-screen">
          <img src="icons/icon-512.png" alt="" />
          <b>Play<i>Buddy</i></b>
          <small>Find · Play · Win</small>
          <div class="pb-phone-row"><span>🏏 Cricket</span><span>⚽ Football</span><span>🏸 Badminton</span></div>
        </div>
      </div>
    </div>
  </section>

  <footer class="pb-footer">
  <div class="pbf-in">
    <div>
      <div class="pbf-logo">⚽ Play<span>Buddy</span></div>
      <p>Find opponents, fill your team and run full tournaments — fixtures, brackets and scorecards — all in one place.</p>
    </div>
    <div>
      <h5>Play</h5>
      <ul><li>🔍 Find matches near you</li><li>🙋 Request to join</li><li>🏆 Host a tournament</li></ul>
    </div>
    <div>
      <h5>Tournaments</h5>
      <ul><li>🎴 Fixture cards</li><li>🌳 Knockout bracket</li><li>🧾 Live scorecards</li></ul>
    </div>
  </div>
  <div class="pbf-bar">
    <div>© <script>document.write(new Date().getFullYear())</script> PlayBuddy · Made with ❤️ for sports lovers</div>
    <div class="pbf-dev">Developed by <b>Ramakanta Gahan</b></div>
  </div>
</footer>

</div>

<div id="authModal" class="modal hidden">
  <div class="modal-content">
    <button class="modal-close" data-close aria-label="Back">&times;</button>
    <div class="auth-head"><img src="icons/icon-192.png" alt="" /><h2 id="authTitle">Create your account</h2><p id="authSub">Join PlayBuddy and find your game</p></div>
    <div class="tabs">
      <button id="tabSignup" class="tab active" type="button">Sign up</button>
      <button id="tabLogin" class="tab" type="button">Login</button>
    </div>

    <form id="signupForm">
      <input name="name" placeholder="Full name" required />
      <input name="username" placeholder="Username" required />
      <input name="email" type="email" placeholder="Email" required />
      <input name="contact" placeholder="Contact (phone)" required />
      <input name="password" type="password" placeholder="Password (min 6)" required minlength="6" />
      <input name="city" id="signupCity" placeholder="City (auto from your location)" required />
      <label class="loc-status" id="signupLocStatus">📍 Detecting your location...</label>
      <button class="btn primary lg" type="submit">Create account</button>
      <p class="hint">We'll send a verification link to your email.</p>
    </form>

    <form id="loginForm" class="hidden">
      <input name="username" placeholder="Username or email" required />
      <input name="password" type="password" placeholder="Password" required />
      <button class="btn primary lg" type="submit">Login</button>
    </form>

    <p id="authMsg" class="msg"></p>

    <div id="verifyBox" class="verify-box hidden">
      <strong>📧 Check your inbox</strong>
      We sent a verification link to <b id="verifyEmail"></b>. Click it to activate your account, then log in.
    </div>
  </div>
</div>

<script>
const API = 'api';
let myLocation = null;
const $ = (s) => document.querySelector(s);
const $$ = (s) => document.querySelectorAll(s);

/* ═══════ DUMMY PLACEHOLDER DATA (shown when DB is empty) ═══════ */
const DUMMY_MATCHES = (() => {
  const today = new Date();
  const tomorrow = new Date(today);
  tomorrow.setDate(tomorrow.getDate() + 1);
  const fmt = (d) => d.toISOString().slice(0, 10);

  return [
    {
      sport: '🏏 Cricket',
      startTime: '18:30',
      endTime: '21:00',
      match_date: fmt(tomorrow),
      city: 'Your City',
      location: 'Local Cricket Ground',
      creator_name: 'Player 1',
      player_count: 7,
      team_size: 11,
    },
    {
      sport: '⚽ Football',
      startTime: '07:00',
      endTime: '08:30',
      match_date: fmt(tomorrow),
      city: 'Your City',
      location: 'Community Turf',
      creator_name: 'Player 2',
      player_count: 9,
      team_size: 14,
    },
    {
      sport: '🏸 Badminton',
      startTime: '19:00',
      endTime: '20:30',
      match_date: fmt(tomorrow),
      city: 'Your City',
      location: 'Indoor Sports Arena',
      creator_name: 'Player 3',
      player_count: 3,
      team_size: 4,
    },
    {
      sport: '🏀 Basketball',
      startTime: '17:00',
      endTime: '18:30',
      match_date: fmt(tomorrow),
      city: 'Your City',
      location: 'City Court',
      creator_name: 'Player 4',
      player_count: 6,
      team_size: 10,
    },
  ];
})();

const DUMMY_TOURNAMENTS = (() => {
  const today = new Date();
  const nextWeek = new Date(today);
  nextWeek.setDate(nextWeek.getDate() + 7);
  const weekAfter = new Date(today);
  weekAfter.setDate(weekAfter.getDate() + 9);
  const fmt = (d) => d.toISOString().slice(0, 10);

  return [
    {
      title: 'Summer Cricket Cup',
      sport: '🏏 Cricket',
      city: 'Your City',
      location: 'Main Stadium',
      start_date: fmt(nextWeek),
      end_date: fmt(weekAfter),
      teams_joined: 5,
      max_teams: 8,
      entry_fee: 2000,
      prize_winner: 50000,
      prize_runner: 25000,
      host_name: 'Tournament Host',
    },
    {
      title: 'Football 5v5 League',
      sport: '⚽ Football',
      city: 'Your City',
      location: 'Central Arena',
      start_date: fmt(nextWeek),
      end_date: null,
      teams_joined: 6,
      max_teams: 12,
      entry_fee: 1500,
      prize_winner: 30000,
      prize_runner: 15000,
      host_name: 'Tournament Host',
    },
    {
      title: 'Open Badminton Championship',
      sport: '🏸 Badminton',
      city: 'Your City',
      location: 'Indoor Complex',
      start_date: fmt(nextWeek),
      end_date: fmt(weekAfter),
      teams_joined: 10,
      max_teams: 16,
      entry_fee: 500,
      prize_winner: 10000,
      prize_runner: 5000,
      host_name: 'Tournament Host',
    },
  ];
})();

/* ═══════ AUTO REDIRECT IF LOGGED IN ═══════ */
(async () => {
  try {
    const res = await fetch(API + '/me.php');
    if (!res.ok) return;
    // ?home=1 → the logo / website-home link: stay on the home page and show an "Open app" button instead of redirecting
    if (!/[?&]home=1/.test(location.search)) { location.href = 'dashboard.php'; return; }
    const open = '<a class="btn primary" href="dashboard.php">Open app →</a>';
    const n = document.getElementById('navAuth'); if (n) n.innerHTML = open;
    const m = document.getElementById('menuAuth'); if (m) m.firstElementChild && (m.innerHTML = '<a class="btn primary" href="dashboard.php" style="text-align:center">Open app →</a><div>Developed by <b style="color:#d6f23b">Ramakanta Gahan</b></div>');
  } catch (e) {}
})();

/* ═══════ LOAD STATS + MARQUEES ═══════ */
(async () => {
  try {
    const res = await fetch(API + '/public_stats.php');
    if (res.ok) {
      const data = await res.json();
      animateCount($('#statUsers'), data.users);
      animateCount($('#statMatches'), data.matches);
      animateCount($('#statPlayers'), data.players);
    }
  } catch (e) {}

  try {
    const res = await fetch(API + '/public_matches.php');
    if (res.ok) renderMarquee(await res.json());
    else renderMarquee([]);
  } catch (e) { renderMarquee([]); }

  try {
    const res = await fetch(API + '/public_tournaments.php');
    if (res.ok) renderTournamentMarquee(await res.json());
    else renderTournamentMarquee([]);
  } catch (e) { renderTournamentMarquee([]); }
})();

/* ═══════ COUNT-UP ANIMATION ═══════ */
function animateCount(el, target) {
  if (!el) return;
  const duration = 1400;
  const start = performance.now();
  function step(now) {
    const t = Math.min((now - start) / duration, 1);
    const eased = 1 - Math.pow(1 - t, 3);
    el.textContent = Math.floor(target * eased).toLocaleString();
    if (t < 1) requestAnimationFrame(step);
    else el.textContent = target.toLocaleString();
  }
  requestAnimationFrame(step);
}

/* ═══════ MATCHES MARQUEE ═══════ */
function renderMarquee(matches) {
  const inner = $('#marqueeInner');
  const real = Array.isArray(matches) ? matches : [];
  const useDummy = real.length === 0;
  const source = useDummy ? DUMMY_MATCHES : real;

  const buildCards = () => source.map(m => {
    let emoji = '🏅', sportName = m.sport || 'Sport';
    const m1 = sportName.match(/^([\p{Emoji}]+)\s*(.*)$/u);
    if (m1) { emoji = m1[1]; sportName = m1[2] || sportName; }

    const playerCount = Number(m.player_count || 0);
    const teamSize = Number(m.team_size || 1);
    const pct = Math.min(100, Math.round((playerCount / teamSize) * 100));

    const sampleTag = useDummy ? '<span class="chip sample">Sample</span>' : '';

    return `
      <article class="marquee-card ${useDummy ? 'dummy' : ''}">
        <h4>${emoji} ${escape(sportName)}</h4>
        <div class="chips">
          ${sampleTag}
          <span class="chip time">⏰ ${escape(m.startTime)} – ${escape(m.endTime)}</span>
          <span class="chip date">📅 ${escape(m.match_date)}</span>
          <span class="chip city">🏙️ ${escape(m.city)}</span>
        </div>
        <p><strong>📍</strong> ${escape(m.location)}</p>
        <p><strong>👤</strong> ${escape(m.creator_name)} · <strong>👥</strong> ${playerCount}/${teamSize}</p>
        <div class="mini-progress"><div style="width:${pct}%"></div></div>
      </article>`;
  }).join('');

  const cardsHtml = buildCards();
  const duration = Math.max(25, source.length * 4);

  inner.innerHTML = `
    <div class="marquee-group">${cardsHtml}</div>
    <div class="marquee-group" aria-hidden="true">${cardsHtml}</div>
  `;
  inner.style.animationDuration = duration + 's';
}

/* ═══════ TOURNAMENTS MARQUEE ═══════ */
function renderTournamentMarquee(tournaments) {
  const inner = $('#tournMarqueeInner');
  const real = Array.isArray(tournaments) ? tournaments : [];
  const useDummy = real.length === 0;
  const source = useDummy ? DUMMY_TOURNAMENTS : real;

  const buildCards = () => source.map(t => {
    let emoji = '🏆', sportName = t.sport || 'Sport';
    const m1 = sportName.match(/^([\p{Emoji}]+)\s*(.*)$/u);
    if (m1) { emoji = m1[1]; sportName = m1[2] || sportName; }

    const teamsJoined = Number(t.teams_joined || 0);
    const maxTeams = Number(t.max_teams || 1);
    const pct = Math.min(100, Math.round((teamsJoined / maxTeams) * 100));
    const isFull = teamsJoined >= maxTeams;

    const entryFee = t.entry_fee > 0 ? '₹' + Number(t.entry_fee).toLocaleString() : 'Free';
    const winner = t.prize_winner > 0 ? '₹' + Number(t.prize_winner).toLocaleString() : '—';
    const runner = t.prize_runner > 0 ? '₹' + Number(t.prize_runner).toLocaleString() : '—';

    const sampleTag = useDummy ? '<span class="chip sample">Sample</span>' : '';

    return `
      <article class="marquee-card ${useDummy ? 'dummy' : ''}">
        <div class="tm-strip ${t.image ? 'has-img' : ''}" ${t.image ? `style="background:linear-gradient(180deg,rgba(10,11,36,.15),rgba(10,11,36,.8)),url('${escape(tImg(t))}') center/cover;min-height:120px;display:flex;flex-direction:column;justify-content:flex-end"` : ''}>
          <div class="tm-title">${emoji} ${escape(t.title)}</div>
          <div class="tm-sport">${escape(sportName)} · ${escape(t.city)}</div>
        </div>

        <div class="chips">
          ${sampleTag}
          <span class="chip date">📅 ${escape(t.start_date)}${t.end_date ? ' → ' + escape(t.end_date) : ''}</span>
          <span class="chip city">💰 ${entryFee}</span>
          ${isFull ? '<span class="chip full">FULL</span>' : ''}
        </div>

        <p><strong>📍</strong> ${escape(t.location)}</p>

        <div class="tm-prizes">
          <div class="tm-prize">
            <div class="tp-label">🥇 Winner</div>
            <div class="tp-value">${winner}</div>
          </div>
          <div class="tm-prize silver">
            <div class="tp-label">🥈 Runner-up</div>
            <div class="tp-value">${runner}</div>
          </div>
        </div>

        ${!useDummy && t.id ? `<p style="margin:.4rem 0"><a href="tournament.php?id=${encodeURIComponent(t.id)}" style="font-weight:800;color:var(--court)">View details →</a></p>` : ''}
        <div class="tm-slots">
          <span>Teams registered</span>
          <span class="ts-count">${teamsJoined} / ${maxTeams}</span>
        </div>
        <div class="tm-bar"><div style="width:${pct}%"></div></div>

        <div class="tm-host">👤 Host: <strong>${escape(t.host_name)}</strong></div>
      </article>`;
  }).join('');

  const cardsHtml = buildCards();
  const duration = Math.max(30, source.length * 5);

  inner.innerHTML = `
    <div class="marquee-group">${cardsHtml}</div>
    <div class="marquee-group" aria-hidden="true">${cardsHtml}</div>
  `;
  inner.style.animationDuration = duration + 's';
}

/* ═══════ HELPERS ═══════ */
function tImg(t) { return t && t.image ? 'api/tournament_image.php?id=' + encodeURIComponent(t.id) + '&v=' + encodeURIComponent(String(t.image).split('/').pop().split('?').pop()) : ''; }
function escape(s) {
  return String(s == null ? '' : s).replace(/[&<>"']/g, (c) =>
    ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

function getLocation() {
  return new Promise((resolve) => {
    if (!navigator.geolocation) return resolve(null);
    navigator.geolocation.getCurrentPosition(
      (pos) => resolve({ lat: pos.coords.latitude, lng: pos.coords.longitude }),
      () => resolve(null),
      { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
    );
  });
}

async function reverseGeocode(lat, lng) {
  try {
    const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lng}&zoom=10`, { headers: { 'Accept': 'application/json' } });
    const data = await res.json();
    const a = data.address || {};
    return a.city || a.town || a.village || a.county || a.state || '';
  } catch { return ''; }
}

/* ═══════ AUTH MODAL ═══════ */
$$('[data-open]').forEach(btn => btn.onclick = () => openAuth(btn.dataset.open));
function openAuth(mode) {
  $('#authModal').classList.remove('hidden');
  $('#verifyBox').classList.add('hidden');
  if (mode === 'login') switchTab('login');
  else { switchTab('signup'); detectSignupLocation(); }
}
function switchTab(which) {
  const login = which === 'login';
  $('#loginForm').classList.toggle('hidden', !login);
  $('#signupForm').classList.toggle('hidden', login);
  $('#tabLogin').classList.toggle('active', login);
  $('#tabSignup').classList.toggle('active', !login);
  $('#authMsg').textContent = '';
  const t = $('#authTitle'), sub = $('#authSub');
  if (t) t.textContent = login ? 'Welcome back' : 'Create your account';
  if (sub) sub.textContent = login ? 'Log in to find games and manage your tournaments' : 'Join PlayBuddy and find your game';
}
$('#tabSignup').onclick = () => switchTab('signup');
$('#tabLogin').onclick = () => switchTab('login');

$$('[data-close]').forEach(el => el.onclick = (e) => e.target.closest('.modal').classList.add('hidden'));
$$('.modal').forEach(m => m.onclick = (e) => { if (e.target === m) m.classList.add('hidden'); });

async function detectSignupLocation() {
  const el = $('#signupLocStatus');
  el.textContent = '📍 Detecting your location...';
  el.className = 'loc-status';
  const loc = await getLocation();
  if (loc) {
    myLocation = loc;
    const city = await reverseGeocode(loc.lat, loc.lng);
    if (city && !$('#signupCity').value) $('#signupCity').value = city;
    el.textContent = city ? `📍 Location: ${city}` : `📍 Got GPS: ${loc.lat.toFixed(3)}, ${loc.lng.toFixed(3)}`;
    el.className = 'loc-status ok';
  } else {
    el.textContent = '📍 Location unavailable — enter city manually';
    el.className = 'loc-status err';
  }
}

/* ═══════ SIGNUP ═══════ */
$('#signupForm').onsubmit = async (e) => {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  if (myLocation) { data.latitude = myLocation.lat; data.longitude = myLocation.lng; }
  const res = await fetch(API + '/signup.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data)
  });
  const json = await res.json();
  if (!res.ok) return showMsg('#authMsg', json.error, true);
  $('#signupForm').classList.add('hidden');
  $('#tabSignup').classList.add('hidden');
  $('#tabLogin').classList.add('hidden');
  $('#verifyEmail').textContent = json.email;
  $('#verifyBox').classList.remove('hidden');
};

/* ═══════ LOGIN ═══════ */
$('#loginForm').onsubmit = async (e) => {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  const loc = await getLocation();
  if (loc) { data.latitude = loc.lat; data.longitude = loc.lng; }
  const res = await fetch(API + '/login.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data)
  });
  const json = await res.json();
  if (!res.ok) return showMsg('#authMsg', json.error, true);
  location.href = 'dashboard.php';
};

function showMsg(sel, text, isError = false) {
  const el = $(sel);
  el.textContent = text;
  el.className = 'msg' + (isError ? ' error' : ' success');
  if (!isError) setTimeout(() => { el.textContent = ''; }, 4000);
}
</script>
<script src="<?= pb_asset('pb-app.js') ?>"></script>
</body>
</html>