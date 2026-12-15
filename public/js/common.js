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

  // ---- language: Tagalog strings come from lang/fil.json (window.PS_LANG); English is the key itself ----
  PS.T = window.PS_LANG || {};
  // PS.t('About :dist away', { dist: '400 m' })
  PS.t = function (s, vars) {
    let r = PS.T[s] || s;
    if (vars) Object.keys(vars).forEach((k) => { r = r.split(':' + k).join(vars[k]); });
    return r;
  };

  // Keep the screen on while a page needs GPS (a locked phone stops location updates).
  // Safe to call many times: one lock, one listener. The browser drops the lock when the page is hidden,
  // so it is taken again when the page comes back. PS.releaseAwake() lets the screen sleep again.
  let wakeWanted = false, wakeLock = null, wakePending = false, wakeHooked = false;
  const takeWake = async () => {
    if (!wakeWanted || wakeLock || wakePending || !('wakeLock' in navigator) || document.visibilityState !== 'visible') return;
    wakePending = true;
    try {
      wakeLock = await navigator.wakeLock.request('screen');
      wakeLock.addEventListener('release', () => { wakeLock = null; });
      if (!wakeWanted) PS.releaseAwake();   // released while the request was pending
    } catch (e) { /* not available */ }
    finally { wakePending = false; }
  };
  PS.keepAwake = function () {
    wakeWanted = true;
    if (!wakeHooked) { wakeHooked = true; document.addEventListener('visibilitychange', takeWake); }
    takeWake();
  };
  PS.releaseAwake = function () {
    wakeWanted = false;
    if (wakeLock) { const l = wakeLock; wakeLock = null; l.release().catch(() => { /* already released */ }); }
  };

  // ---- API ---------------------------------------------------------------
  class ApiError extends Error {
    constructor(status, data) { super((data && data.message) || ('HTTP ' + status)); this.status = status; this.data = data; }
  }
  PS.ApiError = ApiError;

  // A 419 means the session (and its CSRF token) expired. Fetch a fresh token once and retry,
  // instead of reloading the page (a reload in the polling loop would throw away what the user was doing).
  let csrfRefresh = null;
  PS.refreshCsrf = function () {
    if (!csrfRefresh) {
      csrfRefresh = fetch(PS.url('/api/csrf'), { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' } })
        .then((r) => (r.ok ? r.json() : null))
        .then((d) => { if (d && d.token) { PS.csrf = d.token; const m = document.querySelector('meta[name="csrf-token"]'); if (m) m.content = d.token; return true; } return false; })
        .catch(() => false)
        .finally(() => { csrfRefresh = null; });
    }
    return csrfRefresh;
  };

  PS.api = async function (method, path, body, retried) {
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
    if (res.status === 419) {
      if (!retried && await PS.refreshCsrf()) return PS.api(method, path, body, true);
      throw new ApiError(419, { message: PS.t('Your session expired. Please reload the page.') });
    }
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
  PS.fmtAge = (s) => (s == null ? '-' : PS.t(s < 60 ? ':n s ago' : s < 3600 ? ':n min ago' : s < 86400 ? ':n h ago' : ':n days ago',
    { n: Math.round(s < 60 ? s : s < 3600 ? s / 60 : s < 86400 ? s / 3600 : s / 86400) }));

  // ---- GPS ----------------------------------------------------------------
  PS.pos = null;
  PS.fixListeners = [];
  PS.startGps = function (onPos, onErr) {
    if (!('geolocation' in navigator)) { onErr && onErr({ message: PS.t('This browser has no location support.') }); return; }
    navigator.geolocation.watchPosition((p) => {
      PS.pos = { lat: p.coords.latitude, lng: p.coords.longitude, accuracy: p.coords.accuracy, speed: p.coords.speed, ts: Date.now() };
      PS.fixListeners.forEach((fn) => { try { fn(PS.pos); } catch (e) { /* keep going */ } });
      onPos && onPos(PS.pos);
    }, (e) => onErr && onErr(e), { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
  };
  PS.getFreshPosition = () => new Promise((resolve, reject) => {
    if (!('geolocation' in navigator)) return reject(new Error(PS.t('This browser has no location support.')));
    navigator.geolocation.getCurrentPosition(
      (p) => resolve({ lat: p.coords.latitude, lng: p.coords.longitude, accuracy: p.coords.accuracy }),
      (e) => reject(new Error(PS.t(e.code === 1 ? 'Location permission was refused.' : 'Could not get your position.'))),
      { enableHighAccuracy: true, maximumAge: 0, timeout: 20000 });
  });

  // ---- feedback helpers (docs/DESIGN.md) ------------------------------------
  PS.netOk = true;
  PS.setNet = function (ok) {   // one chip: Online / Online - sending N / Offline - N saved
    if (ok !== undefined) PS.netOk = ok;
    const n = document.getElementById('net'); if (!n) return;
    const q = PS.queueSize();
    n.textContent = PS.netOk ? (q ? PS.t('Online \u00b7 sending :n', { n: q }) : PS.t('Online')) : (q ? PS.t('Offline \u00b7 :n saved', { n: q }) : PS.t('Offline'));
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
      ? PS.t('<b>This page must open with https.</b> Ask the admin for the secure link.')
      : PS.t('<b>Location is off.</b><ol class="steps"><li>Open your phone Settings and turn Location <b>On</b>.</li><li>Come back here, reload the page and tap <b>Allow</b>.</li></ol>');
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
  // Extra classes after the kind: "drop" (falls into place once), "live" (soft ring that pulses, for "you" and the nearest jeepney).
  PS.icon = (_legacy, cls) => {
    const kind = (cls || '').split(' ')[0];
    const me = kind === 'me';
    const size = me ? 22 : 38;
    return L.divIcon({ html: '<div class="pin ' + (cls || '') + '">' + (me ? '' : (PIN_SVG[kind] || PIN_SVG.wait)) + '</div>', className: '', iconSize: [size, size], iconAnchor: [size / 2, size / 2] });
  };

  // ---- "Add to home screen" (Android Chrome and Edge fire beforeinstallprompt; iPhone has no such event) ----
  PS.installEvt = null;
  const installBox = () => document.getElementById('install');
  const noInstall = () => { try { return localStorage.getItem('ps_noinstall') === '1'; } catch (e) { return false; } };
  window.addEventListener('beforeinstallprompt', (e) => {
    e.preventDefault();
    PS.installEvt = e;
    const box = installBox();
    if (box && !noInstall()) box.hidden = false;
  });
  window.addEventListener('appinstalled', () => { PS.installEvt = null; const box = installBox(); if (box) box.hidden = true; });
  document.addEventListener('click', async (e) => {
    const t = e.target.closest && e.target.closest('#btn-install, #btn-install-no');
    if (!t) return;
    const box = installBox();
    if (box) box.hidden = true;
    if (t.id === 'btn-install-no') { try { localStorage.setItem('ps_noinstall', '1'); } catch (x) { /* none */ } return; }
    if (PS.installEvt) { const ev = PS.installEvt; PS.installEvt = null; ev.prompt(); try { await ev.userChoice; } catch (x) { /* dismissed */ } }
  });

  // ---- motion (docs/DESIGN.md, Motion). Phones set to "reduce motion" get the end state at once. ----
  PS.calm = function () { return !!(window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches); };

  // Slide a map marker to its new position instead of jumping (about 0.8 s). A newer call replaces a running one.
  PS.glide = function (marker, ll, ms) {
    if (!marker) return;
    const to = L.latLng(ll);
    const from = marker.getLatLng();
    if (marker._psAnim) cancelAnimationFrame(marker._psAnim);
    // no animation for "reduce motion", hidden pages, or big jumps (> ~1 km: a new trip, not movement)
    if (PS.calm() || document.hidden || !from || from.distanceTo(to) > 1000) { marker.setLatLng(to); return; }
    const t0 = performance.now(), dur = ms || 800;
    const step = (now) => {
      const k = Math.min(1, (now - t0) / dur), e = 1 - Math.pow(1 - k, 3);   // ease-out
      marker.setLatLng([from.lat + (to.lat - from.lat) * e, from.lng + (to.lng - from.lng) * e]);
      marker._psAnim = k < 1 ? requestAnimationFrame(step) : null;
    };
    marker._psAnim = requestAnimationFrame(step);
  };

  // Count a number to its new value (about 0.4 s). fmt turns the number into text (default: whole number).
  PS.roll = function (el, to, fmt, ms) {
    if (!el) return;
    fmt = fmt || ((n) => String(Math.round(n)));
    const from = el._psVal;
    el._psVal = to;
    if (el._psAnim) cancelAnimationFrame(el._psAnim);
    if (from == null || to == null || from === to || PS.calm() || document.hidden) { el.textContent = to == null ? '-' : fmt(to); return; }
    const t0 = performance.now(), dur = ms || 400;
    const step = (now) => {
      const k = Math.min(1, (now - t0) / dur), e = 1 - Math.pow(1 - k, 3);
      el.textContent = fmt(k < 1 ? from + (to - from) * e : to);
      el._psAnim = k < 1 ? requestAnimationFrame(step) : null;
    };
    el._psAnim = requestAnimationFrame(step);
  };

  // Night mode for the driver screen: automatic from 6 pm to 6 am, unless the driver chose in the last 12 hours.
  PS.nightAuto = function () { const h = new Date().getHours(); return h >= 18 || h < 6; };
  PS.nightChoice = function () {
    try { const v = JSON.parse(localStorage.getItem('ps_night_choice') || 'null'); return v && Date.now() - v.t < 12 * 3600 * 1000 ? v.on : null; } catch (e) { return null; }
  };
  PS.setNight = function (on) {
    document.documentElement.classList.toggle('night', on);
    try { localStorage.setItem('ps_night_choice', JSON.stringify({ on: on, t: Date.now() })); } catch (e) { /* not available */ }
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
