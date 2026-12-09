/* Driver interface: passenger-demand view + stop recommendation. */
(function () {
  const $ = (id) => document.getElementById(id);
  const sync = (window.PS_PAGE && window.PS_PAGE.syncInterval) || 10;
  const STALE_S = 120; // a position older than this is shown as not live
  let map, jeepMarker, waitLayer, targetMarker, lastOk = null, timer = null;
  let lastState = null, gpsOff = false, onBoard = 0, capacity = 0, quickFor = null;
  let stopTimer = null, clockOffset = 0, busy = false;

  const REASONS = {
    full: 'The jeepney is full. No further stop is recommended.',
    no_demand: 'No waiting passengers ahead.',
    no_position: 'Waiting for a GPS position on the established route.',
    demand_ahead: 'There is a waiting passenger ahead and there is room on board.',
  };

//12102026 start pat (auto stops)
  const cfg = window.PS_PAGE || {};
  let trail = [], halt = null;
  // Stopped = moved less than the stop speed allows over the minimum time. Start is back-dated.
  function detect(p) {
    const now = Date.now(), win = cfg.stopMinS * 1000, reach = cfg.stopSpeed / 3.6 * cfg.stopMinS;
    const far = (a) => L.latLng(a.lat, a.lng).distanceTo(p) > reach;
    if (halt) {
      if (!far(halt)) return;
      PS.sendOrQueue('stop-' + halt.t, 'POST', '/api/driver/stop/auto', { lat: halt.lat, lng: halt.lng,
        started_at: new Date(halt.t).toISOString(), ended_at: new Date(now).toISOString() }).catch((e) => say(e.message, 'warn'));
      halt = null; trail = [];
      $('stop-info').textContent = 'Last stop recorded.';
      return;
    }
    trail.push({ lat: p.lat, lng: p.lng, t: now });
    while (trail.length > 1 && now - trail[1].t >= win) trail.shift();
    if (now - trail[0].t >= win && trail.every((a) => !far(a))) { halt = trail[0]; $('stop-info').textContent = 'Stopped. Recording...'; }
  }
//12102026 end pat
  const setNet = (ok) => { const n = $('net'); n.textContent = ok ? 'Online' : 'Offline'; n.className = 'badge ' + (ok ? 'ok' : 'warn'); };
  const buzz = () => { try { if (navigator.vibrate) navigator.vibrate(25); } catch (e) { /* not available */ } };
  const clock = (sec) => String(Math.floor(sec / 60)).padStart(2, '0') + ':' + String(sec % 60).padStart(2, '0');
  const say = (text, kind) => { const m = $('msg'); m.textContent = text || ''; m.className = 'msg' + (kind ? ' ' + kind : ''); };

  function setBanner(cls, action, detail) {
    $('banner').className = 'banner ' + cls;
    $('banner-action').textContent = action;
    $('banner-detail').textContent = detail;
  }

  // Quick-set buttons (0, 5, 10, Full) so the driver does not tap + many times.
  function buildQuick(cap) {
    if (quickFor === cap) return;
    quickFor = cap;
    const box = $('quick'); box.innerHTML = '';
    [...new Set([4, 8, 16, cap])].filter((n) => n <= cap).sort((a, b) => a - b).forEach((n) => {
      const b = document.createElement('button');
      b.type = 'button';
      b.textContent = n === cap ? 'Full' : String(n);
      b.setAttribute('aria-label', 'Set passengers on board to ' + n + (n === cap ? ' (full)' : ''));
      b.addEventListener('click', async () => { buzz(); if (await post('/api/driver/on-board', { on_board: n })) refresh(); });
      box.appendChild(b);
    });
  }

  function setStopTimer(openStop) {
    clearInterval(stopTimer); stopTimer = null;
    const el = $('stop-timer');
    if (!openStop) { el.textContent = ''; return; }
    const t0 = Date.parse(openStop.started_at);
    const upd = () => { el.textContent = 'Stop time ' + clock(Math.max(0, Math.floor((Date.now() + clockOffset - t0) / 1000))); };
    upd();
    stopTimer = setInterval(upd, 1000);
  }

  function render(s) {
    lastState = s;
    const r = s.recommendation;
    const hasPos = s.vehicle.lat != null;

    // Banner: a GPS problem is shown as a warning, not as a grey CONTINUE.
    if (gpsOff) setBanner('bad', 'GPS OFF', 'Turn on location access so passengers can see you.');
    else if (r.reason === 'no_position' && hasPos) setBanner('warn', 'OFF ROUTE', 'Your last position is not on the established route.');
    else if (r.reason === 'no_position') setBanner('warn', 'WAITING FOR GPS', REASONS.no_position);
    else setBanner(r.action === 'STOP' ? 'stop' : 'go', r.action,
      r.action === 'STOP' && r.distance_m != null ? 'Nearest waiting passenger is ' + PS.fmtDist(r.distance_m) + ' ahead.' : (REASONS[r.reason] || ''));

    const age = s.vehicle.age_s;
    const stale = age != null && age > STALE_S;
    const note = $('stale-note');
    note.hidden = !stale;
    if (stale) note.textContent = 'Your last position was sent ' + PS.fmtAge(age) + '. Passengers cannot see you live.';
    $('pos-age').textContent = age == null ? 'No position yet' : 'Position sent ' + PS.fmtAge(age);

    onBoard = s.vehicle.on_board; capacity = s.vehicle.capacity;
    $('n-ahead').textContent = s.n_ahead;
    $('n-route').textContent = s.n_route;
    $('onboard').textContent = onBoard;
    $('capacity').textContent = capacity;
    $('crem').textContent = s.vehicle.c_rem;
    $('stat-free').classList.toggle('full', s.vehicle.c_rem <= 0);
    buildQuick(capacity);

    clockOffset = s.server_time ? Date.parse(s.server_time) - Date.now() : 0;
    if (hasPos) {
      const ll = [s.vehicle.lat, s.vehicle.lng];
      if (!jeepMarker) jeepMarker = L.marker(ll, { icon: PS.icon('\ud83d\ude90', 'jeep') }).addTo(map); else jeepMarker.setLatLng(ll);
      const el = jeepMarker.getElement();
      if (el) el.classList.toggle('stale', stale || gpsOff); // faded when the position is old
      // meter label above the jeepney: distance to the nearest waiting passenger ahead
      const showDist = r.distance_m != null && !stale && !gpsOff;
      PS.setDistLabel(jeepMarker, showDist ? PS.fmtDist(r.distance_m) : null, showDist && r.distance_m <= 100);
    }
//12102026 start pat (passenger list)
    $('line-name').textContent = s.vehicle.line_name || '';
    const ahead = s.waiting.filter((w) => w.ahead);
    $('wait-list').innerHTML = ahead.length ? ahead.map((w) => '<li>' + PS.fmtDist(w.distance_m) + '</li>').join('') : '<li class="muted">None</li>';
//12102026 end pat
    waitLayer.clearLayers();
    s.waiting.forEach((w) => {
      L.marker([w.lat, w.lng], { icon: PS.icon('\u270b', w.ahead ? 'wait' : 'behind') })
        .bindPopup(w.ahead ? (PS.fmtDist(w.distance_m) + ' ahead') : 'Behind the jeepney').addTo(waitLayer);
    });
    if (targetMarker) { map.removeLayer(targetMarker); targetMarker = null; }
    if (s.target) targetMarker = L.circleMarker([s.target.lat, s.target.lng], { radius: 16, color: '#1b8a3a', weight: 3, fill: false }).addTo(map);
  }

  async function refresh() {
    try {
      const s = await PS.api('GET', '/api/driver/state');
      lastOk = Date.now(); setNet(true); render(s); $('updated').textContent = '';
    } catch (e) {
      setNet(false);
      if (lastOk) $('updated').textContent = 'Last update ' + PS.fmtAge((Date.now() - lastOk) / 1000) + ' (offline)';
      if (e.message && !e.network) say(e.message, 'warn');
    }
  }

  async function tick() {
    clearTimeout(timer);
    if (PS.pos) {
      try { await PS.sendOrQueue('pos', 'POST', '/api/driver/position', { lat: PS.pos.lat, lng: PS.pos.lng, accuracy: PS.pos.accuracy }); }
      catch (e) { /* an off-route position is shown through the state */ }
    }
    await refresh();
    const q = PS.queueSize(); $('queued').textContent = q ? q + ' update(s) waiting to be sent' : '';
    timer = setTimeout(tick, sync * 1000);
  }

  // One request at a time, so a double tap cannot count twice.
  async function post(path, body, msg) {
    if (busy) return null;
    busy = true;
    try { const r = await PS.api('POST', path, body || {}); say(msg || '', msg ? 'ok' : ''); return r; }
    catch (e) { say(e.network ? 'No connection.' : e.message, 'warn'); return null; }
    finally { busy = false; }
  }

  // Keep the screen on: a locked phone stops location updates.
  async function keepAwake() {
    try { if ('wakeLock' in navigator) await navigator.wakeLock.request('screen'); } catch (e) { /* not available */ }
  }

  document.addEventListener('DOMContentLoaded', async () => {
    const route = await PS.loadRoute();
    map = PS.makeMap('map', route);
    // Marker clustering merges close pins on the map. Display only: counts and the recommendation use the stored data.
    waitLayer = (L.markerClusterGroup ? L.markerClusterGroup({ maxClusterRadius: 40 }) : L.layerGroup()).addTo(map);
    PS.startGps((p) => {
      detect(p);
      $('gps').textContent = 'GPS \u00b1' + Math.round(p.accuracy) + ' m'; $('gps').className = 'badge ok';
      if (gpsOff) { gpsOff = false; if (lastState) render(lastState); }
    }, () => {
      $('gps').textContent = 'No GPS'; $('gps').className = 'badge warn';
      say('Location is not available. Please allow location access.', 'warn');
      if (!gpsOff) { gpsOff = true; if (lastState) render(lastState); }
    });
    keepAwake();
//12102026 start pat (auto stops)
    setInterval(() => { if (PS.pos) detect(PS.pos); }, 1000); // a still phone may send no new fix
//12102026 end pat
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') keepAwake(); });

    $('btn-plus').addEventListener('click', async () => {
      buzz();
      if (capacity && onBoard >= capacity) { say('The jeepney is full (capacity ' + capacity + ').', 'warn'); return; }
      if (await post('/api/driver/on-board', { delta: 1 })) refresh();
    });
    $('btn-minus').addEventListener('click', async () => {
      buzz();
      if (onBoard <= 0) { say('There are already 0 passengers on board.', 'warn'); return; }
      if (await post('/api/driver/on-board', { delta: -1 })) refresh();
    });
    tick();
  });
})();
