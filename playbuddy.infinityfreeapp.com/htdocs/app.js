const API = 'api';
let currentUser = null;
let pendingJoinMatchId = null;
let myLocation = null;
let mapInstance = null;
let mapMarker = null;
const $ = (s) => document.querySelector(s);
const $$ = (s) => document.querySelectorAll(s);

// ========== GEOLOCATION ==========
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

// ========== SESSION ==========
async function fetchMe() {
  try {
    const res = await fetch(API + '/me.php');
    currentUser = res.ok ? await res.json() : null;
  } catch (e) { currentUser = null; }
}

// ========== LANDING / AUTH MODAL ==========
$$('[data-open]').forEach(btn => {
  btn.onclick = () => openAuth(btn.dataset.open);
});
function openAuth(mode) {
  $('#authModal').classList.remove('hidden');
  if (mode === 'login') switchTab('login');
  else switchTab('signup');
  if (mode === 'signup') detectSignupLocation();
}
function switchTab(which) {
  if (which === 'login') {
    $('#loginForm').classList.remove('hidden');
    $('#signupForm').classList.add('hidden');
    $('#tabLogin').classList.add('active');
    $('#tabSignup').classList.remove('active');
  } else {
    $('#signupForm').classList.remove('hidden');
    $('#loginForm').classList.add('hidden');
    $('#tabSignup').classList.add('active');
    $('#tabLogin').classList.remove('active');
  }
}
$('#tabSignup').onclick = () => switchTab('signup');
$('#tabLogin').onclick = () => switchTab('login');

$$('[data-close]').forEach(el => {
  el.onclick = (e) => e.target.closest('.modal').classList.add('hidden');
});
$$('.modal').forEach(m => {
  m.onclick = (e) => { if (e.target === m) m.classList.add('hidden'); };
});

// Detect location during signup
async function detectSignupLocation() {
  const el = $('#signupLocStatus');
  el.textContent = '📍 Detecting location...';
  el.className = 'loc-status';
  const loc = await getLocation();
  if (loc) {
    myLocation = loc;
    el.textContent = `📍 Location captured: ${loc.lat.toFixed(3)}, ${loc.lng.toFixed(3)}`;
    el.className = 'loc-status ok';
  } else {
    el.textContent = '📍 Location unavailable — you can set it later';
    el.className = 'loc-status err';
  }
}

// ========== AUTH SUBMITS ==========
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
  if (json.mail_sent === false) {
    showMsg('#authMsg', 'Account created but verification email failed. Continue anyway.', true);
  }
  currentUser = json;
  $('#authModal').classList.add('hidden');
  initApp();
};

$('#loginForm').onsubmit = async (e) => {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));
  const loc = await getLocation();
  if (loc) { data.latitude = loc.lat; data.longitude = loc.lng; myLocation = loc; }
  const res = await fetch(API + '/login.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data)
  });
  const json = await res.json();
  if (!res.ok) return showMsg('#authMsg', json.error, true);
  currentUser = json;
  $('#authModal').classList.add('hidden');
  initApp();
};

$('#logoutBtn').onclick = async () => {
  await fetch(API + '/logout.php');
  currentUser = null;
  location.reload();
};

function showMsg(sel, text, isError = false) {
  const el = $(sel);
  el.textContent = text;
  el.classList.toggle('error', isError);
  setTimeout(() => { el.textContent = ''; el.classList.remove('error'); }, 4500);
}

// ========== INIT ==========
function initApp() {
  if (currentUser) {
    $('#landing').classList.add('hidden');
    $('#app').classList.remove('hidden');
    $('#userName').textContent = '👋 ' + currentUser.name;
    if (!currentUser.verified) $('#verifyBanner').classList.remove('hidden');

    const mf = $('#matchForm');
    mf.city.value = currentUser.city || '';
    const tomorrow = new Date();
    tomorrow.setDate(tomorrow.getDate() + 1);
    mf.date.value = tomorrow.toISOString().slice(0, 10);

    trackLocation().then(() => {
      loadMatches();
      loadMyMatches();
    });
    loadMatches();
    loadMyMatches();
  } else {
    $('#landing').classList.remove('hidden');
    $('#app').classList.add('hidden');
  }
}

