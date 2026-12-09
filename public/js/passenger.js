/* Passenger interface: waiting indication + jeepney distance display. */
(function () {
  const $ = (id) => document.getElementById(id);
  const sync = (window.PS_PAGE && window.PS_PAGE.syncInterval) || 10;
  let map, meMarker, meCircle, waitMarker, vehMarkers = {};
  let waiting = false, lastState = null, lastOk = null, timer = null;

//12102026 start pat (direction, new spot)
  let keptAt = null, newSpotM = 0;
  const lineVal = () => Number($('line').value) || null;
  const body = (p, extra) => Object.assign({ lat: p.lat, lng: p.lng, accuracy: p.accuracy, line: lineVal(), client_time: new Date().toISOString() }, extra);
  function askMove(r) {
    const need = !!(r.data && r.data.needs_move);
    // After "Keep it", ask again only once the passenger has moved on from that spot.
    $('move-box').hidden = !need || !!(keptAt && L.latLng(keptAt).distanceTo(PS.pos) <= newSpotM);
  }
//12102026 end pat
  const setMsg = (t, kind) => { const m = $('msg'); m.textContent = t || ''; m.className = 'msg ' + (kind || ''); };
  const setNet = (ok) => { const n = $('net'); n.textContent = ok ? 'Online' : 'Offline'; n.className = 'badge ' + (ok ? 'ok' : 'warn'); };
  const queued = () => { const q = PS.queueSize(); $('queued').textContent = q ? q + ' update(s) waiting to be sent' : ''; };

  function onPos(p) {
    $('gps').textContent = 'GPS \u00b1' + Math.round(p.accuracy) + ' m';
    if (!map) return;
    const ll = [p.lat, p.lng];
    if (!meMarker) { meMarker = L.marker(ll, { icon: PS.icon('\ud83e\uddcd', 'me') }).addTo(map); meCircle = L.circle(ll, { radius: p.accuracy, weight: 1, opacity: 0.4 }).addTo(map); }
    else { meMarker.setLatLng(ll); meCircle.setLatLng(ll).setRadius(p.accuracy); }
  }

  function render(s) {
    lastState = s;
    waiting = !!s.waiting || PS.hasQueued('waiting');
    $('btn-wait').hidden = waiting;
    $('btn-cancel').hidden = !waiting;
    $('wait-info').textContent = waiting
      ? (s.waiting ? 'You are marked as waiting. The jeepney driver can see you.' : 'Your waiting status is saved on your phone and will be sent when you are online.')
      : 'Tap the button when you are waiting for a PASIJODA jeepney.';

//12102026 start pat (direction)
    newSpotM = s.new_spot_m;
    if (s.waiting) $('line').value = s.waiting.line;
    else if (!$('line').value && s.suggested_line) $('line').value = s.suggested_line;
    $('line').disabled = waiting;
    if (!waiting) $('move-box').hidden = true;
//12102026 end pat

    if (!s.route_loaded) setMsg('The route has not been set up yet. Please ask the admin.', 'warn');

    if (waitMarker) { map.removeLayer(waitMarker); waitMarker = null; }
    if (s.waiting) waitMarker = L.marker([s.waiting.lat, s.waiting.lng], { icon: PS.icon('\u270b', 'wait') }).addTo(map);

    const ul = $('vehicles'); ul.innerHTML = '';
    const ref = s.reference;
    if (!s.vehicles.length) ul.innerHTML = '<li class="muted">No jeepney is reporting its position right now.</li>';
    s.vehicles.forEach((v) => {
      let main;
      if (v.other_direction) main = 'Going the other direction';
      else if (!ref || ref.s == null) main = ref && ref.source === 'off_route' ? 'You are not on the route' : ref && ref.source === 'choose' ? 'Choose your direction to see the distance' : 'Allow location to see the distance';
      else if (v.passed) main = 'Already passed your location';
      else main = 'About ' + PS.fmtDist(v.distance_m) + ' away (may be off by up to ' + PS.fmtDist(v.error_bound_m) + ')';
      const li = document.createElement('li');
      li.className = v.passed ? 'passed' : '';
      li.innerHTML = '<strong>' + v.plate + '</strong>' + (v.full ? ' <span class="badge warn">Full</span>' : '') +
        (v.stale ? ' <span class="badge warn">Old position</span>' : '') +
        '<div>' + main + '</div><div class="muted">Position updated ' + PS.fmtAge(v.age_s) + '</div>';
      ul.appendChild(li);

      if (v.lat != null) {
        if (!vehMarkers[v.id]) vehMarkers[v.id] = L.marker([v.lat, v.lng], { icon: PS.icon('\ud83d\ude90', 'jeep') }).addTo(map);
        else vehMarkers[v.id].setLatLng([v.lat, v.lng]);
        // meter label above the jeepney: how far it is from the passenger
        const showDist = ref && ref.s != null && !v.passed && !v.other_direction && v.distance_m != null;
        PS.setDistLabel(vehMarkers[v.id], showDist ? PS.fmtDist(v.distance_m) : null, showDist && v.distance_m <= 100);
      }
    });
    Object.keys(vehMarkers).forEach((id) => { if (!s.vehicles.find((v) => String(v.id) === id)) { map.removeLayer(vehMarkers[id]); delete vehMarkers[id]; } });
  }

  async function tick() {
    clearTimeout(timer);
    try {
//12102026 start pat (direction)
      const q = PS.pos ? '?lat=' + PS.pos.lat + '&lng=' + PS.pos.lng + '&line=' + (lineVal() || '') : '';
//12102026 end pat
      const s = await PS.api('GET', '/api/passenger/state' + q);
      lastOk = Date.now(); setNet(true); render(s);
      localStorage.setItem('ps_pstate', JSON.stringify(s));
      $('updated').textContent = '';
    } catch (e) {
      setNet(false);
      if (!lastState) { try { const c = JSON.parse(localStorage.getItem('ps_pstate')); if (c) render(c); } catch (x) { /* none */ } }
      if (lastOk) $('updated').textContent = 'Last update ' + PS.fmtAge((Date.now() - lastOk) / 1000);
    }
//12102026 start pat (reliability)
    if (waiting && PS.pos && PS.pos.accuracy <= window.PS_PAGE.maxAcc) {
//12102026 end pat
      try {
//12102026 start pat (new spot)
        askMove(await PS.sendOrQueue('waiting', 'POST', '/api/waiting', body(PS.pos)));
//12102026 end pat
      } catch (e) { if (e.data && e.data.code === 'off_route') { waiting = false; setMsg(e.message, 'warn'); } }
    }
    queued();
    timer = setTimeout(tick, sync * 1000);
  }

  async function startWaiting() {
//12102026 start pat (direction)
    if (!lineVal()) { setMsg('Choose your direction first.', 'warn'); return; }
//12102026 end pat
    setMsg('Getting your position...');
    try {
      const p = await PS.getFreshPosition();
      const r = await PS.sendOrQueue('waiting', 'POST', '/api/waiting', body(p));
      waiting = true;
      setMsg(r.sent ? 'You are marked as waiting.' : 'No connection. Your waiting status will be sent when you are online.', r.sent ? 'ok' : 'warn');
      $('btn-wait').hidden = true; $('btn-cancel').hidden = false;
      tick();
    } catch (e) {
      setMsg(e.message, 'warn');
    }
  }

  async function cancelWaiting() {
    PS.dropQueued('waiting');
    try { await PS.api('DELETE', '/api/waiting'); } catch (e) { /* the server expires it if this fails */ }
    waiting = false;
    $('btn-wait').hidden = false; $('btn-cancel').hidden = true;
    setMsg('Waiting cancelled.', 'ok');
    tick();
  }

  document.addEventListener('DOMContentLoaded', async () => {
    const route = await PS.loadRoute();
    map = PS.makeMap('map', route);
    PS.startGps(onPos, (e) => { $('gps').textContent = 'No GPS'; setMsg(e.message || 'Location is not available. Please allow location access.', 'warn'); });
    $('btn-wait').addEventListener('click', startWaiting);
    $('btn-cancel').addEventListener('click', cancelWaiting);
//12102026 start pat (new spot)
    $('btn-keep').addEventListener('click', () => { keptAt = PS.pos; $('move-box').hidden = true; });
    $('btn-move').addEventListener('click', async () => {
      try {
        await PS.sendOrQueue('waiting', 'POST', '/api/waiting', body(PS.pos, { move: true }));
        keptAt = null; $('move-box').hidden = true; tick();
      } catch (e) { setMsg(e.message, 'warn'); }
    });
//12102026 end pat
    tick();
//12102026 start pat (reliability)
    const awake = () => { if (document.visibilityState === 'visible' && navigator.wakeLock) navigator.wakeLock.request('screen').catch(() => {}); };
    awake();
    document.addEventListener('visibilitychange', awake);
//12102026 end pat
  });
})();
