/* Passenger interface: waiting indication, pickup detection prompts and jeepney distance display. */
(function () {
  const $ = (id) => document.getElementById(id);
  const t = PS.t;
  const sync = (window.PS_PAGE && window.PS_PAGE.syncInterval) || 10;
  const NEAR_M = 200;      // "Almost here!" when the nearest jeepney coming your way is this close (while waiting)
  const NEAR_RESET_M = 300; // the alert can show again for that jeepney only after it is this far again
  let map, meMarker, meCircle, waitMarker, vehMarkers = {};
  let waiting = false, lastState = null, lastOk = null, timer = null, ticking = false;
  let fixBuf = [], maxAcc = 40, chosenLine = null, linesBuilt = '';
  let hadFix = false, againSoon = false;
  let nearestId = null, alertedFor = null, clockOffset = 0, waitSince = null, waitClock = null;

  const store = {
    get: (k) => { try { return localStorage.getItem(k); } catch (e) { return null; } },
    set: (k, v) => { try { localStorage.setItem(k, v); } catch (e) { /* full or blocked */ } },
  };
  chosenLine = parseInt(store.get('ps_line'), 10) || null;

  const iso = (ms) => new Date(ms).toISOString();
  const clock = (sec) => String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
  let msgT = null;
  // fade = true: a success message from a button press clears itself after 4 s. State messages stay.
  const setMsg = (txt, kind, fade) => {
    const m = $('msg'); clearTimeout(msgT);
    m.textContent = txt || ''; m.className = 'msg ' + (kind || '');
    if (fade && txt) msgT = setTimeout(() => { m.classList.add('fade'); msgT = setTimeout(() => { m.textContent = ''; m.className = 'msg'; }, 200); }, 4000);
  };
  const setNet = (ok) => PS.setNet(ok);
  const queued = () => PS.setNet();

  function onPos(p) {
    $('gps').textContent = 'GPS ±' + Math.round(p.accuracy) + ' m'; $('gps').className = 'gpsnote'; PS.gpsHelp($('gps-help'), null);
    // First fix: ask for distances now instead of waiting for the next poll (the first poll had no position)
    if (!hadFix) { hadFix = true; if (ticking) againSoon = true; else tick(); }
    if (map) {
      const ll = [p.lat, p.lng];
      if (!meMarker) { meMarker = L.marker(ll, { icon: PS.icon('🧍', 'me live') }).addTo(map); meCircle = L.circle(ll, { radius: p.accuracy, weight: 1, opacity: 0.4 }).addTo(map); }
      else { PS.glide(meMarker, ll, 600); meCircle.setLatLng(ll).setRadius(p.accuracy); }
    }
    // While waiting, about one fix per second goes into the next batch. Poor fixes are not used.
    if (waiting && p.accuracy != null && p.accuracy <= maxAcc) {
      fixBuf.push({ lat: p.lat, lng: p.lng, accuracy: p.accuracy, t: iso(p.ts) });
      if (fixBuf.length > 600) fixBuf.splice(0, fixBuf.length - 600);
    }
  }

  // ---- direction buttons: Auto plus one per route direction ("To Paliparan", "To Bayan") ----
  function markLine() {
    $('line').querySelectorAll('.opt').forEach((b) => {
      const on = b.dataset.line === (chosenLine ? String(chosenLine) : '');
      b.classList.toggle('on', on);
      b.setAttribute('aria-checked', on ? 'true' : 'false');
    });
    PS.pill($('line'));   // the chip glides to the chosen direction
  }

  function chooseLine(v) {
    chosenLine = parseInt(v, 10) || null;
    try { if (chosenLine) localStorage.setItem('ps_line', String(chosenLine)); else localStorage.removeItem('ps_line'); } catch (x) { /* none */ }
    markLine();
    tick();
  }

  function buildLines(s) {
    const key = JSON.stringify(s.lines || {});
    if (key === linesBuilt) return;
    linesBuilt = key;
    const box = $('line');
    box.innerHTML = '';
    const opts = [['', t('Auto')]].concat(Object.keys(s.lines || {}).map((k) => [k, t('To :place', { place: s.lines[k].replace(/^Toward /, '') })]));
    if (chosenLine && !(s.lines || {})[chosenLine]) chosenLine = null;   // the saved direction no longer exists
    box.hidden = opts.length < 2;
    box.style.setProperty('--n', opts.length);
    opts.forEach(([v, label]) => {
      const b = document.createElement('button');
      b.type = 'button'; b.className = 'opt'; b.dataset.line = v; b.textContent = label;
      b.setAttribute('role', 'radio');
      if (!v) b.title = t('Direction: automatic');
      b.addEventListener('click', () => { if (!b.disabled) chooseLine(v); });
      box.appendChild(b);
    });
    markLine();
  }

  function closedText(c) {
    if (c.reason === 'boarded') return t(c.confidence === 'probable' ? 'You were probably picked up. Waiting is finished.' : 'You were marked as picked up. Waiting is finished.');
    if (c.reason === 'left') return t('It looks like you left the stop, so your waiting was closed.');
    return t('Your waiting expired because no update was received for a while. Tap the button again if you are still waiting.');
  }

  const isComing = (v) => v.direction_known && v.same_direction && !v.passed && v.distance_m != null;

  // ---- big headline: the nearest jeepney coming toward this commuter ----
  function renderNearest(s) {
    const ref = s.reference;
    const box = $('nearest'), dist = $('nearest-dist');
    const coming = (ref && ref.s != null) ? s.vehicles.filter(isComing) : [];
    if (!coming.length) {
      nearestId = null;
      box.hidden = !(ref && ref.s != null && s.vehicles.length);
      dist._psVal = null; dist.textContent = t('None coming yet'); dist.classList.add('none');
      $('nearest-plate').textContent = '';
      $('nearest-meta').textContent = '';
      $('nearest-then').textContent = '';
      box.classList.remove('near', 'stale');
      renderNearAlert(null);
      return;
    }
    const byDist = coming.slice().sort((a, b) => a.distance_m - b.distance_m), v = byDist[0], then = byDist[1];
    // a different jeepney is now the next one: its distance pops in instead of counting from the old one
    if (v.id !== nearestId) { dist._psVal = null; PS.bump(dist, 'num-up'); }
    nearestId = v.id;
    box.hidden = false;
    box.classList.toggle('near', v.distance_m <= NEAR_M && !v.stale);
    box.classList.toggle('stale', !!v.stale);
    const rough = v.error_bound_m != null && v.error_bound_m > v.distance_m;   // the error is larger than the distance: say "about"
    dist.classList.remove('none');
    dist.setAttribute('aria-label', t('About :dist away', { dist: PS.fmtDist(v.distance_m) }));
    PS.roll(dist, v.distance_m, (n) => (rough ? '~' : '') + PS.fmtDist(n), 700);
    const lb = $('nearest-line'); lb.textContent = v.line || '·'; lb.classList.toggle('l2', +v.line === 2);
    $('nearest-plate').textContent = v.plate;
    // how sure we are: error range, age of the position, full / old position
    const meta = $('nearest-meta');
    meta.textContent = [t('±:err', { err: PS.fmtDist(v.error_bound_m) }), t('Position updated :age', { age: PS.fmtAge(v.age_s) })].concat(v.full ? [t('Full')] : []).join(' · ');
    if (v.stale) meta.insertAdjacentHTML('beforeend', ' <span class="badge warn">' + t('Old position') + '</span>');
    const th = $('nearest-then'); th.innerHTML = '';
    if (then) {
      const a = document.createElement('span'); a.append(t('Then') + ' '); const b1 = document.createElement('b'); b1.textContent = then.plate; a.appendChild(b1);
      const b2 = document.createElement('b'); b2.textContent = PS.fmtDist(then.distance_m);
      th.append(a, b2);
    }
    renderNearAlert(v);
  }

  // "Almost here!": slides in once per approach, with a vibration (an extra, never the only signal).
  function renderNearAlert(v) {
    const box = $('near-alert');
    if (v && alertedFor === v.id && v.distance_m > NEAR_RESET_M) alertedFor = null;
    // an old position cannot promise the jeepney is close (Dec 19 decision): no alert until it reports again
    const show = waiting && v && !v.stale && v.distance_m <= NEAR_M && !v.full;
    if (show) {
      $('near-text').textContent = t(':plate is about :dist away. Get ready.', { plate: v.plate, dist: PS.fmtDist(v.distance_m) });
      if (alertedFor !== v.id) {
        alertedFor = v.id;
        box.hidden = false;
        PS.bump(box, 'slidein');
        PS.buzz([90, 60, 90]);
      }
    }
    box.hidden = !show;
  }

  // ---- waiting card: "Waiting for 03:12", counted from when the server recorded the indication ----
  function renderWaitCard(s) {
    const since = s.waiting && s.waiting.since ? Date.parse(s.waiting.since) : null;
    $('wait-card').hidden = !waiting;
    $('wait-info').hidden = waiting && !!since;
    if (since !== waitSince) {
      waitSince = since;
      clearInterval(waitClock); waitClock = null;
      const upd = () => { $('wait-time').textContent = waitSince ? clock(Math.max(0, Math.floor((Date.now() + clockOffset - waitSince) / 1000))) : '--:--'; };
      upd();
      if (waitSince) waitClock = setInterval(upd, 1000);
    }
  }

  // ---- jeepney list: the ones coming your way first; "other direction" and "passed" under a fold ----
  function vehicleItem(v, ref) {
    let main;
    if (!ref || ref.s == null) main = t(ref && ref.source === 'off_route' ? 'You are not on the route' : (PS.pos || $('gps-help').hidden === false ? 'Allow location to see the distance' : 'Finding your location...'));
    else if (!v.direction_known) main = t('Its direction is not known yet');
    else if (!v.same_direction) main = t('Going the other way');
    else if (v.passed) main = t('Already passed your location');
    else main = t('About :dist away (may be off by up to :err)', { dist: PS.fmtDist(v.distance_m), err: PS.fmtDist(v.error_bound_m) });
    const li = document.createElement('li');
    if (v.passed || (v.direction_known && !v.same_direction)) li.className = 'passed';
    if (v.id === nearestId) li.classList.add('is-next');
    const strong = document.createElement('strong'); strong.textContent = v.plate; li.appendChild(strong);
    if (v.full) li.insertAdjacentHTML('beforeend', ' <span class="badge warn">' + t('Full') + '</span>');
    if (v.stale) li.insertAdjacentHTML('beforeend', ' <span class="badge warn">' + t('Old position') + '</span>');
    const d1 = document.createElement('div'); d1.textContent = main; li.appendChild(d1);
    const d2 = document.createElement('div'); d2.className = 'muted'; d2.textContent = t('Position updated :age', { age: PS.fmtAge(v.age_s) }); li.appendChild(d2);
    return li;
  }

  function renderList(s) {
    const ref = s.reference, known = ref && ref.s != null;
    const sorted = s.vehicles.slice().sort((a, b) => (a.distance_m ?? Infinity) - (b.distance_m ?? Infinity));
    const main = known ? sorted.filter(isComing) : sorted;
    const rest = known ? sorted.filter((v) => !isComing(v)) : [];
    const ul = $('vehicles'), reveal = PS.reveal(ul); ul.innerHTML = '';
    if (!s.vehicles.length) ul.innerHTML = '<li class="muted">' + t('No jeepney is reporting its position right now.') + '</li>';
    else if (!main.length) ul.innerHTML = '<li class="muted">' + t('No jeepney is coming your way right now.') + '</li>';
    main.forEach((v) => ul.appendChild(vehicleItem(v, ref)));
    const other = $('vehicles-other'); other.innerHTML = '';
    rest.forEach((v) => other.appendChild(vehicleItem(v, ref)));
    $('others').hidden = !rest.length;
    $('others-sum').textContent = t('Other jeepneys (:n): other direction or already passed', { n: rest.length });
    reveal();
  }

  function renderMap(s) {
    const ref = s.reference;
    if (s.waiting) {
      const ll = [s.waiting.lat, s.waiting.lng];
      if (!waitMarker) waitMarker = L.marker(ll, { icon: PS.icon('✋', 'wait drop') }).addTo(map);   // falls into place once
      else waitMarker.setLatLng(ll);
    } else if (waitMarker) { map.removeLayer(waitMarker); waitMarker = null; }

    s.vehicles.forEach((v) => {
      if (v.lat == null) return;
      if (!vehMarkers[v.id]) vehMarkers[v.id] = L.marker([v.lat, v.lng], { icon: PS.icon('🚐', 'jeep'), zIndexOffset: 1000 }).addTo(map);
      else PS.glide(vehMarkers[v.id], [v.lat, v.lng]);
      const pin = vehMarkers[v.id].getElement() && vehMarkers[v.id].getElement().querySelector('.pin');
      if (pin) pin.classList.toggle('live', v.id === nearestId);   // soft pulsing ring on the next jeepney
      const showDist = ref && ref.s != null && isComing(v);
      PS.setDistLabel(vehMarkers[v.id], showDist ? PS.fmtDist(v.distance_m) : null, showDist && v.distance_m <= 100);
    });
    Object.keys(vehMarkers).forEach((id) => { if (!s.vehicles.find((v) => String(v.id) === id)) { map.removeLayer(vehMarkers[id]); delete vehMarkers[id]; } });
  }

  function render(s) {
    lastState = s;
    maxAcc = s.max_accuracy_m || maxAcc;
    clockOffset = s.server_time ? Date.parse(s.server_time) - Date.now() : clockOffset;
    buildLines(s);
    waiting = !!s.waiting || PS.hasQueued('waiting-start');
    if (waiting) PS.keepAwake(); else PS.releaseAwake();   // the screen may sleep again once waiting is over
    $('btn-wait').hidden = waiting && !$('btn-wait').classList.contains('prog');   // let the tick finish first
    $('btn-cancel').hidden = !waiting || $('btn-wait').classList.contains('prog');
    $('btn-pickedup').hidden = !s.waiting && !$('btn-pickedup').classList.contains('prog');
    if (waiting) $('consent').hidden = true;
    $('line').querySelectorAll('.opt').forEach((b) => { b.disabled = !!s.waiting; });
    // while waiting the direction cannot change, so the switch gives its row back to the map; the waiting card names it
    $('line').hidden = waiting || $('line').querySelectorAll('.opt').length < 2;
    const wl = s.waiting && s.waiting.line && s.lines ? s.lines[s.waiting.line] : null;
    $('wait-dir').textContent = wl ? ' · ' + t('To :place', { place: wl.replace(/^Toward /, '') }) : '';
    $('wait-info').textContent = waiting
      ? (s.waiting ? t('The jeepney driver can see you. Keep this page open.') : t('Your waiting status is saved on your phone and will be sent when you are online.'))
      : '';   // idle: the button says it already
    renderWaitCard(s);

    $('board-ask').hidden = !s.ask_board;
    if (s.closed && !waiting) { setMsg(closedText(s.closed), s.closed.reason === 'expired' ? 'warn' : 'ok'); }
    if (!s.route_loaded) setMsg(t('The route has not been set up yet. Please ask the admin.'), 'warn');

    renderNearest(s);
    renderList(s);
    renderMap(s);
  }

  // Send the collected fixes (also keeps the waiting alive). Each batch has its own key, so none is lost offline.
  async function sendHeartbeat() {
    if (!waiting) return;
    if (!fixBuf.length && PS.pos && PS.pos.accuracy <= maxAcc) fixBuf.push({ lat: PS.pos.lat, lng: PS.pos.lng, accuracy: PS.pos.accuracy, t: iso(Date.now()) });
    if (!fixBuf.length) return;
    const batch = fixBuf.splice(0, 200);
    try {
      const r = await PS.sendOrQueue(PS.uid('hb'), 'POST', '/api/waiting/heartbeat', { fixes: batch });
      if (r.sent && r.data && r.data.active === false) {
        waiting = false;
        if (r.data.closed) setMsg(closedText(r.data.closed), r.data.closed.reason === 'expired' ? 'warn' : 'ok');
      }
    } catch (e) { /* the state shows what the server holds */ }
  }

  // One poll at a time. While the page is hidden and the commuter is not waiting, polling stops
  // (saves data and battery); it starts again when the page is shown.
  // Bottom panel fold (phones): drag the handle down, or tap it, to show more map. Folded, the panel still shows
  // the next jeepney and the main button. The panel follows the finger; release snaps by position or flick speed.
  function sheetFold(sheet, grab) {
    let want = false, off = 0, max = 0, y0 = 0, o0 = 0, from = 0, ly = 0, lt = 0, v = 0, drag = false, moved = false;
    const fab = $('btn-showme');   // the "show me" button rides on the panel: same offset, same timing
    const none = { off: () => 0, refit() {} };
    if (!sheet || !grab) return none;
    const wide = window.matchMedia('(min-width: 720px)');
    const calcMax = () => {   // fold so the bottom of the first visible big button stays on screen
      const b = Array.prototype.find.call(sheet.querySelectorAll('.btn.big'), (x) => !x.hidden && x.offsetParent);
      if (!b) return 0;
      const keep = b.getBoundingClientRect().bottom - sheet.getBoundingClientRect().top + sheet.scrollTop + 10;   // under the 12 px gap, so the next button stays hidden
      const m = Math.round(sheet.offsetHeight - keep);
      return m > 48 ? m : 0;   // not worth folding for a few pixels
    };
    const show = (o) => { sheet.style.transform = o ? 'translateY(' + o + 'px)' : ''; if (fab) fab.style.translate = o ? '0 ' + o + 'px' : ''; };
    const cls = (c, on) => { sheet.classList.toggle(c, on); if (fab) fab.classList.toggle(c, on); };
    const mark = (o) => { grab.setAttribute('aria-expanded', o ? 'false' : 'true'); grab.setAttribute('aria-label', t(o ? 'Show details' : 'Show more of the map')); };
    const set = (o) => {
      off = o; show(o); mark(o);
      document.documentElement.style.setProperty('--sheet-h', (sheet.offsetHeight - o) + 'px');
      setTimeout(() => { if (map) map.invalidateSize({ pan: false }); }, 520);
    };
    // quick: the drag did not change the state, so it springs back fast instead of taking the full 500 ms
    const snap = (folded, quick) => { want = folded; if (folded) { sheet.scrollTop = 0; max = calcMax(); } cls('snapback', !!quick); set(folded && max ? max : 0); };
    grab.addEventListener('pointerdown', (e) => {
      if (wide.matches) return;
      let cur = off;
      try { cur = new DOMMatrixReadOnly(getComputedStyle(sheet).transform).m42; } catch (err) { /* keep the target */ }
      drag = true; moved = false; y0 = ly = e.clientY; lt = e.timeStamp; v = 0; o0 = cur; from = off;
      sheet.scrollTop = 0; max = calcMax();
      cls('dragging', true); show(cur);
      try { grab.setPointerCapture(e.pointerId); } catch (err) { /* not supported */ }
    });
    grab.addEventListener('pointermove', (e) => {
      if (!drag) return;
      const dy = e.clientY - y0; if (Math.abs(dy) > 4) moved = true;
      let o = o0 + dy;
      if (o < 0) o = o / 4; else if (o > max) o = max + (o - max) / 4;   // resist past either end
      if (e.timeStamp > lt) v = (e.clientY - ly) / (e.timeStamp - lt);
      ly = e.clientY; lt = e.timeStamp;
      show(o);
    });
    const end = () => {
      if (!drag) return; drag = false; cls('dragging', false);
      if (!moved) { snap(!off); return; }   // a tap toggles
      const o = o0 + (ly - y0);
      const folded = v > 0.11 ? true : v < -0.11 ? false : o > max / 2;   // a flick (over 0.11 px/ms) wins over the position
      snap(folded, (folded && max ? max : 0) === from);
    };
    grab.addEventListener('pointerup', end);
    grab.addEventListener('pointercancel', end);
    grab.addEventListener('click', (e) => { if (e.detail === 0) snap(!off); });   // keyboard Enter / Space
    wide.addEventListener('change', () => { want = false; set(0); });
    return { off: () => off, refit() { if (want && !drag) {   // the person folded it: stay folded as the content changes
       const m = calcMax(); if (m !== off) { off = m; show(m); mark(m); } } } };
  }

  async function tick() {
    clearTimeout(timer); timer = null;
    if (ticking) return;
    ticking = true;
    try {
      await sendHeartbeat();
      try {
        let q = '';
        if (PS.pos) q = '?lat=' + PS.pos.lat + '&lng=' + PS.pos.lng + (chosenLine ? '&line=' + chosenLine : '');
        else if (chosenLine) q = '?line=' + chosenLine;
        const s = await PS.api('GET', '/api/passenger/state' + q);
        lastOk = Date.now(); setNet(true); render(s);
        store.set('ps_pstate', JSON.stringify(s));
        $('updated').textContent = '';
      } catch (e) {
        setNet(!e.network);
        if (!lastState) { try { const c = JSON.parse(store.get('ps_pstate')); if (c) render(c); } catch (x) { /* none */ } }
        if (lastOk) $('updated').textContent = t('Last update :age', { age: PS.fmtAge((Date.now() - lastOk) / 1000) });
        if (e.status === 419) setMsg(e.message, 'warn');
      }
      queued();
    } finally { ticking = false; }
    if (document.visibilityState === 'hidden' && !waiting) return;
    timer = setTimeout(tick, againSoon ? 0 : sync * 1000);
    againSoon = false;
  }

  // "I am waiting here" shows its own progress: finding your location, sending, then a tick.
  async function startWaiting(confirmMove, pg) {
    const btn = $('btn-wait');
    if (!pg) { if (btn.classList.contains('prog')) return; pg = PS.progress(btn); }
    PS.buzz(20);
    setMsg('');
    pg.step(t('Finding your location...'), 0.35);
    try {
      // a good fix from the last 10 s is used at once; otherwise ask the phone for a new one
      const recent = PS.pos && Date.now() - PS.pos.ts < 10000 && PS.pos.accuracy != null && PS.pos.accuracy <= maxAcc;
      const p = recent ? PS.pos : await PS.getFreshPosition();
      pg.step(t('Sending...'), 0.75);
      const body = { lat: p.lat, lng: p.lng, accuracy: p.accuracy, client_time: new Date().toISOString() };
      if (chosenLine) body.line = chosenLine;
      if (confirmMove) body.confirm_move = true;
      const r = await PS.sendOrQueue('waiting-start', 'POST', '/api/waiting', body);
      waiting = true;
      fixBuf = [];
      alertedFor = null;
      PS.keepAwake();
      setMsg(r.sent ? t('You are marked as waiting.') : t('No connection. Your waiting status will be sent when you are online.'), r.sent ? 'ok' : 'warn', r.sent);
      PS.buzz(60);
      await pg.done(r.sent ? t('Drivers can see you') : t('Saved on your phone'), r.sent ? 'ok' : 'warn');
      $('btn-wait').hidden = true; $('btn-cancel').hidden = false;
      PS.bump($('btn-cancel'), 'rise-in');
      tick();
    } catch (e) {
      const code = e.data && e.data.code;
      if (code === 'confirm_move') {
        if (window.confirm(e.message)) return startWaiting(true, pg);
        pg.fail();
        setMsg(t('Your waiting pin stays where it was.'), '');
        return;
      }
      pg.fail();   // the button shakes back to "I am waiting here"; the message below says why
      if (code === 'off_route') setMsg(t('You are not on the established route, so you cannot be marked as waiting here.'), 'warn');
      else setMsg(e.message, 'warn');
    }
  }

  // The first "I am waiting" on this phone shows the short privacy notice first.
  function onWaitTap() {
    if (store.get('ps_consent') === '1') return startWaiting(false);
    $('consent').hidden = false;
    PS.bump($('consent'), 'rise-in');
    $('btn-consent-ok').focus();
  }

  async function cancelWaiting() {
    PS.dropQueued('waiting-start');
    try { await PS.api('DELETE', '/api/waiting'); } catch (e) { /* the server expires it if this fails */ }
    waiting = false; fixBuf = [];
    PS.releaseAwake();
    $('btn-wait').hidden = false; $('btn-cancel').hidden = true;
    setMsg(t('Waiting cancelled.'), 'ok', true);
    tick();
  }

  // pg: the button's own progress (sending, then a tick), as for "I am waiting here"; without it the caller shows a spinner
  async function pickedUp(pg) {
    try {
      if (pg) pg.step(t('Sending...'), 0.6);
      await PS.api('POST', '/api/waiting/picked-up');
      waiting = false; fixBuf = [];
      PS.releaseAwake();
      $('btn-cancel').hidden = true;   // nothing left to cancel while the tick shows
      setMsg(t('Thank you. You are marked as picked up.'), 'ok', true);
      PS.buzz(60);
      if (pg) await pg.done(t('Picked up'), 'ok');
    } catch (e) {
      if (pg) pg.fail();
      setMsg(e.network ? t('No connection. Try again when online.') : e.message, 'warn');
    }
    tick();
  }

  async function stillWaiting() {
    $('board-ask').hidden = true;
    try { await PS.api('POST', '/api/waiting/still-waiting'); } catch (e) { /* ignore */ }
  }

  // "Show me": fit the map to you and the next jeepney (or just you).
  function showMe() {
    if (!PS.pos) { setMsg(t('Allow location first, then tap Show me again.'), 'warn', true); return; }
    const me = L.latLng(PS.pos.lat, PS.pos.lng);
    const next = nearestId && vehMarkers[nearestId] ? vehMarkers[nearestId].getLatLng() : null;
    const opts = { animate: !PS.calm(), maxZoom: 17, padding: [40, 40] };
    if (next) map.fitBounds(L.latLngBounds([me, next]), opts);
    else map.setView(me, 17, { animate: !PS.calm() });
  }

  document.addEventListener('DOMContentLoaded', async () => {
    const route = await PS.loadRoute();
    map = PS.makeMap('map', route, { zoomControl: false });   // pinch to zoom; the buttons covered the status chip
    PS.startGps(onPos, (e) => { $('gps').textContent = t('No GPS'); $('gps').className = 'gpsnote warn'; PS.gpsHelp($('gps-help'), e || {}); });
    if (store.get('ps_guide') !== '1') $('guide').hidden = false;
    $('btn-guide-ok').addEventListener('click', () => { store.set('ps_guide', '1'); $('guide').hidden = true; });
    $('btn-wait').addEventListener('click', onWaitTap);
    $('btn-consent-ok').addEventListener('click', () => {
      store.set('ps_consent', '1');
      $('consent').hidden = true;
      startWaiting(false);
    });
    $('btn-consent-no').addEventListener('click', () => { $('consent').hidden = true; });
    $('btn-showme').addEventListener('click', showMe);
    const sheet = $('sheet');
    const fold = sheetFold(sheet, $('grab'));
    if (sheet && window.ResizeObserver) new ResizeObserver(() => {
      fold.refit();   // content changed while folded: keep the main button as the bottom edge
      document.documentElement.style.setProperty('--sheet-full', sheet.offsetHeight + 'px');   // the map button sits on the open panel and rides its offset
      document.documentElement.style.setProperty('--sheet-h', (sheet.offsetHeight - fold.off()) + 'px');
      map.invalidateSize();
    }).observe(sheet);
    // Hold to cancel: a quick wrong tap cannot throw away the wait
    PS.hold($('btn-cancel'), () => PS.busy($('btn-cancel'), cancelWaiting, t('Cancelling...')), t('Hold to cancel'));
    $('btn-pickedup').addEventListener('click', () => { const b = $('btn-pickedup'); if (!b.classList.contains('prog')) pickedUp(PS.progress(b)); });
    $('btn-board-yes').addEventListener('click', () => PS.busy($('btn-board-yes'), pickedUp));
    $('btn-board-no').addEventListener('click', () => PS.busy($('btn-board-no'), stillWaiting));
    // Wake lock is re-taken by PS.keepAwake itself; here only the paused polling restarts.
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible' && !timer) tick(); });
    tick();
  });
})();