// ========== CREATE MATCH ==========
$('#matchForm').onsubmit = async (e) => {
  e.preventDefault();
  const data = Object.fromEntries(new FormData(e.target));

  // Validate date (today or tomorrow)
  const today = new Date(); today.setHours(0,0,0,0);
  const tomorrow = new Date(today); tomorrow.setDate(tomorrow.getDate() + 1);
  const sel = new Date(data.date + 'T00:00:00');
  if (sel < today || sel > tomorrow) return showMsg('#matchMsg', 'Date must be today or tomorrow.', true);
  if (data.endTime <= data.startTime) return showMsg('#matchMsg', 'End time must be after start time.', true);

  const res = await fetch(API + '/create_match.php', {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify(data)
  });
  const json = await res.json();
  if (!res.ok) return showMsg('#matchMsg', json.error, true);
  showMsg('#matchMsg', '✅ Match posted!');
  e.target.reset();
  e.target.city.value = currentUser.city;
  e.target.date.value = tomorrow.toISOString().slice(0, 10);
  loadMatches();
  loadMyMatches();
};

// ========== LOAD MATCHES ==========
async function loadMatches() {
  showSkeletons($('#matchList'), 3);
  const params = new URLSearchParams();
  const s = $('#filterSport').value; if (s) params.set('sport', s);
  const c = $('#filterCity').value; if (c) params.set('city', c);
  const d = $('#filterDate').value; if (d) params.set('date', d);

  const res = await fetch(API + '/list_matches.php?' + params);
  const matches = await res.json();
  renderMatches(matches, $('#matchList'));

  $('#nearbyBadge').textContent = myLocation ? '📍 sorted by nearby' : '';
}

async function loadMyMatches() {
  showSkeletons($('#myMatchList'), 2);
  const res = await fetch(API + '/my_matches.php');
  const matches = await res.json();
  renderMatches(matches, $('#myMatchList'));
}

function showSkeletons(container, n) {
  container.innerHTML = Array(n).fill(`
    <div class="skeleton-card">
      <div class="skeleton"></div><div class="skeleton"></div>
      <div class="skeleton"></div><div class="skeleton"></div>
    </div>
  `).join('');
}

$('#filterSport').onchange = loadMatches;
$('#filterCity').oninput = debounce(loadMatches, 350);
$('#filterDate').onchange = loadMatches;
$('#clearFilters').onclick = () => {
  $('#filterSport').value = '';
  $('#filterCity').value = '';
  $('#filterDate').value = '';
  loadMatches();
};
function debounce(fn, ms) { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; }

