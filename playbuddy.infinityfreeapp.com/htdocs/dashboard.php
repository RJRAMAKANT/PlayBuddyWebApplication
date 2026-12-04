<?php
require_once __DIR__ . '/helpers.php';
$apkPath = defined('APK_PATH') ? APK_PATH : 'downloads/PlayBuddy.apk';
require_once __DIR__ . '/api/app_lib.php';
$apkOk = pb_latest_version() ? true : (preg_match('#^https?://#i', $apkPath) || is_file(__DIR__ . '/' . $apkPath));
?>
<!DOCTYPE html>
<html lang="en" data-page="dash">
<head>
<meta charset="UTF-8" />
<meta name="pb-build" content="<?= pb_build_id() ?>" />
<meta name="robots" content="noindex,nofollow" />
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
<meta name="theme-color" content="#0b0d26" />
<meta name="mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-capable" content="yes" />
<link rel="manifest" href="manifest.webmanifest" />
<link rel="apple-touch-icon" href="icons/apple-touch-icon.png" />
<script>(function(){try{var t=localStorage.getItem('pb_theme');if(t!=='light'&&t!=='dark')t=matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light';document.documentElement.setAttribute('data-theme',t)}catch(e){document.documentElement.setAttribute('data-theme','dark')}})();</script>
<title>Dashboard — PlayBuddy</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700;12..96,800&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<style>
/* PlayBuddy — "Night Court" theme. Drop-in replacement for the <style> block in dashboard.php.
   Same class names + same CSS variable names, so your JS and markup keep working untouched. */
:root {
  --court: #8b6cff;            /* electric violet (primary) */
  --court-deep: #6a48f0;
  --court-pale: rgba(139,108,255,.16);
  --ball: #d6f23b;             /* tennis-ball lime: distance, success moments */
  --ball-deep: #aac71a;
  --turf: #2ee6a6;
  --chalk: #0b0d26;            /* page */
  --paper: #14173f;            /* surfaces */
  --raise: #1c2054;
  --ink: #f1f2ff;
  --muted: #9b9fcb;
  --line: rgba(255,255,255,.09);
  --danger: #ff5a7a;
  --ok: #2ee6a6;
  --warning: #ffb02e;
  --gold: #ffb02e;
  --r-sm: 12px; --r-md: 18px; --r-lg: 26px;
  --shadow: 0 1px 0 rgba(255,255,255,.05) inset, 0 18px 40px -22px rgba(0,0,0,.8);
  --shadow-lg: 0 40px 80px -24px rgba(0,0,0,.85);
  --font-display: "Bricolage Grotesque", system-ui, sans-serif;
  --font-body: "Manrope", system-ui, sans-serif;
  color-scheme: dark;
}
*, *::before, *::after { box-sizing: border-box; }
html { scroll-behavior: smooth; }
body {
  margin: 0; font: 400 16px/1.55 var(--font-body); color: var(--ink);
  background: var(--chalk); -webkit-font-smoothing: antialiased; min-height: 100vh;
}
/* floodlights + painted court lines behind everything */
body::before {
  content: ""; position: fixed; inset: 0; z-index: -1; pointer-events: none;
  background:
    radial-gradient(60vw 40vw at 85% -10%, rgba(139,108,255,.38), transparent 60%),
    radial-gradient(50vw 40vw at -10% 10%, rgba(214,242,59,.12), transparent 60%),
    radial-gradient(circle at 50% 118%, transparent 0 22vw, rgba(255,255,255,.05) 22vw calc(22vw + 2px), transparent calc(22vw + 2px)),
    linear-gradient(rgba(255,255,255,.035) 1px, transparent 1px) 0 0 / 100% 120px;
}
h1, h2, h3, h4 { font-family: var(--font-display); line-height: 1.1; margin: 0; letter-spacing: -.02em; }
p { margin: 0; }
.hidden { display: none !important; }
:focus-visible { outline: 2px solid var(--ball); outline-offset: 2px; }

/* buttons */
.btn {
  font: 700 .92rem var(--font-body); display: inline-flex; align-items: center; justify-content: center; gap: .5rem;
  padding: .7rem 1.2rem; border-radius: 999px; border: 1px solid var(--line);
  background: rgba(255,255,255,.05); color: var(--ink); cursor: pointer; text-decoration: none;
  transition: transform .15s ease, box-shadow .2s ease, background .2s ease, border-color .2s ease;
}
.btn:hover { transform: translateY(-2px); border-color: rgba(255,255,255,.25); background: rgba(255,255,255,.1); }
.btn:active { transform: scale(.97); }
.btn.primary, .btn.map-btn {
  background: linear-gradient(135deg, #9b7dff, #6a48f0); border-color: transparent; color: #fff;
  box-shadow: 0 10px 24px -10px rgba(139,108,255,.9);
}
.btn.primary:hover, .btn.map-btn:hover { background: linear-gradient(135deg, #ad93ff, #7a5bff); box-shadow: 0 14px 30px -10px rgba(139,108,255,1); }
.btn.ghost { background: transparent; }
.btn.small { padding: .45rem .95rem; font-size: .82rem; }
.btn.lg { padding: .95rem 1.7rem; }
.btn:disabled { opacity: .5; cursor: not-allowed; transform: none; }
.btn.danger { background: rgba(255,90,122,.14); border-color: rgba(255,90,122,.4); color: #ff8da5; }
.btn.danger:hover { background: var(--danger); color: #fff; }
.btn.success { background: var(--ball); border-color: var(--ball); color: #12143a; }
.btn.success:hover { background: #e4ff4d; }
.btn.gold { background: linear-gradient(135deg, #ffc24d, #f08a00); border-color: transparent; color: #2a1800; }
.btn.wa-btn { background: #25D366; border-color: #25D366; color: #06240f; }

/* inputs */
input, select, textarea {
  width: 100%; font: 500 .94rem var(--font-body); color: var(--ink);
  background: rgba(255,255,255,.05); border: 1px solid var(--line); border-radius: var(--r-sm);
  padding: .78rem .95rem; transition: border-color .15s, box-shadow .15s, background .15s;
}
select option { background: #14173f; color: var(--ink); }
textarea { resize: vertical; min-height: 84px; }
input::placeholder, textarea::placeholder { color: #6f74a6; }
input:focus, select:focus, textarea:focus {
  outline: none; background: rgba(255,255,255,.08); border-color: var(--court);
  box-shadow: 0 0 0 4px rgba(139,108,255,.22);
}
.logo { font-family: var(--font-display); font-weight: 800; font-size: 1.45rem; letter-spacing: -.03em; }

/* nav */
.app-nav {
  position: sticky; top: 0; z-index: 40; display: flex; align-items: center; justify-content: space-between;
  padding: .75rem clamp(1rem, 4vw, 2.5rem);
  background: rgba(11,13,38,.72); backdrop-filter: blur(18px) saturate(1.4);
  border-bottom: 1px solid var(--line);
}
.app-nav .logo { color: var(--ink); }
.nav-actions { position: relative; display: flex; gap: .6rem; align-items: center; }
.bell-wrap { position: relative; }
.bell-btn {
  position: relative; width: 42px; height: 42px; border-radius: 50%; border: 1px solid var(--line);
  background: rgba(255,255,255,.05); cursor: pointer; display: grid; place-items: center; font-size: 1.05rem; transition: all .2s;
}
.bell-btn:hover { background: var(--court-pale); border-color: var(--court); }
.bell-btn .badge {
  position: absolute; top: -4px; right: -4px; min-width: 20px; height: 20px; padding: 0 .3rem;
  background: var(--danger); color: #fff; border-radius: 999px; font-size: .7rem; font-weight: 800;
  display: grid; place-items: center; border: 2px solid var(--chalk); animation: pulse-bell 2s infinite;
}
@keyframes pulse-bell { 0%,100% { transform: scale(1); } 50% { transform: scale(1.12); } }

.notif-panel {
  position: absolute; top: calc(100% + .6rem); right: 0; width: 360px; max-width: 90vw; max-height: 480px; overflow-y: auto;
  background: var(--paper); border: 1px solid var(--line); border-radius: var(--r-md); box-shadow: var(--shadow-lg);
  z-index: 50; animation: menuIn .25s cubic-bezier(.2,1.2,.4,1);
}
.notif-panel .notif-head {
  padding: 1rem 1.2rem .7rem; border-bottom: 1px solid var(--line); display: flex; justify-content: space-between; align-items: center;
  position: sticky; top: 0; background: var(--paper); z-index: 2;
}
.notif-panel .notif-head h3 { font-size: 1rem; }
.notif-panel .mark-read { font-size: .78rem; font-weight: 700; color: var(--ball); background: transparent; border: none; cursor: pointer; }
.notif-panel .mark-read:hover { text-decoration: underline; }
.notif-item { padding: .85rem 1.2rem; border-bottom: 1px solid var(--line); display: flex; gap: .7rem; transition: background .2s; cursor: pointer; }
.notif-item:hover { background: rgba(255,255,255,.04); }
.notif-item.unread { background: rgba(139,108,255,.14); box-shadow: inset 3px 0 0 var(--court); }
.notif-item .notif-icon { font-size: 1.2rem; flex-shrink: 0; }
.notif-item .notif-text { font-size: .88rem; line-height: 1.4; }
.notif-item .notif-time { font-size: .72rem; color: var(--muted); margin-top: .25rem; }
.notif-empty { padding: 2rem 1rem; text-align: center; color: var(--muted); font-size: .9rem; }

.user-chip {
  display: inline-flex; align-items: center; gap: .55rem; padding: .35rem .9rem .35rem .4rem;
  background: rgba(255,255,255,.05); border: 1px solid var(--line); border-radius: 999px; cursor: pointer;
  font: 700 .88rem var(--font-body); color: var(--ink); transition: all .2s;
}
.user-chip:hover { border-color: var(--court); background: var(--court-pale); }
.user-chip .avatar {
  width: 30px; height: 30px; border-radius: 50%; display: grid; place-items: center;
  background: linear-gradient(135deg, var(--ball), #7ee08a); color: #12143a; font-size: .85rem; font-weight: 800;
}
.user-chip .chev { font-size: .7rem; color: var(--muted); }
.user-menu {
  position: absolute; top: calc(100% + .6rem); right: 0; min-width: 240px; padding: .5rem; z-index: 50;
  background: var(--paper); border: 1px solid var(--line); border-radius: var(--r-md); box-shadow: var(--shadow-lg);
  animation: menuIn .25s cubic-bezier(.2,1.2,.4,1);
}
@keyframes menuIn { from { opacity: 0; transform: translateY(-8px) scale(.95); } to { opacity: 1; transform: none; } }
.menu-header { padding: .75rem .9rem; border-bottom: 1px solid var(--line); margin-bottom: .35rem; }
.menu-header .name { font-weight: 800; font-size: .95rem; }
.menu-header .email { font-size: .78rem; color: var(--muted); }
.menu-item {
  display: flex; align-items: center; gap: .8rem; width: 100%; padding: .65rem .9rem; text-align: left;
  border: none; background: transparent; border-radius: 10px; font: 600 .9rem var(--font-body); color: var(--ink);
  cursor: pointer; transition: all .15s; text-decoration: none;
}
.menu-item:hover { background: var(--court-pale); color: #fff; }
.menu-divider { height: 1px; background: var(--line); margin: .35rem 0; }

/* hero (optional markup: <header class="hero">…</header>) */
.hero { max-width: 1200px; margin: 0 auto; padding: 2.2rem clamp(1rem, 4vw, 2.5rem) 0; }
.hero h1 { font-size: clamp(2rem, 5.5vw, 3.6rem); font-weight: 800; letter-spacing: -.035em; }
.hero p { color: var(--muted); margin-top: .6rem; max-width: 46ch; }

/* tabs: segmented control */
.tab-bar {
  max-width: 1200px; margin: 1.4rem auto 0; padding: 0 clamp(1rem, 4vw, 2.5rem);
  display: flex; gap: .4rem; overflow-x: auto; scrollbar-width: none;
}
.tab-bar::-webkit-scrollbar { display: none; }
.tab-btn {
  font: 700 .9rem var(--font-body); padding: .65rem 1.15rem; border-radius: 999px; white-space: nowrap;
  background: rgba(255,255,255,.04); border: 1px solid var(--line); color: var(--muted); cursor: pointer;
  display: inline-flex; align-items: center; gap: .45rem; transition: all .2s;
}
.tab-btn:hover { color: #fff; border-color: rgba(255,255,255,.25); }
.tab-btn.active {
  color: #12143a; background: var(--ball); border-color: var(--ball);
  box-shadow: 0 0 0 4px rgba(214,242,59,.14), 0 12px 30px -10px rgba(214,242,59,.7);
}
.tab-btn .tab-count { background: rgba(255,255,255,.1); color: var(--ink); font-size: .72rem; padding: .08rem .5rem; border-radius: 999px; font-weight: 800; }
.tab-btn.active .tab-count { background: #12143a; color: var(--ball); }

.container { max-width: 1200px; margin: 0 auto; padding: 1.25rem clamp(1rem, 4vw, 2.5rem) 4rem; display: grid; gap: 1.25rem; }
.tab-panel { display: none; }
.tab-panel.active { display: grid; gap: 1.25rem; grid-template-columns: 1fr; }
@media (min-width: 1000px) {
  .tab-panel.active.panel-split { grid-template-columns: minmax(340px, 400px) 1fr; grid-template-areas: "create find"; align-items: start; }
  .tab-panel.active.panel-split > .card:nth-child(1) { grid-area: create; position: sticky; top: 5rem; }
  .tab-panel.active.panel-split > .card:nth-child(2) { grid-area: find; }
}

/* cards */
.card {
  background: linear-gradient(180deg, rgba(255,255,255,.055), rgba(255,255,255,.02));
  border: 1px solid var(--line); border-radius: var(--r-lg); padding: clamp(1.1rem, 2.5vw, 1.8rem);
  box-shadow: var(--shadow); backdrop-filter: blur(10px);
}
.card h2 { font-size: 1.45rem; margin-bottom: 1.1rem; display: flex; align-items: center; gap: .6rem; flex-wrap: wrap; }
.card h2 .refresh-btn {
  margin-left: auto; padding: .4rem .9rem; background: rgba(255,255,255,.05); border: 1px solid var(--line);
  border-radius: 999px; cursor: pointer; font: 700 .78rem var(--font-body); color: var(--muted);
  display: inline-flex; align-items: center; gap: .35rem; transition: all .2s;
}
.card h2 .refresh-btn:hover { background: var(--court-pale); color: #fff; border-color: var(--court); }
.card h2 .refresh-btn.spin .icon { animation: spin 1s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

.grid { display: grid; grid-template-columns: 1fr 1fr; gap: .7rem; }
.grid .full { grid-column: 1 / -1; }
.grid .btn { margin-top: .3rem; padding: .95rem; grid-column: 1 / -1; font-size: 1rem; }
.grid label { color: var(--muted) !important; }
.msg { min-height: 1.3rem; margin-top: .8rem; font-size: .9rem; font-weight: 600; }
.msg.error { color: var(--danger); } .msg.success { color: var(--ok); }

.filters { display: grid; gap: .6rem; margin-bottom: 1.2rem; grid-template-columns: 1fr; }
@media (min-width: 640px) { .filters { grid-template-columns: 1fr 1fr 1fr auto; } }
.nearby-badge {
  font: 700 .74rem var(--font-body); padding: .3rem .75rem; border-radius: 999px;
  background: rgba(46,230,166,.12); color: var(--turf); border: 1px solid rgba(46,230,166,.35);
}
.nearby-badge:empty { display: none; }

/* match tickets */
.match-list { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); }
.match-list > article {
  position: relative; display: flex; flex-direction: column; gap: .5rem; overflow: hidden;
  padding: 1.2rem 1.2rem 1.2rem 1.6rem; border-radius: var(--r-md);
  background: linear-gradient(160deg, var(--raise), var(--paper) 70%);
  border: 1px solid var(--line);
  transition: transform .2s ease, border-color .2s ease, box-shadow .25s ease;
}
.match-list > article::before {
  content: ""; position: absolute; left: 0; top: 0; bottom: 0; width: 6px;
  background: linear-gradient(180deg, var(--court), var(--ball));
}
.match-list > article::after {  /* soft glow in the corner */
  content: ""; position: absolute; right: -60px; top: -60px; width: 160px; height: 160px; border-radius: 50%;
  background: radial-gradient(closest-side, rgba(139,108,255,.28), transparent); pointer-events: none;
}
.match-list > article:hover { transform: translateY(-4px); border-color: rgba(139,108,255,.6); box-shadow: 0 24px 50px -24px rgba(139,108,255,.65); }
.match-list h4 { font-size: 1.3rem; display: flex; align-items: center; gap: .5rem; }
.match-list p { color: var(--muted); font-size: .9rem; }
.match-list p strong { color: var(--ink); }

.chips { display: flex; flex-wrap: wrap; gap: .35rem; margin-bottom: .35rem; }
.chip {
  display: inline-flex; align-items: center; gap: .3rem; font: 700 .72rem var(--font-body);
  padding: .28rem .65rem; border-radius: 999px; border: 1px solid transparent;
}
.chip.time { background: rgba(139,108,255,.18); color: #c4b5ff; border-color: rgba(139,108,255,.4); }
.chip.date { background: rgba(255,90,170,.14); color: #ff9bd0; border-color: rgba(255,90,170,.35); }
.chip.city { background: rgba(60,200,255,.12); color: #7fdcff; border-color: rgba(60,200,255,.3); }
.chip.full { background: rgba(255,90,122,.16); color: #ff8da5; border-color: rgba(255,90,122,.4); }
.chip.dist { background: var(--ball); color: #12143a; border-color: var(--ball); box-shadow: 0 0 18px -2px rgba(214,242,59,.55); }
.chip.status-pending { background: rgba(255,176,46,.14); color: #ffc766; border-color: rgba(255,176,46,.4); }
.chip.status-accepted { background: rgba(46,230,166,.14); color: var(--turf); border-color: rgba(46,230,166,.4); }
.chip.status-rejected { background: rgba(255,90,122,.14); color: #ff8da5; border-color: rgba(255,90,122,.4); }
.chip.gold { background: rgba(255,176,46,.16); color: var(--gold); border-color: rgba(255,176,46,.4); }
.chip.silver { background: rgba(255,255,255,.08); color: #cbd5e1; border-color: rgba(255,255,255,.2); }

.player-progress { margin: .35rem 0 .5rem; }
.player-progress .bar { height: 8px; background: rgba(255,255,255,.08); border-radius: 999px; overflow: hidden; }
.player-progress .fill {
  height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--court), var(--ball));
  box-shadow: 0 0 14px rgba(214,242,59,.5); transition: width .7s cubic-bezier(.4,0,.2,1);
}
.player-progress .label { display: flex; justify-content: space-between; font-size: .78rem; font-weight: 700; color: var(--muted); margin-bottom: .35rem; }
.player-progress .label .count { color: var(--ink); }

.map-actions { display: flex; gap: .5rem; margin-top: .4rem; flex-wrap: wrap; }
.map-actions .btn { flex: 1; min-width: 130px; }
.request-item { background: rgba(255,176,46,.09); border-left: 3px solid var(--warning); padding: .75rem; border-radius: 10px; margin-top: .5rem; font-size: .85rem; }
.request-item .actions { margin-top: .5rem; display: flex; gap: .4rem; flex-wrap: wrap; }
.match-actions { display: flex; gap: .5rem; margin-top: .6rem; flex-wrap: wrap; align-items: center; }

.empty-state {
  grid-column: 1 / -1; text-align: center; padding: 3rem 1.5rem; color: var(--muted);
  border: 1.5px dashed rgba(255,255,255,.16); border-radius: var(--r-lg); background: rgba(255,255,255,.02);
}
.empty-state .icon { font-size: 3rem; margin-bottom: .5rem; }
.empty-state h3 { color: var(--ink); margin-bottom: .35rem; }

.skeleton-card { height: 280px; background: var(--paper); border: 1px solid var(--line); border-radius: var(--r-md); overflow: hidden; position: relative; }
.skeleton-card::before { content: ''; position: absolute; inset: 0; background: linear-gradient(90deg, transparent, rgba(255,255,255,.07), transparent); animation: shimmer 1.5s infinite; }
.skeleton-card::after {
  content: ''; position: absolute; inset: 0;
  background:
    linear-gradient(rgba(255,255,255,.08) 0 0) 1.4rem 1rem / 60% 14px no-repeat,
    linear-gradient(rgba(255,255,255,.08) 0 0) 1.4rem 2.5rem / 40% 12px no-repeat,
    linear-gradient(rgba(255,255,255,.08) 0 0) 1.4rem 4.5rem / 80% 12px no-repeat,
    linear-gradient(rgba(255,255,255,.08) 0 0) 1.4rem 6rem / 50% 12px no-repeat;
}
@keyframes shimmer { from { transform: translateX(-100%); } to { transform: translateX(100%); } }

/* modals */
.modal {
  position: fixed; inset: 0; z-index: 100; display: grid; place-items: center; padding: 1rem; overflow-y: auto;
  background: rgba(5,6,24,.72); backdrop-filter: blur(8px); animation: fade .2s ease both;
}
.modal.hidden { display: none !important; }
.modal-content {
  position: relative; width: 100%; max-width: 440px; margin: auto; padding: 1.8rem;
  background: linear-gradient(180deg, #1b1f55, #12153a); border: 1px solid rgba(255,255,255,.12);
  border-radius: var(--r-lg); box-shadow: 0 50px 100px -30px rgba(0,0,0,.9), 0 0 80px -30px rgba(139,108,255,.6);
  animation: pop .35s cubic-bezier(.2,1.2,.4,1) both;
}
.modal-content.wide { max-width: 720px; }
.modal-content h3 { font-size: 1.5rem; margin-bottom: 1rem; padding-right: 2rem; }
.modal-content > input, .modal-content > textarea { margin-bottom: .7rem; }
.modal-close {
  position: absolute; top: .9rem; right: .9rem; width: 36px; height: 36px; border-radius: 50%;
  border: 1px solid var(--line); background: rgba(255,255,255,.06); color: var(--ink); font-size: 1.4rem; line-height: 1; cursor: pointer;
  transition: transform .2s, background .2s;
}
.modal-close:hover { background: var(--court-pale); transform: rotate(90deg); }
.modal-actions { display: flex; justify-content: flex-end; gap: .6rem; margin-top: .5rem; flex-wrap: wrap; }
@keyframes fade { from { opacity: 0; } to { opacity: 1; } }
@keyframes pop { from { opacity: 0; transform: translateY(18px) scale(.96); } to { opacity: 1; transform: none; } }


/* ===== PlayBuddy tournaments: fixture card + bracket ===== */
.fixture-list { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); margin-bottom: 1.4rem; }
.fixture-head { grid-column: 1 / -1; display: flex; align-items: baseline; gap: .7rem; flex-wrap: wrap; font: 800 1.05rem var(--font-display); }
.fixture-head span { font: 600 .78rem var(--font-body); color: var(--muted); }
.fixture { position: relative; overflow: hidden; border-radius: var(--r-md); padding: 1.1rem 1.1rem 1rem; color: #fff;
  background: radial-gradient(120% 90% at 100% 0%, rgba(255,176,46,.28), transparent 55%), linear-gradient(160deg, #241a5e 0%, #14173f 70%);
  border: 1px solid rgba(255,176,46,.55); box-shadow: 0 24px 50px -26px rgba(255,176,46,.55); transition: transform .2s; }
.fixture:hover { transform: translateY(-4px); }
.fixture::before { content: ''; position: absolute; inset: 0; background: repeating-linear-gradient(135deg, transparent 0 22px, rgba(255,255,255,.04) 22px 23px); pointer-events: none; }
.fixture-ribbon { position: relative; display: inline-block; font: 800 .66rem var(--font-body); letter-spacing: .16em; padding: .28rem .7rem; border-radius: 999px; background: linear-gradient(90deg,#ffb02e,#ff7a3d); color: #2a1500; margin-bottom: .8rem; }
.fixture-main { position: relative; display: flex; gap: .8rem; align-items: center; }
.fixture-emoji { font-size: 2.4rem; filter: drop-shadow(0 6px 12px rgba(0,0,0,.5)); }
.fixture-title { font-size: 1.35rem; line-height: 1.1; }
.fixture-host { font-size: .85rem; color: #d9dcff; margin-top: .25rem; }
.fixture-host strong { color: var(--gold); }
.fixture-dates { position: relative; display: flex; align-items: center; gap: .6rem; margin: .9rem 0 .6rem; font: 700 .85rem var(--font-body); }
.fixture-dates span { background: rgba(255,255,255,.1); padding: .3rem .7rem; border-radius: 10px; }
.fixture .chips { position: relative; }
.fixture .prizes { position: relative; display: flex; gap: .5rem; flex-wrap: wrap; margin: .4rem 0 .6rem; }
.fixture .prizes .chip { background: rgba(0,0,0,.28); color: #fff; border-color: rgba(255,255,255,.25); }
.fixture .match-actions { position: relative; margin-top: .7rem; }
.fixture .bar { height: 7px; border-radius: 99px; background: rgba(255,255,255,.12); overflow: hidden; position: relative; margin-top: .3rem; }
.fixture .bar .fill { height: 100%; background: linear-gradient(90deg,#ffb02e,#ff7a3d); }
.fixture .slots-line { position: relative; display: flex; justify-content: space-between; font-size: .78rem; color: #d9dcff; }

.champ-banner { border-radius: 16px; padding: 1rem 1.2rem; margin: 0 0 1rem; display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;
  background: linear-gradient(135deg, rgba(255,176,46,.28), rgba(255,122,61,.18)); border: 1px solid rgba(255,176,46,.55); }
.champ-banner .big { font: 800 1.25rem var(--font-display); color: var(--gold); }
.champ-banner small { display: block; color: var(--muted); font-weight: 600; }

.t-tabs { display: flex; gap: .4rem; margin: 0 0 1rem; flex-wrap: wrap; }
.t-tab { border: 1px solid var(--line); background: rgba(255,255,255,.05); color: var(--muted); padding: .45rem .9rem; border-radius: 999px; font: 700 .82rem var(--font-body); cursor: pointer; }
.t-tab.active { background: var(--court); color: #fff; border-color: var(--court); }

.bracket-wrap { overflow-x: auto; padding: .3rem 0 1rem; -webkit-overflow-scrolling: touch; }
.bracket { display: flex; gap: 2.2rem; min-width: max-content; align-items: stretch; padding: .2rem .2rem 0; }
.b-round { display: flex; flex-direction: column; width: 200px; }
.b-round-title { text-align: center; font: 800 .72rem var(--font-body); letter-spacing: .1em; text-transform: uppercase; color: var(--gold); margin-bottom: .5rem; height: 1.1rem; }
.b-slot { flex: 1; display: flex; align-items: center; position: relative; padding: .35rem 0; }
.b-slot::after { content: ''; position: absolute; right: -1.1rem; top: 50%; width: 1.1rem; border-top: 2px solid rgba(255,255,255,.22); }
.b-slot.last::after { display: none; }
.b-slot.top::before { content: ''; position: absolute; right: -1.1rem; top: 50%; height: 50%; border-right: 2px solid rgba(255,255,255,.22); }
.b-slot.bot::before { content: ''; position: absolute; right: -1.1rem; bottom: 50%; height: 50%; border-right: 2px solid rgba(255,255,255,.22); }
.b-slot.hasprev .b-match::before { content: ''; position: absolute; left: -1.1rem; top: 50%; width: 1.1rem; border-top: 2px solid rgba(255,255,255,.22); }
.b-match { position: relative; width: 100%; background: var(--raise); border: 1px solid var(--line); border-radius: 12px; font-size: .82rem; }
.b-match.editable { cursor: pointer; }
.b-match.editable:hover { border-color: var(--court); box-shadow: 0 0 0 2px rgba(139,108,255,.35); }
.b-match.live { border-color: var(--danger); }
.b-team { display: flex; justify-content: space-between; gap: .6rem; padding: .42rem .7rem; }
.b-team + .b-team { border-top: 1px solid var(--line); }
.b-team .nm { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.b-team .sc { font-weight: 800; }
.b-team.win { background: rgba(46,230,166,.14); color: var(--turf); font-weight: 800; border-radius: 11px; }
.b-team.tbd { color: var(--muted); font-style: italic; }
.b-meta { font-size: .68rem; color: var(--muted); padding: .22rem .7rem; border-top: 1px dashed var(--line); display: flex; justify-content: space-between; gap: .4rem; }
.b-champ { display: flex; flex-direction: column; justify-content: center; width: 160px; text-align: center; }
.b-champ .cup { font-size: 3rem; }
.b-champ .nm { font: 800 1.05rem var(--font-display); color: var(--gold); }

.sched-row { display: grid; grid-template-columns: 110px 1fr auto; gap: .8rem; align-items: center; padding: .65rem .8rem; border-radius: 12px; background: rgba(255,255,255,.04); border: 1px solid var(--line); font-size: .85rem; }
.sched-row + .sched-row { margin-top: .5rem; }
.sched-row .when { font-weight: 800; color: var(--gold); line-height: 1.25; }
.sched-row .when small { display: block; color: var(--muted); font-weight: 600; }
.sched-row .vs b { color: var(--ink); }
.sched-row .rn { font-size: .72rem; color: var(--muted); }
@media (max-width: 560px) { .sched-row { grid-template-columns: 1fr; } }
.me-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; }
.me-grid label { font-size: .74rem; font-weight: 700; color: var(--muted); display: block; margin-bottom: .2rem; }
.me-grid .full { grid-column: 1 / -1; }
.me-grid input, .me-grid select { width: 100%; }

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

/* ===== fixture VS cards + scorecards ===== */
.vs-grid { display: grid; gap: .9rem; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); }
.vs-round { grid-column: 1 / -1; font: 800 .74rem var(--font-body); letter-spacing: .14em; text-transform: uppercase; color: var(--gold); margin: .6rem 0 -.2rem; }
.vs-card { position: relative; overflow: hidden; border-radius: 18px; border: 1px solid rgba(255,255,255,.14);
  background: radial-gradient(120% 100% at 50% -20%, rgba(139,108,255,.4), transparent 60%), linear-gradient(180deg, #1d2160, #121544); box-shadow: 0 20px 40px -26px rgba(0,0,0,.9); }
.vs-card::before, .vs-card::after { content: ''; position: absolute; top: 58%; width: 18px; height: 18px; border-radius: 50%; background: #12153a; border: 1px solid rgba(255,255,255,.14); }
.vs-card::before { left: -10px; } .vs-card::after { right: -10px; }
.vs-card.live { border-color: var(--danger); box-shadow: 0 0 0 1px var(--danger), 0 20px 40px -22px rgba(255,90,122,.6); }
.vs-card.done { border-color: rgba(46,230,166,.45); }
.vs-top { display: flex; justify-content: space-between; align-items: center; padding: .6rem 1rem; font: 800 .68rem var(--font-body); letter-spacing: .12em; text-transform: uppercase; background: rgba(255,255,255,.06); color: #d9dcff; }
.vs-top .st { padding: .15rem .55rem; border-radius: 99px; background: rgba(255,255,255,.12); }
.vs-card.live .vs-top .st { background: var(--danger); color: #fff; }
.vs-card.done .vs-top .st { background: rgba(46,230,166,.2); color: var(--turf); }
.vs-body { display: grid; grid-template-columns: 1fr auto 1fr; gap: .6rem; align-items: center; padding: 1.1rem .9rem .9rem; }
.vs-team { text-align: center; min-width: 0; }
.vs-badge { width: 54px; height: 54px; border-radius: 16px; margin: 0 auto .45rem; display: grid; place-items: center; font: 800 1.25rem var(--font-display); color: #fff; box-shadow: 0 10px 22px -10px rgba(0,0,0,.8), inset 0 0 0 2px rgba(255,255,255,.25); }
.vs-name { font-weight: 800; font-size: .88rem; line-height: 1.2; overflow-wrap: anywhere; }
.vs-team.win .vs-name { color: var(--turf); }
.vs-team.tbd .vs-name { color: var(--muted); font-style: italic; font-weight: 600; }
.vs-mid { font: 800 1.4rem var(--font-display); color: var(--gold); text-align: center; }
.vs-mid small { display: block; font: 700 .62rem var(--font-body); letter-spacing: .14em; color: var(--muted); }
.vs-foot { display: flex; flex-wrap: wrap; gap: .35rem .9rem; justify-content: center; padding: .7rem 1rem; border-top: 2px dashed rgba(255,255,255,.14); font-size: .78rem; color: #d9dcff; }
.vs-act { display: flex; gap: .5rem; justify-content: center; padding: 0 1rem .9rem; flex-wrap: wrap; }

.score-card { border-radius: 18px; overflow: hidden; border: 1px solid rgba(255,255,255,.14); background: linear-gradient(180deg, #1b1f55, #12153a); margin-bottom: .9rem; }
.score-card .sc-head { display: flex; justify-content: space-between; gap: .6rem; padding: .55rem 1rem; background: linear-gradient(90deg, rgba(139,108,255,.35), rgba(255,176,46,.2)); font: 800 .7rem var(--font-body); letter-spacing: .12em; text-transform: uppercase; }
.score-card .sc-main { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: .6rem; padding: 1rem; text-align: center; }
.score-card .sc-team { font-weight: 800; overflow-wrap: anywhere; }
.score-card .sc-team.win { color: var(--turf); }
.score-card .sc-team small { display: block; font-weight: 600; color: var(--muted); font-size: .75rem; margin-top: .25rem; }
.score-card .sc-score { font: 800 2.2rem var(--font-display); letter-spacing: .04em; white-space: nowrap; }
.score-card .sc-score i { color: var(--muted); font-style: normal; margin: 0 .25rem; }
.score-card .sc-extra { padding: .7rem 1rem; border-top: 1px solid var(--line); font-size: .84rem; color: #d9dcff; display: grid; gap: .3rem; }
.score-card .sc-extra b { color: var(--gold); }

.joined-label { display: flex; justify-content: space-between; align-items: center; font: 800 .8rem var(--font-body); margin: .7rem 0 .35rem; }
.joined-label span { color: var(--muted); font-weight: 700; }
.player-names { display: flex; flex-wrap: wrap; gap: .35rem; margin: .5rem 0 .2rem; }
.pname { background: rgba(255,255,255,.07); border: 1px solid var(--line); padding: .2rem .6rem; border-radius: 999px; font-size: .74rem; font-weight: 700; color: #dfe1ff; }
.pname.host { background: rgba(255,176,46,.16); border-color: rgba(255,176,46,.4); color: var(--gold); }


/* ===== squads + cricket scoring ===== */
.team-block { background: rgba(255,255,255,.04); border: 1px solid var(--line); border-radius: 14px; padding: .8rem .9rem; margin-bottom: .6rem; }
.team-block-head { display: flex; justify-content: space-between; gap: .6rem; align-items: center; flex-wrap: wrap; font-size: .9rem; }
.squad-editor { margin-top: .6rem; }
.squad-note { font-size: .8rem; background: rgba(255,176,46,.12); border: 1px dashed rgba(255,176,46,.5); color: var(--gold); padding: .5rem .7rem; border-radius: 10px; margin-bottom: .6rem; }
.sq-row { display: grid; grid-template-columns: 1fr 108px 64px auto auto; gap: .4rem; margin-bottom: .4rem; align-items: center; }
.sq-row input, .sq-row select { width: 100%; min-width: 0; padding: .5rem .55rem; font-size: 16px; }
.sq-cap { display: flex; align-items: center; gap: .2rem; font-weight: 800; font-size: .8rem; color: var(--gold); }
.sq-del { border: 0; background: rgba(255,90,122,.18); color: var(--danger); width: 32px; height: 32px; border-radius: 50%; cursor: pointer; font-size: 1rem; }
.sq-actions { display: flex; gap: .5rem; flex-wrap: wrap; margin-top: .4rem; }
@media (max-width: 560px) { .sq-row { grid-template-columns: 1fr 1fr 64px auto auto; } .sq-row .sq-name { grid-column: 1 / -1; } }

#cricketModal .modal-content { max-width: 760px; width: 100%; max-height: 94vh; overflow-y: auto; -webkit-overflow-scrolling: touch; }
.crk-head { margin-bottom: .6rem; padding-right: 2rem; }
.crk-title { font: 800 1.15rem var(--font-display); }
.crk-sub2 { color: var(--muted); font-size: .85rem; }
.crk-score { background: linear-gradient(135deg, #2a2380, #151850); border: 1px solid rgba(255,255,255,.14); border-radius: 16px; padding: .9rem 1rem; margin-bottom: .9rem; }
.crk-line { display: flex; align-items: baseline; gap: .6rem; flex-wrap: wrap; }
.crk-big { font: 800 1.7rem var(--font-display); color: var(--ball); }
.crk-line small { color: var(--muted); }
.crk-sub { color: #d9dcff; font-size: .82rem; margin-top: .35rem; }
.crk-teams span { color: var(--gold); margin: 0 .3rem; }
.crk-panel { background: rgba(255,255,255,.04); border: 1px solid var(--line); border-radius: 16px; padding: .9rem; }
.crk-panel h4 { margin: 0 0 .7rem; font-size: 1rem; }
.crease { display: grid; gap: .3rem; margin-bottom: .6rem; }
.cr-row { display: flex; justify-content: space-between; gap: .5rem; padding: .5rem .7rem; border-radius: 10px; background: rgba(255,255,255,.05); font-size: .9rem; }
.cr-row.strike { background: rgba(139,108,255,.25); border: 1px solid rgba(139,108,255,.6); }
.cr-row.bowl { background: rgba(255,176,46,.1); }
.this-over { display: flex; align-items: center; gap: .4rem; flex-wrap: wrap; margin: .5rem 0; min-height: 34px; }
.ball { display: inline-grid; place-items: center; min-width: 30px; height: 30px; padding: 0 .35rem; border-radius: 99px; background: rgba(255,255,255,.1); font-weight: 800; font-size: .78rem; }
.ball.w { background: var(--danger); color: #fff; } .ball.f { background: #3b82f6; color: #fff; } .ball.s { background: #a855f7; color: #fff; } .ball.x { background: var(--gold); color: #2a1500; }
.xchips { display: flex; gap: .4rem; flex-wrap: wrap; margin: .4rem 0; }
.xchip { border: 1px solid var(--line); background: rgba(255,255,255,.06); color: var(--muted); padding: .42rem .8rem; border-radius: 99px; font: 700 .78rem var(--font-body); cursor: pointer; }
.xchip.on { background: var(--gold); color: #2a1500; border-color: var(--gold); }
.rbtns { display: grid; grid-template-columns: repeat(4, 1fr); gap: .5rem; margin: .5rem 0; }
.rbtn { height: 58px; border-radius: 16px; border: 1px solid var(--line); background: linear-gradient(180deg, #232873, #181c58); color: #fff; font: 800 1.35rem var(--font-display); cursor: pointer; -webkit-tap-highlight-color: transparent; }
.rbtn:active { transform: scale(.95); }
.rbtn.r4 { background: linear-gradient(180deg, #3b82f6, #1d4ed8); } .rbtn.r6 { background: linear-gradient(180deg, #a855f7, #7e22ce); } .rbtn.r0 { color: var(--muted); }
.crk-actions { display: flex; gap: .5rem; flex-wrap: wrap; margin-top: .5rem; }
.wk-box { margin-top: .8rem; border: 1px solid rgba(255,90,122,.6); background: rgba(255,90,122,.08); border-radius: 14px; padding: .8rem; }
.wk-box h4 { color: var(--danger); }
.tbl-wrap { overflow-x: auto; }
.crk-tbl { width: 100%; border-collapse: collapse; font-size: .82rem; }
.crk-tbl th, .crk-tbl td { padding: .45rem .55rem; text-align: right; border-top: 1px solid var(--line); white-space: nowrap; }
.crk-tbl th { color: var(--muted); font-size: .68rem; text-transform: uppercase; letter-spacing: .08em; }
.crk-tbl .l { text-align: left; white-space: normal; }
.crk-tbl small { display: block; color: var(--muted); font-weight: 600; }
.ov-row { display: grid; grid-template-columns: 62px 1fr; gap: .2rem .6rem; padding: .5rem 0; border-top: 1px solid var(--line); align-items: center; }
.ov-no { font-weight: 800; color: var(--gold); font-size: .78rem; }
.ov-balls { display: flex; gap: .3rem; flex-wrap: wrap; }
.ov-sum { grid-column: 2; font-size: .74rem; color: var(--muted); }

/* ===== mobile drawer (sidebar) ===== */
.drawer-btn { display: none; width: 40px; height: 40px; border-radius: 12px; border: 1px solid var(--line); background: rgba(255,255,255,.06); color: #fff; font-size: 1.3rem; cursor: pointer; margin-right: .5rem; }
.drawer-overlay { position: fixed; inset: 0; background: rgba(4,5,20,.65); z-index: 400; opacity: 0; pointer-events: none; transition: opacity .25s; }
.drawer-overlay.open { opacity: 1; pointer-events: auto; }
.drawer { position: fixed; top: 0; bottom: 0; left: 0; width: min(82vw, 310px); z-index: 401; transform: translateX(-102%); transition: transform .28s ease; display: flex; flex-direction: column;
  background: linear-gradient(180deg, #1b1f55, #0d1030); border-right: 1px solid rgba(255,255,255,.12); padding-top: env(safe-area-inset-top); padding-bottom: env(safe-area-inset-bottom); }
.drawer.open { transform: translateX(0); }
.drawer-head { display: flex; align-items: center; gap: .7rem; padding: 1.1rem 1rem; border-bottom: 1px solid rgba(255,255,255,.1); }
.drawer-head .pb-mini { width: 40px; height: 40px; }
.drawer-head .pb-mini svg { width: 100%; height: 100%; }
.drawer-user { font-weight: 800; line-height: 1.2; } .drawer-user small { display: block; color: var(--muted); font-weight: 600; font-size: .75rem; overflow-wrap: anywhere; }
.drawer-nav { flex: 1; overflow-y: auto; padding: .7rem; display: grid; gap: .3rem; align-content: start; }
.drawer-nav button { display: flex; align-items: center; gap: .7rem; width: 100%; text-align: left; padding: .8rem .9rem; border-radius: 12px; border: 1px solid transparent; background: transparent; color: #dfe1ff; font: 700 .95rem var(--font-body); cursor: pointer; }
.drawer-nav button.active { background: rgba(139,108,255,.25); border-color: rgba(139,108,255,.6); color: #fff; }
.drawer-nav .dn-count { margin-left: auto; background: rgba(255,255,255,.12); border-radius: 99px; padding: .05rem .55rem; font-size: .74rem; }
.drawer-foot { padding: .8rem; border-top: 1px solid rgba(255,255,255,.1); font-size: .72rem; color: var(--muted); text-align: center; }
@media (max-width: 900px) {
  .drawer-btn { display: grid; place-items: center; }
  .tab-bar { display: none !important; }
  .app-nav { padding-top: calc(.6rem + env(safe-area-inset-top)); }
  .user-chip .chev, #userChipName { display: none; }
}
/* WebView friendliness */
html { -webkit-text-size-adjust: 100%; }
body { overscroll-behavior-y: none; -webkit-tap-highlight-color: transparent; padding-bottom: env(safe-area-inset-bottom); }
input, select, textarea { font-size: 16px; }

/* profile */
.profile-head { display: flex; align-items: center; gap: 1rem; padding-bottom: 1.2rem; border-bottom: 1px solid var(--line); margin-bottom: 1.2rem; }
.profile-avatar {
  width: 68px; height: 68px; border-radius: 50%; display: grid; place-items: center; flex-shrink: 0;
  background: linear-gradient(135deg, var(--ball), #7ee08a); color: #12143a; font: 800 1.7rem var(--font-display);
}
.profile-name { font: 800 1.2rem var(--font-display); }
.profile-email { font-size: .85rem; color: var(--muted); margin-top: .15rem; }
.profile-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: .6rem; margin-bottom: 1.2rem; }
.profile-stat { background: rgba(255,255,255,.05); border: 1px solid var(--line); border-radius: var(--r-md); padding: 1rem .75rem; text-align: center; }
.profile-stat strong { display: block; font: 800 1.5rem var(--font-display); color: var(--ball); }
.profile-stat strong[style*="475569"] { color: #cbd5e1 !important; }
.profile-stat span { font-size: .72rem; color: var(--muted); font-weight: 700; }
.profile-row { display: flex; justify-content: space-between; align-items: center; padding: .7rem 0; border-bottom: 1px solid var(--line); font-size: .9rem; }
.profile-row:last-child { border-bottom: none; }
.profile-row .label { color: var(--muted); }
.profile-row .value { font-weight: 700; text-align: right; max-width: 60%; }
.badge-verified { display: inline-flex; align-items: center; gap: .3rem; background: rgba(46,230,166,.14); color: var(--turf); padding: .2rem .6rem; border-radius: 999px; font-size: .72rem; font-weight: 800; }

/* home */
.home-hero { display: flex; justify-content: space-between; gap: 1rem; flex-wrap: wrap; align-items: center; background: linear-gradient(135deg, rgba(139,108,255,.25), rgba(47,208,143,.12)); }
.home-cta { display: flex; gap: .5rem; flex-wrap: wrap; }
.home-stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(140px, 1fr)); gap: .75rem; }
.home-stat { background: var(--card, rgba(255,255,255,.05)); border: 1px solid var(--line); border-radius: 18px; padding: 1rem; text-align: center; }
.home-stat b { display: block; font: 800 2rem var(--font-display); color: var(--ball); }
.home-stat span { font-size: .78rem; color: var(--muted); font-weight: 700; }
.home-types { display: flex; flex-wrap: wrap; gap: .5rem; }
.home-type { border: 1px solid var(--line); background: rgba(255,255,255,.05); color: var(--ink); border-radius: 99px; padding: .5rem .9rem; font: 700 .85rem var(--font-body); cursor: pointer; }
.home-type b { color: var(--ball); margin-left: .35rem; }
.home-sec { display: flex; justify-content: space-between; align-items: center; gap: .5rem; margin-bottom: .8rem; }
.home-sec h2 { margin: 0; }
/* tournament banner image */
.tournament-hero.has-img { min-height: 190px; display: flex; flex-direction: column; justify-content: flex-end; background-size: cover; background-position: center; }
.tournament-hero.has-img::before, .tournament-hero.has-img::after { display: none; }
.t-poster { display: block; width: 100%; max-height: 440px; object-fit: contain; border-radius: 14px; background: rgba(255,255,255,.04); border: 1px solid var(--line); margin-bottom: 1rem; }
.img-ctrl { display: flex; gap: .5rem; flex-wrap: wrap; align-items: center; margin-top: .6rem; }
.img-ctrl input[type=file] { flex: 1; min-width: 180px; }
.img-pick-prev { max-width: 100%; max-height: 160px; border-radius: 12px; margin-top: .5rem; display: none; }
.img-pick-prev.on { display: block; }
.fx-live-note { font-size: .74rem; color: var(--muted); }

/* tournaments */
.tournament-card { position: relative; background: var(--paper); border: 1px solid var(--line); border-radius: var(--r-md); overflow: hidden; transition: transform .2s, border-color .2s, box-shadow .25s; }
.tournament-card:hover { transform: translateY(-4px); border-color: rgba(255,176,46,.6); box-shadow: 0 24px 50px -24px rgba(255,176,46,.5); }
.tournament-hero {
  position: relative; overflow: hidden; padding: 1.3rem 1.25rem 1rem; color: #fff;
  background: linear-gradient(135deg, #ff8a00 0%, #ff3d77 55%, #8b6cff 100%);
}
.tournament-hero::before { content: ''; position: absolute; inset: 0; background: repeating-linear-gradient(45deg, transparent 0 20px, rgba(255,255,255,.06) 20px 21px); pointer-events: none; }
.tournament-hero::after { content: '🏆'; position: absolute; right: -16px; top: -18px; font-size: 8rem; opacity: .16; transform: rotate(15deg); pointer-events: none; }
.tournament-title { position: relative; z-index: 2; font: 800 1.25rem var(--font-display); margin-bottom: .5rem; }
.tournament-hero .chips { position: relative; z-index: 2; margin-bottom: 0; }
.tournament-hero .chip { background: rgba(10,11,36,.35); color: #fff; border-color: rgba(255,255,255,.3); backdrop-filter: blur(4px); }
.tournament-hero .chip.dist { background: var(--ball); color: #12143a; border-color: var(--ball); }
.tournament-body { padding: 1.1rem 1.25rem 1.25rem; display: flex; flex-direction: column; gap: .55rem; }
.tournament-body p { color: var(--muted); font-size: .9rem; }
.tournament-body p strong { color: var(--ink); }
.prizes-row { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; margin: .35rem 0; }
.prize-box { background: rgba(255,176,46,.1); border: 1px solid rgba(255,176,46,.35); border-radius: 12px; padding: .6rem .75rem; text-align: center; }
.prize-box.silver { background: rgba(255,255,255,.06); border-color: rgba(255,255,255,.2); }
.prize-box .p-label { font-size: .7rem; font-weight: 700; color: var(--muted); margin-bottom: .2rem; }
.prize-box .p-value { font: 800 1.2rem var(--font-display); color: var(--gold); }
.prize-box .p-value[style*="--court"] { color: var(--court) !important; }
.prize-box.silver .p-value { color: #e2e8f0; }
.team-slots { display: flex; justify-content: space-between; align-items: center; font-size: .8rem; font-weight: 700; color: var(--muted); margin-bottom: .35rem; }
.team-slots .slots-count { color: var(--ink); font: 800 1rem var(--font-display); }
.accepted-teams { margin-top: .5rem; display: flex; flex-wrap: wrap; gap: .35rem; }
.team-pill { background: var(--court-pale); color: #c4b5ff; padding: .25rem .65rem; border-radius: 999px; font-size: .72rem; font-weight: 700; display: inline-flex; align-items: center; gap: .3rem; }
.team-pill.gold { background: rgba(255,176,46,.16); color: var(--gold); }
.rules-box { background: rgba(255,255,255,.04); border-left: 3px solid var(--court); border-radius: 12px; padding: .8rem 1rem; margin-top: .35rem; font-size: .85rem; color: var(--muted); line-height: 1.55; white-space: pre-wrap; }
.rules-box strong { color: var(--ink); display: block; margin-bottom: .35rem; font-size: .8rem; }
#tournDetailsBody [style*="--court-pale"] { background: var(--court-pale) !important; }

@media (max-width: 520px) {
  .grid { grid-template-columns: 1fr; }
  .match-list { grid-template-columns: 1fr; }
  .modal-content { padding: 1.4rem; }
  .notif-panel { width: calc(100vw - 2rem); }
}
@media (prefers-reduced-motion: reduce) {
  *, *::before, *::after { animation: none !important; transition: none !important; }
}
    
    
    
 
</style>
<link rel="icon" type="image/png" href="icons/favicon-32.png" />
<link rel="stylesheet" href="<?= pb_asset('pb-app.css') ?>" />
<script src="<?= pb_asset('pb-ui.js') ?>"></script>
</head>
<body>

<nav class="app-nav">
  <div style="display:flex;align-items:center;min-width:0">
    <button class="pb-back" type="button" aria-label="Back">←</button>
    <button class="drawer-btn" id="drawerBtn" aria-label="Open menu">☰</button>
    <a href="dashboard.php" class="pb-brand" data-home aria-label="PlayBuddy — Home"><img src="icons/icon-192.png" alt="" /><span>Play<b style="color:var(--court)">Buddy</b></span></a>
  </div>
  <div class="nav-actions">
    <button class="pb-icon-btn" data-pb-theme-toggle type="button" aria-label="Toggle theme">🌙</button>
    <div class="bell-wrap">
      <button class="bell-btn" id="bellBtn" aria-label="Notifications">
        🔔
        <span class="badge hidden" id="bellBadge">0</span>
      </button>
      <div class="notif-panel hidden" id="notifPanel">
        <div class="notif-head">
          <h3>Notifications</h3>
          <button class="mark-read" id="markAllRead">Mark all read</button>
        </div>
        <div id="notifList"><div class="notif-empty">Loading...</div></div>
      </div>
    </div>

    <div style="position:relative">
      <button class="user-chip" id="userChip">
        <span class="avatar" id="userAvatar">P</span>
        <span id="userChipName">User</span>
        <span class="chev">▾</span>
      </button>
      <div class="user-menu hidden" id="userMenu">
        <div class="menu-header">
          <div class="name" id="menuName"></div>
          <div class="email" id="menuEmail"></div>
        </div>
        <button class="menu-item" data-tab="find"><span class="icon">🔍</span> Find matches</button>
        <button class="menu-item" data-tab="mine"><span class="icon">📌</span> My matches</button>
        <button class="menu-item" data-tab="requests"><span class="icon">📨</span> My requests</button>
        <button class="menu-item" data-tab="tournaments"><span class="icon">🏆</span> Tournaments</button>
        <button class="menu-item" data-tab="home"><span class="icon">🏠</span> Home</button>
        <button class="menu-item" data-tab="mytournaments"><span class="icon">🎯</span> My tournaments</button>
        <button class="menu-item" data-tab="quick"><span class="icon">⚡</span> Quick Score</button>
        <button class="menu-item" id="profileBtn"><span class="icon">👤</span> My Profile</button>
        <button class="menu-item" type="button" data-pb-theme-toggle data-pb-label><span class="icon">🌙</span> Dark mode</button>
        <button class="menu-item" type="button" data-pb-refresh><span class="icon">🧹</span> Clear cache &amp; refresh</button>
        <button class="menu-item pb-hide-in-app" type="button" data-pb-install><span class="icon">📲</span> Install the app</button>
        <div class="menu-divider"></div>
        <button class="menu-item" id="logoutBtn"><span class="icon">🚪</span> Logout</button>
      </div>
    </div>
  </div>
</nav>

<div class="tab-bar">
  <button class="tab-btn active" data-tab="home"><span>🏠</span> Home</button>
  <button class="tab-btn" data-tab="find"><span>🔍</span> Find & Create</button>
  <button class="tab-btn" data-tab="mine"><span>📌</span> My Matches <span class="tab-count" id="mineCount">0</span></button>
  <button class="tab-btn" data-tab="requests"><span>📨</span> My Requests <span class="tab-count" id="requestsCount">0</span></button>
  <button class="tab-btn" data-tab="tournaments"><span>🏆</span> Tournaments <span class="tab-count" id="tournamentsCount">0</span></button>
  <button class="tab-btn" data-tab="mytournaments"><span>🎯</span> My Tournaments <span class="tab-count" id="myTournamentsCount">0</span></button>
  <button class="tab-btn" data-tab="quick"><span>⚡</span> Quick Score</button>
  <button class="tab-btn" data-tab="stats"><span>📊</span> My Dashboard</button>
</div>

<div class="container">

  <!-- ═══════ FIND & CREATE ═══════ -->
  <div class="tab-panel active" id="panel-home">
    <section id="homeUpdate" class="pb-update-card" hidden></section>

    <section class="home-hero2">
      <div class="hh-top">
        <div class="hh-av" id="homeAvatar">P</div>
        <div class="hh-txt"><small id="homeDate"></small><h2 id="homeHello">Welcome 👋</h2><span class="hh-city" id="homeCity"></span></div>
      </div>
      <p>Find a game, host a tournament or score a match — all in one place.</p>
    </section>
    <div class="qa-grid">
      <button class="qa" type="button" data-go="find" data-focus="create"><i>➕</i><b>Create match</b><small>Post &amp; find players</small></button>
      <button class="qa" type="button" data-go="tournaments"><i>🏆</i><b>Host tournament</b><small>Teams &amp; brackets</small></button>
      <button class="qa" type="button" data-go="quick"><i>⚡</i><b>Quick score</b><small>Score any match</small></button>
      <button class="qa" type="button" data-go="find"><i>🔍</i><b>Find matches</b><small>Games near you</small></button>
    </div>

    <section class="card pb-install-card pb-hide-in-app" id="homeInstall">
      <img src="icons/icon-192.png" alt="" />
      <div class="pic-t"><h2>📲 Get the PlayBuddy app</h2><p>Full-screen, faster and always one tap away — works like a real app on your phone.</p></div>
      <div class="pic-b">
        <?php if ($apkOk): ?><a class="btn primary" href="download_app.php?src=web" data-pb-apk>⬇️ Download Android app</a><?php endif; ?>
        <button class="btn" type="button" data-pb-install>Install on this device</button>
      </div>
    </section>
    <div class="home-stats" id="homeStats"></div>
    <button class="btn" type="button" data-go="stats" style="width:100%;margin-bottom:1rem">📊 See my full dashboard — hosted, played &amp; joined</button>
    <section class="card"><h2>🎽 Match types</h2><div class="home-types" id="homeTypes"></div></section>
    <section class="card"><div class="home-sec"><h2>📅 Upcoming matches</h2><button class="btn small" data-go="find">View all →</button></div><div id="homeMatches" class="match-list"></div></section>
    <section class="card"><div class="home-sec"><h2>🏆 Tournaments</h2><button class="btn small" data-go="tournaments">View all →</button></div><div id="homeTournaments" class="match-list"></div></section>
  </div>

  <div class="tab-panel panel-split" id="panel-find">
    <section class="card">
      <h2>➕ Create a match</h2>
      <form id="matchForm" class="grid">
        <select name="sport" required>
          <option value="">Select Sport</option>
          <option>🏏 Cricket</option><option>⚽ Football</option><option>🏀 Basketball</option>
          <option>🎾 Tennis</option><option>🏸 Badminton</option><option>🏐 Volleyball</option>
          <option>🏓 Table Tennis</option><option>🏑 Hockey</option><option>🤼 Kabaddi</option>
          <option>🎱 Squash</option><option>♟️ Chess</option><option>🏓 Pickleball</option>
        </select>
        <input name="city" placeholder="City" required />
        <input name="location" class="full" placeholder="Venue name (e.g. Sector 5 Ground)" required />
        <input name="mapLink" class="full" placeholder="Google Maps link (optional)" />
        <input name="date" class="full" type="date" required />
        <input name="startTime" type="time" required title="From time" />
        <input name="endTime" type="time" required title="To time" />
        <input name="teamSize" type="number" min="2" max="30" placeholder="Team size (e.g. 11)" required />
        <input name="creatorContact" placeholder="Your contact (optional)" />
        <textarea name="notes" class="full" placeholder="Notes (optional)" rows="2"></textarea>
        <button class="btn primary">Post match</button>
      </form>
      <p id="matchMsg" class="msg"></p>
    </section>

    <section class="card">
      <h2>
        🔍 Find matches
        <span class="nearby-badge" id="nearbyBadge"></span>
        <button class="refresh-btn" id="refreshFind" type="button"><span class="icon">🔄</span> Refresh</button>
      </h2>
      <div class="filters">
        <select id="filterSport">
          <option value="">All Sports</option>
          <option>Cricket</option><option>Football</option><option>Basketball</option>
          <option>Tennis</option><option>Badminton</option><option>Volleyball</option>
          <option>Table Tennis</option><option>Hockey</option><option>Kabaddi</option>
          <option>Squash</option><option>Chess</option><option>Pickleball</option>
        </select>
        <input id="filterCity" placeholder="Filter by city" />
        <input id="filterDate" type="date" />
        <button id="clearFilters" class="btn">Clear</button>
      </div>
      <div id="fixtureList" class="fixture-list"></div>
      <div id="matchList" class="match-list"></div>
    </section>
  </div>

  <!-- ═══════ MY MATCHES ═══════ -->
  <div class="tab-panel" id="panel-mine">
    <section class="card">
      <h2>📌 My matches <button class="refresh-btn" id="refreshMine" type="button"><span class="icon">🔄</span> Refresh</button></h2>
      <div id="myMatchList" class="match-list"></div>
    </section>
  </div>

  <!-- ═══════ MY REQUESTS ═══════ -->
  <div class="tab-panel" id="panel-requests">
    <section class="card">
      <h2>📨 Matches you asked to join <button class="refresh-btn" id="refreshReq" type="button"><span class="icon">🔄</span> Refresh</button></h2>
      <div id="requestList" class="match-list"></div>
    </section>
  </div>

  <!-- ═══════ TOURNAMENTS ═══════ -->
  <div class="tab-panel panel-split" id="panel-tournaments">
    <section class="card">
      <h2>🏆 Organise a tournament</h2>
      <form id="tournamentForm" class="grid">
        <input name="title" class="full" placeholder="Tournament title (e.g. Monsoon Cup 2026)" required />
        <select name="sport" required>
          <option value="">Select Sport</option>
          <option>🏏 Cricket</option><option>⚽ Football</option><option>🏀 Basketball</option>
          <option>🎾 Tennis</option><option>🏸 Badminton</option><option>🏐 Volleyball</option>
          <option>🏓 Table Tennis</option><option>🏑 Hockey</option><option>🤼 Kabaddi</option>
          <option>🎱 Squash</option><option>♟️ Chess</option><option>🏓 Pickleball</option>
        </select>
        <input name="city" placeholder="City" required />
        <input name="location" class="full" placeholder="Venue / Ground" required />
        <input name="mapLink" class="full" placeholder="Google Maps link (optional)" />
        <label style="font-size:.78rem;font-weight:700;color:var(--muted);margin-top:.3rem">Start date</label>
        <input name="startDate" type="date" required />
        <label style="font-size:.78rem;font-weight:700;color:var(--muted);margin-top:.3rem">End date (optional)</label>
        <input name="endDate" type="date" />
        <input name="maxTeams" type="number" min="2" max="64" placeholder="Max teams (e.g. 8)" required />
        <input name="entryFee" type="number" min="0" placeholder="Entry fee ₹ (0 = free)" value="0" />
        <input name="prizeWinner" type="number" min="0" placeholder="Winner prize ₹" value="0" />
        <input name="prizeRunner" type="number" min="0" placeholder="Runner-up prize ₹" value="0" />
        <input name="contact" class="full" placeholder="Contact for queries (optional)" />
        <textarea name="rules" class="full" placeholder="Rules & regulations, format, schedule, etc." rows="4"></textarea>
        <textarea name="awards" class="full" placeholder="Awards (optional) — e.g. Man of the Tournament, Best Bowler, Fair Play trophy" rows="2"></textarea>
        <div class="full">
          <label style="font-size:.78rem;font-weight:700;color:var(--muted)">🖼️ Tournament image / poster (optional — everyone will see it)</label>
          <input name="image" id="tournImage" type="file" accept="image/*" />
          <img id="tournImagePrev" class="img-pick-prev" alt="Preview" />
        </div>
        <button class="btn primary">Post tournament</button>
      </form>
      <p id="tournamentMsg" class="msg"></p>
    </section>

    <section class="card">
      <h2>
        🏆 Upcoming tournaments
        <span class="nearby-badge" id="tournNearbyBadge"></span>
        <button class="refresh-btn" id="refreshTournaments" type="button"><span class="icon">🔄</span> Refresh</button>
      </h2>
      <div class="filters">
        <select id="filterTournSport">
          <option value="">All Sports</option>
          <option>Cricket</option><option>Football</option><option>Basketball</option>
          <option>Tennis</option><option>Badminton</option><option>Volleyball</option>
          <option>Table Tennis</option><option>Hockey</option><option>Kabaddi</option>
          <option>Squash</option><option>Chess</option><option>Pickleball</option>
        </select>
        <input id="filterTournCity" placeholder="Filter by city" />
        <button id="clearTournFilters" class="btn">Clear</button>
      </div>
      <div id="tournamentList" class="match-list"></div>
    </section>
  </div>

  <!-- ═══════ MY TOURNAMENTS ═══════ -->
  <!-- ═══════ QUICK SCORE (any match, no tournament needed) ═══════ -->
  <div class="tab-panel" id="panel-stats">
    <section class="card st-head">
      <div class="st-av" id="stAvatar">P</div>
      <div><h2 id="stName" style="margin:0">My Dashboard</h2><small id="stSince" style="color:var(--muted)"></small></div>
      <button class="btn small" type="button" id="stRefresh" style="margin-left:auto">🔄</button>
    </section>
    <div class="st-grid" id="stGrid"><div class="empty">Loading your numbers…</div></div>
    <section class="card"><h2>🏅 Favourite sports</h2><div id="stSports"></div></section>
    <section class="card"><h2>🕑 Recently hosted</h2><div id="stRecent"></div></section>
  </div>

  <div class="tab-panel panel-split" id="panel-quick">
    <section class="card">
      <h2>⚡ Quick scorer</h2>
      <p style="color:var(--muted);font-size:.9rem;margin-bottom:.8rem">Score any normal match — no tournament needed. Pick the sport, add the team names and the scoring panel changes to suit the game.</p>
      <div id="quickForm"></div>
    </section>
    <section class="card">
      <h2>🗂️ My quick matches</h2>
      <div id="quickList"></div>
    </section>
  </div>

  <div class="tab-panel" id="panel-mytournaments">
    <section class="card">
      <h2>🎯 My tournaments <button class="refresh-btn" id="refreshMyTournaments" type="button"><span class="icon">🔄</span> Refresh</button></h2>
      <div id="myTournamentList" class="match-list"></div>
    </section>
  </div>

</div>

<!-- JOIN MATCH MODAL -->
<div id="joinModal" class="modal hidden">
  <div class="modal-content">
    <button class="modal-close" data-close>&times;</button>
    <h3>Request to join</h3>
    <input id="joinContact" placeholder="Your contact (optional)" />
    <textarea id="joinMessage" placeholder="Short message (optional)"></textarea>
    <div class="modal-actions">
      <button id="joinCancel" class="btn" type="button">Cancel</button>
      <button id="joinSend" class="btn primary" type="button">Send request</button>
    </div>
  </div>
</div>

<!-- JOIN TOURNAMENT MODAL -->
<div id="joinTournModal" class="modal hidden">
  <div class="modal-content">
    <button class="modal-close" data-close>&times;</button>
    <h3>Register your team</h3>
    <input id="teamName" placeholder="Team name" required />
    <input id="teamSize" type="number" min="2" max="30" placeholder="Team size (e.g. 11)" required />
    <input id="teamContact" placeholder="Captain's contact (optional)" />
    <textarea id="teamPlayers" placeholder="Player names (comma-separated, optional)" rows="2"></textarea>
    <textarea id="teamMessage" placeholder="Message to host (optional)" rows="2"></textarea>
    <div class="modal-actions">
      <button id="joinTournCancel" class="btn" type="button">Cancel</button>
      <button id="joinTournSend" class="btn primary" type="button">Register team</button>
    </div>
  </div>
</div>

<!-- TOURNAMENT DETAILS MODAL -->
<div id="tournDetailsModal" class="modal hidden">
  <div class="modal-content wide">
    <button class="modal-close" data-close>&times;</button>
    <div id="tournDetailsBody"></div>
  </div>
</div>

<nav class="pb-bottomnav" aria-label="Quick navigation">
  <button type="button" data-tab="home"><i>🏠</i>Home</button>
  <button type="button" data-tab="find"><i>🔍</i>Find</button>
  <button type="button" data-tab="tournaments"><i>🏆</i>Tournaments</button>
  <button type="button" data-tab="quick"><i>⚡</i>Score</button>
  <button type="button" id="bnMore"><i>☰</i>More</button>
</nav>

<div class="drawer-overlay" id="drawerOverlay"></div>
<aside class="drawer" id="drawer" aria-label="Menu">
  <div class="drawer-head">
    <div class="pb-mini" id="drawerLogo"></div>
    <div class="drawer-user"><span id="drawerName">PlayBuddy</span><small id="drawerEmail"></small></div>
  </div>
  <nav class="drawer-nav" id="drawerNav">
    <button data-tab="find"><span>🔍</span> Find & Create</button>
    <button data-tab="mine"><span>📌</span> My Matches <span class="dn-count" data-count="mineCount"></span></button>
    <button data-tab="requests"><span>📨</span> My Requests <span class="dn-count" data-count="requestsCount"></span></button>
    <button data-tab="tournaments"><span>🏆</span> Tournaments <span class="dn-count" data-count="tournamentsCount"></span></button>
    <button data-tab="home"><span>🏠</span> Home</button>
    <button data-tab="mytournaments"><span>🎯</span> My Tournaments <span class="dn-count" data-count="myTournamentsCount"></span></button>
    <button data-tab="quick"><span>⚡</span> Quick Score</button>
    <button data-tab="stats"><span>📊</span> My Dashboard</button>
    <button id="drawerProfile"><span>👤</span> My Profile</button>
    <button type="button" data-pb-theme-toggle data-pb-label><span>🌙</span> Dark mode</button>
    <button type="button" data-pb-install class="pb-hide-in-app"><span>📲</span> Install the app</button>
    <button type="button" data-pb-share><span>🔗</span> Share PlayBuddy</button>
    <button type="button" data-pb-refresh><span>🧹</span> Clear cache &amp; refresh</button>
    <button id="drawerLogout"><span>🚪</span> Logout</button>
  </nav>
  <div class="drawer-foot">Developed by <b style="color:#d6f23b">Ramakanta Gahan</b></div>
</aside>

<!-- CRICKET SCORING MODAL -->
<div id="cricketModal" class="modal hidden" style="z-index:130">
  <div class="modal-content">
    <button class="modal-close" id="cricketClose" aria-label="Close">&times;</button>
    <div id="cricketBody"></div>
  </div>
</div>

<!-- MATCH EDIT MODAL (host) -->
<div id="matchEditModal" class="modal hidden" style="z-index:120">
  <div class="modal-content">
    <button class="modal-close" data-close>&times;</button>
    <h3 id="meTitle">Match</h3>
    <div class="me-grid">
      <div class="full" id="meTeams" style="font-weight:800"></div>
      <div><label>Date</label><input id="meDate" type="date" /></div>
      <div><label>Time</label><input id="meTime" type="time" /></div>
      <div class="full"><label>Venue / ground</label><input id="meVenue" placeholder="e.g. Ground 2" /></div>
      <div><label id="meS1Label">Score 1</label><input id="meScore1" type="number" min="0" /></div>
      <div><label id="meS2Label">Score 2</label><input id="meScore2" type="number" min="0" /></div>
      <div class="full"><label>Winner (only needed if scores are level)</label><select id="meWinner"></select></div>
      <div class="full"><label id="meB1Label">Team 1 scorecard</label><input id="meB1" maxlength="255" placeholder="e.g. 180/4 (20 ov)  ·  21-18, 19-21, 21-15  ·  Goals: Ravi 2, Amit 1" /></div>
      <div class="full"><label id="meB2Label">Team 2 scorecard</label><input id="meB2" maxlength="255" placeholder="Same format" /></div>
      <div class="full"><label>⭐ Man of the match (optional)</label><input id="meMom" maxlength="120" placeholder="Player name" /></div>
      <div class="full"><label>📝 Match summary (optional)</label><input id="meSummary" maxlength="500" placeholder="One line about how the match went" /></div>
      <div class="full" id="meOffWrap"><label>🧑‍⚖️ Umpire / referee (optional)</label><input id="meOfficials" maxlength="80" placeholder="Name of the match official" /></div>
    </div>
    <p id="meMsg" class="msg" style="margin-top:.6rem"></p>
    <div class="modal-actions">
      <button id="meCancel" class="btn" type="button">Cancel</button>
      <button id="meSave" class="btn primary" type="button">Save</button>
    </div>
  </div>
</div>

<!-- PROFILE MODAL -->
<div id="profileModal" class="modal hidden">
  <div class="modal-content">
    <button class="modal-close" data-close>&times;</button>
    <div class="profile-head">
      <div class="profile-avatar" id="profileAvatar">P</div>
      <div>
        <div class="profile-name" id="profileName">—</div>
        <div class="profile-email" id="profileEmail">—</div>
      </div>
    </div>
    <div class="profile-stats">
      <div class="profile-stat"><strong id="statCreated">0</strong><span>Created</span></div>
      <div class="profile-stat"><strong id="statJoined">0</strong><span>Joined</span></div>
      <div class="profile-stat"><strong id="statVerified">—</strong><span>Status</span></div>
    </div>
    <div id="profileDetails"></div>
  </div>
</div>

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

<script>
const API = 'api';
let currentUser = null;
let pendingJoinMatchId = null;
let pendingJoinTournamentId = null;
let myLocation = null;
const $ = (s) => document.querySelector(s);
const $$ = (s) => document.querySelectorAll(s);

/* ═══════ INIT ═══════ */
(async () => {
  await fetchMe();
  if (!currentUser) { location.href = 'index.php'; return; }
  initUI();
  loadAll();
  trackLocation().then(() => { loadMatches(); loadTournaments(); loadHome(); });
  loadNotifications();
  setInterval(loadNotifications, 60000);
})();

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

async function trackLocation() {
  const loc = await getLocation();
  if (loc) {
    myLocation = loc;
    try {
      await fetch(API + '/update_location.php', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ lat: loc.lat, lng: loc.lng })
      });
    } catch (e) {}
  }
  return loc;
}

async function fetchMe() {
  try {
    const res = await fetch(API + '/me.php');
    currentUser = res.ok ? await res.json() : null;
  } catch (e) { currentUser = null; }
}

function initUI() {
  const initial = (currentUser.name || 'P').charAt(0).toUpperCase();
  $('#userAvatar').textContent = initial;
  $('#userChipName').textContent = currentUser.name.split(' ')[0];
  $('#menuName').textContent = currentUser.name;
  $('#menuEmail').textContent = currentUser.email;

  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);
  const tomorrowStr = tomorrow.toISOString().slice(0, 10);

  const mf = $('#matchForm');
  mf.city.value = currentUser.city || '';
  mf.date.value = tomorrowStr;

  const tf = $('#tournamentForm');
  tf.city.value = currentUser.city || '';
  tf.startDate.value = tomorrowStr;
}

/* ═══════ USER MENU ═══════ */
$('#userChip').onclick = (e) => {
  e.stopPropagation();
  $('#userMenu').classList.toggle('hidden');
  $('#notifPanel').classList.add('hidden');
};
document.addEventListener('click', () => {
  $('#userMenu').classList.add('hidden');
  $('#notifPanel').classList.add('hidden');
});
$('#userMenu').onclick = (e) => e.stopPropagation();
$('#logoutBtn').onclick = async () => {
  await fetch(API + '/logout.php');
  location.href = 'index.php';
};
$('#profileBtn').onclick = () => openProfile();

/* ═══════ TABS ═══════ */
$$('.tab-btn').forEach(btn => btn.onclick = () => switchTab(btn.dataset.tab));
$$('.menu-item[data-tab]').forEach(btn => btn.onclick = () => switchTab(btn.dataset.tab));
async function loadHome() {
  if (!currentUser) return;
  $('#homeHello').textContent = 'Hi ' + (currentUser.name || 'there').split(' ')[0] + ' 👋';
  const av = $('#homeAvatar'); if (av) av.textContent = (currentUser.name || 'P').trim().charAt(0).toUpperCase();
  const hc = $('#homeCity'); if (hc) hc.textContent = currentUser.city ? '📍 ' + currentUser.city : '';
  const hd = $('#homeDate'); if (hd) hd.textContent = new Date().toLocaleDateString(undefined, { weekday: 'long', day: 'numeric', month: 'long' });
  showSkeletons($('#homeMatches'), 2);
  try {
    const [mr, tr] = await Promise.all([fetch(API + '/list_matches.php'), fetch(API + '/list_tournaments.php')]);
    const matches = await mr.json(), tourns = await tr.json();
    const ms = Array.isArray(matches) ? matches : [], ts = Array.isArray(tourns) ? tourns : [];
    const today = new Date().toISOString().slice(0, 10);
    const upcoming = ms.filter(m => !m.match_date || m.match_date >= today);
    const openT = ts.filter(t => (t.status || 'open') === 'open');
    const sports = {};
    ms.forEach(m => { const k = (m.sport || 'Other').trim(); sports[k] = (sports[k] || 0) + 1; });
    ts.forEach(t => { const k = (t.sport || 'Other').trim(); sports[k] = sports[k] || 0; });
    $('#homeStats').innerHTML = [
      ['🏟️', ms.length, 'Total matches'], ['📅', upcoming.length, 'Upcoming'], ['🏆', ts.length, 'Tournaments'],
      ['🟢', openT.length, 'Open to join'], ['🎽', Object.keys(sports).length, 'Sports']
    ].map(x => `<div class="home-stat"><b>${x[1]}</b><span>${x[0]} ${x[2]}</span></div>`).join('');
    const keys = Object.keys(sports).sort((a, b) => sports[b] - sports[a]);
    $('#homeTypes').innerHTML = keys.length ? keys.map(k => `<button class="home-type" data-home-sport="${escape(k)}">${escape(k)}<b>${sports[k]}</b></button>`).join('') : '<span style="color:var(--muted)">No matches yet — create the first one!</span>';
    renderMatches(upcoming.slice(0, 6), $('#homeMatches'), 'find');
    renderTournaments(ts.slice(0, 4), $('#homeTournaments'));
  } catch (e) {
    $('#homeMatches').innerHTML = '<div class="empty-state"><div class="icon">⚠️</div><h3>Could not load</h3></div>';
  }
}
document.addEventListener('click', (e) => {
  const g = e.target.closest('[data-go]');
  if (g) {
    switchTab(g.dataset.go);
    if (g.dataset.focus === 'create') setTimeout(() => { const f = $('#panel-find form') || $('#panel-find'); f.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 80);
    return;
  }
  const hs = e.target.closest('[data-home-sport]');
  if (hs) {
    const sel = $('#filterSport'), want = hs.dataset.homeSport;
    if (sel) { const opt = [...sel.options].find(o => o.value === want || o.text === want || want.includes(o.value) && o.value); sel.value = opt ? opt.value : ''; }
    switchTab('find'); loadMatches();
  }
});

function switchTab(tab) {
  $$('.tab-btn').forEach(b => b.classList.toggle('active', b.dataset.tab === tab));
  $$('.tab-panel').forEach(p => p.classList.remove('active'));
  const panel = $('#panel-' + tab);
  if (panel) panel.classList.add('active');
  if (tab === 'home') loadHome();
  if (tab === 'mine') loadMyMatches();
  if (tab === 'requests') loadMyRequests();
  if (tab === 'tournaments') loadTournaments();
  if (tab === 'mytournaments') loadMyTournaments();
  if (tab === 'quick' && window.PBScorer) PBScorer.renderQuick();
  if (tab === 'stats') loadStats();
}


/* ═══════ MY DASHBOARD (hosted / joined / played) ═══════ */
async function loadStats() {
  const grid = $('#stGrid');
  try {
    const res = await fetch(API + '/my_stats.php');
    if (!res.ok) throw new Error('Could not load');
    const d = await res.json();
    $('#stName').textContent = (currentUser.name || 'My Dashboard');
    $('#stAvatar').textContent = (currentUser.name || 'P').trim().charAt(0).toUpperCase();
    $('#stSince').textContent = d.member_since ? 'Member since ' + d.member_since : '';
    const card = (ico, n, label, sub, cls) => `<div class="st-card ${cls || ''}"><i>${ico}</i><b>${n}</b><span>${label}</span><small>${sub || ''}</small></div>`;
    grid.innerHTML = [
      card('🏆', d.tournaments_hosted, 'Tournaments hosted', d.tournaments_live + ' live · ' + d.tournaments_done + ' completed', 'gold'),
      card('🎯', d.tournaments_joined, 'Tournaments joined', d.tournaments_pending ? d.tournaments_pending + ' request pending' : 'As team captain'),
      card('📋', d.matches_hosted, 'Matches hosted', d.teams_in_my_tournaments + ' teams in your tournaments'),
      card('🏃', d.matches_played, 'Matches played', d.matches_upcoming + ' coming up', 'green'),
      card('🤝', d.matches_joined, 'Matches joined', 'Hosted by others'),
      card('📨', d.requests_accepted + '/' + d.requests_sent, 'Requests accepted', 'Join requests you sent')
    ].join('');
    const max = Math.max(1, ...d.sports.map(x => +x.c));
    $('#stSports').innerHTML = d.sports.length ? d.sports.map(x => `<div class="st-bar"><span>${escape(x.sport)}</span><span><i style="width:${Math.max(6, x.c * 100 / max)}%"></i></span><b>${x.c}</b></div>`).join('') : '<div class="empty">Host or join a match to see your sports here.</div>';
    const rm = d.recent_matches.map(m => `<div class="st-row"><span>📋</span><div><b>${escape(m.sport)}</b><small>${escape(m.location || '')} · ${escape(m.city || '')} · ${escape(m.match_date)}</small></div></div>`);
    const rt = d.recent_tournaments.map(t => `<div class="st-row"><span>🏆</span><div><b>${escape(t.title)}</b><small>${escape(t.sport)} · ${escape(t.city)} · ${escape(t.status)}</small></div></div>`);
    $('#stRecent').innerHTML = (rt.concat(rm).join('')) || '<div class="empty">Nothing hosted yet — create your first match or tournament.</div>';
  } catch (e) { grid.innerHTML = '<div class="empty">Could not load your dashboard. Please try again.</div>'; }
}
document.addEventListener('click', (e) => { if (e.target.closest('#stRefresh')) loadStats(); });

/* ═══════ NOTIFICATIONS ═══════ */
$('#bellBtn').onclick = (e) => {
  e.stopPropagation();
  $('#notifPanel').classList.toggle('hidden');
  $('#userMenu').classList.add('hidden');
  if (!$('#notifPanel').classList.contains('hidden')) loadNotifications();
};
$('#notifPanel').onclick = (e) => e.stopPropagation();

async function loadNotifications() {
  try {
    const res = await fetch(API + '/notifications.php');
    if (!res.ok) return;
    const data = await res.json();
    const badge = $('#bellBadge');
    if (data.unread > 0) {
      badge.textContent = data.unread > 9 ? '9+' : data.unread;
      badge.classList.remove('hidden');
    } else {
      badge.classList.add('hidden');
    }
    renderNotifications(data.notifications || []);
  } catch (e) {}
}

function renderNotifications(list) {
  const el = $('#notifList');
  if (!list.length) {
    el.innerHTML = '<div class="notif-empty">No notifications yet</div>';
    return;
  }
  el.innerHTML = list.map(n => {
    const icon = n.type === 'join_request' ? '🔔'
               : n.type === 'request_accepted' ? '✅'
               : n.type === 'request_rejected' ? '❌'
               : n.type === 'match_deleted' ? '🗑️'
               : n.type === 'team_request' ? '🏆'
               : n.type === 'team_accepted' ? '🎉'
               : n.type === 'team_rejected' ? '❌'
               : n.type === 'tournament_deleted' ? '🗑️'
               : '📬';
    const time = timeAgo(n.created_at);
    return `
      <div class="notif-item ${n.is_read == 0 ? 'unread' : ''}">
        <div class="notif-icon">${icon}</div>
        <div>
          <div class="notif-text">${escape(n.message)}</div>
          <div class="notif-time">${time}</div>
        </div>
      </div>
    `;
  }).join('');
}

$('#markAllRead').onclick = async () => {
  await fetch(API + '/notifications.php', { method: 'POST' });
  loadNotifications();
};

function timeAgo(str) {
  if (!str) return '';
  const d = new Date(str.replace(' ', 'T') + 'Z');
  const diff = (Date.now() - d.getTime()) / 1000;
  if (diff < 60) return 'just now';
  if (diff < 3600) return Math.floor(diff / 60) + 'm ago';
  if (diff < 86400) return Math.floor(diff / 3600) + 'h ago';
  return Math.floor(diff / 86400) + 'd ago';
}

/* ═══════ CREATE MATCH ═══════ */
$('#matchForm').onsubmit = async (e) => {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  const res = await fetch(API + '/create_match.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data)
  });
  const json = await res.json();
  if (!res.ok) return showMsg('#matchMsg', json.error, true);
  showMsg('#matchMsg', '✅ Match posted!');
  e.target.reset();
  e.target.city.value = currentUser.city;
  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);
  e.target.date.value = tomorrow.toISOString().slice(0, 10);
  loadMatches();
  loadMyMatches();
};

/* ═══════ CREATE TOURNAMENT ═══════ */
$('#tournamentForm').onsubmit = async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  const imgFile = (fd.get('image') && fd.get('image').size) ? fd.get('image') : null;
  fd.delete('image');
  const data = Object.fromEntries(fd);
  const res = await fetch(API + '/create_tournament.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data)
  });
  const json = await res.json();
  if (!res.ok) return showMsg('#tournamentMsg', json.error, true);
  let imgNote = '';
  if (imgFile) {
    const up = await uploadTournImage(json.id, imgFile);
    imgNote = up.ok ? '' : up.error;
  }
  if (imgNote) {
    showMsg('#tournamentMsg', '⚠️ Tournament posted, but the image was not saved: ' + imgNote + '. Open the tournament → Overview to upload it again.', true);
  } else showMsg('#tournamentMsg', '✅ Tournament posted!');
  e.target.reset();
  $('#tournImagePrev').classList.remove('on');
  e.target.city.value = currentUser.city;
  const tomorrow = new Date();
  tomorrow.setDate(tomorrow.getDate() + 1);
  e.target.startDate.value = tomorrow.toISOString().slice(0, 10);
  loadTournaments();
  loadMyTournaments();
};

/* ═══════ TOURNAMENT IMAGE ═══════ */
// WebViews (Android app) often hand over a file with an EMPTY mime type, so we also check the file name.
function pbIsImage(f) {
  if (!f) return false;
  if (/^image\//.test(f.type || '')) return true;
  return !f.type && /\.(jpe?g|png|webp|gif|heic|heif)$/i.test(f.name || '');
}
// Shrinks big phone photos before upload (max 1400px wide, JPEG) so uploads are fast and small.
async function pbPrepImage(file, maxW = 1400) {
  if (!window.createImageBitmap || /gif$/i.test(file.type || '')) return file;
  try {
    const bmp = await createImageBitmap(file);
    const sc = Math.min(1, maxW / bmp.width);
    const c = document.createElement('canvas');
    c.width = Math.round(bmp.width * sc); c.height = Math.round(bmp.height * sc);
    const ctx = c.getContext('2d');
    ctx.fillStyle = '#fff'; ctx.fillRect(0, 0, c.width, c.height);
    ctx.drawImage(bmp, 0, 0, c.width, c.height);
    const blob = await new Promise(r => c.toBlob(r, 'image/jpeg', 0.86));
    return (blob && blob.size > 0 && blob.size < file.size) ? new File([blob], 'banner.jpg', { type: 'image/jpeg' }) : file;
  } catch (e) { return file; }
}
function pbBlobToDataUrl(blob) {
  return new Promise((res, rej) => { const r = new FileReader(); r.onload = () => res(r.result); r.onerror = rej; r.readAsDataURL(blob); });
}
async function pbPostWithTimeout(url, init, ms = 60000) {
  const ctl = ('AbortController' in window) ? new AbortController() : null;
  const t = setTimeout(() => ctl && ctl.abort(), ms);
  try { return await fetch(url, Object.assign({ credentials: 'same-origin', signal: ctl ? ctl.signal : undefined }, init)); }
  finally { clearTimeout(t); }
}
async function pbReadReply(res) {
  const text = await res.text();
  try { return JSON.parse(text); }
  catch (e) { return { error: 'Server sent an unexpected reply (HTTP ' + res.status + '). Please try again.' }; }
}
async function uploadTournImage(id, file, remove) {
  const url = API + '/upload_tournament_image.php';
  if (remove) {
    try {
      const fd = new FormData(); fd.append('tournamentId', id); fd.append('remove', '1');
      const res = await pbPostWithTimeout(url, { method: 'POST', body: fd });
      const json = await pbReadReply(res);
      return res.ok ? { ok: true, image: null } : { ok: false, error: json.error || 'Could not remove image' };
    } catch (e) { return { ok: false, error: 'Network error' }; }
  }
  if (!pbIsImage(file)) return { ok: false, error: 'Please choose an image file (JPG, PNG or WEBP)' };
  const f = await pbPrepImage(file);
  if (f.size > 4 * 1024 * 1024) return { ok: false, error: 'Image is too large (max 4 MB)' };
  let lastErr = 'Upload failed';
  // attempt 1: normal multipart upload
  try {
    const fd = new FormData();
    fd.append('tournamentId', id);
    fd.append('image', f, f.name || 'banner.jpg');
    const res = await pbPostWithTimeout(url, { method: 'POST', body: fd });
    const json = await pbReadReply(res);
    if (res.ok && json.success) return { ok: true, image: json.image };
    lastErr = json.error || lastErr;
    if (res.status === 401 || res.status === 403 || res.status === 404) return { ok: false, error: lastErr };
  } catch (e) { lastErr = 'Network error'; }
  // attempt 2: JSON + base64 (works even when the host or WebView mangles multipart bodies)
  try {
    const dataUrl = await pbBlobToDataUrl(f);
    const res = await pbPostWithTimeout(url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ tournamentId: id, dataUrl }) });
    const json = await pbReadReply(res);
    if (res.ok && json.success) return { ok: true, image: json.image };
    lastErr = json.error || lastErr;
  } catch (e) { lastErr = lastErr === 'Upload failed' ? 'Network error' : lastErr; }
  return { ok: false, error: lastErr };
}
document.addEventListener('change', (e) => {
  if (e.target && e.target.id === 'tournImage') {
    const f = e.target.files[0], prev = $('#tournImagePrev');
    if (f && pbIsImage(f)) { prev.src = URL.createObjectURL(f); prev.classList.add('on'); } else prev.classList.remove('on');
  }
});

function showMsg(sel, text, isError = false) {
  const el = $(sel);
  el.textContent = text;
  el.className = 'msg' + (isError ? ' error' : ' success');
  if (!isError) setTimeout(() => { el.textContent = ''; }, 4000);
}

/* ═══════ LOADERS ═══════ */
function showSkeletons(container, n) {
  container.innerHTML = Array(n).fill('<div class="skeleton-card"></div>').join('');
}

function loadAll() {
  loadMatches();
  loadMyMatches();
  loadMyRequests();
  loadTournaments();
  loadMyTournaments();
}

async function loadFixtures() {
  const params = new URLSearchParams();
  const s = $('#filterSport').value; if (s) params.set('sport', s);
  const c = $('#filterCity').value; if (c) params.set('city', c);
  try {
    const res = await fetch(API + '/list_tournaments.php?' + params);
    const rows = await res.json();
    renderFixtures(Array.isArray(rows) ? rows : [], $('#fixtureList'));
  } catch { $('#fixtureList').innerHTML = ''; }
}

async function loadMatches() {
  loadFixtures();
  showSkeletons($('#matchList'), 3);
  const params = new URLSearchParams();
  const s = $('#filterSport').value; if (s) params.set('sport', s);
  const c = $('#filterCity').value; if (c) params.set('city', c);
  const d = $('#filterDate').value; if (d) params.set('date', d);
  try {
    const res = await fetch(API + '/list_matches.php?' + params);
    const matches = await res.json();
    renderMatches(matches, $('#matchList'), 'find');
    $('#nearbyBadge').textContent = myLocation ? '📍 sorted by nearby' : '';
  } catch {
    $('#matchList').innerHTML = '<div class="empty-state"><div class="icon">⚠️</div><h3>Could not load matches</h3></div>';
  }
}

async function loadMyMatches() {
  showSkeletons($('#myMatchList'), 2);
  try {
    const res = await fetch(API + '/my_matches.php');
    const matches = await res.json();
    $('#mineCount').textContent = matches.length;
    renderMatches(matches, $('#myMatchList'), 'mine');
  } catch {
    $('#myMatchList').innerHTML = '<div class="empty-state"><div class="icon">⚠️</div><h3>Could not load</h3></div>';
  }
}

async function loadMyRequests() {
  showSkeletons($('#requestList'), 2);
  try {
    const res = await fetch(API + '/my_requests.php');
    const rows = await res.json();
    $('#requestsCount').textContent = rows.length;
    renderRequests(rows);
  } catch {
    $('#requestList').innerHTML = '<div class="empty-state"><div class="icon">⚠️</div><h3>Could not load</h3></div>';
  }
}

async function loadTournaments() {
  showSkeletons($('#tournamentList'), 3);
  const params = new URLSearchParams();
  const s = $('#filterTournSport').value; if (s) params.set('sport', s);
  const c = $('#filterTournCity').value; if (c) params.set('city', c);
  try {
    const res = await fetch(API + '/list_tournaments.php?' + params);
    const rows = await res.json();
    $('#tournamentsCount').textContent = rows.length;
    renderTournaments(rows, $('#tournamentList'));
    $('#tournNearbyBadge').textContent = myLocation ? '📍 sorted by nearby' : '';
  } catch {
    $('#tournamentList').innerHTML = '<div class="empty-state"><div class="icon">⚠️</div><h3>Could not load tournaments</h3></div>';
  }
}

async function loadMyTournaments() {
  showSkeletons($('#myTournamentList'), 2);
  try {
    const res = await fetch(API + '/my_tournaments.php');
    const rows = await res.json();
    $('#myTournamentsCount').textContent = rows.length;
    renderTournaments(rows, $('#myTournamentList'));
  } catch {
    $('#myTournamentList').innerHTML = '<div class="empty-state"><div class="icon">⚠️</div><h3>Could not load</h3></div>';
  }
}

$('#refreshFind').onclick = async () => {
  $('#refreshFind').classList.add('spin');
  await trackLocation();
  await loadMatches();
  setTimeout(() => $('#refreshFind').classList.remove('spin'), 400);
};
$('#refreshMine').onclick = async () => {
  $('#refreshMine').classList.add('spin');
  await loadMyMatches();
  setTimeout(() => $('#refreshMine').classList.remove('spin'), 400);
};
$('#refreshReq').onclick = async () => {
  $('#refreshReq').classList.add('spin');
  await loadMyRequests();
  setTimeout(() => $('#refreshReq').classList.remove('spin'), 400);
};
$('#refreshTournaments').onclick = async () => {
  $('#refreshTournaments').classList.add('spin');
  await trackLocation();
  await loadTournaments();
  setTimeout(() => $('#refreshTournaments').classList.remove('spin'), 400);
};
$('#refreshMyTournaments').onclick = async () => {
  $('#refreshMyTournaments').classList.add('spin');
  await loadMyTournaments();
  setTimeout(() => $('#refreshMyTournaments').classList.remove('spin'), 400);
};

$('#filterSport').onchange = loadMatches;
$('#filterCity').oninput = debounce(loadMatches, 350);
$('#filterDate').onchange = loadMatches;
$('#clearFilters').onclick = () => {
  $('#filterSport').value = '';
  $('#filterCity').value = '';
  $('#filterDate').value = '';
  loadMatches();
};
$('#filterTournSport').onchange = loadTournaments;
$('#filterTournCity').oninput = debounce(loadTournaments, 350);
$('#clearTournFilters').onclick = () => {
  $('#filterTournSport').value = '';
  $('#filterTournCity').value = '';
  loadTournaments();
};
function debounce(fn, ms) { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; }

/* ═══════ DISTANCE HELPER ═══════ */
function distChipHtml(distance_km, duration_min) {
  if (distance_km === null || distance_km === undefined) return '';
  const dur = (duration_min !== null && duration_min !== undefined)
    ? ` · 🚗 ${Math.round(duration_min)} min`
    : '';
  return `<span class="chip dist">📍 ${distance_km} km${dur}</span>`;
}

/* ═══════ RENDER MATCHES ═══════ */
function renderMatches(matches, container, mode) {
  if (!Array.isArray(matches) || !matches.length) {
    const msg = mode === 'mine'
      ? 'You haven\'t created or joined any matches yet.'
      : 'No matches yet. Be the first to post one!';
    container.innerHTML = `
      <div class="empty-state">
        <div class="icon">🏟️</div>
        <h3>Nothing here yet</h3>
        <p>${msg}</p>
      </div>`;
    return;
  }
  const uid = Number(currentUser.id);
  container.innerHTML = matches.map((m) => {
    const isCreator = Number(m.createdBy) === uid;
    const alreadyIn = (m.players || []).some((p) => Number(p.id) === uid);
    const playerCount = (m.players || []).length;
    const spotsLeft = m.teamSize - playerCount;
    const pct = Math.round((playerCount / m.teamSize) * 100);
    const hasCoords = m.lat !== null && m.lng !== null;
    const lat = hasCoords ? parseFloat(m.lat) : null;
    const lng = hasCoords ? parseFloat(m.lng) : null;

    let emoji = '🏅', sportName = m.sport || 'Sport';
    const m1 = sportName.match(/^([\p{Emoji}]+)\s*(.*)$/u);
    if (m1) { emoji = m1[1]; sportName = m1[2] || sportName; }

    const distChip = distChipHtml(m.distance_km, m.duration_min);

    const destQuery = hasCoords
      ? `${lat},${lng}`
      : encodeURIComponent(`${m.location}, ${m.city}`);
    const mapActions = `
      <div class="map-actions">
        <a class="btn small map-btn" target="_blank" rel="noopener"
           href="https://www.google.com/maps/dir/?api=1&destination=${destQuery}">🧭 Directions</a>
        <a class="btn small" target="_blank" rel="noopener"
           href="https://www.google.com/maps/search/?api=1&query=${destQuery}">🗺️ View map</a>
      </div>`;

    const waText = encodeURIComponent(`Join my ${sportName} match on PlayBuddy! ${m.location}, ${m.city} on ${m.date} from ${m.startTime}-${m.endTime}`);
    const waBtn = `<a class="btn small wa-btn" target="_blank" rel="noopener" href="https://wa.me/?text=${waText}">💬 Share</a>`;

    const alreadyRequested = m.my_request_status === 'pending';
    const wasRejected = m.my_request_status === 'rejected';

    let actionBlock;
    if (isCreator) {
      actionBlock = `
        <div class="match-actions">
          <button class="btn danger small" data-delete="${m.id}">Delete match</button>
          ${waBtn}
        </div>`;
    } else if (alreadyIn) {
      actionBlock = `<p style="color:var(--ok);font-weight:800;font-size:.88rem;margin-top:.5rem">✅ You're in this match</p>`;
    } else if (alreadyRequested) {
      actionBlock = `
        <div class="match-actions">
          <span class="chip status-pending">⏳ Request pending</span>
          ${waBtn}
        </div>`;
    } else if (spotsLeft <= 0) {
      actionBlock = `
        <div class="match-actions">
          <span class="chip full">Match Full — already matched</span>
          ${waBtn}
        </div>`;
    } else {
      actionBlock = `
        <div class="match-actions">
          <button class="btn primary small" data-join="${m.id}">
            ${wasRejected ? 'Request again' : 'Request to Join'}
          </button>
          ${waBtn}
        </div>`;
    }

    const requests = (isCreator && m.requests && m.requests.length) ? `
      <div style="margin-top:.6rem">
        <strong style="font-size:.85rem">🔔 Join requests (${m.requests.length})</strong>
        ${m.requests.map((r) => `
          <div class="request-item">
            <strong>${escape(r.name)}</strong>
            ${r.contact ? ` — 📞 ${escape(r.contact)}` : ''}
            ${r.message ? `<div>${escape(r.message)}</div>` : ''}
            <div class="actions">
              <button class="btn success small" data-accept="${r.requestId}">Accept</button>
              <button class="btn danger small" data-reject="${r.requestId}">Reject</button>
            </div>
          </div>
        `).join('')}
      </div>` : '';

    return `
      <article>
        <h4>${emoji} ${escape(sportName)}</h4>
        <div class="chips">
          ${distChip}
          <span class="chip time">⏰ ${escape(m.startTime)} – ${escape(m.endTime)}</span>
          <span class="chip date">📅 ${escape(m.date)}</span>
          <span class="chip city">🏙️ ${escape(m.city)}</span>
          ${spotsLeft <= 0 ? '<span class="chip full">FULL</span>' : ''}
        </div>
        <p><strong>📍</strong> ${escape(m.location)}</p>
        <p><strong>👤</strong> Host: ${escape(m.creatorName)}</p>
        <div class="player-progress">
          <div class="label">
            <span>Players joined</span>
            <span class="count">${playerCount}/${m.teamSize}</span>
          </div>
          <div class="bar"><div class="fill" style="width:${pct}%"></div></div>
        </div>
        <div class="player-names">${(m.players || []).map(p => `<span class="pname ${Number(p.id) === Number(m.createdBy) ? 'host' : ''}">${Number(p.id) === Number(m.createdBy) ? '👑 ' : '🙋 '}${escape(p.name)}</span>`).join('')}</div>
        ${m.notes ? `<p><strong>📝</strong> ${escape(m.notes)}</p>` : ''}
        ${mapActions}
        ${requests}
        ${actionBlock}
      </article>
    `;
  }).join('');
}

/* ═══════ RENDER REQUESTS ═══════ */
function renderRequests(rows) {
  const container = $('#requestList');
  if (!rows.length) {
    container.innerHTML = `
      <div class="empty-state">
        <div class="icon">📨</div>
        <h3>No requests yet</h3>
        <p>When you ask to join a match, it will appear here.</p>
      </div>`;
    return;
  }
  container.innerHTML = rows.map(r => {
    let emoji = '🏅', sportName = r.sport || 'Sport';
    const m1 = sportName.match(/^([\p{Emoji}]+)\s*(.*)$/u);
    if (m1) { emoji = m1[1]; sportName = m1[2] || sportName; }

    const statusChip = r.status === 'pending'
      ? '<span class="chip status-pending">⏳ Pending</span>'
      : r.status === 'accepted'
        ? '<span class="chip status-accepted">✅ Accepted</span>'
        : '<span class="chip status-rejected">❌ Declined</span>';

    const distChip = distChipHtml(r.distance_km, r.duration_min);

    const hasCoords = r.lat !== null && r.lng !== null;
    const destQuery = hasCoords
      ? `${r.lat},${r.lng}`
      : encodeURIComponent(`${r.location}, ${r.city}`);

    const mapActions = `
      <div class="map-actions">
        <a class="btn small map-btn" target="_blank" rel="noopener"
           href="https://www.google.com/maps/dir/?api=1&destination=${destQuery}">🧭 Directions</a>
        <a class="btn small" target="_blank" rel="noopener"
           href="https://www.google.com/maps/search/?api=1&query=${destQuery}">🗺️ View map</a>
      </div>`;

    const hostContactLine = (r.status === 'accepted' && r.creator_contact)
      ? `<p><strong>📞</strong> Host contact: <a href="tel:${escape(r.creator_contact)}" style="color:var(--court);font-weight:700">${escape(r.creator_contact)}</a></p>` : '';

    return `
      <article>
        <h4>${emoji} ${escape(sportName)}</h4>
        <div class="chips">
          ${statusChip}
          ${distChip}
          <span class="chip time">⏰ ${escape(r.startTime)} – ${escape(r.endTime)}</span>
          <span class="chip date">📅 ${escape(r.match_date)}</span>
          <span class="chip city">🏙️ ${escape(r.city)}</span>
        </div>
        <p><strong>📍</strong> ${escape(r.location)}</p>
        <p><strong>👤</strong> Host: ${escape(r.creator_name)}</p>
        <p><strong>👥</strong> ${r.player_count}/${r.team_size} players</p>
        ${hostContactLine}
        ${r.message ? `<p><strong>📝</strong> ${escape(r.message)}</p>` : ''}
        ${mapActions}
      </article>
    `;
  }).join('');
}

/* ═══════ RENDER TOURNAMENTS ═══════ */
function renderTournaments(rows, container) {
  if (!Array.isArray(rows) || !rows.length) {
    container.innerHTML = `
      <div class="empty-state">
        <div class="icon">🏆</div>
        <h3>No tournaments yet</h3>
        <p>Be the first to organise one!</p>
      </div>`;
    return;
  }
  const uid = Number(currentUser.id);

  container.innerHTML = rows.map(t => {
    const isHost = Number(t.created_by) === uid;
    const teamsJoined = t.teams_joined;
    const maxTeams = t.max_teams;
    const spotsLeft = maxTeams - teamsJoined;
    const pct = Math.round((teamsJoined / maxTeams) * 100);
    const isFull = spotsLeft <= 0;

    let emoji = '🏆', sportName = t.sport || 'Sport';
    const m1 = sportName.match(/^([\p{Emoji}]+)\s*(.*)$/u);
    if (m1) { emoji = m1[1]; sportName = m1[2] || sportName; }

    const distChip = distChipHtml(t.distance_km, t.duration_min);
    const tStatus = t.status || 'open';
    const statusChip = tStatus === 'ongoing' ? '<span class="chip">🔴 Live</span>'
                     : tStatus === 'completed' ? '<span class="chip">✅ Completed</span>' : '';

    const hasCoords = t.lat !== null && t.lng !== null;
    const destQuery = hasCoords
      ? `${t.lat},${t.lng}`
      : encodeURIComponent(`${t.location}, ${t.city}`);

    const entryFee = t.entry_fee > 0 ? `₹${Number(t.entry_fee).toLocaleString()}` : 'Free';
    const winnerPrize = t.prize_winner > 0 ? `₹${Number(t.prize_winner).toLocaleString()}` : '—';
    const runnerPrize = t.prize_runner > 0 ? `₹${Number(t.prize_runner).toLocaleString()}` : '—';

    // Team pills
    const teamPills = (t.accepted_teams || []).map(team =>
      `<span class="team-pill">👥 ${escape(team.team_name)} · ${Number(team.team_size) || ''}p</span>`
    ).join('');

    // Host-actions: pending team requests
    const pendingTeams = (isHost && t.pending_teams && t.pending_teams.length) ? `
      <div style="margin-top:.6rem">
        <strong style="font-size:.85rem">🔔 Pending team requests (${t.pending_teams.length})</strong>
        ${t.pending_teams.map(p => `
          <div class="request-item">
            <strong>${escape(p.team_name)}</strong> — ${p.team_size} players
            ${p.contact ? ` · 📞 ${escape(p.contact)}` : ''}
            ${p.players ? `<div style="font-size:.8rem;color:var(--muted)">🎽 ${escape(p.players)}</div>` : ''}
            ${p.message ? `<div style="font-style:italic">"${escape(p.message)}"</div>` : ''}
            <div class="actions">
              <button class="btn success small" data-accept-team="${p.id}">Accept</button>
              <button class="btn danger small" data-reject-team="${p.id}">Reject</button>
            </div>
          </div>
        `).join('')}
      </div>` : '';

    // Action block
    let actionBlock;
    if (isHost) {
      actionBlock = `
        <div class="match-actions">
          <button class="btn primary small" data-view-tourn="${t.id}" data-tab-open="bracket">🗂️ Manage bracket & scores</button>
          <button class="btn danger small" data-delete-tourn="${t.id}">Delete</button>
        </div>`;
    } else if (t.my_team_status === 'pending') {
      actionBlock = `
        <div class="match-actions">
          <span class="chip status-pending">⏳ Team pending approval</span>
          <button class="btn small" data-view-tourn="${t.id}">📋 Details & bracket</button>
        </div>`;
    } else if (t.my_team_status === 'accepted') {
      actionBlock = `
        <div class="match-actions">
          <span class="chip status-accepted">✅ Your team is in!</span>
          <button class="btn primary small" data-view-tourn="${t.id}" data-tab-open="overview">👥 Add / edit my players</button>
          <button class="btn small" data-view-tourn="${t.id}">📋 Details & bracket</button>
        </div>`;
    } else if (tStatus !== 'open') {
      actionBlock = `
        <div class="match-actions">
          <span class="chip full">Registrations closed</span>
          <button class="btn small" data-view-tourn="${t.id}" data-tab-open="bracket">🌳 View bracket</button>
        </div>`;
    } else if (isFull) {
      actionBlock = `
        <div class="match-actions">
          <span class="chip full">All slots filled</span>
          <button class="btn small" data-view-tourn="${t.id}">📋 Details & bracket</button>
        </div>`;
    } else {
      actionBlock = `
        <div class="match-actions">
          <button class="btn primary small" data-join-tourn="${t.id}" data-tourn-title="${escape(t.title)}">Register team</button>
          <button class="btn small" data-view-tourn="${t.id}">📋 Details & bracket</button>
        </div>`;
    }

    return `
      <article class="tournament-card" style="padding:0;border-radius:var(--r-md)">
        <div class="tournament-hero ${t.image ? 'has-img' : ''}" ${t.image ? `style="background-image:linear-gradient(180deg,rgba(10,11,36,.1) 25%,rgba(10,11,36,.85)),url('${escape(tImg(t))}')"` : ''}>
          <div class="tournament-title">${emoji} ${escape(t.title)}</div>
          <div class="chips">
            <span class="chip">🏆 ${escape(sportName)}</span>
            <span class="chip">📅 ${escape(t.start_date)}${t.end_date ? ' → ' + escape(t.end_date) : ''}</span>
            <span class="chip">🏙️ ${escape(t.city)}</span>
            ${distChip}
            ${statusChip}
          </div>
        </div>

        <div class="tournament-body">
          <p><strong>📍</strong> ${escape(t.location)}</p>
          <p><strong>👤</strong> Host: ${escape(t.host_name)}</p>
          ${(tStatus === 'completed' && t.winner_name) ? `<div class="champ-banner" style="margin-top:.6rem"><div><div class="big">🏆 ${escape(t.winner_name)}</div><small>Champions${t.runner_name ? ' · 🥈 ' + escape(t.runner_name) : ''}</small></div></div>` : ''}

          <div class="prizes-row">
            <div class="prize-box">
              <div class="p-label">💰 Entry Fee</div>
              <div class="p-value" style="color:var(--court)">${entryFee}</div>
            </div>
            <div class="prize-box">
              <div class="p-label">🥇 Winner</div>
              <div class="p-value">${winnerPrize}</div>
            </div>
          </div>
          ${t.prize_runner > 0 ? `
            <div class="prizes-row" style="grid-template-columns:1fr">
              <div class="prize-box silver">
                <div class="p-label">🥈 Runner-up</div>
                <div class="p-value">${runnerPrize}</div>
              </div>
            </div>
          ` : ''}

          <div class="team-slots">
            <span>👥 Teams joined</span>
            <span class="slots-count">${teamsJoined} / ${maxTeams}</span>
          </div>
          <div class="player-progress">
            <div class="bar"><div class="fill" style="width:${pct}%;background:linear-gradient(90deg,#f59e0b,#b45309)"></div></div>
          </div>

          ${teamPills ? `<div class="accepted-teams">${teamPills}</div>` : '<p style="font-size:.8rem;color:var(--muted);margin-top:.3rem">No team has joined yet.</p>'}

          ${t.rules ? `<div class="rules-box"><strong>📜 Rules</strong>${escape(t.rules)}</div>` : ''}
          ${t.awards ? `<div class="rules-box" style="border-left-color:var(--gold)"><strong>🎖️ Awards</strong>${escape(t.awards)}</div>` : ''}

          <div class="map-actions">
            <a class="btn small map-btn" target="_blank" rel="noopener"
               href="https://www.google.com/maps/dir/?api=1&destination=${destQuery}">🧭 Directions</a>
            <a class="btn small" target="_blank" rel="noopener"
               href="https://www.google.com/maps/search/?api=1&query=${destQuery}">🗺️ View map</a>
          </div>

          ${pendingTeams}
          ${actionBlock}
        </div>
      </article>
    `;
  }).join('');
}

function renderFixtures(rows, container) {
  const open = (rows || []).filter(t => (t.status || 'open') === 'open');
  if (!open.length) { container.innerHTML = ''; return; }
  const uid = Number(currentUser.id);
  container.innerHTML = `<div class="fixture-head">🏆 Tournament fixtures <span>Host a team? Request to join before slots fill up</span></div>` + open.map(t => {
    const isHost = Number(t.created_by) === uid;
    let emoji = '🏆', sportName = t.sport || 'Sport';
    const m1 = sportName.match(/^([\p{Emoji}]+)\s*(.*)$/u);
    if (m1) { emoji = m1[1]; sportName = m1[2] || sportName; }
    const pct = Math.min(100, Math.round((t.teams_joined / t.max_teams) * 100));
    const isFull = t.teams_joined >= t.max_teams;
    const fee = t.entry_fee > 0 ? `💰 ₹${Number(t.entry_fee).toLocaleString()}` : '💰 Free entry';
    let action;
    if (isHost) action = `<button class="btn primary small" data-view-tourn="${t.id}" data-tab-open="bracket">🗂️ Manage</button>`;
    else if (t.my_team_status === 'pending') action = `<span class="chip status-pending">⏳ Request sent</span>`;
    else if (t.my_team_status === 'accepted') action = `<span class="chip status-accepted">✅ Your team is in</span>`;
    else if (isFull) action = `<span class="chip full">All slots filled</span>`;
    else action = `<button class="btn primary small" data-join-tourn="${t.id}" data-tourn-title="${escape(t.title)}">🙋 Request to join</button>`;
    return `
      <article class="fixture">
        <span class="fixture-ribbon">TOURNAMENT FIXTURE</span>
        <div class="fixture-main">
          <div class="fixture-emoji">${emoji}</div>
          <div>
            <h3 class="fixture-title">${escape(t.title)}</h3>
            <div class="fixture-host">Hosted by <strong>${escape(t.host_name)}</strong></div>
          </div>
        </div>
        <div class="fixture-dates"><span>📅 ${escape(t.start_date)}</span>${t.end_date ? `<i>→</i><span>${escape(t.end_date)}</span>` : ''}</div>
        <div class="chips">
          <span class="chip">${escape(sportName)}</span>
          <span class="chip">🏙️ ${escape(t.city)}</span>
          ${distChipHtml(t.distance_km, t.duration_min)}
        </div>
        <div class="prizes">
          ${t.prize_winner > 0 ? `<span class="chip">🥇 ₹${Number(t.prize_winner).toLocaleString()}</span>` : ''}
          ${t.prize_runner > 0 ? `<span class="chip">🥈 ₹${Number(t.prize_runner).toLocaleString()}</span>` : ''}
          <span class="chip">${fee}</span>
          ${t.awards ? `<span class="chip">🎖️ Awards</span>` : ''}
        </div>
        <div class="slots-line"><span>📍 ${escape(t.location)}</span><span>👥 Teams joined <b>${t.teams_joined}/${t.max_teams}</b></span></div>
        <div class="bar"><div class="fill" style="width:${pct}%"></div></div>
        <div class="prizes" style="margin-top:.6rem">${(t.accepted_teams || []).length ? t.accepted_teams.map(x => `<span class="chip">👥 ${escape(x.team_name)}</span>`).join('') : '<span style="font-size:.78rem;color:#a9acd8">Be the first team to join!</span>'}</div>
        <div class="match-actions">
          ${action}
          <button class="btn small" data-view-tourn="${t.id}">📋 Details</button>
        </div>
      </article>`;
  }).join('');
}

// One URL for every tournament picture (served by PHP, so it shows even if /uploads is blocked by the host)
function tImg(t) { return t && t.image ? 'api/tournament_image.php?id=' + encodeURIComponent(t.id) + '&v=' + encodeURIComponent(String(t.image).split('/').pop().split('?').pop()) : ''; }
function escape(s) {
  return String(s == null ? '' : s).replace(/[&<>"']/g, (c) =>
    ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

/* ═══════ PROFILE ═══════ */
async function openProfile() {
  const res = await fetch(API + '/profile.php');
  if (!res.ok) return alert('Could not load profile');
  const p = await res.json();
  $('#profileName').textContent = p.name;
  $('#profileEmail').textContent = p.email;
  $('#profileAvatar').textContent = (p.name || 'P').charAt(0).toUpperCase();
  $('#statCreated').textContent = p.matches_created;
  $('#statJoined').textContent = p.matches_joined;
  $('#statVerified').textContent = p.verified ? '✓' : '—';
  const joined = p.created_at ? new Date(p.created_at.replace(' ', 'T')).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '—';
  $('#profileDetails').innerHTML = `
    <div class="profile-row"><span class="label">Username</span><span class="value">@${escape(p.username)}</span></div>
    <div class="profile-row"><span class="label">Contact</span><span class="value">${escape(p.contact)}</span></div>
    <div class="profile-row"><span class="label">City</span><span class="value">${escape(p.city)}</span></div>
    <div class="profile-row"><span class="label">Email verified</span><span class="value">${p.verified ? '<span class="badge-verified">✓ Verified</span>' : 'Not verified'}</span></div>
    <div class="profile-row"><span class="label">Joined</span><span class="value">${joined}</span></div>
  `;
  $('#profileModal').classList.remove('hidden');
}

/* ═══════ CLICK DELEGATION ═══════ */
document.addEventListener('click', async (e) => {
  const joinBtn = e.target.closest('[data-join]');
  const acceptBtn = e.target.closest('[data-accept]');
  const rejectBtn = e.target.closest('[data-reject]');
  const deleteBtn = e.target.closest('[data-delete]');
  const joinTournBtn = e.target.closest('[data-join-tourn]');
  const acceptTeamBtn = e.target.closest('[data-accept-team]');
  const rejectTeamBtn = e.target.closest('[data-reject-team]');
  const deleteTournBtn = e.target.closest('[data-delete-tourn]');
  const viewTournBtn = e.target.closest('[data-view-tourn]');

  if (joinBtn) {
    pendingJoinMatchId = joinBtn.dataset.join;
    $('#joinContact').value = currentUser.contact || '';
    $('#joinMessage').value = '';
    $('#joinModal').classList.remove('hidden');
  }
  if (acceptBtn) {
    await fetch(API + '/accept_request.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ requestId: acceptBtn.dataset.accept }) });
    loadMatches(); loadMyMatches(); loadNotifications();
  }
  if (rejectBtn) {
    await fetch(API + '/reject_request.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ requestId: rejectBtn.dataset.reject }) });
    loadMatches(); loadMyMatches(); loadNotifications();
  }
  if (deleteBtn) {
    if (!confirm('Delete this match? Approved players will be notified with your contact number.')) return;
    await fetch(API + '/delete_match.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ matchId: deleteBtn.dataset.delete }) });
    loadMatches(); loadMyMatches();
  }
  if (joinTournBtn) {
    pendingJoinTournamentId = joinTournBtn.dataset.joinTourn;
    $('#teamName').value = '';
    $('#teamSize').value = '';
    $('#teamContact').value = currentUser.contact || '';
    $('#teamPlayers').value = '';
    $('#teamMessage').value = '';
    $('#joinTournModal').classList.remove('hidden');
  }
  if (acceptTeamBtn) {
    await fetch(API + '/accept_team.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ teamId: acceptTeamBtn.dataset.acceptTeam }) });
    loadTournaments(); loadMyTournaments(); loadNotifications();
  }
  if (rejectTeamBtn) {
    await fetch(API + '/reject_team.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ teamId: rejectTeamBtn.dataset.rejectTeam }) });
    loadTournaments(); loadMyTournaments(); loadNotifications();
  }
  if (deleteTournBtn) {
    if (!confirm('Delete this tournament? All registered teams will be notified.')) return;
    await fetch(API + '/delete_tournament.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ tournamentId: deleteTournBtn.dataset.deleteTourn }) });
    loadTournaments(); loadMyTournaments();
  }
  if (viewTournBtn) {
    openTournDetails(viewTournBtn.dataset.viewTourn, viewTournBtn.dataset.tabOpen || 'overview');
  }
});

$('#joinCancel').onclick = () => { $('#joinModal').classList.add('hidden'); pendingJoinMatchId = null; };
$('#joinSend').onclick = async () => {
  if (!pendingJoinMatchId) return;
  const res = await fetch(API + '/request_join.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      matchId: pendingJoinMatchId,
      contact: $('#joinContact').value,
      message: $('#joinMessage').value
    })
  });
  const json = await res.json();
  if (!res.ok) return alert(json.error);
  $('#joinModal').classList.add('hidden');
  pendingJoinMatchId = null;
  loadMatches();
  loadMyRequests();
  setTimeout(loadNotifications, 500);
};

$('#joinTournCancel').onclick = () => { $('#joinTournModal').classList.add('hidden'); pendingJoinTournamentId = null; };
$('#joinTournSend').onclick = async () => {
  if (!pendingJoinTournamentId) return;
  const teamName = $('#teamName').value.trim();
  const teamSize = parseInt($('#teamSize').value);
  if (!teamName) return alert('Team name required');
  if (!teamSize || teamSize < 2) return alert('Team size must be 2 or more');

  const res = await fetch(API + '/join_tournament.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
      tournamentId: pendingJoinTournamentId,
      teamName, teamSize,
      contact: $('#teamContact').value,
      players: $('#teamPlayers').value,
      message: $('#teamMessage').value
    })
  });
  const json = await res.json();
  if (!res.ok) return alert(json.error);
  $('#joinTournModal').classList.add('hidden');
  pendingJoinTournamentId = null;
  loadTournaments();
  loadFixtures();
  loadMyTournaments();
  setTimeout(loadNotifications, 500);
};

/* ═══════ TOURNAMENT DETAILS MODAL (overview · bracket · schedule) ═══════ */
let tournState = { t: null, b: null, tab: 'overview', id: null };
let editingMatch = null;

async function openTournDetails(id, tab) {
  const [r1, r2] = await Promise.all([
    fetch(API + '/tournament_details.php?id=' + id),
    fetch(API + '/tournament_bracket.php?id=' + id)
  ]);
  if (!r1.ok) return alert('Could not load');
  const t = await r1.json();
  const b = r2.ok ? await r2.json() : null;   // null if migration not run yet
  tournState = { t, b, tab: tab || 'overview', id };
  renderTournModal();
  $('#tournDetailsModal').classList.remove('hidden');
}

function fmtDate(d) {
  if (!d) return '';
  const dt = new Date(d + 'T00:00:00');
  return dt.toLocaleDateString(undefined, { day: 'numeric', month: 'short', weekday: 'short' });
}

function renderTournModal() {
  const { t, b, tab } = tournState;
  let emoji = '🏆', sportName = t.sport || 'Sport';
  const m1 = sportName.match(/^([\p{Emoji}]+)\s*(.*)$/u);
  if (m1) { emoji = m1[1]; sportName = m1[2] || sportName; }

  const status = t.status || 'open';
  const statusLabel = status === 'ongoing' ? '🔴 Live' : status === 'completed' ? '✅ Completed' : '🟢 Registrations open';

  const champ = (status === 'completed' && t.winner_name) ? `
    <div class="champ-banner">
      <div style="font-size:2.4rem">🏆</div>
      <div><div class="big">${escape(t.winner_name)}</div><small>Champions${t.prize_winner > 0 ? ' · ₹' + Number(t.prize_winner).toLocaleString() : ''}</small></div>
      ${t.runner_name ? `<div style="margin-left:auto"><div style="font-weight:800">🥈 ${escape(t.runner_name)}</div><small style="color:var(--muted)">Runner-up${t.prize_runner > 0 ? ' · ₹' + Number(t.prize_runner).toLocaleString() : ''}</small></div>` : ''}
    </div>` : '';

  const tabs = [['overview', '📋 Overview'], ['fixtures', '🎴 Fixtures'], ['bracket', '🌳 Bracket'], ['scorecards', '🧾 Scorecards'], ['image', '🖼️ Image']].map(([k, label]) =>
    `<button class="t-tab ${k === tab ? 'active' : ''}" data-ttab="${k}">${label}</button>`).join('');

  let pane = '';
  if (tab === 'overview') pane = overviewPane(t);
  else if (tab === 'bracket') pane = bracketPane(t, b);
  else if (tab === 'fixtures') pane = fixturesPane(t, b);
  else if (tab === 'image') pane = imagePane(t);
  else pane = scorecardsPane(t, b);

  $('#tournDetailsBody').innerHTML = `
    <div style="${t.image ? `background:linear-gradient(180deg,rgba(10,11,36,.2),rgba(10,11,36,.85)),url('${escape(tImg(t))}') center/cover;min-height:170px;display:flex;flex-direction:column;justify-content:flex-end;` : 'background:linear-gradient(135deg,#f59e0b,#b45309);'}border-radius:18px;padding:1.4rem;color:#fff;margin-bottom:1rem">
      <h2 style="font-size:1.4rem;margin-bottom:.4rem">${emoji} ${escape(t.title)}</h2>
      <p style="opacity:.92;font-size:.9rem">🏆 ${escape(sportName)} · Host: ${escape(t.host_name)} · ${statusLabel}</p>
    </div>
    ${champ}
    <div class="t-tabs">${tabs}</div>
    ${pane}`;
}

function imagePane(t) {
  const isHost = Number(t.created_by) === Number(currentUser.id);
  const url = tImg(t);
  const img = url
    ? `<a href="${escape(url)}" target="_blank" rel="noopener"><img class="t-poster" src="${escape(url)}" alt="${escape(t.title)} poster" onerror="this.outerHTML='<div class=&quot;empty-state&quot;><div class=&quot;icon&quot;>⚠️</div><h3>Image could not be loaded</h3><p>The file may have been deleted. The host can upload it again.</p></div>'" /></a>`
    : `<div class="empty-state"><div class="icon">🖼️</div><h3>No image yet</h3><p>${isHost ? 'Upload a poster or banner below. Everyone who opens this tournament will see it.' : 'The host has not added an image.'}</p></div>`;
  const ctrl = isHost ? `
    <div class="rules-box" style="margin-bottom:1rem"><strong>🖼️ ${t.image ? 'Change' : 'Add'} tournament image</strong>Shown on the tournament card and at the top of this page.
      <div class="img-ctrl"><input type="file" id="tImgFile" accept="image/*" />
        <button class="btn small primary" type="button" data-timg-up>⬆️ ${t.image ? 'Replace' : 'Upload'}</button>
        ${t.image ? '<button class="btn small danger" type="button" data-timg-rm>Remove</button>' : ''}</div>
      <p id="tImgMsg" class="msg"></p></div>` : '';
  return img + ctrl;
}

function overviewPane(t) {
  const entryFee = t.entry_fee > 0 ? `₹${Number(t.entry_fee).toLocaleString()}` : 'Free';
  const winner = t.prize_winner > 0 ? `₹${Number(t.prize_winner).toLocaleString()}` : '—';
  const runner = t.prize_runner > 0 ? `₹${Number(t.prize_runner).toLocaleString()}` : '—';
  const teamsHtml = teamsJoinedHtml(t);
  return `
    <div class="profile-stats" style="grid-template-columns:repeat(3,1fr);margin-bottom:1rem">
      <div class="profile-stat"><strong>${entryFee}</strong><span>Entry Fee</span></div>
      <div class="profile-stat"><strong style="color:var(--gold)">${winner}</strong><span>🥇 Winner</span></div>
      <div class="profile-stat"><strong style="color:#cbd5e1">${runner}</strong><span>🥈 Runner-up</span></div>
    </div>
    <div class="profile-row"><span class="label">📅 Dates</span><span class="value">${escape(t.start_date)}${t.end_date ? ' → ' + escape(t.end_date) : ''}</span></div>
    <div class="profile-row"><span class="label">📍 Venue</span><span class="value">${escape(t.location)}, ${escape(t.city)}</span></div>
    <div class="profile-row"><span class="label">👥 Slots</span><span class="value">${t.teams_joined} / ${t.max_teams} teams</span></div>
    ${t.contact ? `<div class="profile-row"><span class="label">📞 Contact</span><span class="value">${escape(t.contact)}</span></div>` : ''}
    ${t.rules ? `<div class="rules-box" style="margin-top:1rem"><strong>📜 Rules & Regulations</strong>${escape(t.rules)}</div>` : ''}
    ${t.awards ? `<div class="rules-box" style="margin-top:.8rem;border-left-color:var(--gold)"><strong>🎖️ Awards</strong>${escape(t.awards)}</div>` : ''}
    <h3 style="margin:1.2rem 0 .6rem;font-size:1.05rem">👥 Teams joined (${t.teams_joined}/${t.max_teams})</h3>
    <div>${teamsHtml}</div>`;
}

function teamRowHtml(team, m, score) {
  const win = m.winner_team_id && team && m.winner_team_id === team.id;
  const name = team ? escape(team.name) : (m.status === 'bye' ? 'BYE' : 'TBD');
  return `<div class="b-team ${win ? 'win' : ''} ${team ? '' : 'tbd'}"><span class="nm">${name}</span><span class="sc">${score === null || score === undefined ? '' : score}</span></div>`;
}

function matchBoxHtml(m, canManage) {
  const editable = canManage && m.status !== 'bye';
  const when = (m.scheduled_date || m.scheduled_time)
    ? `${m.scheduled_date ? fmtDate(m.scheduled_date) : ''}${m.scheduled_time ? ' · ' + m.scheduled_time : ''}`
    : (m.status === 'bye' ? 'Bye — advances' : (editable ? '＋ set schedule' : 'Not scheduled'));
  const tag = m.status === 'live' ? '<b style="color:var(--danger)">● LIVE</b>' : (m.status === 'completed' ? 'FT' : '');
  return `
    <div class="b-match ${editable ? 'editable' : ''} ${m.status === 'live' ? 'live' : ''}" ${editable ? `data-edit-match="${m.id}"` : (m.status === 'completed' ? `data-view-score="${m.id}" style="cursor:pointer"` : '')}>
      ${teamRowHtml(m.team1, m, m.score1)}
      ${teamRowHtml(m.team2, m, m.score2)}
      <div class="b-meta"><span>${when}</span><span>${tag}</span></div>
    </div>`;
}

function bracketPane(t, b) {
  if (!b) return `<p style="color:var(--muted)">Bracket is not available yet. (Run <code>migration_playbuddy.sql</code> on the database.)</p>`;
  const canManage = b.can_manage;
  const status = b.tournament.status || 'open';
  const hasMatches = b.matches.length > 0;
  const anyDone = b.matches.some(m => m.status === 'completed');

  let controls = '';
  if (canManage) {
    if (!hasMatches) {
      controls = b.teams.length >= 2
        ? `<div class="rules-box" style="margin-bottom:1rem"><strong>Ready to start?</strong>${b.teams.length} teams are accepted. Generating the bracket closes registrations and randomly draws the first round (byes are added automatically if the number of teams is odd).
             <div style="margin-top:.7rem"><button class="btn primary" data-gen-bracket>🎲 Close registrations & generate bracket</button></div></div>`
        : `<div class="rules-box" style="margin-bottom:1rem"><strong>Waiting for teams</strong>Accept at least 2 teams from the “Pending team requests” on your tournament card, then come back here to generate the bracket.</div>`;
    } else if (!anyDone) {
      controls = `<div style="margin-bottom:.8rem"><button class="btn small" data-gen-bracket>🔀 Re-draw bracket</button> <span style="font-size:.78rem;color:var(--muted)">Possible until the first result is saved.</span></div>`;
    } else {
      controls = `<p style="font-size:.8rem;color:var(--muted);margin-bottom:.8rem">Tap a match to update its schedule or score. Winners move to the next round automatically.</p>`;
    }
    if (hasMatches && !anyDone) controls += `<p style="font-size:.8rem;color:var(--muted);margin-bottom:.8rem">Tap any match box to set its date, time, venue and score.</p>`;
  }
  if (!hasMatches) {
    return controls || `<div class="empty-state"><div class="icon">🌳</div><h3>Bracket not drawn yet</h3><p>The host will publish the fixtures once registrations close.</p></div>`;
  }

  const rounds = {};
  b.matches.forEach(m => { (rounds[m.round_no] = rounds[m.round_no] || []).push(m); });
  let cols = '';
  for (let r = 1; r <= b.rounds; r++) {
    const ms = rounds[r] || [];
    const slots = ms.map((m, i) => {
      const pos = r < b.rounds ? (i % 2 === 0 ? 'top' : 'bot') : 'last';
      return `<div class="b-slot ${pos} ${r > 1 ? 'hasprev' : ''}">${matchBoxHtml(m, canManage)}</div>`;
    }).join('');
    cols += `<div class="b-round"><div class="b-round-title">${escape(ms[0] ? ms[0].round_name : '')}</div>${slots}</div>`;
  }
  const champ = b.tournament.winner
    ? `<div class="b-champ"><div class="cup">🏆</div><div class="nm">${escape(b.tournament.winner.name)}</div><small style="color:var(--muted)">Champions</small></div>`
    : `<div class="b-champ" style="opacity:.45"><div class="cup">🏆</div><small style="color:var(--muted)">Champion TBD</small></div>`;
  return `${controls}<div class="bracket-wrap"><div class="bracket">${cols}${champ}</div></div>`;
}

function teamBadge(team) {
  const name = team ? team.name : '?';
  let h = 0; for (const ch of name) h = (h * 31 + ch.charCodeAt(0)) % 360;
  const letters = team ? name.trim().split(/\s+/).slice(0, 2).map(w => w[0]).join('').toUpperCase() : '?';
  return `<div class="vs-badge" style="background:linear-gradient(135deg,hsl(${h},80%,58%),hsl(${(h + 50) % 360},75%,42%))">${escape(letters)}</div>`;
}

function hasScoreDraft(id) { try { return !!localStorage.getItem('pb_tm_' + id); } catch (e) { return false; } }

function fixturesPane(t, b) {
  if (!b || !b.matches.length) return `<div class="empty-state"><div class="icon">🎴</div><h3>No fixtures yet</h3><p>Fixture cards appear once the host generates the bracket.</p></div>`;
  const canManage = b.can_manage;
  let html = '<div class="vs-grid">', lastRound = 0;
  b.matches.filter(m => m.status !== 'bye').forEach(m => {
    if (m.round_no !== lastRound) { html += `<div class="vs-round">${escape(m.round_name)}</div>`; lastRound = m.round_no; }
    const cls = m.status === 'live' ? 'live' : m.status === 'completed' ? 'done' : '';
    const stTxt = m.status === 'live' ? '● LIVE' : m.status === 'completed' ? 'FULL TIME' : (m.scheduled_date ? 'SCHEDULED' : 'TBA');
    const side = (team, other) => `<div class="vs-team ${m.winner_team_id && team && m.winner_team_id === team.id ? 'win' : ''} ${team ? '' : 'tbd'}">${teamBadge(team)}<div class="vs-name">${team ? escape(team.name) : 'To be decided'}</div></div>`;
    const mid = m.status === 'completed' ? `${m.score1} <span style="color:var(--muted)">:</span> ${m.score2}<small>FINAL</small>` : `VS<small>MATCH ${m.match_no}</small>`;
    html += `
      <div class="vs-card ${cls}">
        <div class="vs-top"><span>${escape(m.round_name)} · #${m.match_no}</span><span class="st">${stTxt}</span></div>
        <div class="vs-body">${side(m.team1)}<div class="vs-mid">${mid}</div>${side(m.team2)}</div>
        <div class="vs-foot">
          <span>📅 ${m.scheduled_date ? fmtDate(m.scheduled_date) : 'Date TBA'}</span>
          <span>⏰ ${m.scheduled_time || 'Time TBA'}</span>
          <span>📍 ${escape(m.venue || t.location || 'Venue TBA')}</span>
        </div>
        <div class="vs-act">
          ${isCricket(t.sport) && m.team1 && m.team2 && canManage && m.status !== 'completed' && m.setup_status && m.setup_status !== 'setup' ? `<button class="btn small" data-open-cricket="${m.id}">🏏 Continue old scorer</button>` : ''}
          ${(!isCricket(t.sport) || !(m.setup_status && m.setup_status !== 'setup')) && m.team1 && m.team2 && canManage && m.status !== 'completed' ? `<button class="btn small primary" data-open-scorer="${m.id}">🎯 ${hasScoreDraft(m.id) ? 'Continue scoring' : 'Start scoring'}</button>` : ''}
          ${isCricket(t.sport) && m.setup_status && m.setup_status !== 'setup' ? `<button class="btn small" data-open-cricket="${m.id}" data-cricket-tab="card">🧾 Full scorecard</button>` : (m.status === 'completed' ? `<button class="btn small" data-view-score="${m.id}">🧾 Scorecard</button>` : '')}
          ${canManage ? `<button class="btn small" data-edit-match="${m.id}">${isCricket(t.sport) ? '🗓️ Schedule' : '✏️ Schedule / score'}</button>` : ''}
          ${m.officials ? `<div style="width:100%;text-align:center;font-size:.74rem;color:var(--muted)">🧑‍⚖️ ${escape(m.officials)}</div>` : ''}
        </div>
      </div>`;
  });
  return html + '</div>';
}

function scoreCardHtml(m, b) {
  const w = m.winner_team_id;
  const n1 = m.team1 ? escape(m.team1.name) : 'TBD', n2 = m.team2 ? escape(m.team2.name) : 'TBD';
  const when = [m.scheduled_date ? fmtDate(m.scheduled_date) : '', m.scheduled_time || '', m.venue ? '📍 ' + m.venue : ''].filter(Boolean).join(' · ');
  const winnerName = w && m.team1 && m.team2 ? (w === m.team1.id ? m.team1.name : m.team2.name) : null;
  return `
    <div class="score-card" id="sc-${m.id}">
      <div class="sc-head"><span>${escape(m.round_name)} · Match ${m.match_no}</span><span>${m.status === 'live' ? '● LIVE' : 'FULL TIME'}</span></div>
      <div class="sc-main">
        <div class="sc-team ${w && m.team1 && w === m.team1.id ? 'win' : ''}">${n1}${m.breakdown1 ? `<small>${escape(m.breakdown1)}</small>` : ''}</div>
        <div class="sc-score">${m.score1 == null ? '–' : m.score1}<i>:</i>${m.score2 == null ? '–' : m.score2}</div>
        <div class="sc-team ${w && m.team2 && w === m.team2.id ? 'win' : ''}">${n2}${m.breakdown2 ? `<small>${escape(m.breakdown2)}</small>` : ''}</div>
      </div>
      <div class="sc-extra">
        ${winnerName ? `<div>🏅 <b>Winner:</b> ${escape(winnerName)}</div>` : ''}
        ${m.mom ? `<div>⭐ <b>Man of the match:</b> ${escape(m.mom)}</div>` : ''}
        ${m.summary ? `<div>📝 ${escape(m.summary)}</div>` : ''}
        ${when ? `<div style="color:var(--muted)">${escape(when)}</div>` : ''}
        ${b.can_manage ? `<div><button class="btn small" data-edit-match="${m.id}">✏️ Edit scorecard</button></div>` : ''}
      </div>
    </div>`;
}

function scorecardsPane(t, b) {
  if (!b || !b.matches.length) return `<div class="empty-state"><div class="icon">🧾</div><h3>No scorecards yet</h3><p>Scorecards appear after the bracket is drawn and results are entered.</p></div>`;
  const played = b.matches.filter(m => m.status === 'completed' || m.status === 'live').slice().reverse();
  const champ = b.tournament.winner ? `<div class="champ-banner"><div style="font-size:2rem">🏆</div><div><div class="big">${escape(b.tournament.winner.name)}</div><small>Champions${b.tournament.runner ? ' · 🥈 ' + escape(b.tournament.runner.name) : ''}</small></div></div>` : '';
  if (!played.length) return champ + `<div class="empty-state"><div class="icon">🧾</div><h3>No results yet</h3><p>${b.can_manage ? 'Tap a match in Fixtures or Bracket to enter the score.' : 'Results will appear here as matches finish.'}</p></div>`;
  return champ + played.map(m => scoreCardHtml(m, b)).join('');
}

/* ----- modal interactions ----- */
$('#tournDetailsBody').addEventListener('click', async (e) => {
  const tabBtn = e.target.closest('[data-ttab]');
  if (tabBtn) { tournState.tab = tabBtn.dataset.ttab; renderTournModal(); return; }

  const gen = e.target.closest('[data-gen-bracket]');
  if (gen) {
    if (!confirm('Generate the bracket now? Registrations will close and the first round is drawn randomly.')) return;
    const res = await fetch(API + '/generate_bracket.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ tournamentId: tournState.id }) });
    const json = await res.json();
    if (!res.ok) return alert(json.error);
    await refreshTournModal('bracket');
    return;
  }

  const os = e.target.closest('[data-open-scorer]');
  if (os) {
    const mm = tournState.b && tournState.b.matches.find(x => x.id === Number(os.dataset.openScorer));
    if (mm && window.PBScorer) {
      const sqs = (tournState.b.squads || {});
      const nm = (tm) => (sqs[tm.id] || []).map(p => p.name);
      PBScorer.openFixture(mm, tournState.t, () => refreshTournModal('fixtures'), [nm(mm.team1), nm(mm.team2)]);
    }
    return;
  }

  if (e.target.closest('[data-timg-up]')) {
    const f = $('#tImgFile').files[0];
    if (!f) return showMsg('#tImgMsg', 'Choose an image first', true);
    showMsg('#tImgMsg', 'Uploading…');
    const r = await uploadTournImage(tournState.id, f);
    if (!r.ok) return showMsg('#tImgMsg', r.error, true);
    await refreshTournModal('image');
    return;
  }
  if (e.target.closest('[data-timg-rm]')) {
    if (!confirm('Remove the tournament image?')) return;
    const r = await uploadTournImage(tournState.id, null, true);
    if (!r.ok) return showMsg('#tImgMsg', r.error, true);
    await refreshTournModal('image');
    return;
  }

  const vs = e.target.closest('[data-view-score]');
  if (vs) {
    tournState.tab = 'scorecards'; renderTournModal();
    const el = document.getElementById('sc-' + vs.dataset.viewScore);
    if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return;
  }

  const edit = e.target.closest('[data-edit-match]');
  if (edit) openMatchEditor(Number(edit.dataset.editMatch));
});

async function refreshTournModal(tab) {
  await openTournDetails(tournState.id, tab || tournState.tab);
  loadTournaments(); loadMyTournaments(); loadFixtures(); loadNotifications();
}

function openMatchEditor(matchId) {
  const b = tournState.b; if (!b) return;
  const m = b.matches.find(x => x.id === matchId); if (!m) return;
  editingMatch = m;
  const n1 = m.team1 ? m.team1.name : 'TBD', n2 = m.team2 ? m.team2.name : 'TBD';
  $('#meTitle').textContent = m.round_name + ' · Match ' + m.match_no;
  $('#meTeams').textContent = n1 + '  vs  ' + n2;
  $('#meS1Label').textContent = n1 + ' score';
  $('#meS2Label').textContent = n2 + ' score';
  $('#meDate').value = m.scheduled_date || '';
  $('#meDate').min = b.tournament.start_date || '';
  $('#meDate').max = b.tournament.end_date || '';
  $('#meTime').value = m.scheduled_time || '';
  $('#meVenue').value = m.venue || '';
  $('#meScore1').value = m.score1 === null ? '' : m.score1;
  $('#meScore2').value = m.score2 === null ? '' : m.score2;
  const bothKnown = !!(m.team1 && m.team2);
  ['#meScore1', '#meScore2', '#meWinner'].forEach(sel => $(sel).disabled = !bothKnown);
  $('#meWinner').innerHTML = `<option value="">Auto (higher score wins)</option>` +
    (m.team1 ? `<option value="${m.team1.id}">${escape(m.team1.name)}</option>` : '') +
    (m.team2 ? `<option value="${m.team2.id}">${escape(m.team2.name)}</option>` : '');
  $('#meWinner').value = '';
  $('#meB1Label').textContent = n1 + ' — scorecard details';
  $('#meB2Label').textContent = n2 + ' — scorecard details';
  $('#meB1').value = m.breakdown1 || ''; $('#meB2').value = m.breakdown2 || '';
  $('#meMom').value = m.mom || ''; $('#meSummary').value = m.summary || '';
  ['#meB1', '#meB2', '#meMom', '#meSummary'].forEach(sel => $(sel).disabled = !bothKnown);
  const crkMatch = isCricket(tournState.t.sport);
  $('#meOffWrap').style.display = crkMatch ? 'none' : '';
  $('#meOfficials').value = m.officials || '';
  ['#meScore1', '#meScore2', '#meWinner', '#meB1', '#meB2'].forEach(sel => { if (crkMatch) { $(sel).closest('div').style.display = 'none'; } else { $(sel).closest('div').style.display = ''; } });
  if (crkMatch) $('#meMsg').textContent = '🏏 For cricket, use “Start scoring” — runs, wickets and result are recorded ball-by-ball.';
  $('#meMsg').textContent = bothKnown ? '' : 'Scores unlock once both teams are known — you can still set the schedule.';
  $('#meMsg').className = 'msg';
  $('#matchEditModal').classList.remove('hidden');
}

$('#meCancel').onclick = () => $('#matchEditModal').classList.add('hidden');
$('#meSave').onclick = async () => {
  if (!editingMatch) return;
  const body = {
    matchId: editingMatch.id,
    date: $('#meDate').value,
    time: $('#meTime').value,
    venue: $('#meVenue').value,
    breakdown1: $('#meB1').value, breakdown2: $('#meB2').value,
    mom: $('#meMom').value, summary: $('#meSummary').value
  };
  if (!isCricket(tournState.t.sport)) body.officials = $('#meOfficials').value;
  const s1 = $('#meScore1').value, s2 = $('#meScore2').value;
  if (s1 !== '' || s2 !== '') {
    if (s1 === '' || s2 === '') return showMsg('#meMsg', 'Enter both scores', true);
    body.score1 = s1; body.score2 = s2;
    if ($('#meWinner').value) body.winnerTeamId = $('#meWinner').value;
  }
  const res = await fetch(API + '/update_tournament_match.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
  const json = await res.json();
  if (!res.ok) return showMsg('#meMsg', json.error, true);
  $('#matchEditModal').classList.add('hidden');
  await refreshTournModal();
};

/* ═══════ MODAL CLOSE ═══════ */
$$('[data-close]').forEach(el => el.onclick = (e) => e.target.closest('.modal').classList.add('hidden'));
$$('.modal').forEach(m => m.onclick = (e) => { if (e.target === m) m.classList.add('hidden'); });

const urlParams = new URLSearchParams(location.search);
if (urlParams.get('tab')) switchTab(urlParams.get('tab'));

/* ═══════ MOBILE DRAWER ═══════ */
(function () {
  const dr = $('#drawer'), ov = $('#drawerOverlay');
  if ($('#drawerLogo') && window.PB_LOGO_SVG) $('#drawerLogo').innerHTML = window.PB_LOGO_SVG.replace('class="pb-logo"', '');
  function openD() {
    $$('#drawerNav [data-count]').forEach(c => { const src = document.getElementById(c.dataset.count); c.textContent = src ? src.textContent : ''; });
    const active = document.querySelector('.tab-btn.active');
    $$('#drawerNav [data-tab]').forEach(b => b.classList.toggle('active', active && active.dataset.tab === b.dataset.tab));
    const nm = document.getElementById('menuName'), em = document.getElementById('menuEmail');
    if (nm) $('#drawerName').textContent = nm.textContent || 'PlayBuddy';
    if (em) $('#drawerEmail').textContent = em.textContent || '';
    dr.classList.add('open'); ov.classList.add('open');
  }
  function closeD() { dr.classList.remove('open'); ov.classList.remove('open'); }
  $('#drawerBtn').onclick = openD; ov.onclick = closeD;
  $$('.pb-bottomnav [data-tab]').forEach(b => b.onclick = () => { switchTab(b.dataset.tab); window.scrollTo(0, 0); if (window.PBApp) PBApp.refreshBack(); });
  const more = document.getElementById('bnMore'); if (more) more.onclick = openD;
  $$('#drawerNav [data-tab]').forEach(b => b.onclick = () => { switchTab(b.dataset.tab); closeD(); window.scrollTo(0, 0); if (window.PBApp) PBApp.refreshBack(); });
  $('#drawerProfile').onclick = () => { closeD(); const pb = document.getElementById('profileBtn'); if (pb) pb.click(); };
  $('#drawerLogout').onclick = () => { closeD(); const lb = document.getElementById('logoutBtn'); if (lb) lb.click(); };
  let sx = null;
  document.addEventListener('touchstart', e => { sx = e.touches[0].clientX; }, { passive: true });
  document.addEventListener('touchend', e => { if (sx === null) return; const dx = e.changedTouches[0].clientX - sx; if (dx < -60 && dr.classList.contains('open')) closeD(); if (dx > 80 && sx < 24 && !dr.classList.contains('open') && innerWidth <= 900) openD(); sx = null; }, { passive: true });
})();
</script>
<script src="<?= pb_asset('pb-cricket.js') ?>"></script>
<script src="<?= pb_asset('pb-app.js') ?>"></script>
<script src="<?= pb_asset('pb-scorer.js') ?>"></script>
</body>
</html>