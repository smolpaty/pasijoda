/* Driver interface: passenger-demand view, stop recommendation, automatic stop detection. */
(function () {
  const $ = (id) => document.getElementById(id);
  const t = PS.t;
  const sync = (window.PS_PAGE && window.PS_PAGE.syncInterval) || 10;
  const STALE_S = 120;
  const SESSION = PS.uid('d');
  let map, jeepMarker, waitLayer, targetMarker, lastOk = null, timer = null;
  let lastState = null, gpsOff = false, onBoard = 0, capacity = 0, quickFor = null;
  let stopTimer = null, clockOffset = 0, busy = false, detector = null, detectorKey = '';
  let fixBuf = [], shownAction = 'CONTINUE', adviceVisible = true, undoDismissed = null, stopFrom = null, stopClose = false;
  // Display only (DECISIONS 19 Dec 2026): a STOP advice for a passenger farther than this shows as "Passenger ahead";
  // the full STOP look appears within this distance. The advice itself, and rec_shown in the study data, stay STOP.
  const STOP_LOOK_M = 150;

  const REASONS = {
    full: t('The jeepney is full. No further stop is recommended.'),
    no_demand: t('No waiting passengers ahead.'),
    no_position: t('Waiting for a GPS position on the established route.'),
    demand_ahead: t('There is a waiting passenger ahead and there is room on board.'),
  };

  const setNet = (ok) => PS.setNet(ok);
  // on-board count: the new number slides in from below (+) or from above (-)
  const showOnBoard = () => { const el = $('onboard'); PS.popNum(el, onBoard, onBoard - (parseInt(el.textContent, 10) || 0)); };
  const buzz = () => PS.buzz(25);
  const clock = (sec) => String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
  const say = (text, kind) => { const m = $('msg'); m.textContent = text || ''; m.className = 'msg' + (kind ? ' ' + kind : ''); };
  const iso = (sec) => new Date(sec * 1000).toISOString();

  function setBanner(cls, action, detail) {
    const b = $('banner');
    const changed = !b.classList.contains(cls) || $('banner-action').textContent !== t(action);
    b.className = 'banner ' + cls;
    if (changed) PS.bump(b, 'swap');   // short fade between states
    $('banner-action').textContent = t(action);
    $('banner-detail').textContent = detail;
  }

  function buildQuick(cap) {
    if (quickFor === cap) return;
    quickFor = cap;
    const box = $('quick'); box.innerHTML = '';
    [...new Set([4, 8, 16, cap])].filter((n) => n <= cap).sort((a, b) => a - b).forEach((n) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.textContent = n === cap ? t('Full') : String(n);
      b.setAttribute('aria-label', t(n === cap ? 'Set passengers on board to :n (full)' : 'Set passengers on board to :n', { n: n }));
      b.addEventListener('click', async () => { buzz(); await changeOnBoard({ on_board: n }); });
      box.appendChild(b);
    });
  }

  function setStopTimer(openStop) {
    clearInterval(stopTimer); stopTimer = null;
    const el = $('stop-timer');
    if (!openStop) { el.textContent = ''; return; }
    const t0 = Date.parse(openStop.started_at);
    const upd = () => { el.textContent = t('Stop time') + ' ' + clock(Math.max(0, Math.floor((Date.now() + clockOffset - t0) / 1000))); };
    upd();
    stopTimer = setInterval(upd, 1000);
  }

  // The detector uses the settings sent by the server (tuned on the calibration page).
  function ensureDetector(params) {
    const key = JSON.stringify(params || {});
    if (detector && key === detectorKey) return;
    if (detector) detector.flush();
    detectorKey = key;
    detector = new StopDetect.Detector(params, {
      start: (e) => onAutoStart(e),
      end: (e) => onAutoEnd(e),
    });
  }

  const uidFor = (e) => 'auto-' + SESSION + '-' + Math.round(e.t);

  async function onAutoStart(e) {
    const uid = uidFor(e);
    try {
      await PS.sendOrQueue('stop-start-' + uid, 'POST', '/api/driver/stop/start', {
        started_at: iso(e.t), lat: e.lat, lng: e.lng, accuracy: e.acc, source: 'auto', client_uid: uid,
        rec_shown: adviceVisible ? shownAction : 'HIDDEN',
      });
      say(t('Stop detected automatically.'), 'ok');
      refresh();
    } catch (err) { if (!err.network) say(err.message, 'warn'); }
  }

  async function onAutoEnd(e) {
    const uid = uidFor(e);
    try {
      const r = await PS.sendOrQueue('stop-end-' + uid, 'POST', '/api/driver/stop/end', { ended_at: iso(e.tEnd), client_uid: uid });
      if (r.sent && r.data) say(t('Stop ended after :time.', { time: clock(r.data.duration_s || 0) }), 'ok');
      refresh();
    } catch (err) { if (!err.network) say(err.message, 'warn'); }
  }

  function renderList(s) {
    const ul = $('stop-list'), reveal = PS.reveal(ul);
    ul.innerHTML = '';
    if (!adviceVisible) { $('list-card').hidden = true; return; }
    $('list-card').hidden = false;
    if (!s.list.length) { ul.innerHTML = '<li class="muted empty">' + t('No waiting passengers ahead on your direction.') + '</li>'; }
    s.list.forEach((w, i) => {
      const li = document.createElement('li');
      li.textContent = (i + 1) + '. ' + t(':dist ahead', { dist: PS.fmtDist(w.distance_m) });
      ul.appendChild(li);
    });
    $('list-more').textContent = s.list_more ? t('+ :n more further ahead', { n: s.list_more }) : '';
    reveal();
  }

  function render(s) {
    lastState = s;
    $('banner-bar').hidden = true;   // shown again below only while STOP is on screen
    adviceVisible = s.advice_visible !== false;
    const r = s.recommendation;
    const hasPos = s.vehicle.lat != null;
    ensureDetector(s.stop_params);

    $('line-info').textContent = s.vehicle.line_name ? t('Direction: :name', { name: s.vehicle.line_name }) : t('Direction not known yet. Keep driving along the route.');
    $('run-info').textContent = s.run ? t('Run #:id (:mode mode)', { id: s.run.id, mode: s.run.mode }) : '';

    if (gpsOff) { setBanner('bad', 'GPS OFF', t('Phone Settings: turn Location On. Then reload this page and tap Allow.')); shownAction = 'GPS_OFF'; }
    else if (!adviceVisible) { setBanner('go', 'RECORDING', t('Advice is hidden during this run. Stops are recorded automatically.')); shownAction = 'HIDDEN'; }
    else if (r.reason === 'no_position' && hasPos) { setBanner('warn', 'OFF ROUTE', t('Your last position is not on the established route.')); shownAction = 'OFF_ROUTE'; }
    else if (r.reason === 'no_position') { setBanner('warn', 'WAITING FOR GPS', REASONS.no_position); shownAction = 'NO_GPS'; }
    else if (r.reason === 'direction_unknown') { setBanner('warn', 'DIRECTION?', t('Your direction of travel is not known yet. Keep driving along the route.')); shownAction = 'NO_DIRECTION'; }
    else {
      const isStop = r.action === 'STOP';
      const becameStop = isStop && shownAction !== 'STOP';
      const close = isStop && (r.distance_m == null || r.distance_m <= STOP_LOOK_M);
      const becameClose = close && !stopClose;
      stopClose = close;
      if (becameClose) PS.buzz([60, 40, 60]);   // short double buzz when the full STOP appears (extra, never the only signal)
      shownAction = r.action;
      if (isStop && !close) setBanner('ahead', 'PASSENGER AHEAD', t(':dist ahead. Get ready to stop.', { dist: PS.fmtDist(r.distance_m) }));
      else setBanner(isStop ? 'stop' : 'go', r.action,
        isStop && r.distance_m != null ? t('Nearest waiting passenger is :dist ahead.', { dist: PS.fmtDist(r.distance_m) }) : (REASONS[r.reason] || ''));
      if (becameClose) PS.bump($('banner'), 'pulse');   // one pulse, no loop
      // "PARA in 120 m": the bar fills from the distance where STOP appeared down to the passenger
      if (r.action === 'STOP' && r.distance_m != null) {
        if (becameStop || stopFrom == null || r.distance_m > stopFrom) stopFrom = Math.max(r.distance_m, 1);
        $('banner-bar').hidden = false;
        $('banner-bar').firstElementChild.style.width = Math.round(Math.min(1, Math.max(0, 1 - r.distance_m / stopFrom)) * 100) + '%';
        $('banner-bar').setAttribute('aria-label', t('PARA in :dist', { dist: PS.fmtDist(r.distance_m) }));
      } else { stopFrom = null; }
    }
    if (shownAction !== 'STOP') stopClose = false;

    const age = s.vehicle.age_s;
    const stale = age != null && age > STALE_S;
    const note = $('stale-note');
    note.hidden = !stale;
    if (stale) note.textContent = t('Your last position was sent :age. Passengers cannot see you live.', { age: PS.fmtAge(age) });
    $('pos-age').textContent = age == null ? t('No position yet') : t('Position updated :age', { age: PS.fmtAge(age) });

    onBoard = s.vehicle.on_board; capacity = s.vehicle.capacity;
    PS.roll($('n-ahead'), adviceVisible ? s.n_ahead : null);
    PS.roll($('n-route'), adviceVisible ? s.n_route : null);
    showOnBoard();
    $('capacity').textContent = capacity;
    PS.roll($('crem'), s.vehicle.c_rem);
    $('stat-free').classList.toggle('full', s.vehicle.c_rem <= 0);
    buildQuick(capacity);

    // Passenger boarded automatically: +1 was added. The driver may undo it.
    const ra = s.recent_auto;
    const showUndo = ra && undoDismissed !== ra.id;
    $('auto-note').hidden = !showUndo;
    $('btn-undo').dataset.id = showUndo ? ra.id : '';

    clockOffset = s.server_time ? Date.parse(s.server_time) - Date.now() : 0;
    const stopping = !!s.open_stop;
    $('btn-stop-start').hidden = stopping;
    $('btn-stop-end').hidden = !stopping;
    $('stop-info').textContent = stopping
      ? (t(s.open_stop.source === 'auto' ? 'Stop detected automatically.' : 'Stop started by you.') + (adviceVisible && s.open_stop.is_zero_demand ? ' ' + t('No waiting passenger was recorded here.') : ''))
      : t('Stops are detected automatically. Use the button only if detection fails.');
    setStopTimer(s.open_stop);
    renderList(s);

    if (hasPos) {
      const ll = [s.vehicle.lat, s.vehicle.lng];
      if (!jeepMarker) jeepMarker = L.marker(ll, { icon: PS.icon('🚐', 'jeep live') }).addTo(map); else PS.glide(jeepMarker, ll);
      const el = jeepMarker.getElement();
      if (el) el.classList.toggle('stale', stale || gpsOff);
      const showDist = adviceVisible && r.distance_m != null && !stale && !gpsOff;
      PS.setDistLabel(jeepMarker, showDist ? PS.fmtDist(r.distance_m) : null, showDist && r.distance_m <= 100);
    }
    waitLayer.clearLayers();
    if (adviceVisible) {
      s.waiting.forEach((w) => {
        L.marker([w.lat, w.lng], { icon: PS.icon('✋', w.ahead ? 'wait' : 'behind') })
          .bindPopup(w.ahead ? t(':dist ahead', { dist: PS.fmtDist(w.distance_m) }) : t(w.same_line ? 'Behind the jeepney' : 'Other direction')).addTo(waitLayer);
      });
    }
    if (targetMarker) { map.removeLayer(targetMarker); targetMarker = null; }
    if (adviceVisible && s.target) targetMarker = L.circleMarker([s.target.lat, s.target.lng], { radius: 16, color: '#1b8a3a', weight: 3, fill: false }).addTo(map);
  }

  async function refresh() {
    try {
      const s = await PS.api('GET', '/api/driver/state');
      lastOk = Date.now(); setNet(true); render(s); $('updated').textContent = '';
    } catch (e) {
      if (e.status === 401) { location.href = PS.url('/driver'); return; }   // logged out: the login page brings the driver back here
      setNet(!!e.status);
      if (lastOk) $('updated').textContent = t('Last update :age (offline)', { age: PS.fmtAge((Date.now() - lastOk) / 1000) });
      if (e.message && !e.network) say(e.message, 'warn');
    }
  }

  // GPS fixes are collected about once per second, fed to the stop detector, and sent in batches every T seconds.
  function onFix(p) {
    const t = p.ts / 1000;
    if (p.accuracy != null && p.accuracy <= 200) {
      fixBuf.push({ lat: p.lat, lng: p.lng, accuracy: p.accuracy, speed: p.speed == null ? null : p.speed, t: iso(t) });
      if (fixBuf.length > 600) fixBuf.splice(0, fixBuf.length - 600);
    }
    if (detector) detector.push({ t: t, lat: p.lat, lng: p.lng, acc: p.accuracy, speed: p.speed == null ? undefined : p.speed });
  }

  async function sendFixes() {
    if (!fixBuf.length) return;
    const batch = fixBuf.splice(0, 200);
    const uid = PS.uid('pos');
    try { await PS.sendOrQueue(uid, 'POST', '/api/driver/position', { fixes: batch }); }
    catch (e) { /* an off-route position is shown through the state */ }
  }

  async function tick() {
    clearTimeout(timer);
    await sendFixes();
    await refresh();
    PS.setNet();   // refresh the chip with the queue size
    timer = setTimeout(tick, sync * 1000);
  }

  // Passenger count changes get their own id and time, so a retry after a bad connection counts once.
  async function changeOnBoard(change) {
    const uid = PS.uid('ob');
    const body = Object.assign({ client_uid: uid, client_time: new Date().toISOString() }, change);
    try {
      const r = await PS.sendOrQueue('ob-' + uid, 'POST', '/api/driver/on-board', body);
      if (!r.sent) {
        // offline: show the expected number now; the server applies it when the phone reconnects
        onBoard = change.on_board != null ? change.on_board : Math.max(0, Math.min(capacity, onBoard + (change.delta || 0)));
        showOnBoard();
        say(t('No connection. The change is saved and will be sent.'), 'warn');
      } else { say('', ''); refresh(); }
    } catch (e) { say(e.message, 'warn'); }
  }

  // One request at a time, so a double tap cannot count twice.
  async function post(path, body, msg) {
    if (busy) return null;
    busy = true;
    try { const r = await PS.api('POST', path, body || {}); say(msg || '', msg ? 'ok' : ''); return r; }
    catch (e) { say(e.network ? t('No connection.') : e.message, 'warn'); return null; }
    finally { busy = false; }
  }

  document.addEventListener('DOMContentLoaded', async () => {
    const route = await PS.loadRoute();
    map = PS.makeMap('map', route);
    waitLayer = (L.markerClusterGroup ? L.markerClusterGroup({ maxClusterRadius: 40 }) : L.layerGroup()).addTo(map);
    PS.fixListeners.push(onFix);
    PS.startGps((p) => {
      $('gps').textContent = 'GPS ±' + Math.round(p.accuracy) + ' m'; $('gps').className = 'badge ok';
      if (gpsOff) { gpsOff = false; if (lastState) render(lastState); }
    }, (e) => {
      $('gps').textContent = t('No GPS'); $('gps').className = 'badge warn';
      if (!gpsOff) { gpsOff = true; if (lastState) render(lastState); }
    });
    PS.keepAwake();
    window.addEventListener('pagehide', () => { if (detector) detector.flush(); });

    $('btn-plus').addEventListener('click', async () => {
      buzz();
      if (capacity && onBoard >= capacity) { say(t('The jeepney is full (capacity :n).', { n: capacity }), 'warn'); PS.bump($('onboard'), 'shake'); return; }
      await changeOnBoard({ delta: 1 });
    });
    $('btn-minus').addEventListener('click', async () => {
      buzz();
      if (onBoard <= 0) { say(t('There are already 0 passengers on board.'), 'warn'); PS.bump($('onboard'), 'shake'); return; }
      await changeOnBoard({ delta: -1 });
    });
    $('btn-undo').addEventListener('click', async () => {
      const id = parseInt($('btn-undo').dataset.id, 10);
      if (!id) return;
      undoDismissed = id;
      await PS.busy($('btn-undo'), async () => {
        if (await post('/api/driver/on-board/undo', { event_id: id }, t('The automatic +1 was removed.'))) refresh();
      });
      $('auto-note').hidden = true;
    });
    $('btn-undo-ok').addEventListener('click', () => {
      const id = parseInt($('btn-undo').dataset.id, 10);
      undoDismissed = id || undoDismissed;
      $('auto-note').hidden = true;
    });
    $('btn-stop-start').addEventListener('click', () => PS.busy($('btn-stop-start'), async () => {
      const p = PS.pos;
      const uid = PS.uid('man');
      const r = await post('/api/driver/stop/start', {
        started_at: new Date().toISOString(), lat: p && p.lat, lng: p && p.lng, accuracy: p && p.accuracy,
        source: 'manual', client_uid: uid, rec_shown: adviceVisible ? shownAction : 'HIDDEN',
      }, t('Stop started.'));
      if (r) refresh();
    }));
    // Hold to end: a bump in the road cannot end the stop by accident
    PS.hold($('btn-stop-end'), () => PS.busy($('btn-stop-end'), async () => {
      const r = await post('/api/driver/stop/end', { ended_at: new Date().toISOString() });
      if (r) {
        say(t('Stop ended after :time.', { time: clock(r.duration_s || 0) }) + (r.picked_up ? ' ' + t('Picked up: :n waiting passenger(s).', { n: r.picked_up }) : ''), 'ok');
        refresh();
      }
    }), t('Hold to end the stop'));
    // Night mode (driver screen only): dark colours for night driving. Remembered on this phone.
    // Automatic from 6 pm to 6 am; a tap overrides it for 12 hours. Re-checked every minute (dusk arrives mid-shift).
    $('btn-night').addEventListener('click', () => PS.setNight(!document.documentElement.classList.contains('night')));

    tick();
  });
})();
