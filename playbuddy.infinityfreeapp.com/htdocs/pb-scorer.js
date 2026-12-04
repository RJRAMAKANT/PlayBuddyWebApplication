/* PlayBuddy — sport-specific scoring panels.
   Works in two modes:
     • quick      – anyone can score a normal match (add team names, pick a sport). Saved in this browser.
     • tournament – the host scores a bracket fixture; the result is saved to the bracket.
   Sports: cricket (quick), volleyball, badminton, table tennis, pickleball, squash, tennis,
           football, hockey, basketball, kabaddi and a generic counter for anything else.
   (Tournament cricket keeps using the ball-by-ball scorer in pb-cricket.js.)
   Globals used (from dashboard.php): API, showMsg (optional). Exposes window.PBScorer. */
(function () {
  'use strict';
  if (window.PBScorer) return;

  const API_BASE = (typeof API !== 'undefined') ? API : 'api';
  const $ = (s) => document.querySelector(s);
  const esc = (s) => String(s == null ? '' : s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const clone = (o) => JSON.parse(JSON.stringify(o));
  const QUICK_KEY = 'pb_quick_matches_v1';

  /* ---------------- sports ---------------- */
  const SPORTS = [
    { k: 'cricket', emoji: '🏏', name: 'Cricket' },
    { k: 'volleyball', emoji: '🏐', name: 'Volleyball' },
    { k: 'badminton', emoji: '🏸', name: 'Badminton' },
    { k: 'tt', emoji: '🏓', name: 'Table Tennis' },
    { k: 'pickleball', emoji: '🏓', name: 'Pickleball' },
    { k: 'squash', emoji: '🎱', name: 'Squash' },
    { k: 'tennis', emoji: '🎾', name: 'Tennis' },
    { k: 'football', emoji: '⚽', name: 'Football' },
    { k: 'hockey', emoji: '🏑', name: 'Hockey' },
    { k: 'basketball', emoji: '🏀', name: 'Basketball' },
    { k: 'kabaddi', emoji: '🤼', name: 'Kabaddi' },
    { k: 'other', emoji: '🎯', name: 'Other sport' }
  ];
  const sportInfo = (k) => SPORTS.find((s) => s.k === k) || SPORTS[SPORTS.length - 1];

  function sportKey(sport) {
    const n = String(sport || '').toLowerCase().replace(/[^a-z ]/g, ' ').replace(/\s+/g, ' ').trim();
    if (/cricket/.test(n)) return 'cricket';
    if (/volley/.test(n)) return 'volleyball';
    if (/table tennis|ping/.test(n)) return 'tt';
    if (/pickle/.test(n)) return 'pickleball';
    if (/badminton/.test(n)) return 'badminton';
    if (/squash/.test(n)) return 'squash';
    if (/tennis/.test(n)) return 'tennis';
    if (/football|soccer/.test(n)) return 'football';
    if (/hockey/.test(n)) return 'hockey';
    if (/basket/.test(n)) return 'basketball';
    if (/kabaddi/.test(n)) return 'kabaddi';
    return 'other';
  }
  // which scoring engine a sport uses
  const ENGINE_OF = { cricket: 'cricket', volleyball: 'games', badminton: 'games', tt: 'games', pickleball: 'games', squash: 'games', tennis: 'tennis', football: 'goals', hockey: 'goals', basketball: 'basket', kabaddi: 'kabaddi', other: 'simple' };
  const GAME_PRESETS = {
    volleyball: { label: 'Set', pts: 25, last: 15, bestOf: 5, bestOfs: [3, 5], cap: 0, serve: 'rally', tmax: 2 },
    badminton: { label: 'Game', pts: 21, last: 21, bestOf: 3, bestOfs: [1, 3, 5], cap: 30, serve: null, tmax: 0 },
    tt: { label: 'Game', pts: 11, last: 11, bestOf: 5, bestOfs: [3, 5, 7], cap: 0, serve: 'tt', tmax: 0 },
    pickleball: { label: 'Game', pts: 11, last: 11, bestOf: 3, bestOfs: [1, 3, 5], cap: 0, serve: null, tmax: 0 },
    squash: { label: 'Game', pts: 11, last: 11, bestOf: 5, bestOfs: [3, 5], cap: 0, serve: null, tmax: 0 }
  };

  /* ---------------- engines ----------------
     Each engine: init(sport, names, opts) → state ; act(st, action, arg) ; render(st) → html ;
                  result(st) → { s:[a,b], b:[txt,txt], winner:0|1|null, summary } ; done(st) → bool */
  const ENG = {};

  /* ===== games: volleyball / badminton / table tennis / pickleball / squash ===== */
  ENG.games = {
    init(sport, names, o) {
      const p = GAME_PRESETS[sport];
      const pts = Math.max(1, parseInt(o.pts, 10) || p.pts);
      const last = Math.max(1, parseInt(o.last, 10) || p.last);
      return { kind: 'games', sport, names, label: p.label, pts, last, bestOf: parseInt(o.bestOf, 10) || p.bestOf, cap: p.cap, serve: p.serve, tmax: p.tmax,
        games: [], cur: [0, 0], won: [0, 0], to: [0, 0], flip: false, fs: parseInt(o.firstServer, 10) === 1 ? 1 : 0, server: p.serve === 'rally' ? (parseInt(o.firstServer, 10) === 1 ? 1 : 0) : null, over: false };
    },
    need(st) { return Math.ceil(st.bestOf / 2); },
    target(st) { const n = this.need(st); return (st.won[0] === n - 1 && st.won[1] === n - 1) ? st.last : st.pts; },
    serverNow(st) {
      if (st.serve === 'rally') return st.server;
      if (st.serve === 'tt') {
        const total = st.cur[0] + st.cur[1], first = (st.fs + st.games.length) % 2;
        const deuce = st.cur[0] >= st.pts - 1 && st.cur[1] >= st.pts - 1;
        const swaps = deuce ? (st.pts - 1) + (total - 2 * (st.pts - 1)) : Math.floor(total / 2);
        return (first + swaps) % 2;
      }
      return null;
    },
    act(st, a, i) {
      if (a === 'pt' && !st.over) {
        st.cur[i]++;
        if (st.serve === 'rally') st.server = i;
        const x = st.cur[i], y = st.cur[1 - i], t = this.target(st);
        if ((x >= t && x - y >= 2) || (st.cap && x >= st.cap)) {
          st.games.push([st.cur[0], st.cur[1]]); st.won[i]++; st.cur = [0, 0]; st.to = [0, 0];
          if (st.won[i] >= this.need(st)) st.over = true;
        }
      } else if (a === 'to' && st.to[i] < st.tmax) st.to[i]++;
      else if (a === 'flip') st.flip = !st.flip;
    },
    done(st) { return st.over; },
    result(st) {
      const g = st.games.slice(); if (!st.over && (st.cur[0] || st.cur[1])) g.push(st.cur.slice());
      const w = st.won[0] > st.won[1] ? 0 : st.won[1] > st.won[0] ? 1 : null;
      const b = [g.map((x) => x[0] + '-' + x[1]).join(', '), g.map((x) => x[1] + '-' + x[0]).join(', ')];
      const hi = Math.max(st.won[0], st.won[1]), lo = Math.min(st.won[0], st.won[1]);
      return { s: st.won.slice(), b, winner: w, summary: w === null ? 'Level at ' + st.won[0] + '–' + st.won[1] : st.names[w] + ' won ' + hi + '–' + lo + ' (' + b[w] + ')' };
    },
    render(st) {
      const need = this.need(st), t = this.target(st), srv = this.serverNow(st);
      const dec = st.won[0] === need - 1 && st.won[1] === need - 1 && need > 1;
      const order = st.flip ? [1, 0] : [0, 1];
      const ico = st.sport === 'volleyball' ? '🏐' : '🏓';
      const cards = order.map((i) => `
        <div class="pbs-team ${srv === i ? 'serving' : ''}">
          <div class="pbs-name">${srv === i ? ico + ' ' : ''}${esc(st.names[i])}</div>
          <div class="pbs-won">${st.label}s won: <b>${st.won[i]}</b></div>
          <div class="pbs-big">${st.cur[i]}</div>
          ${st.over ? '' : `<button class="pbs-add" data-pbs="pt" data-i="${i}">+1</button>`}
          ${st.tmax && !st.over ? `<button class="pbs-mini" data-pbs="to" data-i="${i}" ${st.to[i] >= st.tmax ? 'disabled' : ''}>⏱ Timeout ${st.to[i]}/${st.tmax}</button>` : ''}
        </div>`).join('');
      const hist = st.games.map((g, k) => `<span class="pbs-chip ${g[0] > g[1] ? 'a' : 'b'}">${st.label} ${k + 1}: ${g[0]}–${g[1]}</span>`).join('');
      const swapHint = (st.sport === 'volleyball' && dec && !st.over && (st.cur[0] === 8 || st.cur[1] === 8)) ? '<div class="pbs-note">🔄 Teams switch sides at 8 points in the deciding set.</div>' : '';
      const banner = st.over ? `<div class="pbs-win">🏆 ${esc(st.names[st.won[0] > st.won[1] ? 0 : 1])} won the match ${Math.max(...st.won)}–${Math.min(...st.won)}</div>` : '';
      return `
        <div class="pbs-round">${st.label} ${Math.min(st.games.length + 1, st.bestOf)} · Best of ${st.bestOf} · first to ${t}${t === st.last && st.last !== st.pts ? ' (decider)' : ''}${st.cap ? ' (cap ' + st.cap + ')' : ''}<br><small>Win by 2 points</small></div>
        <div class="pbs-board">${cards}</div>
        ${swapHint}${banner}
        <div class="pbs-hist">${hist}</div>
        <div class="pbs-actions"><button class="btn small" data-pbs="flip">🔄 Switch sides</button></div>`;
    }
  };

  /* ===== tennis ===== */
  ENG.tennis = {
    init(sport, names, o) { return { kind: 'tennis', sport, names, bestOf: parseInt(o.bestOf, 10) || 3, sets: [], g: [0, 0], p: [0, 0], tb: false, tbStart: 0, won: [0, 0], server: parseInt(o.firstServer, 10) === 1 ? 1 : 0, flip: false, over: false }; },
    need(st) { return Math.ceil(st.bestOf / 2); },
    pt(st, i) {
      if (st.tb) return String(st.p[i]);
      const a = st.p[i], b = st.p[1 - i];
      if (a >= 3 && b >= 3) return a === b ? '40' : (a > b ? 'Ad' : '40');
      return ['0', '15', '30', '40'][Math.min(a, 3)];
    },
    serverNow(st) { return st.tb ? (st.tbStart + Math.ceil((st.p[0] + st.p[1]) / 2)) % 2 : st.server; },
    act(st, a, i) {
      if (a === 'flip') { st.flip = !st.flip; return; }
      if (a !== 'pt' || st.over) return;
      st.p[i]++;
      let game = false;
      if (st.tb) { if (st.p[i] >= 7 && st.p[i] - st.p[1 - i] >= 2) game = true; }
      else if (st.p[i] >= 4 && st.p[i] - st.p[1 - i] >= 2) game = true;
      if (!game) return;
      st.g[i]++; st.p = [0, 0];
      const wasTb = st.tb; st.tb = false;
      const gi = st.g[i], go = st.g[1 - i];
      if ((gi >= 6 && gi - go >= 2) || gi === 7) {
        st.sets.push([st.g[0], st.g[1]]); st.won[i]++; st.g = [0, 0];
        st.server = wasTb ? (st.tbStart + 1) % 2 : 1 - st.server;
        if (st.won[i] >= this.need(st)) st.over = true;
      } else {
        st.server = 1 - st.server;
        if (st.g[0] === 6 && st.g[1] === 6) { st.tb = true; st.tbStart = st.server; }
      }
    },
    done(st) { return st.over; },
    result(st) {
      const sets = st.sets.slice(); if (!st.over && (st.g[0] || st.g[1])) sets.push(st.g.slice());
      const w = st.won[0] > st.won[1] ? 0 : st.won[1] > st.won[0] ? 1 : null;
      const b = [sets.map((x) => x[0] + '-' + x[1]).join(', '), sets.map((x) => x[1] + '-' + x[0]).join(', ')];
      return { s: st.won.slice(), b, winner: w, summary: w === null ? 'Level at ' + st.won[0] + '–' + st.won[1] + ' sets' : st.names[w] + ' won ' + b[w] };
    },
    render(st) {
      const srv = this.serverNow(st), order = st.flip ? [1, 0] : [0, 1];
      const rows = order.map((i) => `
        <tr class="${srv === i ? 'srv' : ''}"><td class="l">${srv === i ? '🎾 ' : ''}<b>${esc(st.names[i])}</b></td>
          ${st.sets.map((s) => `<td>${s[i]}</td>`).join('')}<td class="g">${st.g[i]}</td><td class="p">${this.pt(st, i)}</td></tr>`).join('');
      const head = `<tr><th class="l"></th>${st.sets.map((_, k) => `<th>S${k + 1}</th>`).join('')}<th>Games</th><th>${st.tb ? 'Tie-break' : 'Points'}</th></tr>`;
      const btns = order.map((i) => st.over ? '' : `<button class="pbs-add wide" data-pbs="pt" data-i="${i}">Point · ${esc(st.names[i])}</button>`).join('');
      const banner = st.over ? `<div class="pbs-win">🏆 ${esc(st.names[st.won[0] > st.won[1] ? 0 : 1])} won the match</div>` : '';
      return `
        <div class="pbs-round">Set ${Math.min(st.sets.length + 1, st.bestOf)} · Best of ${st.bestOf} sets${st.tb ? ' · <b>Tie-break</b>' : ''}</div>
        <div class="tbl-wrap"><table class="crk-tbl pbs-tn"><thead>${head}</thead><tbody>${rows}</tbody></table></div>
        ${banner}<div class="pbs-stack">${btns}</div>
        <div class="pbs-actions"><button class="btn small" data-pbs="flip">🔄 Switch sides</button></div>`;
    }
  };

  /* ===== goals: football / hockey ===== */
  const PERIODS = { football: ['1st half', '2nd half', 'Extra time 1', 'Extra time 2', 'Penalties'], hockey: ['Q1', 'Q2', 'Q3', 'Q4', 'Overtime', 'Shoot-out'] };
  ENG.goals = {
    init(sport, names) { return { kind: 'goals', sport, names, score: [0, 0], y: [0, 0], r: [0, 0], period: 0, clock: { ms: 0, run: false, t0: 0 }, log: [], over: false }; },
    elapsed(st) { return st.clock.ms + (st.clock.run ? Date.now() - st.clock.t0 : 0); },
    clockTxt(st) { const s = Math.floor(this.elapsed(st) / 1000); return String(Math.floor(s / 60)).padStart(2, '0') + ':' + String(s % 60).padStart(2, '0'); },
    minute(st) { return Math.floor(this.elapsed(st) / 60000) + 1; },
    act(st, a, i) {
      if (a === 'clock') { if (st.clock.run) { st.clock.ms += Date.now() - st.clock.t0; st.clock.run = false; } else { st.clock.t0 = Date.now(); st.clock.run = true; } return; }
      if (a === 'goal') { st.score[i]++; st.log.push({ m: this.minute(st), t: i, e: 'goal' }); }
      else if (a === 'yc') { st.y[i]++; st.log.push({ m: this.minute(st), t: i, e: 'yellow' }); }
      else if (a === 'rc') { st.r[i]++; st.log.push({ m: this.minute(st), t: i, e: 'red' }); }
      else if (a === 'period') { const max = PERIODS[st.sport].length - 1; if (st.period < max) st.period++; }
    },
    noUndo: ['clock'],
    done() { return false; },
    result(st) {
      const w = st.score[0] > st.score[1] ? 0 : st.score[1] > st.score[0] ? 1 : null;
      const card = (i) => [st.y[i] ? st.y[i] + ' yellow' : '', st.r[i] ? st.r[i] + ' red' : ''].filter(Boolean).join(', ');
      const b = [card(0), card(1)];
      return { s: st.score.slice(), b, winner: w, summary: w === null ? 'Draw ' + st.score[0] + '–' + st.score[1] : st.names[w] + ' won ' + Math.max(...st.score) + '–' + Math.min(...st.score) };
    },
    render(st) {
      const cards = [0, 1].map((i) => `
        <div class="pbs-team">
          <div class="pbs-name">${esc(st.names[i])}</div>
          <div class="pbs-big">${st.score[i]}</div>
          <button class="pbs-add" data-pbs="goal" data-i="${i}">⚽ Goal</button>
          <div class="pbs-row2"><button class="pbs-mini" data-pbs="yc" data-i="${i}">🟨 ${st.y[i]}</button><button class="pbs-mini" data-pbs="rc" data-i="${i}">🟥 ${st.r[i]}</button></div>
        </div>`).join('');
      const log = st.log.slice(-8).reverse().map((e) => `<div class="pbs-log">${e.m}′ ${e.e === 'goal' ? '⚽' : e.e === 'yellow' ? '🟨' : '🟥'} ${esc(st.names[e.t])}</div>`).join('');
      const last = st.period >= PERIODS[st.sport].length - 1;
      return `
        <div class="pbs-clockbar"><div class="pbs-clock" id="pbsClock">${this.clockTxt(st)}</div><div class="pbs-period">${PERIODS[st.sport][st.period]}</div>
          <button class="btn small ${st.clock.run ? '' : 'primary'}" data-pbs="clock">${st.clock.run ? '⏸ Pause' : '▶️ Start clock'}</button>
          <button class="btn small" data-pbs="period" ${last ? 'disabled' : ''}>⏭ Next</button></div>
        <div class="pbs-board">${cards}</div>
        ${log ? `<div class="pbs-loglist"><b>Match events</b>${log}</div>` : ''}`;
    }
  };

  /* ===== basketball ===== */
  ENG.basket = {
    init(sport, names) { return { kind: 'basket', sport, names, score: [0, 0], q: 1, fouls: [0, 0], to: [0, 0], qs: [[0, 0]], over: false }; },
    act(st, a, arg) {
      if (a === 'pts') { st.score[arg[0]] += arg[1]; st.qs[st.q - 1][arg[0]] += arg[1]; }
      else if (a === 'foul') st.fouls[arg]++;
      else if (a === 'to') { if (st.to[arg] < 7) st.to[arg]++; }
      else if (a === 'q') { st.q++; st.qs.push([0, 0]); st.fouls = [0, 0]; }
    },
    done() { return false; },
    result(st) {
      const w = st.score[0] > st.score[1] ? 0 : st.score[1] > st.score[0] ? 1 : null;
      const b = [st.qs.map((x) => x[0]).join(' · '), st.qs.map((x) => x[1]).join(' · ')];
      return { s: st.score.slice(), b, winner: w, summary: w === null ? 'Tied ' + st.score[0] + '–' + st.score[1] : st.names[w] + ' won ' + Math.max(...st.score) + '–' + Math.min(...st.score) };
    },
    render(st) {
      const cards = [0, 1].map((i) => `
        <div class="pbs-team">
          <div class="pbs-name">${esc(st.names[i])}</div>
          <div class="pbs-big">${st.score[i]}</div>
          <div class="pbs-row3">${[1, 2, 3].map((n) => `<button class="pbs-add sm" data-pbs="pts" data-i="${i}" data-n="${n}">+${n}</button>`).join('')}</div>
          <div class="pbs-row2"><button class="pbs-mini" data-pbs="foul" data-i="${i}">Fouls ${st.fouls[i]}${st.fouls[i] >= 5 ? ' · BONUS' : ''}</button><button class="pbs-mini" data-pbs="to" data-i="${i}">⏱ TO ${st.to[i]}</button></div>
        </div>`).join('');
      const qrow = st.qs.map((x, k) => `<span class="pbs-chip ${k === st.q - 1 ? 'on' : ''}">${k < 4 ? 'Q' + (k + 1) : 'OT' + (k - 3)}: ${x[0]}–${x[1]}</span>`).join('');
      return `
        <div class="pbs-round">${st.q <= 4 ? 'Quarter ' + st.q : 'Overtime ' + (st.q - 4)}</div>
        <div class="pbs-board">${cards}</div>
        <div class="pbs-hist">${qrow}</div>
        <div class="pbs-actions"><button class="btn small" data-pbs="q">⏭ ${st.q >= 4 ? 'Start overtime' : 'Next quarter'}</button></div>`;
    }
  };

  /* ===== kabaddi ===== */
  const KB = { raid: ['Raid +1', 1], bonus: ['Bonus +1', 1], tackle: ['Tackle +1', 1], allout: ['All-out +2', 2] };
  ENG.kabaddi = {
    init(sport, names) { return { kind: 'kabaddi', sport, names, score: [0, 0], half: 1, cnt: [{ raid: 0, bonus: 0, tackle: 0, allout: 0 }, { raid: 0, bonus: 0, tackle: 0, allout: 0 }], over: false }; },
    act(st, a, arg) {
      if (a === 'pts') { const [i, t] = arg; st.score[i] += KB[t][1]; st.cnt[i][t]++; }
      else if (a === 'half') { if (st.half < 3) st.half++; }
    },
    done() { return false; },
    result(st) {
      const w = st.score[0] > st.score[1] ? 0 : st.score[1] > st.score[0] ? 1 : null;
      const b = [0, 1].map((i) => `Raid ${st.cnt[i].raid}, Bonus ${st.cnt[i].bonus}, Tackle ${st.cnt[i].tackle}, All-out ${st.cnt[i].allout}`);
      return { s: st.score.slice(), b, winner: w, summary: w === null ? 'Tied ' + st.score[0] + '–' + st.score[1] : st.names[w] + ' won ' + Math.max(...st.score) + '–' + Math.min(...st.score) };
    },
    render(st) {
      const cards = [0, 1].map((i) => `
        <div class="pbs-team">
          <div class="pbs-name">${esc(st.names[i])}</div>
          <div class="pbs-big">${st.score[i]}</div>
          <div class="pbs-grid2">${Object.keys(KB).map((t) => `<button class="pbs-add sm" data-pbs="pts" data-i="${i}" data-t="${t}">${KB[t][0]}${st.cnt[i][t] ? ' <small>(' + st.cnt[i][t] + ')</small>' : ''}</button>`).join('')}</div>
        </div>`).join('');
      return `
        <div class="pbs-round">${st.half === 1 ? '1st half' : st.half === 2 ? '2nd half' : 'Extra time'}</div>
        <div class="pbs-board">${cards}</div>
        <div class="pbs-actions"><button class="btn small" data-pbs="half" ${st.half >= 3 ? 'disabled' : ''}>⏭ Next half</button></div>`;
    }
  };

  /* ===== generic counter ===== */
  ENG.simple = {
    init(sport, names) { return { kind: 'simple', sport, names, score: [0, 0], over: false }; },
    act(st, a, arg) { if (a === 'pts') st.score[arg[0]] = Math.max(0, st.score[arg[0]] + arg[1]); },
    done() { return false; },
    result(st) {
      const w = st.score[0] > st.score[1] ? 0 : st.score[1] > st.score[0] ? 1 : null;
      return { s: st.score.slice(), b: ['', ''], winner: w, summary: w === null ? 'Tied ' + st.score[0] + '–' + st.score[1] : st.names[w] + ' won ' + Math.max(...st.score) + '–' + Math.min(...st.score) };
    },
    render(st) {
      const cards = [0, 1].map((i) => `
        <div class="pbs-team">
          <div class="pbs-name">${esc(st.names[i])}</div>
          <div class="pbs-big">${st.score[i]}</div>
          <div class="pbs-row3">${[1, 2, 3].map((n) => `<button class="pbs-add sm" data-pbs="pts" data-i="${i}" data-n="${n}">+${n}</button>`).join('')}</div>
          <button class="pbs-mini" data-pbs="pts" data-i="${i}" data-n="-1">−1 correction</button>
        </div>`).join('');
      return `<div class="pbs-board">${cards}</div>`;
    }
  };

  /* ===== cricket — full ball-by-ball with players (Cricbuzz-style live panel + scorecard) ===== */
  const WK_TYPES = { bowled: 'Bowled', caught: 'Caught', lbw: 'LBW', runout: 'Run out', stumped: 'Stumped', hitwicket: 'Hit wicket' };
  const WK_BOWLER = ['bowled', 'caught', 'lbw', 'stumped', 'hitwicket'];
  const legalBall = (b) => b.ex !== 'wd' && b.ex !== 'nb';
  const ovTxt = (n) => Math.floor(n / 6) + '.' + (n % 6);
  const sr = (r, b) => (b ? (r * 100 / b).toFixed(1) : '0.0');
  const newInn = (bat) => ({ bat, balls: [], s: -1, n: -1, b: -1, lastB: -1, ended: false });

  ENG.cricket = {
    init(sport, names, o) {
      const pps = Math.min(15, Math.max(2, parseInt(o.pps, 10) || 11));
      const sq = [0, 1].map((i) => {
        const arr = String(o['p' + i] || '').split(/[\n,]+/).map((x) => x.trim().slice(0, 30)).filter(Boolean).slice(0, 15);
        while (arr.length < pps) arr.push('Player ' + (arr.length + 1));
        return arr;
      });
      const tw = parseInt(o.tw, 10) === 1 ? 1 : 0, td = o.td === 'bowl' ? 'bowl' : 'bat';
      const first = td === 'bat' ? tw : 1 - tw;
      const mi = { tw, td, u1: String(o.u1 || '').trim().slice(0, 40), u2: String(o.u2 || '').trim().slice(0, 40), u3: String(o.u3 || '').trim().slice(0, 40), sc: String(o.sc || '').trim().slice(0, 40) };
      return { kind: 'cricket', mi, sport, names, sq, overs: Math.min(90, Math.max(1, parseInt(o.overs, 10) || 20)), wmax: pps - 1, first, cur: 0,
        inn: [newInn(first), newInn(1 - first)], extra: '', wk: false, over: false, tab: 'live' };
    },
    pname(st, k, side, idx) { const t = side === 'bat' ? st.inn[k].bat : 1 - st.inn[k].bat; return idx >= 0 ? st.sq[t][idx] : '—'; },
    stats(st, k) {
      const I = st.inn[k];
      const R = { runs: 0, wk: 0, legal: 0, ex: { wd: 0, nb: 0, b: 0, lb: 0 }, bat: {}, order: [], bowl: {}, bowlOrder: [], fow: [], part: { r: 0, b: 0 }, last: null };
      const bt = (i) => { if (!R.bat[i]) { R.bat[i] = { r: 0, b: 0, f: 0, s: 0, out: null }; R.order.push(i); } return R.bat[i]; };
      const bw = (i) => { if (!R.bowl[i]) { R.bowl[i] = { l: 0, r: 0, w: 0, wd: 0, nb: 0, ov: {} }; R.bowlOrder.push(i); } return R.bowl[i]; };
      I.balls.forEach((b) => {
        const x = bt(b.s); bt(b.n); const y = bw(b.b);
        const oi = Math.floor(R.legal / 6);
        const ov = y.ov[oi] || (y.ov[oi] = { l: 0, r: 0 });
        const tot = b.r + b.xr; R.runs += tot; R.part.r += tot;
        let charged = 0;
        if (b.ex === 'wd') { R.ex.wd += b.xr; charged = b.xr; }
        else if (b.ex === 'nb') { R.ex.nb += 1; charged = 1 + b.r; x.r += b.r; x.b++; if (b.r === 4) x.f++; if (b.r === 6) x.s++; }
        else if (b.ex === 'b' || b.ex === 'lb') { R.ex[b.ex] += b.xr; x.b++; }
        else { x.r += b.r; x.b++; charged = b.r; if (b.r === 4) x.f++; if (b.r === 6) x.s++; }
        y.r += charged; ov.r += charged;
        if (b.ex === 'wd') y.wd += b.xr;
        if (b.ex === 'nb') y.nb += 1;
        if (legalBall(b)) { R.legal++; y.l++; ov.l++; R.part.b++; }
        if (b.w) {
          R.wk++; const o = bt(b.o); o.out = { wt: b.wt, bw: b.b, f: b.f || '' };
          if (WK_BOWLER.indexOf(b.wt) >= 0) y.w++;
          R.fow.push({ sc: R.runs, wk: R.wk, p: b.o, ov: ovTxt(R.legal) });
          R.last = { p: b.o, r: o.r, b: o.b, sc: R.runs };
          R.part = { r: 0, b: 0 };
        }
      });
      if (I.s >= 0) bt(I.s); if (I.n >= 0) bt(I.n);
      Object.keys(R.bowl).forEach((k2) => { const y = R.bowl[k2]; y.m = Object.keys(y.ov).filter((o) => y.ov[o].l === 6 && y.ov[o].r === 0).length; });
      return R;
    },
    finished(st, k) {
      const I = st.inn[k], c = this.stats(st, k);
      if (I.ended || c.wk >= st.wmax || c.legal >= st.overs * 6) return true;
      if (k === 1 && c.runs > this.stats(st, 0).runs) return true;
      return false;
    },
    missing(st, k) { const I = st.inn[k], m = []; if (I.s < 0) m.push('s'); if (I.n < 0) m.push('n'); if (I.b < 0) m.push('b'); return m; },
    push(st, I, ball) {
      I.balls.push(ball);
      const run = ball.ex === 'wd' ? ball.xr - 1 : (ball.ex === 'b' || ball.ex === 'lb') ? ball.xr : ball.r;
      if (ball.w) { if (ball.o === I.s) I.s = -1; else I.n = -1; }
      if (run % 2 === 1) { const t = I.s; I.s = I.n; I.n = t; }
      const L = I.balls.filter(legalBall).length;
      if (legalBall(ball) && L % 6 === 0) { const t = I.s; I.s = I.n; I.n = t; I.lastB = I.b; I.b = -1; }
      st.extra = '';
    },
    act(st, a, arg) {
      const k = st.cur, I = st.inn[k];
      if (a === 'tab') { st.tab = arg; return; }
      if (a === 'extra') { st.extra = st.extra === arg ? '' : arg; return; }
      if (a === 'wopen') { st.wk = true; return; }
      if (a === 'wclose') { st.wk = false; return; }
      if (a === 'next') { if (k === 0 && this.finished(st, 0)) st.cur = 1; return; }
      if (a === 'csel') {
        const sel = (v) => (typeof v === 'number' && v >= 0 ? v : null);
        if (sel(arg.s) !== null && I.s < 0) I.s = arg.s;
        if (sel(arg.n) !== null && I.n < 0) I.n = arg.n;
        if (sel(arg.b) !== null && I.b < 0) I.b = arg.b;
        if (I.s >= 0 && I.s === I.n) I.n = -1;
        return;
      }
      if (a === 'endinn') { I.ended = true; if (k === 1) st.over = true; return; }
      if (st.over || this.finished(st, k) || this.missing(st, k).length) return;
      if (a === 'swap') { const t = I.s; I.s = I.n; I.n = t; return; }
      let ball;
      const base = { s: I.s, n: I.n, b: I.b, w: 0 };
      if (a === 'run') {
        const n = arg, ex = st.extra;
        if (ex === 'wd') ball = { ...base, r: 0, ex: 'wd', xr: 1 + n };
        else if (ex === 'nb') ball = { ...base, r: n, ex: 'nb', xr: 1 };
        else if (ex === 'b' || ex === 'lb') ball = { ...base, r: 0, ex, xr: n };
        else ball = { ...base, r: n, ex: '', xr: 0 };
      } else if (a === 'wconfirm') {
        const ex = (st.extra === 'wd' || st.extra === 'nb') ? st.extra : '';
        const runout = arg.wt === 'runout';
        ball = { ...base, r: runout ? Math.min(3, Math.max(0, arg.cr || 0)) : 0, ex, xr: ex ? 1 : 0, w: 1, wt: arg.wt, o: arg.who === 'n' ? I.n : I.s, f: arg.f || '' };
        st.wk = false;
      } else return;
      this.push(st, I, ball);
      if (k === 1 && this.finished(st, 1)) st.over = true;
    },
    noUndo: ['csel', 'tab', 'wopen', 'wclose'],
    done(st) { return st.over; },
    result(st) {
      const c1 = this.stats(st, 0), c2 = this.stats(st, 1);
      const t1 = st.inn[0].bat, t2 = st.inn[1].bat;
      const line = (c) => c.runs + '/' + c.wk + ' (' + ovTxt(c.legal) + ' ov)';
      const b = []; b[t1] = line(c1); b[t2] = (st.inn[1].balls.length || st.cur === 1) ? line(c2) : '';
      const s = []; s[t1] = c1.runs; s[t2] = c2.runs;
      let winner = null, summary;
      if (!st.over && st.cur === 0) summary = st.names[t1] + ' ' + line(c1);
      else if (c2.runs > c1.runs) { winner = t2; const w = Math.max(0, st.wmax - c2.wk); summary = st.names[t2] + ' won by ' + w + ' wicket' + (w === 1 ? '' : 's'); }
      else if (c1.runs > c2.runs) { winner = t1; const r = c1.runs - c2.runs; summary = st.names[t1] + ' won by ' + r + ' run' + (r === 1 ? '' : 's'); }
      else summary = st.over ? 'Match tied' : 'Scores level';
      return { s, b, winner, summary };
    },
    ballLabel(b) {
      if (b.w) return 'W';
      if (b.ex === 'wd') return 'Wd' + (b.xr > 1 ? '+' + (b.xr - 1) : '');
      if (b.ex === 'nb') return 'Nb' + (b.r ? '+' + b.r : '');
      if (b.ex === 'b') return 'B' + b.xr;
      if (b.ex === 'lb') return 'LB' + b.xr;
      return String(b.r);
    },
    howOut(st, k, o) {
      if (!o) return 'not out';
      const bl = this.pname(st, k, 'bowl', o.bw), f = o.f;
      switch (o.wt) {
        case 'bowled': return 'b ' + bl;
        case 'caught': return f ? 'c ' + f + ' b ' + bl : 'caught b ' + bl;
        case 'lbw': return 'lbw b ' + bl;
        case 'stumped': return f ? 'st †' + f + ' b ' + bl : 'stumped b ' + bl;
        case 'hitwicket': return 'hit wicket b ' + bl;
        default: return f ? 'run out (' + f + ')' : 'run out';
      }
    },
    tabs(st) { return `<div class="pbs-tabs"><button class="${st.tab === 'live' ? 'on' : ''}" data-pbs="tab" data-t="live">Live</button><button class="${st.tab === 'card' ? 'on' : ''}" data-pbs="tab" data-t="card">Scorecard</button></div>`; },
    selectHtml(st, k, miss) {
      const I = st.inn[k], c = this.stats(st, k);
      const bat = st.sq[I.bat].map((nm, i) => ({ nm, i })).filter((p) => !(c.bat[p.i] && c.bat[p.i].out) && p.i !== I.s && p.i !== I.n);
      const bowl = st.sq[1 - I.bat].map((nm, i) => ({ nm, i })).filter((p) => p.i !== I.lastB);
      const opt = (arr, pick) => arr.map((p, j) => `<option value="${p.i}" ${j === pick ? 'selected' : ''}>${esc(p.nm)}</option>`).join('');
      let h = '';
      if (miss.indexOf('s') >= 0) h += `<label>${I.balls.length ? 'New batter' : 'Striker'}</label><select id="cS">${opt(bat, 0)}</select>`;
      if (miss.indexOf('n') >= 0) h += `<label>${I.balls.length ? 'New batter' : 'Non-striker'}</label><select id="cN">${opt(bat, miss.indexOf('s') >= 0 ? 1 : 0)}</select>`;
      if (miss.indexOf('b') >= 0) h += `<label>${I.balls.length ? 'Next bowler' : 'Opening bowler'} <small>(${esc(st.names[1 - I.bat])})</small></label><select id="cB">${opt(bowl, 0)}</select>`;
      const title = I.balls.length ? (miss.indexOf('b') >= 0 && miss.length === 1 ? 'Select the next bowler' : 'Select the new batter') : 'Select openers & opening bowler';
      return `<div class="crk-panel pbs-form"><h4>${title}</h4>${h}<button class="btn primary" style="width:100%;margin-top:.8rem" data-pbs="csel">Confirm</button></div>`;
    },
    wicketHtml(st, k) {
      const I = st.inn[k];
      const fld = ['<option value="">— none —</option>'].concat(st.sq[1 - I.bat].map((nm) => `<option value="${esc(nm)}">${esc(nm)}</option>`)).join('');
      return `<div class="crk-panel pbs-form"><h4>🔴 Wicket</h4>
        <div class="me-grid"><div><label>How out</label><select id="wkT">${Object.keys(WK_TYPES).map((t) => `<option value="${t}">${WK_TYPES[t]}</option>`).join('')}</select></div>
        <div><label>Batter out</label><select id="wkW"><option value="s">${esc(this.pname(st, k, 'bat', I.s))} (striker)</option><option value="n">${esc(this.pname(st, k, 'bat', I.n))}</option></select></div>
        <div><label>Fielder (catch / run out / stumping)</label><select id="wkF">${fld}</select></div>
        <div><label>Runs completed (run out)</label><select id="wkR"><option>0</option><option>1</option><option>2</option><option>3</option></select></div></div>
        <div class="modal-actions" style="margin-top:.8rem"><button class="btn" data-pbs="wclose">Cancel</button><button class="btn danger" data-pbs="wconfirm">Confirm wicket</button></div></div>`;
    },
    infoHtml(st) {
      const m = st.mi; if (!m) return '';
      const offs = [m.u1, m.u2].filter(Boolean).join(', ');
      return `<div class="score-card"><div class="sc-head"><span>Match info</span><span>${st.over ? 'RESULT' : 'LIVE'}</span></div><div class="sc-extra">
        <div>🪙 <b>Toss:</b> ${esc(st.names[m.tw])} won and chose to ${m.td === 'bat' ? 'bat' : 'bowl'}</div>
        <div>⏱️ <b>Overs:</b> ${st.overs} per side · ${st.wmax + 1} players a side</div>
        <div>🧑‍⚖️ <b>Umpires:</b> ${esc(offs || '—')}${m.u3 ? ' · 3rd: ' + esc(m.u3) : ''}</div>
        ${m.sc ? `<div>📝 <b>Scorer:</b> ${esc(m.sc)}</div>` : ''}</div></div>`;
    },
    cardHtml(st) {
      let h = this.infoHtml(st);
      [0, 1].forEach((k) => {
        const I = st.inn[k]; if (k === 1 && st.cur === 0 && !I.balls.length) return;
        const c = this.stats(st, k), bn = st.sq[I.bat], bl = st.sq[1 - I.bat];
        const rows = c.order.map((i) => { const x = c.bat[i]; return `<tr><td class="l"><b>${esc(bn[i])}</b>${x.out ? '' : (i === I.s || i === I.n) ? '*' : ''}<div class="ho">${x.out ? esc(this.howOut(st, k, x.out)) : 'not out'}</div></td><td><b>${x.r}</b></td><td>${x.b}</td><td>${x.f}</td><td>${x.s}</td><td>${sr(x.r, x.b)}</td></tr>`; }).join('');
        const exT = c.ex.wd + c.ex.nb + c.ex.b + c.ex.lb;
        const dnb = bn.map((nm, i) => ({ nm, i })).filter((p) => !c.bat[p.i]).map((p) => p.nm);
        const bows = c.bowlOrder.map((i) => { const y = c.bowl[i]; return `<tr><td class="l"><b>${esc(bl[i])}</b></td><td>${ovTxt(y.l)}</td><td>${y.m}</td><td>${y.r}</td><td><b>${y.w}</b></td><td>${y.l ? (y.r * 6 / y.l).toFixed(2) : '0.00'}</td></tr>`; }).join('');
        h += `<div class="pbs-inn"><div class="pbs-innh"><span>${esc(st.names[I.bat])}</span><b>${c.runs}/${c.wk} <small>(${ovTxt(c.legal)} ov)</small></b></div>
          <div class="tbl-wrap"><table class="pbs-tbl"><thead><tr><th class="l">Batter</th><th>R</th><th>B</th><th>4s</th><th>6s</th><th>SR</th></tr></thead><tbody>${rows || '<tr><td class="l" colspan="6">Yet to start</td></tr>'}
          <tr class="sum"><td class="l">Extras</td><td colspan="5" class="l">${exT} <small>(b ${c.ex.b}, lb ${c.ex.lb}, w ${c.ex.wd}, nb ${c.ex.nb})</small></td></tr>
          <tr class="sum"><td class="l"><b>Total</b></td><td colspan="5" class="l"><b>${c.runs}/${c.wk}</b> <small>(${ovTxt(c.legal)} overs, RR ${c.legal ? (c.runs * 6 / c.legal).toFixed(2) : '0.00'})</small></td></tr></tbody></table></div>
          ${dnb.length ? `<div class="pbs-small"><b>Did not bat:</b> ${esc(dnb.join(', '))}</div>` : ''}
          ${c.fow.length ? `<div class="pbs-small"><b>Fall of wickets:</b> ${c.fow.map((f) => f.sc + '-' + f.wk + ' (' + esc(bn[f.p]) + ', ' + f.ov + ' ov)').join(', ')}</div>` : ''}
          <div class="tbl-wrap"><table class="pbs-tbl"><thead><tr><th class="l">Bowler</th><th>O</th><th>M</th><th>R</th><th>W</th><th>Econ</th></tr></thead><tbody>${bows || '<tr><td class="l" colspan="6">—</td></tr>'}</tbody></table></div></div>`;
      });
      return h;
    },
    render(st) {
      const tabs = this.tabs(st);
      if (st.tab === 'card') return tabs + this.cardHtml(st);
      const k = st.cur, I = st.inn[k], c = this.stats(st, k), c0 = this.stats(st, 0);
      const fin = this.finished(st, k);
      // ---- score header
      const target = c0.runs + 1, left = st.overs * 6 - c.legal, need = Math.max(0, target - c.runs);
      let line2 = c.legal ? 'CRR ' + (c.runs * 6 / c.legal).toFixed(2) : 'CRR 0.00';
      if (k === 1) line2 += ' · Target ' + target + (left > 0 && need > 0 ? ' · RRR ' + (need * 6 / left).toFixed(2) : '');
      const chase = k === 1 && !st.over ? `<div class="cb-need">${esc(st.names[I.bat])} need <b>${need}</b> run${need === 1 ? '' : 's'} from <b>${left}</b> ball${left === 1 ? '' : 's'}</div>` : '';
      const first = k === 1 ? `<div class="cb-first">${esc(st.names[st.inn[0].bat])} ${c0.runs}/${c0.wk} (${ovTxt(c0.legal)} ov)</div>` : '';
      const head = `<div class="cb-top"><div class="cb-row"><span class="cb-team">${esc(st.names[I.bat])}</span><span class="cb-score">${c.runs}/${c.wk}</span><span class="cb-ov">(${ovTxt(c.legal)}/${st.overs})</span></div><div class="cb-meta">${line2}</div>${first}${chase}</div>`;
      if (st.over) return tabs + head + `<div class="pbs-win">🏆 ${esc(this.result(st).summary)}</div>`;
      if (fin && k === 0) return tabs + head + `<div class="crk-panel" style="text-align:center"><h4>Innings break</h4><p style="color:var(--muted);margin-bottom:.7rem">${esc(st.names[I.bat])} finished on ${c.runs}/${c.wk}.<br>${esc(st.names[st.inn[1].bat])} need ${c.runs + 1} to win.</p><button class="btn primary" data-pbs="next">▶️ Start 2nd innings</button></div>`;
      // ---- batters & bowler
      const bn = st.sq[I.bat], bl = st.sq[1 - I.bat];
      const brow = (i, isS) => { if (i < 0) return ''; const x = c.bat[i] || { r: 0, b: 0, f: 0, s: 0 }; return `<tr class="${isS ? 'str' : ''}"><td class="l"><b>${esc(bn[i])}</b>${isS ? ' <span class="pbs-star">*</span>' : ''}</td><td><b>${x.r}</b></td><td>${x.b}</td><td>${x.f}</td><td>${x.s}</td><td>${sr(x.r, x.b)}</td></tr>`; };
      const bwI = I.b >= 0 ? I.b : I.lastB, y = bwI >= 0 ? c.bowl[bwI] : null;
      const bwRow = y ? `<tr><td class="l"><b>${esc(bl[bwI])}</b></td><td>${ovTxt(y.l)}</td><td>${y.m}</td><td>${y.r}</td><td><b>${y.w}</b></td><td>${y.l ? (y.r * 6 / y.l).toFixed(2) : '0.00'}</td></tr>` : '';
      const tables = `<div class="tbl-wrap"><table class="pbs-tbl"><thead><tr><th class="l">Batter</th><th>R</th><th>B</th><th>4s</th><th>6s</th><th>SR</th></tr></thead><tbody>${brow(I.s, true)}${brow(I.n, false)}</tbody></table></div>
        ${bwRow ? `<div class="tbl-wrap"><table class="pbs-tbl"><thead><tr><th class="l">Bowler</th><th>O</th><th>M</th><th>R</th><th>W</th><th>Econ</th></tr></thead><tbody>${bwRow}</tbody></table></div>` : ''}`;
      const noOne = I.s < 0 && I.n < 0 && !I.balls.length;
      const lw = c.last ? `Last wkt: <b>${esc(bn[c.last.p])}</b> ${c.last.r} (${c.last.b}) · ` : '';
      const info = `<div class="pbs-small">${lw}P'ship: <b>${c.part.r}</b> (${c.part.b})</div>`;
      // ---- this over
      const groups = {}; let lg = 0;
      I.balls.forEach((b) => { const oi = Math.floor(lg / 6); (groups[oi] = groups[oi] || []).push(b); if (legalBall(b)) lg++; });
      const done = lg > 0 && lg % 6 === 0, oidx = done ? lg / 6 - 1 : Math.floor(lg / 6);
      const chips = (groups[oidx] || []).map((b) => { const x = this.ballLabel(b); const cl = b.w ? 'w' : x === '4' ? 'f' : x === '6' ? 's' : /^(Wd|Nb)/.test(x) ? 'x' : ''; return `<span class="ball ${cl}">${x}</span>`; }).join('') || '<span style="color:var(--muted)">—</span>';
      const overRow = `<div class="this-over"><span class="pbs-lbl">${done ? 'LAST OVER' : 'THIS OVER'}</span>${chips}</div>`;
      const miss = this.missing(st, k);
      if (miss.length) return tabs + head + (noOne ? '' : tables + info + overRow) + this.selectHtml(st, k, miss);
      if (st.wk) return tabs + head + tables + overRow + this.wicketHtml(st, k);
      const xs = [['', 'Runs'], ['wd', 'Wide'], ['nb', 'No ball'], ['b', 'Bye'], ['lb', 'Leg bye']].map(([x, l]) => `<button class="xchip ${st.extra === x ? 'on' : ''}" data-pbs="extra" data-x="${x}">${l}</button>`).join('');
      const btns = [0, 1, 2, 3, 4, 5, 6].filter((n) => !((st.extra === 'b' || st.extra === 'lb') && n === 0)).map((n) => `<button class="rbtn r${n}" data-pbs="run" data-n="${n}">${st.extra === 'wd' && n === 0 ? 'Wd' : n}</button>`).join('');
      return `${tabs}${head}${tables}${info}${overRow}<div class="crk-panel"><div class="xchips">${xs}</div><div class="rbtns">${btns}</div>
        <div class="crk-actions"><button class="btn danger small" data-pbs="wopen">🔴 Wicket</button><button class="btn small" data-pbs="swap">⇄ Swap strike</button><button class="btn small" data-pbs="endinn" data-confirm="End this innings now?">⏹ End innings</button></div></div>`;
    }
  };

  /* ---------------- storage (quick matches) ---------------- */
  function qLoad() { try { return JSON.parse(localStorage.getItem(QUICK_KEY) || '[]').filter((m) => m && m.st && !(m.st.kind === 'cricket' && !m.st.sq)); } catch (e) { return []; } }
  function qStore(list) { try { localStorage.setItem(QUICK_KEY, JSON.stringify(list.slice(0, 40))); } catch (e) {} }
  function lineOf(st) {
    const r = ENG[st.kind].result(st);
    if (st.kind === 'cricket') return st.names[0] + ' ' + (r.b[0] || '–') + '  vs  ' + st.names[1] + ' ' + (r.b[1] || '–');
    return st.names[0] + ' ' + r.s[0] + ' – ' + r.s[1] + ' ' + st.names[1] + (r.b[0] && st.kind !== 'kabaddi' && st.kind !== 'goals' ? '  (' + r.b[0] + ')' : '');
  }
  function qSave(S, finished) {
    const list = qLoad().filter((x) => x.id !== S.id);
    list.unshift({ id: S.id, sport: S.st.sport, st: S.st, updated: Date.now(), finished: !!finished || ENG[S.st.kind].done(S.st), line: lineOf(S.st) });
    qStore(list);
  }

  /* ---------------- scorer modal ---------------- */
  let S = null;            // active session { id, mode, ctx, st, undo, view }
  let tick = null;

  function css() {
    const el = document.createElement('style');
    el.textContent = `
    #scorerModal .modal-content{max-width:620px;width:100%;max-height:94vh;overflow-y:auto;-webkit-overflow-scrolling:touch}
    .pbs-head{margin-bottom:.7rem;padding-right:2rem}.pbs-ttl{font:800 1.15rem var(--font-display)}.pbs-sub{color:var(--muted);font-size:.82rem}
    .pbs-round{text-align:center;font-weight:800;color:#d9dcff;margin-bottom:.7rem;font-size:.95rem}.pbs-round small{color:var(--muted);font-weight:600}
    .pbs-board{display:grid;grid-template-columns:1fr 1fr;gap:.6rem}
    .pbs-team{background:linear-gradient(160deg,#242a78,#151850);border:1px solid rgba(255,255,255,.14);border-radius:18px;padding:.8rem .6rem;text-align:center;display:flex;flex-direction:column;gap:.45rem;min-width:0}
    .pbs-team.serving{border-color:var(--ball);box-shadow:0 0 0 2px rgba(214,242,59,.35)}
    .pbs-name{font-weight:800;font-size:.95rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
    .pbs-won{font-size:.74rem;color:var(--muted)}
    .pbs-big{font:800 3.6rem/1 var(--font-display);color:var(--ball)}
    .pbs-add{border:0;border-radius:14px;min-height:56px;padding:.4rem;background:linear-gradient(180deg,#a68bff,#6a48f0);color:#fff;font:800 1.2rem var(--font-display);cursor:pointer;-webkit-tap-highlight-color:transparent}
    .pbs-add:active{transform:scale(.95)}.pbs-add.sm{min-height:44px;font-size:.88rem}.pbs-add.wide{min-height:52px;font-size:1rem}
    .pbs-add:disabled,.pbs-mini:disabled{opacity:.45;cursor:not-allowed}
    .pbs-mini{border:1px solid var(--line);background:rgba(255,255,255,.07);color:var(--ink);border-radius:12px;padding:.42rem .5rem;font:700 .76rem var(--font-body);cursor:pointer}
    .pbs-row2{display:grid;grid-template-columns:1fr 1fr;gap:.4rem}.pbs-row3{display:grid;grid-template-columns:repeat(3,1fr);gap:.4rem}.pbs-grid2{display:grid;grid-template-columns:1fr 1fr;gap:.4rem}
    .pbs-stack{display:grid;gap:.5rem;margin-top:.7rem}
    .pbs-hist{display:flex;flex-wrap:wrap;gap:.4rem;margin:.7rem 0}
    .pbs-chip{padding:.3rem .65rem;border-radius:99px;background:rgba(255,255,255,.08);font-size:.76rem;font-weight:700}.pbs-chip.on{background:var(--gold);color:#2a1500}
    .pbs-actions{display:flex;gap:.5rem;flex-wrap:wrap;justify-content:center;margin-top:.6rem}
    .pbs-win{margin:.8rem 0;padding:.9rem 1rem;border-radius:16px;background:linear-gradient(135deg,#ffc24d,#f08a00);color:#2a1800;font:800 1.05rem var(--font-display);text-align:center}
    .pbs-note{margin-top:.6rem;padding:.55rem .8rem;border-radius:12px;background:rgba(255,176,46,.14);color:#ffd28a;font-size:.82rem;text-align:center}
    .pbs-clockbar{display:flex;align-items:center;justify-content:center;gap:.6rem;flex-wrap:wrap;margin-bottom:.8rem;padding:.7rem;border-radius:16px;background:rgba(255,255,255,.05);border:1px solid var(--line)}
    .pbs-clock{font:800 2rem var(--font-display);color:var(--ball);letter-spacing:.04em}.pbs-period{font-weight:800;color:#d9dcff}
    .pbs-loglist{margin-top:.8rem;font-size:.84rem}.pbs-log{padding:.3rem .5rem;border-bottom:1px solid var(--line)}
    .pbs-tn td,.pbs-tn th{padding:.5rem .45rem}.pbs-tn td.g{font-weight:800;font-size:1.1rem}.pbs-tn td.p{font:800 1.3rem var(--font-display);color:var(--ball)}.pbs-tn tr.srv td.l b{color:var(--ball)}
    .pbs-toolbar{display:flex;gap:.5rem;flex-wrap:wrap;justify-content:space-between;margin-top:1rem;padding-top:.8rem;border-top:1px solid var(--line)}
    .pbs-form label{font-size:.76rem;font-weight:700;color:var(--muted);display:block;margin:.5rem 0 .2rem}.pbs-form input,.pbs-form select{width:100%}
    .pbs-sport-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(98px,1fr));gap:.45rem;margin:.3rem 0}
    .pbs-sport{border:1px solid var(--line);background:rgba(255,255,255,.05);border-radius:14px;padding:.55rem .3rem;text-align:center;font:700 .76rem var(--font-body);color:var(--ink);cursor:pointer}
    .pbs-sport span{display:block;font-size:1.45rem}.pbs-sport.on{background:var(--court-pale);border-color:var(--court)}
    .pbs-qm{display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap;padding:.8rem;border:1px solid var(--line);border-radius:14px;background:rgba(255,255,255,.04);margin-bottom:.6rem}
    .pbs-qm .l{min-width:0;flex:1}.pbs-qm .t{font-weight:800}.pbs-qm .s{font-size:.8rem;color:var(--muted);word-break:break-word}
    .pbs-tag{display:inline-block;padding:.12rem .5rem;border-radius:99px;font-size:.68rem;font-weight:800;background:rgba(214,242,59,.18);color:var(--ball);margin-left:.3rem}.pbs-tag.fin{background:rgba(255,255,255,.1);color:var(--muted)}

    .pbs-tabs{display:flex;gap:.3rem;margin-bottom:.8rem;background:rgba(255,255,255,.06);padding:.25rem;border-radius:99px}.pbs-tabs button{flex:1;border:0;background:none;color:var(--muted);font:800 .82rem var(--font-body);padding:.5rem;border-radius:99px;cursor:pointer}.pbs-tabs button.on{background:var(--court);color:#fff}
    .cb-top{background:linear-gradient(135deg,#1d2a8f,#0f1450);border:1px solid rgba(255,255,255,.14);border-radius:18px;padding:.9rem 1rem;margin-bottom:.7rem}
    .cb-row{display:flex;align-items:baseline;gap:.6rem;flex-wrap:wrap}.cb-team{font:800 1.05rem var(--font-display)}.cb-score{font:800 2.5rem/1 var(--font-display);color:var(--ball)}.cb-ov{color:#c9ccf5;font-weight:700}
    .cb-meta{color:#c9ccf5;font-size:.82rem;margin-top:.25rem}.cb-first{font-size:.82rem;color:var(--muted);margin-top:.3rem}.cb-need{margin-top:.5rem;padding:.45rem .7rem;border-radius:10px;background:rgba(255,176,46,.16);color:#ffd28a;font-size:.86rem}
    .pbs-tbl{width:100%;border-collapse:collapse;font-size:.84rem;margin-bottom:.6rem}.pbs-tbl th,.pbs-tbl td{padding:.5rem .45rem;text-align:right;border-top:1px solid var(--line);white-space:nowrap}.pbs-tbl th{color:var(--muted);font-size:.68rem;text-transform:uppercase;letter-spacing:.07em;border-top:0}
    .pbs-tbl .l{text-align:left;white-space:normal}.pbs-tbl tr.str td{background:rgba(214,242,59,.07)}.pbs-tbl .ho{font-size:.72rem;color:var(--muted);font-weight:500}.pbs-tbl tr.sum td{color:#d9dcff}.pbs-star{color:var(--ball);font-weight:800}
    .pbs-small{font-size:.8rem;color:#c9ccf5;margin:.3rem 0 .6rem;line-height:1.5}.pbs-lbl{color:var(--muted);font-size:.72rem;font-weight:800;margin-right:.4rem}
    .pbs-inn{margin-bottom:1.2rem}.pbs-innh{display:flex;justify-content:space-between;align-items:baseline;background:rgba(255,255,255,.08);padding:.6rem .8rem;border-radius:12px;font-weight:800;margin-bottom:.3rem}
    #scorerModal textarea{width:100%;background:rgba(255,255,255,.06);color:var(--ink);border:1px solid var(--line);border-radius:12px;padding:.6rem;font:inherit}
    #scorerModal .this-over{display:flex;gap:.35rem;align-items:center;flex-wrap:wrap;margin:.5rem 0}
    #scorerModal .ball{min-width:30px;height:30px;padding:0 .35rem;border-radius:99px;display:inline-grid;place-items:center;background:rgba(255,255,255,.1);font-weight:800;font-size:.8rem}
    #scorerModal .ball.f{background:#2fd08f;color:#04281c}#scorerModal .ball.s{background:#8b6cff}#scorerModal .ball.w{background:var(--danger)}#scorerModal .ball.x{background:var(--gold);color:#2a1500}
    #scorerModal .rbtns{display:grid;grid-template-columns:repeat(4,1fr);gap:.45rem;margin:.6rem 0}#scorerModal .rbtn{border:0;border-radius:14px;min-height:54px;font:800 1.25rem var(--font-display);background:rgba(255,255,255,.1);color:var(--ink);cursor:pointer}
    #scorerModal .rbtn.r4{background:#2fd08f;color:#04281c}#scorerModal .rbtn.r6{background:#8b6cff;color:#fff}
    #scorerModal .xchips{display:flex;gap:.35rem;flex-wrap:wrap}#scorerModal .xchip{border:1px solid var(--line);background:rgba(255,255,255,.06);color:var(--ink);padding:.4rem .75rem;border-radius:99px;font:700 .78rem var(--font-body);cursor:pointer}#scorerModal .xchip.on{background:var(--gold);color:#2a1500;border-color:var(--gold)}
    #scorerModal .crk-panel{background:rgba(255,255,255,.05);border:1px solid var(--line);border-radius:16px;padding:.8rem;margin-top:.6rem}#scorerModal .crk-panel h4{margin-bottom:.5rem}
    #scorerModal .crk-actions{display:flex;gap:.45rem;flex-wrap:wrap}
    @media(max-width:420px){.pbs-big{font-size:3rem}.pbs-board{gap:.45rem}}`;
    document.head.appendChild(el);
  }

  function ensureModal() {
    if ($('#scorerModal')) return;
    const m = document.createElement('div');
    m.id = 'scorerModal'; m.className = 'modal hidden'; m.style.zIndex = 140;
    m.innerHTML = '<div class="modal-content"><button class="modal-close" id="scorerClose" aria-label="Close">&times;</button><div id="scorerBody"></div></div>';
    document.body.appendChild(m);
    $('#scorerClose').onclick = closeScorer;
    m.addEventListener('click', onModalClick);
  }

  function closeScorer() {
    $('#scorerModal').classList.add('hidden');
    clearInterval(tick); tick = null;
    if (S && S.mode === 'quick' && S.st) qSave(S);
    S = null;
    renderQuick();
  }

  /* ----- setup screen ----- */
  function plBoxes(k, sq) {
    let h = '';
    for (let i = 0; i < 12; i++) h += `<input class="pbsPl${k}" maxlength="30" placeholder="Player ${i + 1}" value="${esc(((sq && sq[k]) || [])[i] || '')}" />`;
    return h;
  }
  function plText(k) { return Array.prototype.map.call(document.querySelectorAll('.pbsPl' + k), (e) => e.value.trim()).filter(Boolean).join('\n'); }
  function optsHtml(sport, names, mode) {
    const eng = ENGINE_OF[sport];
    let h = '';
    if (mode === 'quick') {
      h += `<label>Team / player 1</label><input id="pbsN0" maxlength="40" value="${esc(names[0])}" /><label>Team / player 2</label><input id="pbsN1" maxlength="40" value="${esc(names[1])}" />`;
    }
    if (eng === 'games') {
      const p = GAME_PRESETS[sport];
      h += `<div class="me-grid"><div><label>Match format</label><select id="pbsBest">${p.bestOfs.map((n) => `<option value="${n}" ${n === p.bestOf ? 'selected' : ''}>Best of ${n} ${p.label.toLowerCase()}s</option>`).join('')}</select></div>
        <div><label>Points per ${p.label.toLowerCase()}</label><input id="pbsPts" type="number" min="1" max="99" value="${p.pts}" /></div>
        ${p.last !== p.pts ? `<div><label>Deciding ${p.label.toLowerCase()} points</label><input id="pbsLast" type="number" min="1" max="99" value="${p.last}" /></div>` : ''}
        ${p.serve ? `<div><label>First serve</label><select id="pbsFs"><option value="0">${esc(names[0])}</option><option value="1">${esc(names[1])}</option></select></div>` : ''}</div>`;
    } else if (eng === 'tennis') {
      h += `<div class="me-grid"><div><label>Match format</label><select id="pbsBest"><option value="3">Best of 3 sets</option><option value="5">Best of 5 sets</option><option value="1">Single set</option></select></div>
        <div><label>First serve</label><select id="pbsFs"><option value="0">${esc(names[0])}</option><option value="1">${esc(names[1])}</option></select></div></div>`;
    } else if (eng === 'cricket') {
      const sq = S.squads || [[], []];
      h += `<div class="me-grid"><div><label>Overs per side</label><input id="pbsOv" type="number" min="1" max="90" value="20" /></div>
        <div><label>Players per side</label><input id="pbsPps" type="number" min="2" max="15" value="11" /></div>
        <div><label>Toss won by</label><select id="pbsTw"><option value="0">${esc(names[0])}</option><option value="1">${esc(names[1])}</option></select></div>
        <div><label>Elected to</label><select id="pbsTd"><option value="bat">Bat first</option><option value="bowl">Bowl first</option></select></div>
        <div><label>Umpire 1 name</label><input id="pbsU1" maxlength="40" placeholder="Umpire name" /></div>
        <div><label>Umpire 2 name</label><input id="pbsU2" maxlength="40" placeholder="Umpire name" /></div>
        <div><label>Third umpire</label><input id="pbsU3" maxlength="40" placeholder="Optional" /></div>
        <div><label>Scorer</label><input id="pbsSc" maxlength="40" placeholder="Optional" /></div>
                <div class="full"><label><span id="pbsL0">${esc(names[0])}</span> — add players <small>(up to 12 · leave unused boxes empty)</small></label>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem">${plBoxes(0, sq)}</div></div>
        <div class="full"><label><span id="pbsL1">${esc(names[1])}</span> — add players <small>(up to 12 · leave unused boxes empty)</small></label>
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:.4rem">${plBoxes(1, sq)}</div></div></div>
        <p class="pbs-small">The names you add here appear in the batter and bowler dropdowns. Empty boxes become Player 1, Player 2… You will see each batter's runs &amp; balls, bowler figures and a full scorecard.</p>`;
    }
    return h;
  }

  function setupHtml() {
    const { sport, names, mode } = S;
    const info = sportInfo(sport);
    return `<div class="pbs-head"><div class="pbs-ttl">${info.emoji} ${esc(S.title || info.name + ' scorer')}</div><div class="pbs-sub">${mode === 'tournament' ? esc(names[0]) + ' vs ' + esc(names[1]) : 'Quick scoring — no tournament needed'}</div></div>
      <div class="pbs-form">${optsHtml(sport, names, mode)}</div>
      <p id="pbsMsg" class="msg"></p>
      <div class="modal-actions"><button class="btn primary" data-pbs="start">▶️ Start scoring</button></div>`;
  }

  document.addEventListener('input', (e) => {
    const t = e.target; if (!t || (t.id !== 'pbsN0' && t.id !== 'pbsN1')) return;
    const l = document.getElementById('pbsL' + t.id.slice(-1)); if (l) l.textContent = t.value.trim() || (t.id === 'pbsN0' ? 'Team A' : 'Team B');
  });
  function startFromSetup() {
    const g = (id) => { const e = $(id); return e ? e.value : ''; };
    if (S.mode === 'quick') {
      S.names = [g('#pbsN0').trim() || 'Team A', g('#pbsN1').trim() || 'Team B'];
      if (S.names[0] === S.names[1]) S.names[1] += ' 2';
    }
    const o = { bestOf: g('#pbsBest'), pts: g('#pbsPts'), last: g('#pbsLast'), firstServer: g('#pbsFs'), overs: g('#pbsOv'), pps: g('#pbsPps'), tw: g('#pbsTw'), td: g('#pbsTd'), u1: g('#pbsU1'), u2: g('#pbsU2'), u3: g('#pbsU3'), sc: g('#pbsSc'), p0: plText(0), p1: plText(1) };
    S.st = ENG[ENGINE_OF[S.sport]].init(S.sport, S.names, o);
    S.undo = []; S.view = 'play'; persist(); render();
  }

  /* ----- persistence ----- */
  function persist() {
    if (!S || !S.st) return;
    if (S.mode === 'quick') qSave(S);
    else { try { localStorage.setItem('pb_tm_' + S.ctx.fixtureId, JSON.stringify({ names: S.names, st: S.st })); } catch (e) {} }
  }

  /* ----- main render ----- */
  function render() {
    if (!S) return;
    const body = $('#scorerBody');
    if (S.view === 'setup') { body.innerHTML = setupHtml(); return; }
    if (S.view === 'finish') { body.innerHTML = finishHtml(); return; }
    const st = S.st, e = ENG[st.kind], info = sportInfo(S.sport);
    const finished = e.done(st);
    body.innerHTML = `
      <div class="pbs-head"><div class="pbs-ttl">${info.emoji} ${esc(S.title || st.names[0] + ' vs ' + st.names[1])}</div><div class="pbs-sub">${esc(st.names[0])} vs ${esc(st.names[1])}${S.mode === 'quick' ? ' · saved on this device' : ''}</div></div>
      ${e.render(st)}
      <div class="pbs-toolbar">
        <button class="btn small" data-pbs="undo" ${S.undo.length ? '' : 'disabled'}>↩️ Undo</button>
        <button class="btn small ${finished ? 'primary' : ''}" data-pbs="finish">🏁 ${finished ? 'Finish & save result' : 'End match'}</button>
      </div>`;
    clearInterval(tick);
    if (st.kind === 'goals') tick = setInterval(() => { const c = $('#pbsClock'); if (c && S && S.st) c.textContent = ENG.goals.clockTxt(S.st); }, 500);
  }

  function finishHtml() {
    const st = S.st, r = ENG[st.kind].result(st);
    const tour = S.mode === 'tournament';
    const winner = r.winner !== null ? r.winner : (S.pick !== undefined && S.pick !== null ? S.pick : null);
    const names = st.names;
    return `
      <div class="pbs-head"><div class="pbs-ttl">🏁 Final result</div><div class="pbs-sub">${esc(names[0])} vs ${esc(names[1])}</div></div>
      <div class="crk-score"><div class="crk-line"><b>${esc(names[0])}</b> <span class="crk-big">${st.kind === 'cricket' ? esc(r.b[0] || r.s[0]) : r.s[0]}</span></div>
        <div class="crk-line"><b>${esc(names[1])}</b> <span class="crk-big">${st.kind === 'cricket' ? esc(r.b[1] || r.s[1]) : r.s[1]}</span></div>
        ${r.b[0] && st.kind !== 'cricket' ? `<div class="crk-sub">${esc(names[0])}: ${esc(r.b[0])}<br>${esc(names[1])}: ${esc(r.b[1])}</div>` : ''}</div>
      <div class="pbs-win">${esc(r.summary)}</div>
      ${tour && r.winner === null ? `<p style="margin:.6rem 0">Scores are level. Choose the winner (penalties / tie-break / super over):</p>
        <div class="pbs-stack">${[0, 1].map((i) => `<button class="btn ${S.pick === i ? 'primary' : ''}" data-pbs="pick" data-i="${i}">${esc(names[i])} won</button>`).join('')}</div>` : ''}
      <p id="pbsMsg" class="msg"></p>
      <div class="modal-actions" style="margin-top:.8rem">
        <button class="btn" data-pbs="back">← Back to scoring</button>
        <button class="btn" data-pbs="share">📤 Share</button>
        ${tour ? `<button class="btn primary" data-pbs="save" ${winner === null ? 'disabled' : ''}>💾 Save result to bracket</button>` : `<button class="btn primary" data-pbs="done">✅ Save & close</button>`}
      </div>`;
  }

  /* ----- clicks inside the modal ----- */
  async function onModalClick(e) {
    const el = e.target.closest('[data-pbs]'); if (!el || !S) return;
    const a = el.dataset.pbs, i = el.dataset.i !== undefined ? Number(el.dataset.i) : null;
    if (el.dataset.confirm && !confirm(el.dataset.confirm)) return;

    if (a === 'start') return startFromSetup();
    if (a === 'undo') { const prev = S.undo.pop(); if (prev) { const p = JSON.parse(prev); if (S.st.clock) p.clock = S.st.clock; S.st = p; persist(); render(); } return; }
    if (a === 'finish') { S.view = 'finish'; S.pick = null; return render(); }
    if (a === 'back') { S.view = 'play'; return render(); }
    if (a === 'pick') { S.pick = i; return render(); }
    if (a === 'share') return shareResult();
    if (a === 'done') { qSave(S, true); const id = S.id; S = null; $('#scorerModal').classList.add('hidden'); clearInterval(tick); renderQuick(); return; }
    if (a === 'save') return saveToBracket();

    // scoring actions
    const st = S.st, eng = ENG[st.kind];
    let arg = i;
    if (a === 'run') arg = Number(el.dataset.n);
    else if (a === 'extra') arg = el.dataset.x;
    else if (a === 'tab') arg = el.dataset.t;
    else if (a === 'csel') { const v = (id) => { const e2 = $(id); return e2 ? Number(e2.value) : undefined; }; arg = { s: v('#cS'), n: v('#cN'), b: v('#cB') }; }
    else if (a === 'wconfirm') { arg = { wt: $('#wkT').value, who: $('#wkW').value, f: $('#wkF').value, cr: Number($('#wkR').value) }; }
    else if (a === 'pts') arg = st.kind === 'kabaddi' ? [i, el.dataset.t] : [i, Number(el.dataset.n)];
    else if (a === 'pt' || a === 'goal') arg = i;
    const skip = (eng.noUndo || []).includes(a) || ['extra', 'flip'].includes(a);
    if (!skip) { S.undo.push(JSON.stringify(st)); if (S.undo.length > 150) S.undo.shift(); }
    eng.act(st, a, arg);
    persist(); render();
  }

  function shareText() {
    const st = S.st, r = ENG[st.kind].result(st), info = sportInfo(S.sport);
    return `${info.emoji} ${S.title || info.name} — PlayBuddy\n${lineOf(st)}\n${r.summary}`;
  }
  async function shareResult() {
    const text = shareText();
    try { if (navigator.share) { await navigator.share({ text }); return; } } catch (e) { if (e && e.name === 'AbortError') return; }
    try { await navigator.clipboard.writeText(text); flash('Result copied — paste it anywhere'); } catch (e) { prompt('Copy the result:', text); }
  }
  function flash(t) { const m = $('#pbsMsg'); if (m) { m.textContent = t; m.className = 'msg success'; } }

  async function saveToBracket() {
    const st = S.st, r = ENG[st.kind].result(st);
    const winner = r.winner !== null ? r.winner : S.pick;
    if (winner === null || winner === undefined) return;
    const body = { matchId: S.ctx.fixtureId, score1: r.s[0], score2: r.s[1], winnerTeamId: S.ctx.teamIds[winner], breakdown1: r.b[0] || '', breakdown2: r.b[1] || '', summary: r.winner === null ? r.summary + ' — ' + st.names[winner] + ' won on tie-break' : r.summary };
    let res, json = {};
    try {
      res = await fetch(API_BASE + '/update_tournament_match.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(body) });
      json = await res.json();
    } catch (e) { const m = $('#pbsMsg'); if (m) { m.textContent = 'Network error — try again'; m.className = 'msg error'; } return; }
    if (!res.ok) { const m = $('#pbsMsg'); if (m) { m.textContent = json.error || 'Could not save'; m.className = 'msg error'; } return; }
    try { localStorage.removeItem('pb_tm_' + S.ctx.fixtureId); } catch (e) {}
    const cb = S.ctx.onSaved; S = null; clearInterval(tick);
    $('#scorerModal').classList.add('hidden');
    if (cb) cb();
  }

  /* ---------------- public: open ---------------- */
  function open(opts) {
    ensureModal();
    const sport = opts.sportKey || sportKey(opts.sport);
    S = { squads: opts.squads || null, id: opts.id || ('q' + Date.now().toString(36) + Math.random().toString(36).slice(2, 6)), mode: opts.mode, sport, names: opts.names.slice(), title: opts.title || '', ctx: opts.ctx || {}, st: opts.st || null, undo: [], view: opts.st ? 'play' : 'setup', pick: null };
    $('#scorerModal').classList.remove('hidden');
    render();
  }

  // tournament fixture (non-cricket sports)
  function openFixture(match, tournament, onSaved, squads) {
    if (!match || !match.team1 || !match.team2) return;
    const sport = sportKey(tournament.sport);
    const draftRaw = (function () { try { return localStorage.getItem('pb_tm_' + match.id); } catch (e) { return null; } })();
    let st = null;
    if (draftRaw) { try { const d = JSON.parse(draftRaw); if (d.st && d.names && d.names[0] === match.team1.name && d.names[1] === match.team2.name && d.st.sport === sport) st = d.st; if (st && st.kind === 'cricket' && !st.sq) st = null; } catch (e) {} }
    open({ mode: 'tournament', id: 'f' + match.id, sportKey: sport, names: [match.team1.name, match.team2.name], title: (match.round_name || '') + ' · Match ' + match.match_no, ctx: { fixtureId: match.id, teamIds: [match.team1.id, match.team2.id], onSaved }, squads, st });
    // mark the fixture as live (best effort) the first time scoring begins
    if (!st && match.status !== 'live') fetch(API_BASE + '/update_tournament_match.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ matchId: match.id, status: 'live' }) }).catch(() => {});
  }

  /* ---------------- Quick Score tab ---------------- */
  let qSport = 'volleyball';
  function renderQuick() {
    const form = $('#quickForm'), list = $('#quickList');
    if (!form || !list) return;
    const keep = { a: ($('#qN0') || {}).value, b: ($('#qN1') || {}).value };
    form.innerHTML = `
      <div class="pbs-form">
        <label>Choose sport</label>
        <div class="pbs-sport-grid">${SPORTS.map((s) => `<button type="button" class="pbs-sport ${s.k === qSport ? 'on' : ''}" data-qsport="${s.k}"><span>${s.emoji}</span>${s.name}</button>`).join('')}</div>
        <div class="me-grid"><div><label>Team / player 1</label><input id="qN0" maxlength="40" placeholder="Team A" value="${esc(keep.a || '')}" /></div>
        <div><label>Team / player 2</label><input id="qN1" maxlength="40" placeholder="Team B" value="${esc(keep.b || '')}" /></div></div>
        <button type="button" class="btn primary" id="qStart" style="width:100%;margin-top:.9rem">▶️ Set up & start scoring</button>
      </div>`;
    const items = qLoad();
    list.innerHTML = items.length ? items.map((m) => {
      const info = sportInfo(m.sport);
      return `<div class="pbs-qm"><div class="l"><div class="t">${info.emoji} ${esc(info.name)} <span class="pbs-tag ${m.finished ? 'fin' : ''}">${m.finished ? 'Finished' : 'In progress'}</span></div>
        <div class="s">${esc(m.line)}</div><div class="s">${new Date(m.updated).toLocaleString(undefined, { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' })}</div></div>
        <div style="display:flex;gap:.4rem"><button class="btn small primary" data-qopen="${esc(m.id)}">${m.finished ? '👁 View' : '▶️ Resume'}</button><button class="btn small danger" data-qdel="${esc(m.id)}">Delete</button></div></div>`;
    }).join('') : '<div class="empty-state"><div class="icon">🎯</div><h3>No quick matches yet</h3><p>Pick a sport, add the team names and start scoring — your matches are saved here.</p></div>';
  }

  document.addEventListener('click', (e) => {
    const sp = e.target.closest('[data-qsport]');
    if (sp) { qSport = sp.dataset.qsport; renderQuick(); return; }
    if (e.target.closest('#qStart')) {
      const a = ($('#qN0').value || '').trim() || 'Team A', b = ($('#qN1').value || '').trim() || 'Team B';
      open({ mode: 'quick', sportKey: qSport, names: [a, b] });
      return;
    }
    const op = e.target.closest('[data-qopen]');
    if (op) {
      const m = qLoad().find((x) => x.id === op.dataset.qopen); if (!m) return;
      open({ mode: 'quick', id: m.id, sportKey: m.sport, names: m.st.names, st: m.st });
      if (m.finished) { S.view = 'finish'; render(); }
      return;
    }
    const del = e.target.closest('[data-qdel]');
    if (del) { if (!confirm('Delete this match from your device?')) return; qStore(qLoad().filter((x) => x.id !== del.dataset.qdel)); renderQuick(); }
  });

  css();
  window.PBScorer = { open, openFixture, renderQuick, sportKey, ENG, ENGINE_OF };
  renderQuick();
})();
