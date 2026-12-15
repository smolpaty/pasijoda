/* Passenger interface: waiting indication, pickup detection prompts and jeepney distance display. */
(function () {
  const $ = (id) => document.getElementById(id);
  const sync = (window.PS_PAGE && window.PS_PAGE.syncInterval) || 10;
  let map, meMarker, meCircle, waitMarker, vehMarkers = {};
  let waiting = false, lastState = null, lastOk = null, timer = null;
  let fixBuf = [], maxAcc = 40, chosenLine = null, linesBuilt = '';

  try { chosenLine = parseInt(localStorage.getItem('ps_line'), 10) || null; } catch (e) { /* none */ }

  const iso = (ms) => new Date(ms).toISOString();
  let msgT = null;
  // fade = true: a success message from a button press clears itself after 4 s. State messages stay.
  const setMsg = (t, kind, fade) => {
    const m = $('msg'); clearTimeout(msgT);
    m.textContent = t || ''; m.className = 'msg ' + (kind || '');
    if (fade && t) msgT = setTimeout(() => { m.classList.add('fade'); msgT = setTimeout(() => { m.textContent = ''; m.className = 'msg'; }, 200); }, 4000);
  };
  const setNet = (ok) => PS.setNet(ok);
  const queued = () => PS.setNet();

  function onPos(p) {
    $('gps').textContent = 'GPS ±' + Math.round(p.accuracy) + ' m'; PS.gpsHelp($('gps-help'), null);
    if (map) {
      const ll = [p.lat, p.lng];
      if (!meMarker) { meMarker = L.marker(ll, { icon: PS.icon('🧍', 'me') }).addTo(map); meCircle = L.circle(ll, { radius: p.accuracy, weight: 1, opacity: 0.4 }).addTo(map); }
      else { meMarker.setLatLng(ll); meCircle.setLatLng(ll).setRadius(p.accuracy); }
    }
    // While waiting, about one fix per second goes into the next batch. Poor fixes are not used.
    if (waiting && p.accuracy != null && p.accuracy <= maxAcc) {
      fixBuf.push({ lat: p.lat, lng: p.lng, accuracy: p.accuracy, t: iso(p.ts) });
      if (fixBuf.length > 600) fixBuf.splice(0, fixBuf.length - 600);
    }
  }

  function buildLines(s) {
    const key = JSON.stringify(s.lines || {});
    if (key === linesBuilt) return;
    linesBuilt = key;
    const sel = $('line');
    sel.innerHTML = '';
    const auto = document.createElement('option');
    auto.value = ''; auto.textContent = 'Direction: automatic';
    sel.appendChild(auto);
    Object.keys(s.lines || {}).forEach((k) => {
      const o = document.createElement('option');
      o.value = k; o.textContent = 'Going ' + s.lines[k].replace(/^Toward /, 'toward ');
      sel.appendChild(o);
    });
    sel.value = chosenLine ? String(chosenLine) : '';
  }

  function closedText(c) {
    if (c.reason === 'boarded') return 'You were marked as picked up' + (c.confidence === 'probable' ? ' (probably).' : '.') + ' Waiting is finished.';
    if (c.reason === 'left') return 'It looks like you left the stop, so your waiting was closed.';
    return 'Your waiting expired because no update was received for a while. Tap the button again if you are still waiting.';
  }

  function render(s) {
    lastState = s;
    maxAcc = s.max_accuracy_m || maxAcc;
    buildLines(s);
    waiting = !!s.waiting || PS.hasQueued('waiting-start');
    $('btn-wait').hidden = waiting;
    $('btn-cancel').hidden = !waiting;
    $('btn-pickedup').hidden = !s.waiting;
    $('line').disabled = !!s.waiting;
    $('wait-info').textContent = waiting
      ? (s.waiting ? 'You are marked as waiting. The jeepney driver can see you. Keep this page open.' : 'Your waiting status is saved on your phone and will be sent when you are online.')
      : 'Tap the button when you are waiting for a PASIJODA jeepney.';

    $('board-ask').hidden = !s.ask_board;
    if (s.closed && !waiting) { setMsg(closedText(s.closed), s.closed.reason === 'expired' ? 'warn' : 'ok'); }
    if (!s.route_loaded) setMsg('The route has not been set up yet. Please ask the admin.', 'warn');

    if (waitMarker) { map.removeLayer(waitMarker); waitMarker = null; }
    if (s.waiting) waitMarker = L.marker([s.waiting.lat, s.waiting.lng], { icon: PS.icon('✋', 'wait') }).addTo(map);

    const ul = $('vehicles'); ul.innerHTML = '';
    const ref = s.reference;
    if (!s.vehicles.length) ul.innerHTML = '<li class="muted">No jeepney is reporting its position right now.</li>';
    s.vehicles.forEach((v) => {
      let main;
      if (!ref || ref.s == null) main = ref && ref.source === 'off_route' ? 'You are not on the route' : 'Allow location to see the distance';
      else if (!v.direction_known) main = 'Its direction is not known yet';
      else if (!v.same_direction) main = 'Going the other way';
      else if (v.passed) main = 'Already passed your location';
      else main = 'About ' + PS.fmtDist(v.distance_m) + ' away (may be off by up to ' + PS.fmtDist(v.error_bound_m) + ')';
      const li = document.createElement('li');
      li.className = (v.passed || (v.direction_known && !v.same_direction)) ? 'passed' : '';
      li.innerHTML = '<strong>' + v.plate + '</strong>' + (v.full ? ' <span class="badge warn">Full</span>' : '') +
        (v.stale ? ' <span class="badge warn">Old position</span>' : '') +
        '<div>' + main + '</div><div class="muted">Position updated ' + PS.fmtAge(v.age_s) + '</div>';
      ul.appendChild(li);

      if (v.lat != null) {
        if (!vehMarkers[v.id]) vehMarkers[v.id] = L.marker([v.lat, v.lng], { icon: PS.icon('🚐', 'jeep') }).addTo(map);
        else vehMarkers[v.id].setLatLng([v.lat, v.lng]);
        const showDist = ref && ref.s != null && v.same_direction && !v.passed && v.distance_m != null;
        PS.setDistLabel(vehMarkers[v.id], showDist ? PS.fmtDist(v.distance_m) : null, showDist && v.distance_m <= 100);
      }
    });
    Object.keys(vehMarkers).forEach((id) => { if (!s.vehicles.find((v) => String(v.id) === id)) { map.removeLayer(vehMarkers[id]); delete vehMarkers[id]; } });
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

  async function tick() {
    clearTimeout(timer);
    await sendHeartbeat();
    try {
      let q = '';
      if (PS.pos) q = '?lat=' + PS.pos.lat + '&lng=' + PS.pos.lng + (chosenLine ? '&line=' + chosenLine : '');
      else if (chosenLine) q = '?line=' + chosenLine;
      const s = await PS.api('GET', '/api/passenger/state' + q);
      lastOk = Date.now(); setNet(true); render(s);
      try { localStorage.setItem('ps_pstate', JSON.stringify(s)); } catch (e) { /* full */ }
      $('updated').textContent = '';
    } catch (e) {
      setNet(false);
      if (!lastState) { try { const c = JSON.parse(localStorage.getItem('ps_pstate')); if (c) render(c); } catch (x) { /* none */ } }
      if (lastOk) $('updated').textContent = 'Last update ' + PS.fmtAge((Date.now() - lastOk) / 1000);
    }
    queued();
    timer = setTimeout(tick, sync * 1000);
  }

  async function startWaiting(confirmMove) {
    setMsg('Getting your position...');
    try {
      const p = await PS.getFreshPosition();
      const body = { lat: p.lat, lng: p.lng, accuracy: p.accuracy, client_time: new Date().toISOString() };
      if (chosenLine) body.line = chosenLine;
      if (confirmMove) body.confirm_move = true;
      const r = await PS.sendOrQueue('waiting-start', 'POST', '/api/waiting', body);
      waiting = true;
      fixBuf = [];
      PS.keepAwake();
      setMsg(r.sent ? 'You are marked as waiting.' : 'No connection. Your waiting status will be sent when you are online.', r.sent ? 'ok' : 'warn', r.sent);
      PS.buzz(60);
      $('btn-wait').hidden = true; $('btn-cancel').hidden = false;
      tick();
    } catch (e) {
      const code = e.data && e.data.code;
      if (code === 'confirm_move') {
        if (window.confirm(e.message)) return startWaiting(true);
        setMsg('Your waiting pin stays where it was.', '');
        return;
      }
      if (code === 'off_route') setMsg('You are not on the established route, so you cannot be marked as waiting here.', 'warn');
      else setMsg(e.message, 'warn');
    }
  }

  async function cancelWaiting() {
    PS.dropQueued('waiting-start');
    try { await PS.api('DELETE', '/api/waiting'); } catch (e) { /* the server expires it if this fails */ }
    waiting = false; fixBuf = [];
    $('btn-wait').hidden = false; $('btn-cancel').hidden = true;
    setMsg('Waiting cancelled.', 'ok', true);
    tick();
  }

  async function pickedUp() {
    try {
      await PS.api('POST', '/api/waiting/picked-up');
      waiting = false; fixBuf = [];
      setMsg('Thank you. You are marked as picked up.', 'ok', true);
    } catch (e) { setMsg(e.network ? 'No connection. Try again when online.' : e.message, 'warn'); }
    tick();
  }

  async function stillWaiting() {
    $('board-ask').hidden = true;
    try { await PS.api('POST', '/api/waiting/still-waiting'); } catch (e) { /* ignore */ }
  }

  document.addEventListener('DOMContentLoaded', async () => {
    const route = await PS.loadRoute();
    map = PS.makeMap('map', route);
    PS.startGps(onPos, (e) => { $('gps').textContent = 'No GPS'; PS.gpsHelp($('gps-help'), e || {}); });
    $('btn-wait').addEventListener('click', () => PS.busy($('btn-wait'), () => startWaiting(false), 'Sending...'));
    $('btn-cancel').addEventListener('click', () => PS.busy($('btn-cancel'), cancelWaiting, 'Cancelling...'));
    $('btn-pickedup').addEventListener('click', () => PS.busy($('btn-pickedup'), pickedUp, 'Sending...'));
    $('btn-board-yes').addEventListener('click', () => PS.busy($('btn-board-yes'), pickedUp));
    $('btn-board-no').addEventListener('click', () => PS.busy($('btn-board-no'), stillWaiting));
    $('line').addEventListener('change', (e) => {
      chosenLine = parseInt(e.target.value, 10) || null;
      try { if (chosenLine) localStorage.setItem('ps_line', String(chosenLine)); else localStorage.removeItem('ps_line'); } catch (x) { /* none */ }
      tick();
    });
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible' && waiting) PS.keepAwake(); });
    tick();
  });
})();
