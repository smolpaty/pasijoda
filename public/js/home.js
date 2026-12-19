/* Start screen: a live map of the route with the jeepneys on it now. Read-only: nothing is sent.
   Wide screens (1024 px and up): a large map beside the role choice. Phones: a small fixed map in the card
   above the choices (the commuter screen opened next reuses the same map files and tiles). */
(function () {
  'use strict';
  const big = document.getElementById('homemap');
  if (!big) return;
  const wide = window.matchMedia('(min-width: 1024px)').matches;
  const el = wide ? big : document.getElementById('stripmap');
  const card = document.getElementById('routestrip');
  const cap = document.getElementById('rs-cap');
  if (!el) return;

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
      let live = 0;
      (s.vehicles || []).forEach((v) => {
        if (v.lat == null || v.lng == null) return;
        seen[v.id] = true;
        if (!v.stale) live++;
        const icon = PS.icon('', v.stale ? 'jeep behind' : 'jeep');
        if (!markers[v.id]) markers[v.id] = L.marker([v.lat, v.lng], { icon, keyboard: false, interactive: wide }).addTo(map);
        else markers[v.id].setLatLng([v.lat, v.lng]).setIcon(icon);
        if (wide) PS.setDistLabel(markers[v.id], v.plate);
      });
      Object.keys(markers).forEach((id) => { if (!seen[id]) { map.removeLayer(markers[id]); delete markers[id]; } });
      if (cap) {
        cap.className = 'rs-cap' + (live ? ' on' : '');
        cap.textContent = live ? PS.t(live === 1 ? ':count jeepney on the route now' : ':count jeepneys on the route now', { count: live }) : PS.t('No jeepney is on the route right now');
      }
    } catch (e) { /* offline: keep the last positions */ }
  }

  (async function () {
    try {
      await load('link', { rel: 'stylesheet', href: big.dataset.css });
      await load('script', { src: big.dataset.js });
      const route = await PS.loadRoute();
      const map = PS.makeMap(el.id, route, { zoomControl: false });
      map.scrollWheelZoom.disable();   // scrolling the page must not zoom the map
      if (!wide) {   // phones: a picture of the route, not a second map to fiddle with; the page scrolls normally over it
        ['dragging', 'touchZoom', 'doubleClickZoom', 'boxZoom', 'keyboard'].forEach((h) => { if (map[h]) map[h].disable(); });
        if (map.tap) map.tap.disable();
      }
      refresh(map);
      setInterval(() => refresh(map), 15000);
    } catch (e) {
      (wide ? big : card).hidden = true;   // no map: the role choice still works
    }
  })();
})();
