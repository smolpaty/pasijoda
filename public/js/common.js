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

PS.LINE_COLORS = { 1: '#1f3a5f', 2: '#c0392b' };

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

  PS.icon = (emoji, cls) => L.divIcon({ html: '<div class="pin ' + (cls || '') + '">' + emoji + '</div>', className: '', iconSize: [34, 34], iconAnchor: [17, 17] });
})();
