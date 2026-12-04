/* PlayBuddy — squads (max 15) + professional cricket scoring (ball-by-ball).
   Relies on globals from dashboard.php: API, $, $$, escape, tournState, openTournDetails, refreshTournModal, showMsg */

const SQUAD_MAX = 15;
const ROLES = ['Player', 'Batter', 'Bowler', 'All-rounder', 'Wicket-keeper', 'Goalkeeper', 'Defender', 'Midfielder', 'Forward'];
let squadDraft = null; // { teamId, players: [{id,name,role,jersey,captain}] }

function isCricket(sport) { return /cricket/i.test(sport || ''); }
async function pbPost(url, body) {
  const res = await fetch(API + '/' + url, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
  let json = {}; try { json = await res.json(); } catch (e) {}
  return { ok: res.ok, json };
}

/* ================= SQUADS ================= */
function squadChips(players) {
  if (!players || !players.length) return '<span style="font-size:.78rem;color:var(--muted)">No players added yet.</span>';
  return players.map(p => `<span class="pname ${p.is_captain ? 'host' : ''}">${p.is_captain ? '©️ ' : ''}${p.jersey_no !== null && p.jersey_no !== undefined ? '#' + p.jersey_no + ' ' : ''}${escape(p.name)} <span style="opacity:.6">· ${escape(p.role)}</span></span>`).join('');
}

function teamsJoinedHtml(t) {
  const teams = t.accepted_teams || [];
  if (!teams.length) return '<p style="color:var(--muted);font-size:.9rem">No teams yet.</p>';
  return teams.map(team => {
    const n = (team.players || []).length;
    const mine = team.is_mine;
    return `
      <div class="team-block">
        <div class="team-block-head">
          <span><strong>👥 ${escape(team.team_name)}</strong> <span style="color:var(--muted);font-size:.8rem">· Captain ${escape(team.captain_name)}</span></span>
          <span class="chip ${n ? '' : 'status-pending'}">${n}/${SQUAD_MAX} players</span>
        </div>
        ${mine ? squadEditorHtml(team) : `<div class="player-names">${squadChips(team.players)}</div>`}
      </div>`;
  }).join('');
}

function squadEditorHtml(team) {
  if (!squadDraft || squadDraft.teamId !== team.id) {
    squadDraft = { teamId: team.id, players: (team.players || []).map(p => ({ id: p.id, name: p.name, role: p.role, jersey: p.jersey_no === null ? '' : p.jersey_no, captain: p.is_captain })) };
    if (!squadDraft.players.length) squadDraft.players.push({ id: 0, name: '', role: 'Player', jersey: '', captain: false });
  }
  const rows = squadDraft.players.map((p, i) => `
    <div class="sq-row" data-i="${i}">
      <input class="sq-name" data-f="name" placeholder="Player ${i + 1} name" maxlength="60" value="${escape(p.name)}" />
      <select data-f="role">${ROLES.map(r => `<option ${r === p.role ? 'selected' : ''}>${r}</option>`).join('')}</select>
      <input class="sq-j" data-f="jersey" type="number" min="0" max="999" placeholder="#" value="${escape(String(p.jersey))}" />
      <label class="sq-cap" title="Captain"><input type="radio" name="sqcap" data-f="captain" ${p.captain ? 'checked' : ''} />©</label>
      <button class="sq-del" type="button" data-sq-del="${i}" aria-label="Remove">✕</button>
    </div>`).join('');
  return `
    <div class="squad-editor">
      <div class="squad-note">⚠️ Add your players (max ${SQUAD_MAX}). They will be used for scoring your matches.</div>
      ${rows}
      <div class="sq-actions">
        <button class="btn small" type="button" data-sq-add ${squadDraft.players.length >= SQUAD_MAX ? 'disabled' : ''}>＋ Add player (${squadDraft.players.length}/${SQUAD_MAX})</button>
        <button class="btn primary small" type="button" data-sq-save="${team.id}">💾 Save squad</button>
      </div>
      <p id="sqMsg" class="msg"></p>
    </div>`;
}

document.addEventListener('input', (e) => {
  const row = e.target.closest('.sq-row'); if (!row || !squadDraft) return;
  const i = Number(row.dataset.i), f = e.target.dataset.f; if (!f || !squadDraft.players[i]) return;
  if (f === 'captain') { squadDraft.players.forEach((p, k) => p.captain = (k === i)); return; }
  squadDraft.players[i][f] = e.target.value;
});

document.addEventListener('click', async (e) => {
  const add = e.target.closest('[data-sq-add]');
  if (add && squadDraft) {
    if (squadDraft.players.length < SQUAD_MAX) { squadDraft.players.push({ id: 0, name: '', role: 'Player', jersey: '', captain: false }); renderTournModal(); }
    return;
  }
  const del = e.target.closest('[data-sq-del]');
  if (del && squadDraft) {
    squadDraft.players.splice(Number(del.dataset.sqDel), 1);
    if (!squadDraft.players.length) squadDraft.players.push({ id: 0, name: '', role: 'Player', jersey: '', captain: false });
    renderTournModal(); return;
  }
  const save = e.target.closest('[data-sq-save]');
  if (save && squadDraft) {
    const players = squadDraft.players.filter(p => String(p.name).trim() !== '').map(p => ({ id: p.id, name: p.name, role: p.role, jersey: p.jersey, captain: p.captain }));
    const { ok, json } = await pbPost('squad_save.php', { teamId: squadDraft.teamId, players });
    if (!ok) return showMsg('#sqMsg', json.error || 'Could not save', true);
    squadDraft = null;
    await refreshTournModal('overview');
  }
});

/* ================= CRICKET ================= */
let crk = { state: null, fixtureId: null, tab: 'score', sel: {}, extra: '', wk: null, timer: null, msg: '' };

async function openCricket(fixtureId, tab) {
  crk.fixtureId = fixtureId; crk.sel = {}; crk.extra = ''; crk.wk = null; crk.msg = '';
  const ok = await crkLoad();
  if (!ok) return;
  const s = crk.state;
  crk.tab = tab || (s.can_manage && s.fixture.status !== 'completed' && (!s.setup || s.setup.status !== 'done') ? 'score' : 'card');
  crkRender();
  $('#cricketModal').classList.remove('hidden');
  clearInterval(crk.timer);
  crk.timer = setInterval(async () => {
    if ($('#cricketModal').classList.contains('hidden')) { clearInterval(crk.timer); return; }
    const typing = document.activeElement && /INPUT|SELECT|TEXTAREA/.test(document.activeElement.tagName);
    if (crk.tab === 'card' && !typing) { await crkLoad(); crkRender(); }
  }, 10000);
}
function closeCricket() { $('#cricketModal').classList.add('hidden'); clearInterval(crk.timer); }

async function crkLoad() {
  const res = await fetch(API + '/cricket_state.php?fixtureId=' + crk.fixtureId);
  if (!res.ok) { alert('Could not load match'); return false; }
  crk.state = await res.json(); return true;
}

function crkPlayers(state) { const m = {}; Object.keys(state.players).forEach(k => state.players[k].forEach(p => m[p.id] = p)); return m; }
function ovTxt(legal) { return Math.floor(legal / 6) + '.' + (legal % 6); }
function ballLabel(b) {
  if (b.is_wicket) return 'W' + (b.runs_bat ? b.runs_bat : '');
  if (b.extra_type === 'wide') return 'Wd' + (b.extra_runs > 1 ? '+' + (b.extra_runs - 1) : '');
  if (b.extra_type === 'noball') return 'Nb' + (b.runs_bat ? '+' + b.runs_bat : '');
  if (b.extra_type === 'bye') return 'B' + b.extra_runs;
  if (b.extra_type === 'legbye') return 'LB' + b.extra_runs;
  return String(b.runs_bat);
}

function crkInnings(state, inn) {
  const pl = crkPlayers(state);
  const balls = state.balls.filter(b => b.innings_id === inn.id);
  const r = { inn, balls, runs: 0, wk: 0, legal: 0, ex: { wide: 0, noball: 0, bye: 0, legbye: 0 }, bat: {}, order: [], bowl: {}, bowlOrder: [], fow: [], overs: {}, pl };
  const seen = (id) => { if (id && !r.bat[id]) { r.bat[id] = { id, runs: 0, balls: 0, fours: 0, sixes: 0, out: null }; r.order.push(id); } };
  balls.forEach(b => {
    const legal = b.extra_type !== 'wide' && b.extra_type !== 'noball';
    seen(b.batter_id); seen(b.non_striker_id);
    const bt = r.bat[b.batter_id];
    bt.runs += b.runs_bat; if (b.extra_type !== 'wide') bt.balls++;
    if (b.runs_bat === 4) bt.fours++; if (b.runs_bat === 6) bt.sixes++;
    r.runs += b.runs_bat + b.extra_runs;
    if (b.extra_type) r.ex[b.extra_type] += b.extra_runs;
    if (legal) r.legal++;
    let bw = r.bowl[b.bowler_id];
    if (!bw) { bw = r.bowl[b.bowler_id] = { id: b.bowler_id, legal: 0, runs: 0, wk: 0, wd: 0, nb: 0, ov: {} }; r.bowlOrder.push(b.bowler_id); }
    const charged = b.runs_bat + ((b.extra_type === 'wide' || b.extra_type === 'noball') ? b.extra_runs : 0);
    if (legal) bw.legal++;
    bw.runs += charged;
    if (b.extra_type === 'wide') bw.wd += b.extra_runs;
    if (b.extra_type === 'noball') bw.nb += 1;
    const o = bw.ov[b.over_no] = bw.ov[b.over_no] || { legal: 0, runs: 0 };
    if (legal) o.legal++; o.runs += charged;
    const ov = r.overs[b.over_no] = r.overs[b.over_no] || { no: b.over_no, bowler: b.bowler_id, runs: 0, wk: 0, balls: [] };
    ov.runs += b.runs_bat + b.extra_runs; ov.wk += b.is_wicket; ov.balls.push(ballLabel(b));
    if (b.new_batter_id) seen(b.new_batter_id);
    if (b.is_wicket) {
      r.wk++; seen(b.out_player_id);
      r.bat[b.out_player_id].out = { type: b.wicket_type, bowler: b.bowler_id, fielder: b.fielder };
      if (b.wicket_type !== 'runout') bw.wk++;
      r.fow.push({ score: r.runs, wk: r.wk, player: b.out_player_id, over: ovTxt(r.legal) });
    }
  });
  Object.values(r.bowl).forEach(bw => { bw.maidens = Object.values(bw.ov).filter(o => o.legal === 6 && o.runs === 0).length; });
  return r;
}

function crkLive(state, inn) {
  const c = crkInnings(state, inn), sel = crk.sel, last = c.balls[c.balls.length - 1];
  let striker, non, bowler = null, needsBowler = false;
  const curOver = Math.floor(c.legal / 6);
  if (!last) { striker = sel.striker; non = sel.non; bowler = sel.bowler || null; needsBowler = !bowler; }
  else {
    striker = last.batter_id; non = last.non_striker_id;
    const run = last.runs_bat + (['bye', 'legbye'].includes(last.extra_type) ? last.extra_runs : 0) + (last.extra_type === 'wide' ? last.extra_runs - 1 : 0);
    if (last.is_wicket) { if (last.out_player_id === striker) striker = last.new_batter_id; else non = last.new_batter_id; }
    if (run % 2 === 1) { const t = striker; striker = non; non = t; }
    const lastLegal = last.extra_type !== 'wide' && last.extra_type !== 'noball';
    if (lastLegal && c.legal % 6 === 0) {
      const t = striker; striker = non; non = t;
      bowler = (sel.bowler && sel.bowlerOver === curOver) ? sel.bowler : null; needsBowler = !bowler;
    } else bowler = last.bowler_id;
  }
  return { c, striker, non, bowler, needsBowler, curOver, last };
}

function nameOf(pl, id) { return id && pl[id] ? pl[id].name : '—'; }
function howOut(c, id) {
  const b = c.bat[id], pl = c.pl; if (!b || !b.out) return null;
  const o = b.out, bw = nameOf(pl, o.bowler), f = o.fielder ? escape(o.fielder) : 'sub';
  switch (o.type) {
    case 'bowled': return 'b ' + escape(bw);
    case 'caught': return `c ${f} b ${escape(bw)}`;
    case 'lbw': return 'lbw b ' + escape(bw);
    case 'runout': return `run out (${f})`;
    case 'stumped': return `st †${f} b ${escape(bw)}`;
    case 'hitwicket': return 'hit wicket b ' + escape(bw);
  }
  return 'out';
}

function crkSummaryBar(state) {
  const f = state.fixture; const nm = {}; nm[f.team1.id] = f.team1.name; nm[f.team2.id] = f.team2.name;
  if (!state.innings.length) return `<div class="crk-score"><div class="crk-teams">${escape(f.team1.name)} <span>vs</span> ${escape(f.team2.name)}</div><div class="crk-sub">Match not started</div></div>`;
  const cs = state.innings.map(i => crkInnings(state, i));
  const cur = cs[cs.length - 1];
  const lines = cs.map(c => `<div class="crk-line"><b>${escape(nm[c.inn.batting_team_id])}</b> <span class="crk-big">${c.runs}/${c.wk}</span> <small>(${ovTxt(c.legal)}${state.setup.overs_limit ? '/' + state.setup.overs_limit : ''} ov)</small></div>`).join('');
  let sub = '';
  if (state.setup.status === 'done') sub = state.setup.result_text || '';
  else if (cur.inn.innings_no === 2) {
    const target = cs[0].runs + 1, need = target - cur.runs, left = state.setup.overs_limit * 6 - cur.legal;
    sub = `Target ${target} · Need <b>${Math.max(0, need)}</b> from <b>${left}</b> balls` + (left > 0 ? ` · RRR ${(Math.max(0, need) * 6 / left).toFixed(2)}` : '');
  } else if (cur.legal > 0) sub = `Run rate ${(cur.runs * 6 / cur.legal).toFixed(2)}`;
  return `<div class="crk-score">${lines}<div class="crk-sub">${sub}</div></div>`;
}

/* ---------- scorecard ---------- */
function crkCardHtml(state) {
  const f = state.fixture, s = state.setup;
  const nm = {}; nm[f.team1.id] = f.team1.name; nm[f.team2.id] = f.team2.name;
  if (!s || !state.innings.length) return `<div class="empty-state"><div class="icon">🏏</div><h3>Scorecard not started</h3><p>The scorer has not started this match yet.</p></div>`;
  const info = `
    <div class="score-card"><div class="sc-head"><span>Match info</span><span>${escape(s.status === 'done' ? 'RESULT' : 'LIVE')}</span></div>
      <div class="sc-extra">
        ${s.result_text ? `<div>🏆 <b>${escape(s.result_text)}</b></div>` : ''}
        <div>🪙 <b>Toss:</b> ${escape(nm[s.toss_winner_team_id] || '')} won and chose to ${s.toss_decision === 'bat' ? 'bat' : 'bowl'}</div>
        <div>⏱️ <b>Overs:</b> ${s.overs_limit} per side · ${s.players_per_side} players a side</div>
        <div>🧑‍⚖️ <b>Umpires:</b> ${escape([s.umpire1, s.umpire2].filter(Boolean).join(', ') || '—')}${s.third_umpire ? ' · 3rd: ' + escape(s.third_umpire) : ''}</div>
        ${s.scorer ? `<div>📝 <b>Scorer:</b> ${escape(s.scorer)}</div>` : ''}
        <div style="color:var(--muted)">📍 ${escape(f.venue || '')}</div>
      </div></div>`;
  const inns = state.innings.map(inn => {
    const c = crkInnings(state, inn), pl = c.pl;
    const batRows = c.order.map(id => {
      const b = c.bat[id], out = howOut(c, id);
      return `<tr><td class="l"><b>${escape(nameOf(pl, id))}</b><small>${out || '<span style="color:var(--turf)">not out</span>'}</small></td><td><b>${b.runs}</b></td><td>${b.balls}</td><td>${b.fours}</td><td>${b.sixes}</td><td>${b.balls ? (b.runs * 100 / b.balls).toFixed(1) : '-'}</td></tr>`;
    }).join('');
    const squad = state.players[inn.batting_team_id] || [];
    const dnb = squad.filter(p => !c.bat[p.id]).map(p => escape(p.name)).join(', ');
    const exT = c.ex.wide + c.ex.noball + c.ex.bye + c.ex.legbye;
    const bowlRows = c.bowlOrder.map(id => {
      const b = c.bowl[id];
      return `<tr><td class="l"><b>${escape(nameOf(pl, id))}</b></td><td>${ovTxt(b.legal)}</td><td>${b.maidens}</td><td>${b.runs}</td><td><b>${b.wk}</b></td><td>${b.legal ? (b.runs * 6 / b.legal).toFixed(2) : '-'}</td><td>${b.wd}</td><td>${b.nb}</td></tr>`;
    }).join('');
    const fow = c.fow.map(x => `${x.score}-${x.wk} (${escape(nameOf(pl, x.player))}, ${x.over} ov)`).join(' · ');
    const overs = Object.values(c.overs).map(o => `
      <div class="ov-row"><div class="ov-no">Over ${o.no + 1}</div><div class="ov-balls">${o.balls.map(x => `<span class="ball ${x[0] === 'W' ? 'w' : x === '4' ? 'f' : x === '6' ? 's' : /^(Wd|Nb)/.test(x) ? 'x' : ''}">${x}</span>`).join('')}</div><div class="ov-sum">${o.runs} runs${o.wk ? ' · ' + o.wk + 'W' : ''} · ${escape(nameOf(pl, o.bowler))}</div></div>`).join('');
    return `
      <div class="score-card">
        <div class="sc-head"><span>${escape(nm[inn.batting_team_id])} — innings ${inn.innings_no}</span><span>${inn.status === 'live' ? '● LIVE' : 'COMPLETED'}</span></div>
        <div class="sc-main" style="grid-template-columns:1fr"><div class="sc-score">${c.runs}/${c.wk} <small style="font-size:.9rem;color:var(--muted)">(${ovTxt(c.legal)} ov)</small></div></div>
        <div class="tbl-wrap"><table class="crk-tbl"><thead><tr><th class="l">Batter</th><th>R</th><th>B</th><th>4s</th><th>6s</th><th>SR</th></tr></thead><tbody>${batRows}</tbody></table></div>
        <div class="sc-extra">
          <div><b>Extras:</b> ${exT} <span style="color:var(--muted)">(wd ${c.ex.wide}, nb ${c.ex.noball}, b ${c.ex.bye}, lb ${c.ex.legbye})</span></div>
          <div><b>Total:</b> ${c.runs}/${c.wk} (${ovTxt(c.legal)} overs, RR ${c.legal ? (c.runs * 6 / c.legal).toFixed(2) : '0.00'})</div>
          ${dnb ? `<div><b>Did not bat:</b> ${dnb}</div>` : ''}
          ${fow ? `<div><b>Fall of wickets:</b> ${fow}</div>` : ''}
        </div>
        <div class="tbl-wrap"><table class="crk-tbl"><thead><tr><th class="l">Bowler (${escape(nm[inn.bowling_team_id])})</th><th>O</th><th>M</th><th>R</th><th>W</th><th>Econ</th><th>Wd</th><th>Nb</th></tr></thead><tbody>${bowlRows}</tbody></table></div>
        <details class="sc-extra"><summary style="cursor:pointer;font-weight:800">📋 Over by over</summary>${overs || '<div style="color:var(--muted)">No balls yet</div>'}</details>
      </div>`;
  }).join('');
  return info + inns;
}

/* ---------- setup ---------- */
function crkSetupHtml(state) {
  const f = state.fixture, s = state.setup || {};
  const locked = state.balls.length > 0;
  const sq1 = (state.players[f.team1.id] || []).length, sq2 = (state.players[f.team2.id] || []).length;
  const warn = (sq1 < 2 || sq2 < 2) ? `<div class="rules-box" style="margin-bottom:.8rem"><strong>Squads needed</strong>${escape(f.team1.name)}: ${sq1} players · ${escape(f.team2.name)}: ${sq2} players. Captains must add their players (max ${SQUAD_MAX}) from the tournament Overview tab first.</div>` : '';
  return `${warn}
    <div class="me-grid">
      <div><label>Overs per side</label><input id="cuOvers" type="number" min="1" max="90" value="${s.overs_limit || 20}" ${locked ? 'disabled' : ''} /></div>
      <div><label>Players per side</label><input id="cuPps" type="number" min="2" max="15" value="${s.players_per_side || 11}" ${locked ? 'disabled' : ''} /></div>
      <div><label>🪙 Toss won by</label><select id="cuToss" ${locked ? 'disabled' : ''}><option value="${f.team1.id}" ${s.toss_winner_team_id === f.team1.id ? 'selected' : ''}>${escape(f.team1.name)}</option><option value="${f.team2.id}" ${s.toss_winner_team_id === f.team2.id ? 'selected' : ''}>${escape(f.team2.name)}</option></select></div>
      <div><label>Chose to</label><select id="cuDec" ${locked ? 'disabled' : ''}><option value="bat" ${s.toss_decision !== 'bowl' ? 'selected' : ''}>Bat first</option><option value="bowl" ${s.toss_decision === 'bowl' ? 'selected' : ''}>Bowl first</option></select></div>
      <div><label>🧑‍⚖️ Umpire 1</label><input id="cuU1" maxlength="80" value="${escape(s.umpire1 || '')}" /></div>
      <div><label>🧑‍⚖️ Umpire 2</label><input id="cuU2" maxlength="80" value="${escape(s.umpire2 || '')}" /></div>
      <div><label>📺 Third umpire (optional)</label><input id="cuU3" maxlength="80" value="${escape(s.third_umpire || '')}" /></div>
      <div><label>📝 Scorer</label><input id="cuSc" maxlength="80" value="${escape(s.scorer || '')}" /></div>
    </div>
    ${locked ? '<p style="font-size:.8rem;color:var(--muted);margin-top:.6rem">Scoring has started — only umpires and scorer can be changed now.</p>' : ''}
    <div class="modal-actions" style="margin-top:1rem"><button class="btn primary" data-crk-setup>${locked ? '💾 Save officials' : (state.setup ? '💾 Update & start innings 1' : '▶️ Save & start match')}</button></div>`;
}

/* ---------- live scoring (manager) ---------- */
function crkSelect(id, list, selected, placeholder) {
  return `<select id="${id}"><option value="">${placeholder}</option>${list.map(p => `<option value="${p.id}" ${String(p.id) === String(selected) ? 'selected' : ''}>${escape(p.name)}${p.jersey_no !== null ? ' #' + p.jersey_no : ''}</option>`).join('')}</select>`;
}

function crkScoreHtml(state) {
  const f = state.fixture, s = state.setup;
  if (!s || s.status === 'setup' || !state.innings.length) return `<div class="empty-state"><div class="icon">⚙️</div><h3>Set up the match first</h3><p>Open the “Set-up” tab: overs, toss, umpires and scorer.</p></div>`;
  if (s.status === 'done') return crkDoneHtml(state);
  const inn = state.innings.find(i => i.status === 'live'); if (!inn) return '';
  const live = crkLive(state, inn), pl = live.c.pl;
  const batSquad = state.players[inn.batting_team_id] || [], bowlSquad = state.players[inn.bowling_team_id] || [];
  const nm = {}; nm[f.team1.id] = f.team1.name; nm[f.team2.id] = f.team2.name;
  const outIds = Object.values(live.c.bat).filter(b => b.out).map(b => b.id);

  // 1) choose openers + first bowler (skipped once the scorer has confirmed the selection)
  const openersChosen = !!(crk.sel.striker && crk.sel.non && crk.sel.bowler);
  if (!live.c.balls.length && !openersChosen) {
    return `
      <div class="crk-panel"><h4>🏏 ${escape(nm[inn.batting_team_id])} to bat — innings ${inn.innings_no}</h4>
        <div class="me-grid">
          <div><label>Striker</label>${crkSelect('csStriker', batSquad, crk.sel.striker, 'Select')}</div>
          <div><label>Non-striker</label>${crkSelect('csNon', batSquad, crk.sel.non, 'Select')}</div>
          <div class="full"><label>First bowler (${escape(nm[inn.bowling_team_id])})</label>${crkSelect('csBowler', bowlSquad, crk.sel.bowler, 'Select')}</div>
        </div>
        <div class="modal-actions" style="margin-top:.8rem"><button class="btn primary" data-crk-open>▶️ Start scoring</button></div>
      </div>`;
  }
  // 2) new over → choose bowler
  if (live.needsBowler) {
    const lastB = live.last ? live.last.bowler_id : null;
    return `
      <div class="crk-panel"><h4>✅ Over complete — pick the next bowler</h4>
        <div class="me-grid"><div class="full">${crkSelect('csBowler', bowlSquad.filter(p => p.id !== lastB), '', 'Select bowler')}</div></div>
        <div class="modal-actions" style="margin-top:.8rem"><button class="btn small" data-crk-undo>↩️ Undo last ball</button><button class="btn primary" data-crk-bowler>Continue</button></div>
      </div>`;
  }
  const thisOver = (live.c.overs[live.curOver] || { balls: [] }).balls;
  const needsBatter = false;
  const chips = [['', 'Runs off bat'], ['wide', 'Wide'], ['noball', 'No ball'], ['bye', 'Bye'], ['legbye', 'Leg bye']].map(([k, l]) => `<button class="xchip ${crk.extra === k ? 'on' : ''}" data-crk-extra="${k}">${l}</button>`).join('');
  const maxRun = crk.extra === 'bye' || crk.extra === 'legbye' ? 4 : 6;
  const runBtns = [0, 1, 2, 3, 4, 5, 6].filter(n => !(n > maxRun) && !((crk.extra === 'bye' || crk.extra === 'legbye') && n === 0)).map(n => `<button class="rbtn r${n}" data-crk-run="${n}">${crk.extra === 'wide' && n === 0 ? 'Wd' : n}</button>`).join('');
  const sb = live.c.bat[live.striker] || { runs: 0, balls: 0 }, nb = live.c.bat[live.non] || { runs: 0, balls: 0 };
  const bw = live.c.bowl[live.bowler] || { legal: 0, runs: 0, wk: 0, maidens: 0 };
  return `
    <div class="crk-panel">
      <div class="crease">
        <div class="cr-row strike"><span>🏏 <b>${escape(nameOf(pl, live.striker))}</b>*</span><span>${sb.runs} (${sb.balls})</span></div>
        <div class="cr-row"><span>🏃 ${escape(nameOf(pl, live.non))}</span><span>${nb.runs} (${nb.balls})</span></div>
        <div class="cr-row bowl"><span>🎯 <b>${escape(nameOf(pl, live.bowler))}</b></span><span>${ovTxt(bw.legal)}-${bw.maidens}-${bw.runs}-${bw.wk}</span></div>
      </div>
      <div class="this-over"><span style="color:var(--muted);font-size:.74rem;font-weight:800">THIS OVER</span>${thisOver.map(x => `<span class="ball ${x[0] === 'W' ? 'w' : x === '4' ? 'f' : x === '6' ? 's' : /^(Wd|Nb)/.test(x) ? 'x' : ''}">${x}</span>`).join('') || '<span style="color:var(--muted)">—</span>'}</div>
      <div class="xchips">${chips}</div>
      <div class="rbtns">${runBtns}</div>
      <div class="crk-actions">
        <button class="btn danger small" data-crk-wicket>🔴 Wicket</button>
        <button class="btn small" data-crk-undo>↩️ Undo last ball</button>
      </div>
      ${crk.wk ? crkWicketHtml(state, live, inn, outIds) : ''}
      <p id="crkMsg" class="msg">${escape(crk.msg || '')}</p>
    </div>`;
}

function crkWicketHtml(state, live, inn, outIds) {
  const batSquad = state.players[inn.batting_team_id] || [], fieldSquad = state.players[inn.bowling_team_id] || [];
  const atCrease = [live.striker, live.non];
  const avail = batSquad.filter(p => !outIds.includes(p.id) && !atCrease.includes(p.id));
  const pl = live.c.pl;
  return `
    <div class="wk-box">
      <h4>🔴 Wicket!</h4>
      <div class="me-grid">
        <div><label>How out</label><select id="wkType"><option value="bowled">Bowled</option><option value="caught">Caught</option><option value="lbw">LBW</option><option value="runout">Run out</option><option value="stumped">Stumped</option><option value="hitwicket">Hit wicket</option></select></div>
        <div><label>Who is out</label><select id="wkOut"><option value="${live.striker}">${escape(nameOf(pl, live.striker))} (striker)</option><option value="${live.non}">${escape(nameOf(pl, live.non))} (non-striker)</option></select></div>
        <div class="full"><label>Fielder / keeper (catch, run-out, stumping)</label><select id="wkField"><option value="">—</option>${fieldSquad.map(p => `<option>${escape(p.name)}</option>`).join('')}</select></div>
        <div class="full"><label>Incoming batter ${avail.length ? '' : '(none left — innings will end)'}</label>${crkSelect('wkNew', avail, '', 'Select')}</div>
      </div>
      <p style="font-size:.74rem;color:var(--muted);margin:.4rem 0">Runs/extras selected above are applied to this ball. Tap a run button below to confirm the wicket ball.</p>
      <div class="rbtns">${[0, 1, 2, 3].map(n => `<button class="rbtn r${n}" data-crk-wk-run="${n}">${n}</button>`).join('')}</div>
      <div class="crk-actions"><button class="btn small" data-crk-wk-cancel>Cancel</button></div>
    </div>`;
}

function crkDoneHtml(state) {
  const f = state.fixture, s = state.setup;
  const saved = f.status === 'completed';
  let tie = '';
  if (!s.winner_team_id && !saved) {
    tie = `<p style="margin:.6rem 0">Scores are level. Pick the winner (super over / boundary count / toss):</p>
      <div class="crk-actions"><button class="btn primary" data-crk-save="${f.team1.id}">${escape(f.team1.name)} won</button><button class="btn primary" data-crk-save="${f.team2.id}">${escape(f.team2.name)} won</button></div>`;
  }
  return `
    <div class="champ-banner"><div style="font-size:2rem">🏆</div><div><div class="big">${escape(s.result_text || 'Match finished')}</div><small>${saved ? 'Result saved to the tournament bracket ✅' : 'Save the result to move the winner to the next round'}</small></div></div>
    ${!saved && s.winner_team_id ? `<div class="crk-actions"><button class="btn primary" data-crk-save="${s.winner_team_id}">💾 Save result to bracket</button><button class="btn small" data-crk-undo>↩️ Undo last ball</button></div>` : ''}
    ${tie}`;
}

function crkRender() {
  const s = crk.state, f = s.fixture, mgr = s.can_manage;
  const tabs = [['score', '🏏 Score', mgr], ['card', '🧾 Scorecard', true], ['setup', '⚙️ Set-up', mgr]].filter(t => t[2])
    .map(([k, l]) => `<button class="t-tab ${crk.tab === k ? 'active' : ''}" data-crk-tab="${k}">${l}</button>`).join('');
  let pane = '';
  if (crk.tab === 'score') pane = crkScoreHtml(s);
  else if (crk.tab === 'setup') pane = crkSetupHtml(s);
  else pane = crkCardHtml(s);
  $('#cricketBody').innerHTML = `
    <div class="crk-head"><div class="crk-title">🏏 ${escape(f.title)}</div><div class="crk-sub2">${escape(f.team1.name)} vs ${escape(f.team2.name)}</div></div>
    ${crkSummaryBar(s)}
    <div class="t-tabs">${tabs}</div>
    ${pane}`;
}

/* ---------- actions ---------- */
async function crkSubmitBall(extra) {
  const s = crk.state, inn = s.innings.find(i => i.status === 'live'); if (!inn) return;
  const live = crkLive(s, inn);
  const body = Object.assign({ action: 'ball', fixtureId: crk.fixtureId, batterId: live.striker, nonStrikerId: live.non, bowlerId: live.bowler, runsBat: 0, extraType: crk.extra, extraRuns: 0, isWicket: 0 }, extra);
  const { ok, json } = await pbPost('cricket_ball.php', body);
  if (!ok) { crk.msg = json.error || 'Could not save'; crkRender(); return false; }
  crk.msg = ''; crk.extra = ''; crk.wk = null;
  if (json.inningsDone) crk.sel = {};
  await crkLoad(); crkRender();
  return json;
}

document.addEventListener('click', async (e) => {
  if (!$('#cricketModal') || $('#cricketModal').classList.contains('hidden')) {
    const open = e.target.closest('[data-open-cricket]');
    if (open) openCricket(Number(open.dataset.openCricket), open.dataset.cricketTab || null);
    return;
  }
  const t = e.target;
  const tab = t.closest('[data-crk-tab]');
  if (tab) { crk.tab = tab.dataset.crkTab; crkRender(); return; }

  const ex = t.closest('[data-crk-extra]');
  if (ex) { crk.extra = ex.dataset.crkExtra; crkRender(); return; }

  const run = t.closest('[data-crk-run]');
  if (run) {
    const n = Number(run.dataset.crkRun);
    let body = {};
    if (crk.extra === 'wide') body = { extraRuns: 1 + n };
    else if (crk.extra === 'noball') body = { extraRuns: 1, runsBat: n };
    else if (crk.extra === 'bye' || crk.extra === 'legbye') body = { extraRuns: n };
    else body = { runsBat: n };
    await crkSubmitBall(body); return;
  }

  if (t.closest('[data-crk-wicket]')) { crk.wk = {}; crkRender(); return; }
  if (t.closest('[data-crk-wk-cancel]')) { crk.wk = null; crkRender(); return; }
  const wr = t.closest('[data-crk-wk-run]');
  if (wr) {
    const n = Number(wr.dataset.crkWkRun), type = $('#wkType').value;
    const body = { isWicket: 1, wicketType: type, outPlayerId: Number($('#wkOut').value), fielder: $('#wkField').value, newBatterId: Number($('#wkNew').value) || 0 };
    if (crk.extra === 'wide') body.extraRuns = 1 + n; else if (crk.extra === 'noball') { body.extraRuns = 1; body.runsBat = n; } else if (crk.extra === 'bye' || crk.extra === 'legbye') body.extraRuns = Math.max(1, n); else body.runsBat = n;
    await crkSubmitBall(body); return;
  }

  if (t.closest('[data-crk-undo]')) {
    if (!confirm('Undo the last ball?')) return;
    const { ok, json } = await pbPost('cricket_ball.php', { action: 'undo', fixtureId: crk.fixtureId });
    if (!ok) { crk.msg = json.error || 'Could not undo'; crkRender(); return; }
    crk.wk = null; crk.extra = '';
    await crkLoad();
    { const li = crk.state.innings.find(i => i.status === 'live'); const left = li ? crk.state.balls.filter(b => b.innings_id === li.id).length : 0; if (left) crk.sel.bowler = null; }
    crkRender(); return;
  }

  if (t.closest('[data-crk-open]')) {
    const st = Number($('#csStriker').value), no = Number($('#csNon').value), bo = Number($('#csBowler').value);
    crk.sel = { striker: st || undefined, non: no || undefined, bowler: bo || undefined, bowlerOver: 0 };
    if (!st || !no || !bo) { crk.sel = { bowlerOver: 0, striker: st || undefined, non: no || undefined, bowler: bo || undefined }; crk.msg = 'Select striker, non-striker and bowler'; crkRender(); return; }
    if (st === no) { crk.msg = 'Striker and non-striker must be different'; crkRender(); return; }
    crk.sel = { striker: st, non: no, bowler: bo, bowlerOver: 0 }; crk.msg = ''; crkRender(); return;
  }
  if (t.closest('[data-crk-bowler]')) {
    const bo = Number($('#csBowler').value); if (!bo) return;
    const inn = crk.state.innings.find(i => i.status === 'live'), c = crkInnings(crk.state, inn);
    crk.sel.bowler = bo; crk.sel.bowlerOver = Math.floor(c.legal / 6); crkRender(); return;
  }

  if (t.closest('[data-crk-setup]')) {
    const f = crk.state.fixture;
    const { ok, json } = await pbPost('cricket_setup.php', {
      fixtureId: crk.fixtureId, overs: $('#cuOvers').value, playersPerSide: $('#cuPps').value,
      tossWinnerTeamId: $('#cuToss').value, tossDecision: $('#cuDec').value,
      umpire1: $('#cuU1').value, umpire2: $('#cuU2').value, thirdUmpire: $('#cuU3').value, scorer: $('#cuSc').value
    });
    if (!ok) { alert(json.error || 'Could not save'); return; }
    await crkLoad(); crk.tab = 'score'; crkRender(); loadTournaments && loadTournaments(); return;
  }

  const save = t.closest('[data-crk-save]');
  if (save) {
    const s = crk.state, f = s.fixture;
    const cs = s.innings.map(i => crkInnings(s, i));
    const runsOf = (teamId) => { const c = cs.find(x => x.inn.batting_team_id === teamId); return c ? c.runs : 0; };
    const lineOf = (teamId) => { const c = cs.find(x => x.inn.batting_team_id === teamId); return c ? `${c.runs}/${c.wk} (${ovTxt(c.legal)} ov)` : ''; };
    const body = {
      matchId: 0, score1: runsOf(f.team1.id), score2: runsOf(f.team2.id), winnerTeamId: Number(save.dataset.crkSave),
      breakdown1: lineOf(f.team1.id), breakdown2: lineOf(f.team2.id), summary: s.setup.result_text || ''
    };
    // find the bracket match id for this fixture (same id as fixture)
    body.matchId = f.id;
    const { ok, json } = await pbPost('update_tournament_match.php', body);
    if (!ok) { alert(json.error || 'Could not save to bracket'); return; }
    await crkLoad(); crkRender();
    if (typeof refreshTournModal === 'function' && tournState && tournState.id) refreshTournModal();
  }
});

$('#cricketClose') && ($('#cricketClose').onclick = closeCricket);
