/* Shared helpers: API calls, offline queue, GPS, map. */
(function () {
  const meta = (n) => (document.querySelector('meta[name="' + n + '"]') || {}).content || '';
  const PS = (window.PS = {});
  PS.base = meta('base-url').replace(/\/$/, '');
  PS.csrf = meta('csrf-token');
  PS.url = (p) => PS.base + p;

  // ---- guest identity: random token kept in this browser -----------------
  PS.guestToken = function () {
    let t = localStorage.getItem('ps_guest');
    if (!t) {
      t = (window.crypto && crypto.randomUUID) ? crypto.randomUUID()
        : 'g-' + Math.random().toString(36).slice(2) + Date.now().toString(36) + Math.random().toString(36).slice(2);
      localStorage.setItem('ps_guest', t);
    }
    return t;
  };

  PS.uid = function (prefix) {
    return (prefix || 'u') + '-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 10);
  };

  // On logout, remove everything this app stored on the phone (queue, route copy, cached state, guest token).
  PS.clearLocal = function () {
    try { Object.keys(localStorage).filter((k) => k.indexOf('ps_') === 0).forEach((k) => localStorage.removeItem(k)); } catch (e) { /* none */ }
    try { if (window.caches) caches.keys().then((ks) => ks.filter((k) => k.indexOf('ps-runtime') === 0).forEach((k) => caches.delete(k))); } catch (e) { /* none */ }
  };
  document.addEventListener('submit', (e) => {
    const f = e.target;
    if (f && f.action && /\/logout\/?$/.test(f.action)) PS.clearLocal();
  });

  // Keep the screen on while a page needs GPS (a locked phone stops location updates).
  PS.keepAwake = function () {
    const go = async () => { try { if ('wakeLock' in navigator) await navigator.wakeLock.request('screen'); } catch (e) { /* not available */ } };
    go();
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') go(); });
  };

  // ---- API ---------------------------------------------------------------
  class ApiError extends Error {
    constructor(status, data) { super((data && data.message) || ('HTTP ' + status)); this.status = status; this.data = data; }
  }
  PS.ApiError = ApiError;

  PS.api = async function (method, path, body) {
    const opts = {
      method, credentials: 'same-origin',
      headers: { Accept: 'application/json', 'X-CSRF-TOKEN': PS.csrf, 'X-Requested-With': 'XMLHttpRequest', 'X-Guest-Token': PS.guestToken() },
    };
    if (body !== undefined) { opts.headers['Content-Type'] = 'application/json'; opts.body = JSON.stringify(body); }
    let res;
    try { res = await fetch(PS.url(path), opts); }
    catch (e) { const err = new Error('network'); err.network = true; throw err; }
    let data = null;
    try { data = await res.json(); } catch (e) { /* no body */ }
    if (res.status === 419) { location.reload(); }
    if (!res.ok) throw new ApiError(res.status, data);
    return data;
  };

  // ---- offline queue: latest request per key is kept and re-sent ----------
  const QKEY = 'ps_queue';
  const loadQ = () => { try { return JSON.parse(localStorage.getItem(QKEY) || '{}'); } catch (e) { return {}; } };
  const saveQ = (q) => localStorage.setItem(QKEY, JSON.stringify(q));
  PS.queueSize = () => Object.keys(loadQ()).length;
  PS.hasQueued = (key) => !!loadQ()[key];
  PS.dropQueued = (key) => { const q = loadQ(); delete q[key]; saveQ(q); };

  PS.sendOrQueue = async function (key, method, path, body) {
    try {
      const data = await PS.api(method, path, body);
      PS.dropQueued(key);
      return { sent: true, data };
    } catch (e) {
      if (e.network) {
        const q = loadQ();
        q[key] = { method, path, body, ts: Date.now() };
        saveQ(q);
        return { sent: false, queued: true };
      }
      PS.dropQueued(key); // a rejected request would never succeed; do not keep it
      throw e;
    }
  };

  PS.flush = async function () {
    const q = loadQ();
    for (const [k, item] of Object.entries(q)) {
      try { await PS.api(item.method, item.path, item.body); PS.dropQueued(k); }
      catch (e) { if (e.network) break; PS.dropQueued(k); }
    }
  };
  setInterval(() => { if (PS.queueSize()) PS.flush(); }, 5000);
  window.addEventListener('online', () => PS.flush());

  // ---- formatting ---------------------------------------------------------
  PS.fmtDist = (m) => (m == null ? '-' : (m < 1000 ? Math.round(m) + ' m' : (m / 1000).toFixed(2) + ' km'));
  PS.fmtAge = (s) => (s == null ? '-' : s < 60 ? Math.round(s) + ' s ago' : s < 3600 ? Math.round(s / 60) + ' min ago' : s < 86400 ? Math.round(s / 3600) + ' h ago' : Math.round(s / 86400) + ' days ago');

  // ---- GPS ----------------------------------------------------------------
  PS.pos = null;
  PS.fixListeners = [];
  PS.startGps = function (onPos, onErr) {
    if (!('geolocation' in navigator)) { onErr && onErr({ message: 'This browser has no location support.' }); return; }
    navigator.geolocation.watchPosition((p) => {
      PS.pos = { lat: p.coords.latitude, lng: p.coords.longitude, accuracy: p.coords.accuracy, speed: p.coords.speed, ts: Date.now() };
      PS.fixListeners.forEach((fn) => { try { fn(PS.pos); } catch (e) { /* keep going */ } });
      onPos && onPos(PS.pos);
    }, (e) => onErr && onErr(e), { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
  };
  PS.getFreshPosition = () => new Promise((resolve, reject) => {
    if (!('geolocation' in navigator)) return reject(new Error('This browser has no location support.'));
    navigator.geolocation.getCurrentPosition(
      (p) => resolve({ lat: p.coords.latitude, lng: p.coords.longitude, accuracy: p.coords.accuracy }),
      (e) => reject(new Error(e.code === 1 ? 'Location permission was refused.' : 'Could not get your position.')),
      { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
  });

  // ---- feedback helpers (docs/DESIGN.md) ------------------------------------
  PS.netOk = true;
  PS.setNet = function (ok) {   // one chip: Online / Online - sending N / Offline - N saved
    if (ok !== undefined) PS.netOk = ok;
    const n = document.getElementById('net'); if (!n) return;
    const q = PS.queueSize();
    n.textContent = PS.netOk ? (q ? 'Online \u00b7 sending ' + q : 'Online') : (q ? 'Offline \u00b7 ' + q + ' saved' : 'Offline');
    n.className = 'badge ' + (PS.netOk && !q ? 'ok' : 'warn');
  };
  PS.bump = function (el, cls) {   // one short pulse; restarts if already running
    if (!el) return; cls = cls || 'bump';
    el.classList.remove(cls); void el.offsetWidth; el.classList.add(cls);
  };
  PS.gpsHelp = function (el, err) {   // plain two-step help when location is off; err null hides it
    if (!el) return;
    if (!err) { el.hidden = true; return; }
    el.innerHTML = window.isSecureContext === false
      ? '<b>This page must open with https.</b> Ask the admin for the secure link.'
      : '<b>Location is off.</b><ol class="steps"><li>Open your phone Settings and turn Location <b>On</b>.</li><li>Come back here, reload the page and tap <b>Allow</b>.</li></ol>';
    el.hidden = false;
  };

  // ---- route + map --------------------------------------------------------
  PS.loadRoute = async function () {
    try {
      const r = await PS.api('GET', '/api/route');
      localStorage.setItem('ps_route', JSON.stringify(r));
      return r;
    } catch (e) {
      try { return JSON.parse(localStorage.getItem('ps_route')); } catch (x) { return null; }
    }
  };

PS.LINE_COLORS = { 1: '#0b6b63', 2: '#6a4fb3' };   // same as --line1 / --line2 in app.css

PS.makeMap = function (elId, route) {
  const center = (route && route.center) || [14.3294, 120.9367];
  const map = L.map(elId, { zoomControl: true, inertia: false, maxBoundsViscosity: 1.0 }).setView(center, 15);

  L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19, attribution: '&copy; OpenStreetMap contributors',
  }).addTo(map);

  const lines = (route && route.loaded && route.lines) ? route.lines.filter((l) => l.points.length > 1) : [];
  if (lines.length) {
    let bounds = null;
    lines.forEach((l) => {
      const pl = L.polyline(l.points, { color: PS.LINE_COLORS[l.line] || '#555', weight: l.line === 2 ? 4 : 6, opacity: 0.8 })
        .bindTooltip(l.name, { sticky: true }).addTo(map);
      bounds = bounds ? bounds.extend(pl.getBounds()) : pl.getBounds();
    });
    bounds = bounds.pad(0.05);
    const fit = () => {
      map.invalidateSize();
      map.fitBounds(bounds, { animate: false });
      map.setMinZoom(map.getZoom() - 2);
      map.setMaxBounds(bounds);
    };
    fit();
    setTimeout(fit, 250);
  }
  return map;
};

  // Distance label floating above a marker (e.g. "120 m"). Pass null/'' to remove it.
  PS.setDistLabel = function (marker, text, near) {
    if (!marker) return;
    if (!text) { if (marker.getTooltip()) marker.unbindTooltip(); return; }
    const cls = 'dist-tip' + (near ? ' near' : '');
    const tip = marker.getTooltip();
    if (tip) { tip.setContent(text); tip.options.className = cls; if (tip._container) tip._container.className = tip._container.className.replace(/\bdist-tip( near)?\b/, cls); }
    else marker.bindTooltip(text, { permanent: true, direction: 'top', offset: [0, -18], className: cls, opacity: 1 });
  };

  // Map pins are small inline SVGs (no emoji fonts, no images). cls: jeep | wait | behind | me. The first argument is kept for old callers.
  const PIN_SVG = {
    jeep: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="13" rx="2"/><path d="M3 11h18M7 20v-3M17 20v-3"/></svg>',
    wait: '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-6.2-7-11a7 7 0 0114 0c0 4.8-7 11-7 11z"/><circle cx="12" cy="10" r="2.5"/></svg>',
  };
  PS.icon = (_legacy, cls) => {
    const kind = (cls || '').split(' ')[0];
    const me = kind === 'me';
    const size = me ? 22 : 38;
    return L.divIcon({ html: '<div class="pin ' + (cls || '') + '">' + (me ? '' : (PIN_SVG[kind] || PIN_SVG.wait)) + '</div>', className: '', iconSize: [size, size], iconAnchor: [size / 2, size / 2] });
  };

  // ---- feedback: every press shows a result -------------------------------
  PS.buzz = (ms) => { try { if (navigator.vibrate) navigator.vibrate(ms || 30); } catch (e) { /* not available */ } };
  // Runs fn() while the button shows a spinner and cannot be pressed twice. The button is restored afterwards.
  PS.busy = async function (btn, fn, label) {
    if (!btn || btn.classList.contains('busy')) return;
    const html = btn.innerHTML;
    btn.classList.add('busy');
    btn.setAttribute('aria-busy', 'true');
    if (label) btn.textContent = label;
    PS.buzz(20);
    try { return await fn(); }
    finally { btn.classList.remove('busy'); btn.removeAttribute('aria-busy'); btn.innerHTML = html; }
  };
})();
