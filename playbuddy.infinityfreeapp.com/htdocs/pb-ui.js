/* PlayBuddy shared UI: branded loader (splash + action overlay + top progress bar). Works inside a WebView. */
(function () {
  if (window.PB) return;
  var css = '' +
  '#pbLoader{position:fixed;inset:0;z-index:99999;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:1.1rem;background:radial-gradient(80% 60% at 50% 30%,#2a2380,#0a0c28 70%);color:#fff;font-family:inherit;opacity:1;transition:opacity .35s ease}' +
  '#pbLoader.pb-hide{opacity:0;pointer-events:none}' +
  '#pbLoader.pb-soft{background:rgba(8,10,34,.62);backdrop-filter:blur(3px);-webkit-backdrop-filter:blur(3px)}' +
  '.pb-cricket{width:150px;height:150px;overflow:visible;filter:drop-shadow(0 14px 18px rgba(0,0,0,.45))}' +
  '.pbc-bat{transform-origin:42px 28px;animation:pbbat 1.4s cubic-bezier(.5,0,.3,1) infinite}' +
  '.pbc-ball{animation:pbball 1.4s linear infinite}' +
  '.pbc-spin{transform-origin:0 0;animation:pbspinb .5s linear infinite}' +
  '.pbc-shadow{transform-origin:58px 112px;animation:pbshadow 1.4s linear infinite}' +
  '.pbc-flash{transform-origin:56px 88px;opacity:0;animation:pbflash 1.4s linear infinite}' +
  '.pb-logo-wrap{position:relative;width:150px;height:130px;display:grid;place-items:center}' +
  '.pb-ring{position:absolute;inset:0;border-radius:50%;border:4px solid rgba(255,255,255,.12);border-top-color:#d6f23b;border-right-color:#8b6cff;animation:pbspin 1s linear infinite}' +
  '.pb-logo{width:70px;height:70px;animation:pbbounce 1s ease-in-out infinite;filter:drop-shadow(0 12px 18px rgba(0,0,0,.55))}' +
  '.pb-word{font-weight:800;font-size:1.5rem;letter-spacing:-.02em}.pb-word span{color:#d6f23b}' +
  '.pb-sub{font-size:.8rem;color:#a9acd8;letter-spacing:.12em;text-transform:uppercase}' +
  '#pbBar{position:fixed;top:0;left:0;height:3px;width:0;z-index:99998;background:linear-gradient(90deg,#d6f23b,#8b6cff,#ffb02e);box-shadow:0 0 10px #8b6cff;transition:width .3s ease,opacity .3s ease;opacity:0}' +
  '@keyframes pbspin{to{transform:rotate(360deg)}}' +
  '@keyframes pbbat{0%{transform:rotate(58deg)}26%{transform:rotate(58deg)}43%{transform:rotate(-10deg)}64%{transform:rotate(-62deg)}100%{transform:rotate(58deg)}}' +
  '@keyframes pbball{0%{transform:translate(130px,18px);opacity:0}6%{opacity:1}22%{transform:translate(98px,96px)}33%{transform:translate(80px,70px)}43%{transform:translate(58px,88px);opacity:1}44%{transform:translate(58px,88px)}62%{transform:translate(104px,26px);opacity:1}82%{transform:translate(146px,-18px);opacity:0}100%{transform:translate(146px,-18px);opacity:0}}' +
  '@keyframes pbspinb{to{transform:rotate(360deg)}}' +
  '@keyframes pbshadow{0%,100%{transform:scale(.4);opacity:.15}22%{transform:scale(.8);opacity:.4}43%{transform:scale(1);opacity:.5}70%{transform:scale(.5);opacity:.2}}' +
  '@keyframes pbflash{0%,42%{opacity:0;transform:scale(.4)}45%{opacity:1;transform:scale(1)}60%,100%{opacity:0;transform:scale(1.5)}}' +
  '@keyframes pbbounce{0%,100%{transform:translateY(4px) scale(.96)}50%{transform:translateY(-6px) scale(1.04)}}' +
  '@media (prefers-reduced-motion:reduce){.pb-ring,.pb-logo,.pbc-bat,.pbc-ball,.pbc-spin,.pbc-shadow,.pbc-flash{animation:none}.pbc-ball{transform:translate(58px,88px)}}';
  var st = document.createElement('style'); st.textContent = css; (document.head || document.documentElement).appendChild(st);

  var LOGO = '<svg class="pb-logo" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
    '<defs><linearGradient id="pbg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#8b6cff"/><stop offset="1" stop-color="#4326d8"/></linearGradient></defs>' +
    '<rect x="2" y="2" width="60" height="60" rx="18" fill="url(#pbg)"/>' +
    '<circle cx="32" cy="32" r="17" fill="#d6f23b"/>' +
    '<path d="M18 26c8 2 20 2 28 0M18 38c8-2 20-2 28 0" stroke="#4326d8" stroke-width="2.4" fill="none" stroke-linecap="round" opacity=".55"/>' +
    '<path d="M28 23.5v17l14-8.5z" fill="#2a1f8f"/></svg>';
  window.PB_LOGO_SVG = LOGO;

  // Cricket bat + ball loader (bat swings, ball is bowled in, bounces, gets hit away)
  var CRICKET = '<svg class="pb-cricket" viewBox="0 0 140 130" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">' +
    '<defs><linearGradient id="pbwood" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#f3c77a"/><stop offset=".55" stop-color="#d9a04e"/><stop offset="1" stop-color="#b9772b"/></linearGradient>' +
    '<radialGradient id="pbballg" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#ff6b6b"/><stop offset="1" stop-color="#b3121f"/></radialGradient></defs>' +
    '<path d="M4 112h132" stroke="#2fd08f" stroke-width="3" stroke-linecap="round" opacity=".55"/>' +
    '<ellipse class="pbc-shadow" cx="58" cy="112" rx="16" ry="3.2" fill="#000"/>' +
    '<g class="pbc-bat">' +
      '<rect x="39" y="6" width="6" height="26" rx="3" fill="#2a1f8f"/>' +
      '<rect x="39" y="12" width="6" height="3" fill="#8b6cff"/><rect x="39" y="19" width="6" height="3" fill="#8b6cff"/>' +
      '<path d="M36 32h12l3 8 0 52q0 8-9 8t-9-8l0-52z" fill="url(#pbwood)" stroke="#8a5a1c" stroke-width="1.2"/>' +
      '<path d="M42 38v58" stroke="#fff" stroke-opacity=".28" stroke-width="1.6" stroke-linecap="round"/>' +
    '</g>' +
    '<g class="pbc-flash"><circle cx="56" cy="88" r="11" fill="none" stroke="#d6f23b" stroke-width="2.4"/>' +
      '<path d="M56 70v-6M70 76l5-4M42 76l-5-4M74 90h6" stroke="#ffb02e" stroke-width="2.4" stroke-linecap="round"/></g>' +
    '<g class="pbc-ball"><g class="pbc-spin"><circle r="8" fill="url(#pbballg)"/>' +
      '<path d="M-6.6 -3.4c4 2.4 9 2.4 13.2 0M-6.6 3.4c4-2.4 9-2.4 13.2 0" stroke="#fff" stroke-width="1.3" fill="none" stroke-linecap="round" stroke-dasharray="1.6 1.6"/></g></g>' +
  '</svg>';
  window.PB_CRICKET_SVG = CRICKET;

  var el, shownAt = 0, hideTimer = null, failsafe = null;
  function ensure() {
    if (el) return el;
    el = document.createElement('div'); el.id = 'pbLoader';
    el.innerHTML = '<div class="pb-logo-wrap">' + CRICKET + '</div><div class="pb-word">Play<span>Buddy</span></div><div class="pb-sub" id="pbSub">Getting the pitch ready…</div>';
    (document.body || document.documentElement).appendChild(el);
    return el;
  }
  function show(soft, text) {
    var e = ensure(); clearTimeout(hideTimer);
    e.classList.remove('pb-hide'); e.classList.toggle('pb-soft', !!soft);
    var sub = e.querySelector('#pbSub'); if (sub) sub.textContent = text || (soft ? 'Please wait…' : 'Getting the pitch ready…');
    shownAt = Date.now();
    clearTimeout(failsafe); failsafe = setTimeout(function () { hide(true); }, 15000);
  }
  function hide(force) {
    if (!el) return;
    var wait = force ? 0 : Math.max(0, 450 - (Date.now() - shownAt));
    clearTimeout(hideTimer);
    hideTimer = setTimeout(function () { el.classList.add('pb-hide'); }, wait);
  }

  // top progress bar for background GETs
  var bar, barN = 0;
  function barStart() { if (!bar) { bar = document.createElement('div'); bar.id = 'pbBar'; document.body.appendChild(bar); } barN++; bar.style.opacity = 1; bar.style.width = '70%'; }
  function barEnd() { barN = Math.max(0, barN - 1); if (barN === 0 && bar) { bar.style.width = '100%'; setTimeout(function () { bar.style.opacity = 0; bar.style.width = '0'; }, 250); } }

  // wrap fetch: POST/DELETE actions get the branded overlay if they take > 350ms; GETs get the slim bar
  var orig = window.fetch.bind(window), active = 0;
  window.fetch = function (input, init) {
    var method = ((init && init.method) || 'GET').toUpperCase();
    var isAction = method !== 'GET';
    var timer = null;
    if (isAction) { active++; timer = setTimeout(function () { show(true); }, 350); }
    else if (document.body) barStart();
    return orig(input, init).finally(function () {
      if (isAction) { clearTimeout(timer); active = Math.max(0, active - 1); if (!active) hide(); }
      else if (document.body) barEnd();
    });
  };

  window.PB = { show: show, hide: hide };

  // splash on first paint
  if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', function () { show(false); }); }
  else { show(false); }
  window.addEventListener('load', function () { setTimeout(function () { hide(); }, 250); });
})();
