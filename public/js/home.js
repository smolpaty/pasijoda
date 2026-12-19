/* Start screen, wide screens only (1024 px and up): a live route map beside the role choice.
   Phones never download the map library. Read-only: it shows the route and the jeepneys on it, nothing is sent. */
(function () {
  'use strict';
  const el = document.getElementById('homemap');
  if (!el || !window.matchMedia('(min-width: 1024px)').matches) return;

  const load = (tag, attrs) => new Promise((res, rej) => {
    const n = document.createElement(tag);
    Object.assign(n, attrs);
    n.onload = res; n.onerror = rej;
    document.head.appendChild(n);
  });

  const markers = {};
  async function refresh(map) {
    if (document.visibilityState === 'hidden') return;
    try {
      const s = await PS.api('GET', '/api/passenger/state');
      const seen = {};
      (s.vehicles || []).forEach((v) => {
        if (v.lat == null || v.lng == null) return;
        seen[v.id] = true;
        const icon = PS.icon('', v.stale ? 'jeep behind' : 'jeep');
        if (!markers[v.id]) markers[v.id] = L.marker([v.lat, v.lng], { icon, keyboard: false }).addTo(map);
        else markers[v.id].setLatLng([v.lat, v.lng]).setIcon(icon);
        PS.setDistLabel(markers[v.id], v.plate);
      });
      Object.keys(markers).forEach((id) => { if (!seen[id]) { map.removeLayer(markers[id]); delete markers[id]; } });
    } catch (e) { /* offline: keep the last positions */ }
  }

  (async function () {
    try {
      await load('link', { rel: 'stylesheet', href: el.dataset.css });
      await load('script', { src: el.dataset.js });
      const route = await PS.loadRoute();
      const map = PS.makeMap('homemap', route, { zoomControl: false });
      map.scrollWheelZoom.disable();   // scrolling the page must not zoom the map
      refresh(map);
      setInterval(() => refresh(map), 15000);
    } catch (e) {
      el.hidden = true;   // no map: the role choice still works
    }
  })();
})();
