/* PlayBuddy app layer — shared by index.php / dashboard.php / admin.php
   • light / dark theme   • back navigation (browser + Android WebView)   • "install the app" prompts
   • toasts, online/offline notice, native-app bridge helpers
   Works in a normal browser, as an installed PWA and inside the Android WebView app (UA contains "PlayBuddyApp"). */
(function () {
  if (window.PBApp) return;
  var D = document, H = D.documentElement;
  var UA = navigator.userAgent || '';
  // Capacitor (Android + iOS app) exposes window.Capacitor; the older Android WebView app sets a user-agent token / bridge
  var CAP = (window.Capacitor && typeof window.Capacitor.isNativePlatform === 'function' && window.Capacitor.isNativePlatform()) ? window.Capacitor : null;
  var CP = function (n) { try { return CAP && CAP.Plugins && CAP.Plugins[n] ? CAP.Plugins[n] : null; } catch (e) { return null; } };
  var IN_APP = /PlayBuddyApp/i.test(UA) || !!window.PlayBuddyApp || !!CAP;
  var STANDALONE = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
  var IS_IOS = /iphone|ipad|ipod/i.test(UA) && !window.MSStream;
  var bridge = function () { return window.PlayBuddyApp || null; };
  function $(s, r) { return (r || D).querySelector(s); }
  function $$(s, r) { return Array.prototype.slice.call((r || D).querySelectorAll(s)); }
  function store(k, v) { try { if (v === undefined) return localStorage.getItem(k); localStorage.setItem(k, v); } catch (e) { return null; } }

  if (IN_APP) H.classList.add('in-app');
  if (CAP) H.classList.add('is-capacitor', 'cap-' + (CAP.getPlatform ? CAP.getPlatform() : 'native'));
  if (STANDALONE) H.classList.add('is-standalone');

  /* ───────────── THEME ───────────── */
  var KEY = 'pb_theme';
  function sysTheme() { return (window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light'; }
  function theme() { var t = H.getAttribute('data-theme'); return (t === 'dark' || t === 'light') ? t : sysTheme(); }
  function barColor(t) {
    var page = H.getAttribute('data-page');
    if (t === 'dark') return '#0b0d26';
    return page === 'index' ? '#2342f0' : '#ffffff';
  }
  function applyTheme(t, save) {
    H.setAttribute('data-theme', t);
    if (save) store(KEY, t);
    var m = $('meta[name="theme-color"]');
    if (!m) { m = D.createElement('meta'); m.name = 'theme-color'; D.head.appendChild(m); }
    m.setAttribute('content', barColor(t));
    $$('[data-pb-theme-toggle]').forEach(function (b) {
      b.textContent = t === 'dark' ? '☀️' : '🌙';
      b.setAttribute('aria-label', t === 'dark' ? 'Switch to light mode' : 'Switch to dark mode');
      b.title = t === 'dark' ? 'Light mode' : 'Dark mode';
      if (b.hasAttribute('data-pb-label')) b.innerHTML = '<span>' + (t === 'dark' ? '☀️' : '🌙') + '</span> ' + (t === 'dark' ? 'Light mode' : 'Dark mode');
    });
    try { var b = bridge(); if (b && b.setTheme) b.setTheme(t === 'dark', barColor(t)); } catch (e) {}
    try {
      var SB = CP('StatusBar');
      if (SB) { SB.setStyle({ style: t === 'dark' ? 'DARK' : 'LIGHT' }); if (CAP.getPlatform && CAP.getPlatform() === 'android') SB.setBackgroundColor({ color: barColor(t) }); }
    } catch (e) {}
  }
  function toggleTheme() { applyTheme(theme() === 'dark' ? 'light' : 'dark', true); }
  if (window.matchMedia) {
    var mq = matchMedia('(prefers-color-scheme: dark)');
    var onSys = function () { var s = store(KEY); if (s !== 'light' && s !== 'dark') applyTheme(sysTheme(), false); };
    if (mq.addEventListener) mq.addEventListener('change', onSys); else if (mq.addListener) mq.addListener(onSys);
  }

  /* ───────────── TOAST ───────────── */
  var toastEl, toastT;
  function toast(msg, ms) {
    if (!toastEl) { toastEl = D.createElement('div'); toastEl.className = 'pb-toast'; toastEl.setAttribute('role', 'status'); D.body.appendChild(toastEl); }
    toastEl.textContent = msg; toastEl.classList.add('show');
    clearTimeout(toastT); toastT = setTimeout(function () { toastEl.classList.remove('show'); }, ms || 2200);
  }

  /* ───────────── LAYERS + BACK NAVIGATION ─────────────
     "Layers" = anything that sits on top of the page: modals, the side drawer, pop-over menus.
     • Android app: the native Back button calls PBApp.onNativeBack() → closes the top layer, then returns to Home tab, then exits.
     • Browser / PWA: opening a layer pushes a history entry, so the phone's Back gesture closes it. */
  var LAYERS = [
    { sel: '.modal', open: function (e) { return !e.classList.contains('hidden'); }, close: function (e) { e.classList.add('hidden'); } },
    { sel: '#drawer, .pb-menu', open: function (e) { return e.classList.contains('open'); },
      close: function (e) { e.classList.remove('open'); $$('.drawer-overlay.open, .pb-menu-ov.open').forEach(function (o) { o.classList.remove('open'); }); } },
    { sel: '#notifPanel, #userMenu', open: function (e) { return !e.classList.contains('hidden'); }, close: function (e) { e.classList.add('hidden'); } },
    { sel: '.pb-sheet:not(.pb-force)', open: function (e) { return e.classList.contains('open'); }, close: function (e) { e.classList.remove('open'); } }
  ];
  var stack = [], ignorePops = 0;
  function layerOf(el) { for (var i = 0; i < LAYERS.length; i++) { try { if (el.matches && el.matches(LAYERS[i].sel)) return LAYERS[i]; } catch (e) {} } return null; }
  function syncLayer(el) {
    var L = layerOf(el); if (!L) return;
    var isOpen = L.open(el), idx = stack.indexOf(el);
    if (isOpen && idx < 0) {
      stack.push(el);
      if (!IN_APP) { try { history.pushState({ pbl: stack.length }, ''); } catch (e) {} }
    } else if (!isOpen && idx >= 0) {
      stack.splice(idx, 1);
      if (!IN_APP) { ignorePops++; try { history.back(); } catch (e) { ignorePops--; } }
    }
    refreshBack();
  }
  function closeTopLayer() {
    // drop stale entries (removed from DOM)
    while (stack.length && !D.body.contains(stack[stack.length - 1])) stack.pop();
    var el = stack[stack.length - 1]; if (!el) return false;
    var L = layerOf(el); if (L) L.close(el);       // observer will call syncLayer → pops stack (+ history in browsers)
    if (stack.indexOf(el) >= 0) { stack.splice(stack.indexOf(el), 1); if (!IN_APP) { ignorePops++; try { history.back(); } catch (e) { ignorePops--; } } }
    refreshBack();
    return true;
  }
  function currentTab() { var a = $('.tab-btn.active'); return a ? a.getAttribute('data-tab') : null; }
  function goHomeTab() {
    if (typeof window.switchTab === 'function' && $('.tab-btn[data-tab="home"]')) { window.switchTab('home'); window.scrollTo(0, 0); return true; }
    return false;
  }
  // returns true if the page handled "back" itself
  function handleBack() {
    if (closeTopLayer()) return true;
    var t = currentTab();
    if (t && t !== 'home') return goHomeTab();
    return false;
  }
  function goBack() {
    if (handleBack()) return;
    if (H.getAttribute('data-page') === 'dash') { toast('You are on Home'); return; }
    if (history.length > 1 && D.referrer && D.referrer.indexOf(location.origin) === 0) history.back(); else location.href = 'index.php?home=1';
  }
  window.addEventListener('popstate', function () {
    if (ignorePops > 0) { ignorePops--; return; }
    var el = stack.pop();
    if (el) { var L = layerOf(el); if (L) L.close(el); refreshBack(); }
  });
  D.addEventListener('keydown', function (e) { if (e.key === 'Escape') handleBack(); });

  function refreshBack() {
    var show = stack.length > 0 || (currentTab() && currentTab() !== 'home');
    $$('.pb-back').forEach(function (b) { b.classList.toggle('show', !!show); });
    $$('.pb-bottomnav [data-tab]').forEach(function (b) { b.classList.toggle('active', b.getAttribute('data-tab') === currentTab()); });
  }

  var mo = new MutationObserver(function (list) {
    list.forEach(function (m) {
      if (m.type === 'attributes') {
        var t = m.target;
        if (t.classList && t.classList.contains('tab-btn')) { refreshBack(); return; }
        syncLayer(t);
      } else if (m.type === 'childList') {
        m.addedNodes.forEach(function (n) { if (n.nodeType === 1) { syncLayer(n); $$('.modal, .pb-sheet', n).forEach(syncLayer); } });
        m.removedNodes.forEach(function (n) { var i = stack.indexOf(n); if (i >= 0) { stack.splice(i, 1); if (!IN_APP) { ignorePops++; try { history.back(); } catch (e) { ignorePops--; } } refreshBack(); } });
      }
    });
  });
  function startObserver() {
    mo.observe(D.body, { subtree: true, childList: true, attributes: true, attributeFilter: ['class'] });
    $$('.modal, #drawer, .pb-menu, #notifPanel, #userMenu').forEach(syncLayer);
    refreshBack();
  }

  /* ───────────── INSTALL APP (APK + PWA) ───────────── */
  var deferred = null;
  window.addEventListener('beforeinstallprompt', function (e) { e.preventDefault(); deferred = e; H.classList.add('can-install'); maybeBar(); });
  window.addEventListener('appinstalled', function () { deferred = null; H.classList.remove('can-install'); toast('PlayBuddy installed 🎉'); hideBar(); });

  function apkUrl() { var a = $('[data-pb-apk]'); return a && a.getAttribute('href') && a.getAttribute('href') !== '#' ? a.getAttribute('href') : null; }
  function sheet(html) {
    var s = $('.pb-sheet');
    if (!s) {
      s = D.createElement('div'); s.className = 'pb-sheet';
      s.innerHTML = '<div class="pb-sheet-bg" data-sheet-close></div><div class="pb-sheet-card"><button class="pb-sheet-x" data-sheet-close aria-label="Close">×</button><div class="pb-sheet-body"></div></div>';
      s.addEventListener('click', function (e) { if (e.target.closest('[data-sheet-close]')) s.classList.remove('open'); });
      D.body.appendChild(s);
    }
    $('.pb-sheet-body', s).innerHTML = html;
    requestAnimationFrame(function () { s.classList.add('open'); });
  }
  function installHelp() {
    var apk = apkUrl();
    sheet('<img src="icons/icon-192.png" alt="" class="pb-sheet-ic"><h3>Get the PlayBuddy app</h3>' +
      (apk ? '<a class="pb-btn pb-btn-lime" href="' + apk + '" download>⬇️ Download Android app (APK)</a><p class="pb-sheet-note">After downloading, open the file and tap <b>Install</b>. If asked, allow “Install unknown apps” for your browser.</p>' : '') +
      '<div class="pb-steps"><b>Add to home screen</b>' +
      (IS_IOS ? '<ol><li>Tap the <b>Share</b> button in Safari</li><li>Choose <b>Add to Home Screen</b></li><li>Tap <b>Add</b></li></ol>'
              : '<ol><li>Open the browser menu <b>⋮</b></li><li>Tap <b>Install app</b> / <b>Add to Home screen</b></li><li>Confirm — PlayBuddy appears like a normal app</li></ol>') +
      '</div>');
  }
  function install() {
    if (deferred) { deferred.prompt(); deferred.userChoice.finally(function () { deferred = null; H.classList.remove('can-install'); }); return; }
    installHelp();
  }
  var bar;
  function hideBar() { if (bar) bar.classList.remove('show'); }
  function maybeBar() {
    if (IN_APP || STANDALONE || bar) return;
    if (H.getAttribute('data-page') !== 'index') return;
    if (innerWidth > 900) return;
    var d = parseInt(store('pb_install_dismiss') || '0', 10);
    if (d && Date.now() - d < 7 * 864e5) return;
    if (!deferred && !apkUrl() && !IS_IOS) return;
    if (H.getAttribute('data-page') === 'dash' && !$('[data-pb-install]')) { /* still ok */ }
    bar = D.createElement('div'); bar.className = 'pb-installbar';
    bar.innerHTML = '<img src="icons/icon-192.png" alt=""><div><b>Get the PlayBuddy app</b><span>Faster, full-screen, works like a real app</span></div><button class="pb-ib-go">Install</button><button class="pb-ib-x" aria-label="Dismiss">×</button>';
    D.body.appendChild(bar);
    $('.pb-ib-go', bar).onclick = function () { install(); };
    $('.pb-ib-x', bar).onclick = function () { store('pb_install_dismiss', String(Date.now())); hideBar(); };
    setTimeout(function () { bar.classList.add('show'); }, 2500);
  }

  /* ───────────── SHARE / EXTERNAL ───────────── */
  function share(o) {
    o = o || {}; var url = o.url || location.href;
    var SH = CP('Share');
    if (SH) return SH.share({ title: o.title, text: o.text, url: url, dialogTitle: 'Share PlayBuddy' }).catch(function () {});
    var b = bridge();
    if (b && b.share) { b.share((o.title ? o.title + '\n' : '') + (o.text ? o.text + '\n' : '') + url); return Promise.resolve(); }
    if (navigator.share) return navigator.share({ title: o.title, text: o.text, url: url }).catch(function () {});
    try { navigator.clipboard.writeText(url); toast('Link copied'); } catch (e) { prompt('Copy link', url); }
    return Promise.resolve();
  }


  /* ───────────── PUBLIC NAVBAR + HOME LINKS ───────────── */
  function closeAllLayers() { var n = 0; while (stack.length && n++ < 10) { if (!closeTopLayer()) break; } }
  function initNav() {
    var nav = $('#pbNav');
    if (nav) {
      var onScroll = function () { nav.classList.toggle('scrolled', (window.scrollY || H.scrollTop) > 24); };
      onScroll(); window.addEventListener('scroll', onScroll, { passive: true });
      var menu = $('#pbMenu'), ov = $('#pbMenuOv'), burger = $('#pbBurger');
      var openM = function () { menu.classList.add('open'); ov.classList.add('open'); };
      var closeM = function () { menu.classList.remove('open'); ov.classList.remove('open'); };
      if (burger) burger.onclick = openM;
      if (ov) ov.onclick = closeM;
      $$('[data-menu-link]').forEach(function (a) { a.addEventListener('click', function (e) {
        var id = (a.getAttribute('href') || '').replace('#', ''), t = id && D.getElementById(id);
        closeM(); if (t) { e.preventDefault(); setTimeout(function () { t.scrollIntoView({ behavior: 'smooth', block: 'start' }); }, 120); }
      }); });
      // menu buttons that open the login / signup modal should close the drawer first
      $$('#pbMenu [data-open]').forEach(function (b) { b.addEventListener('click', closeM); });
      // swipe from the left edge opens the menu, swipe left closes it
      var sx = null;
      D.addEventListener('touchstart', function (e) { sx = e.touches[0].clientX; }, { passive: true });
      D.addEventListener('touchend', function (e) {
        if (sx === null) return; var dx = e.changedTouches[0].clientX - sx;
        if (dx < -60 && menu.classList.contains('open')) closeM();
        if (dx > 80 && sx < 24 && innerWidth <= 860 && !menu.classList.contains('open')) openM();
        sx = null;
      }, { passive: true });
      // highlight the link of the section being viewed
      if ('IntersectionObserver' in window) {
        var links = {}; $$('.pb-links [data-spy]').forEach(function (a) { links[a.getAttribute('data-spy')] = a; });
        var io = new IntersectionObserver(function (es) { es.forEach(function (en) { if (en.isIntersecting) { Object.keys(links).forEach(function (k) { links[k].classList.toggle('active', k === en.target.id); }); } }); }, { rootMargin: '-45% 0px -50% 0px' });
        Object.keys(links).forEach(function (id) { var t = D.getElementById(id); if (t) io.observe(t); });
      }
    }
    // PlayBuddy logo → home page / home tab
    D.addEventListener('click', function (e) {
      var h = e.target.closest && e.target.closest('[data-home]'); if (!h) return;
      var page = H.getAttribute('data-page');
      if (page === 'index') { e.preventDefault(); closeAllLayers(); window.scrollTo({ top: 0, behavior: 'smooth' }); }
      else if (page === 'dash') { e.preventDefault(); closeAllLayers(); if (!goHomeTab()) window.scrollTo({ top: 0, behavior: 'smooth' }); else refreshBack(); }
    });
  }

  /* ───────────── CAPACITOR (Android + iOS) ───────────── */
  function initNative() {
    if (!CAP) return;
    var AppP = CP('App'), last = 0;
    if (AppP && AppP.addListener) {
      AppP.addListener('backButton', function () {
        if (handleBack()) return;
        var now = Date.now();
        if (now - last < 2000) { try { AppP.exitApp(); } catch (e) {} } else { last = now; toast('Press back again to exit', 2000); }
      });
    }
    var SP = CP('SplashScreen'); if (SP && SP.hide) setTimeout(function () { try { SP.hide(); } catch (e) {} }, 200);
  }


  /* ───────────── APP VERSION CHECK + INSTALL TRACKING (inside the mobile app) ───────────── */
  function deviceId() {
    var id = store('pb_device_id');
    if (!id) {
      try { id = (crypto.randomUUID ? crypto.randomUUID() : ''); } catch (e) { id = ''; }
      if (!id) id = 'd' + Date.now().toString(36) + Math.random().toString(36).slice(2, 12);
      store('pb_device_id', id);
    }
    return id;
  }
  function appInfo() {
    var AP = CP('App');
    var m = UA.match(/PlayBuddyApp\/([0-9.]+)/);
    var fallback = { versionName: m ? m[1] : '', versionCode: 0 };
    if (AP && AP.getInfo) {
      return AP.getInfo().then(function (i) { return { versionName: String(i.version || ''), versionCode: parseInt(i.build, 10) || 0 }; }).catch(function () { return fallback; });
    }
    return Promise.resolve(fallback);
  }
  function ping(event, info) {
    var body = { deviceId: deviceId(), platform: (CAP && CAP.getPlatform) ? CAP.getPlatform() : 'android', versionName: info.versionName, versionCode: info.versionCode, event: event || 'open' };
    return fetch('api/app_ping.php', { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) })
      .then(function (r) { return r.json(); }).catch(function () { return null; });
  }
  function updateSheet(u, info) {
    if (D.querySelector('.pb-update')) return;
    var s = D.createElement('div');
    s.className = 'pb-sheet pb-update open' + (u.force ? ' pb-force' : '');
    var notes = (u.notes || '').trim();
    s.innerHTML = '<div class="pb-sheet-bg"' + (u.force ? '' : ' data-upd-later') + '></div><div class="pb-sheet-card">' +
      '<img src="icons/icon-192.png" alt="" class="pb-sheet-ic"><h3>' + (u.force ? 'Update required' : 'Update available 🎉') + '</h3>' +
      '<p class="pb-sheet-note" style="margin-top:-.4rem">PlayBuddy <b>v' + esc(u.versionName) + '</b> is ready' + (info.versionName ? ' (you have v' + esc(info.versionName) + ')' : '') + '.</p>' +
      (notes ? '<div class="pb-steps" style="white-space:pre-line"><b>What’s new</b><br>' + esc(notes) + '</div>' : '') +
      '<div style="display:grid;gap:.6rem;margin-top:1.1rem"><button class="pb-btn pb-btn-lime" data-upd-go>⬇️ Update now</button>' +
      (u.force ? '' : '<button class="pb-btn pb-btn-ghost" data-upd-later>Later</button>') + '</div></div>';
    D.body.appendChild(s);
    ping('update_shown', info);
    s.addEventListener('click', function (e) {
      if (e.target.closest('[data-upd-later]')) { store('pb_upd_skip', u.versionCode + ':' + Date.now()); s.remove(); }
      if (e.target.closest('[data-upd-go]')) {
        ping('update_click', info);
        var url = /^https?:/i.test(u.link) ? u.link : (location.origin + '/' + u.link.replace(/^\//, ''));
        var BR = CP('Browser');
        if (BR) BR.open({ url: url }); else location.href = url;
      }
    });
  }
  function esc(t) { return String(t == null ? '' : t).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }
  var lastCheck = 0;
  function checkUpdate() {
    if (Date.now() - lastCheck < 10 * 60 * 1000) return;
    lastCheck = Date.now();
    appInfo().then(function (info) {
      ping('open', info).then(function (r) {
        if (!r || !r.update || !r.force) return;   // normal updates are announced on the Home screen instead (see loadNotice)
        var skip = (store('pb_upd_skip') || '').split(':');
        if (!r.force && String(skip[0]) === String(r.versionCode) && Date.now() - parseInt(skip[1] || '0', 10) < 864e5) return;
        updateSheet(r, info);
      });
    });
  }
  function initAppUpdate() {
    if (!IN_APP || H.getAttribute('data-page') === 'admin') return;
    setTimeout(checkUpdate, 1500);
    var AP = CP('App');
    if (AP && AP.addListener) AP.addListener('appStateChange', function (st) { if (st && st.isActive) { checkUpdate(); loadNotice(); } });
  }


  /* ───────────── HOME-SCREEN "NEW APP AVAILABLE" MESSAGE (switched on/off by the admin) ───────────── */
  function loadNotice() {
    var box = D.getElementById('homeUpdate'); if (!box) return;
    var mobile = IN_APP || window.innerWidth <= 900;
    if (!mobile || (IS_IOS && !IN_APP)) { box.hidden = true; return; }
    appInfo().then(function (info) {
      var qs = 'api/app_notice.php?v=' + info.versionCode + '&vn=' + encodeURIComponent(info.versionName) + (IN_APP ? '&app=1' : '');
      return fetch(qs, { credentials: 'same-origin' }).then(function (r) { return r.json(); }).then(function (n) {
        if (!n || !n.show) { box.hidden = true; return; }
        var dl = parseInt(store('pb_dl_code') || '0', 10);
        if (!IN_APP && dl >= n.versionCode) { box.hidden = true; return; }              // already downloaded the new file
        var hid = (store('pb_notice_hide') || '').split(':');
        if (String(hid[0]) === String(n.versionCode) && Date.now() - parseInt(hid[1] || '0', 10) < 864e5) { box.hidden = true; return; }
        var notes = (n.notes || '').trim().split('\n')[0];
        box.innerHTML = '<img src="icons/icon-192.png" alt=""><div class="pu-t"><b>New app available 🎉</b>' +
          '<span>Version ' + esc(n.versionName) + ' is ready to install</span></div>' +
          '<div class="pu-b"><a class="pb-btn pb-btn-lime" href="' + esc(n.link) + '" data-notice-dl="' + n.versionCode + '">⬇️ Download</a>' +
          (n.force ? '' : '<button type="button" class="pu-later" data-notice-later="' + n.versionCode + '" aria-label="Hide for now">✕</button>') + '</div>';
        box.hidden = false;
      });
    }).catch(function () { box.hidden = true; });
  }
  D.addEventListener('click', function (e) {
    var dl = e.target.closest && e.target.closest('[data-notice-dl]');
    if (dl) {
      store('pb_dl_code', dl.getAttribute('data-notice-dl'));
      var url = dl.getAttribute('href');
      toast('Downloading… open the file to install');
      var BR = CP('Browser');
      if (BR) { e.preventDefault(); BR.open({ url: location.origin + '/' + url.replace(/^\//, '') }); }
      setTimeout(function () { var b = D.getElementById('homeUpdate'); if (b) b.hidden = true; }, 600);
      return;
    }
    var lt = e.target.closest && e.target.closest('[data-notice-later]');
    if (lt) { store('pb_notice_hide', lt.getAttribute('data-notice-later') + ':' + Date.now()); var b2 = D.getElementById('homeUpdate'); if (b2) b2.hidden = true; }
  }, true);


  /* ───────────── CACHE: always run the newest uploaded website ───────────── */
  function clearAllCaches() {
    var p = [];
    try { if (window.caches && caches.keys) p.push(caches.keys().then(function (ks) { return Promise.all(ks.map(function (k) { return caches.delete(k); })); })); } catch (e) {}
    try { if (navigator.serviceWorker && navigator.serviceWorker.getRegistrations) p.push(navigator.serviceWorker.getRegistrations().then(function (rs) { return Promise.all(rs.map(function (r) { return r.unregister(); })); })); } catch (e) {}
    return Promise.all(p).catch(function () {});
  }
  // The server puts a "build id" in every page. When you upload new files it changes, and this clears the old copies once.
  function checkBuild() {
    var m = $('meta[name="pb-build"]'); if (!m) return;
    var cur = m.getAttribute('content'), old = store('pb_build');
    store('pb_build', cur);
    if (old && old !== cur) {
      try { if (sessionStorage.getItem('pb_rl') === cur) return; sessionStorage.setItem('pb_rl', cur); } catch (e) {}
      clearAllCaches().then(function () { location.reload(); });
    }
  }
  function refreshApp() {
    toast('Clearing cache…', 1500);
    store('pb_build', '');
    clearAllCaches().then(function () { setTimeout(function () { location.reload(); }, 400); });
  }

  /* ───────────── WIRING ───────────── */
  function wire() {
    D.addEventListener('click', function (e) {
      var t = e.target.closest && e.target.closest('[data-pb-theme-toggle]'); if (t) { e.preventDefault(); toggleTheme(); return; }
      var i = e.target.closest && e.target.closest('[data-pb-install]'); if (i) { e.preventDefault(); install(); return; }
      var b = e.target.closest && e.target.closest('.pb-back'); if (b) { e.preventDefault(); goBack(); return; }
      var rf = e.target.closest && e.target.closest('[data-pb-refresh]'); if (rf) { e.preventDefault(); refreshApp(); return; }
      var s = e.target.closest && e.target.closest('[data-pb-share]'); if (s) { e.preventDefault(); share({ title: 'PlayBuddy', text: 'Find opponents, host tournaments and score matches on PlayBuddy', url: (window.PB_APP_URL || location.origin) + '/' }); return; }
      var ex = e.target.closest && e.target.closest('a[href]');
      if (ex && CAP && CP('Browser') && /^https?:/i.test(ex.href) && ex.origin !== location.origin && !/\.apk(\?|$)/i.test(ex.href)) { e.preventDefault(); CP('Browser').open({ url: ex.href }); return; }
      if (ex && IN_APP && bridge() && bridge().openExternal && /^https?:/i.test(ex.href) && ex.origin !== location.origin) { e.preventDefault(); bridge().openExternal(ex.href); }
    }, true);
    window.addEventListener('offline', function () { H.classList.add('is-offline'); toast('You are offline — check your connection', 3500); });
    window.addEventListener('online', function () { H.classList.remove('is-offline'); toast('Back online ✅'); });
    $$('.pb-in-app-only').forEach(function (e) { e.hidden = !IN_APP; });
    $$('.pb-hide-in-app').forEach(function (e) { if (IN_APP || STANDALONE) e.hidden = true; });
    checkBuild();
    applyTheme(theme(), false);
    initNative();
    initAppUpdate();
    loadNotice();
    initNav();
    startObserver();
    setTimeout(maybeBar, 1200);
    if ('serviceWorker' in navigator && location.protocol === 'https:' && !IN_APP) {
      window.addEventListener('load', function () { navigator.serviceWorker.register('sw.js').catch(function () {}); });
    }
  }
  if (D.readyState === 'loading') D.addEventListener('DOMContentLoaded', wire); else wire();

  window.PBApp = {
    inApp: IN_APP, standalone: STANDALONE,
    theme: theme, setTheme: function (t) { applyTheme(t === 'dark' ? 'dark' : 'light', true); }, toggleTheme: toggleTheme,
    toast: toast, share: share, install: install, refresh: refreshApp, clearCache: clearAllCaches,
    back: goBack,
    // called by the Android app's native Back button: returns "handled" or "exit"
    onNativeBack: function () { return handleBack() ? 'handled' : 'exit'; },
    refreshBack: refreshBack
  };
})();