// ========== RENDER ==========
function renderMatches(matches, container) {
  if (!matches.length) {
    container.innerHTML = '<p style="color:#718096;grid-column:1/-1;text-align:center;padding:2rem">No matches found. Try adjusting filters or post a new one!</p>';
    return;
  }
  container.innerHTML = matches.map((m) => {
    const isCreator = m.createdBy === currentUser.id;
    const alreadyIn = m.players.some((p) => Number(p.id) === Number(currentUser.id));
    const spotsLeft = m.teamSize - m.players.length;
    const pct = Math.round((m.players.length / m.teamSize) * 100);
    const hasMap = m.lat !== null && m.lng !== null;

    const sportEmoji = (m.sport.match(/^[\p{Emoji}]/u) || [''])[0];
    const sportName = m.sport.replace(/^[\p{Emoji}\s]+/u, '') || m.sport;

    let distChip = '';
    if (m.distance_km !== null && m.distance_km !== undefined) {
      distChip = `<span class="chip dist">📍 ${m.distance_km} km</span>`;
    }

    return `
      <div class="match-card">
        <h4>${sportEmoji || '🏅'} ${escape(sportName)}</h4>
        <div class="chips">
          ${distChip}
          <span class="chip time">⏰ ${escape(m.startTime)} – ${escape(m.endTime)}</span>
          <span class="chip">📅 ${escape(m.date)}</span>
          <span class="chip">🏙️ ${escape(m.city)}</span>
        </div>
        <p><strong>📍</strong> ${escape(m.location)}</p>
        <p><strong>👤</strong> ${escape(m.creatorName)}</p>
        <p>👥 ${m.players.length}/${m.teamSize} players ${spotsLeft <= 0 ? '<span class="chip full">FULL</span>' : ''}</p>
        <div class="progress"><div class="progress-bar" style="width:${pct}%"></div></div>
        ${m.notes ? `<p>📝 ${escape(m.notes)}</p>` : ''}
        ${hasMap ? `<button class="btn small" data-map="${m.id}" data-lat="${m.lat}" data-lng="${m.lng}" data-title="${escape(m.location)}">🗺️ View on map</button>` : ''}

        ${isCreator && m.requests && m.requests.length ? `
          <div style="margin-top:.6rem;">
            <strong style="font-size:.85rem;">🔔 Join Requests (${m.requests.length}):</strong>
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
          </div>
        ` : ''}

        ${isCreator ? `
          <div class="match-actions">
            <button class="btn danger small" data-delete="${m.id}">Delete Match</button>
          </div>
        ` : alreadyIn ? `
          <p style="margin-top:.5rem;color:#38a169;font-weight:600;">✅ You are in this match</p>
        ` : `
          <div class="match-actions">
            <button class="btn primary small" data-join="${m.id}" ${spotsLeft <= 0 ? 'disabled' : ''}>
              ${spotsLeft <= 0 ? 'Match Full' : 'Request to Join'}
            </button>
          </div>
        `}
      </div>
    `;
  }).join('');
}

function escape(s) {
  return String(s == null ? '' : s).replace(/[&<>"']/g, (c) =>
    ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

// ========== MAP MODAL ==========
function openMap(lat, lng, title) {
  $('#mapModal').classList.remove('hidden');
  $('#mapTitle').textContent = title;
  setTimeout(() => {
    if (mapInstance) { mapInstance.remove(); mapInstance = null; }
    mapInstance = L.map('mapContainer').setView([lat, lng], 15);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '© OpenStreetMap', maxZoom: 19
    }).addTo(mapInstance);
    L.marker([lat, lng]).addTo(mapInstance);
    mapInstance.invalidateSize();
  }, 100);
}

// ========== CLICK HANDLERS ==========
document.addEventListener('click', async (e) => {
  const joinBtn = e.target.closest('[data-join]');
  const acceptBtn = e.target.closest('[data-accept]');
  const rejectBtn = e.target.closest('[data-reject]');
  const deleteBtn = e.target.closest('[data-delete]');
  const mapBtn = e.target.closest('[data-map]');

  if (joinBtn) {
    pendingJoinMatchId = joinBtn.dataset.join;
    $('#joinContact').value = currentUser.contact || '';
    $('#joinMessage').value = '';
    $('#joinModal').classList.remove('hidden');
  }
  if (acceptBtn) {
    await fetch(API + '/accept_request.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ requestId: acceptBtn.dataset.accept })
    });
    loadMatches(); loadMyMatches();
  }
  if (rejectBtn) {
    await fetch(API + '/reject_request.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ requestId: rejectBtn.dataset.reject })
    });
    loadMatches(); loadMyMatches();
  }
  if (deleteBtn) {
    if (!confirm('Delete this match?')) return;
    await fetch(API + '/delete_match.php', {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ matchId: deleteBtn.dataset.delete })
    });
    loadMatches(); loadMyMatches();
  }
  if (mapBtn) {
    openMap(parseFloat(mapBtn.dataset.lat), parseFloat(mapBtn.dataset.lng), mapBtn.dataset.title);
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
};

// ========== FADE-IN ANIMATIONS ==========
const observer = new IntersectionObserver((entries) => {
  entries.forEach(en => { if (en.isIntersecting) en.target.classList.add('visible'); });
}, { threshold: 0.1 });
$$('.fade-in').forEach(el => observer.observe(el));

// ========== GO ==========
(async () => {
  await fetchMe();
  initApp();
})();