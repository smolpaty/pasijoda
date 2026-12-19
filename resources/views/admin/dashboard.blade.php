@extends('layouts.app')
@section('title', 'Admin')

@push('head')
    @include('partials.leaflet', ['part' => 'css', 'cluster' => false])
@endpush

@section('content')
    <h2>Dashboard</h2>
    @php $anyRoute = false; foreach ($routes as $r) { if (!$r->isEmpty()) { $anyRoute = true; } } @endphp
    @if ($pending > 0 || !$anyRoute)
        <div class="card needs">
            <h3>Needs you</h3>
            <ul class="list">
                @if ($pending > 0)
                    <li><span class="badge warn">{{ $pending }}</span> {{ $pending === 1 ? 'driver is' : 'drivers are' }} waiting for approval. <a href="{{ route('admin.drivers') }}">Open Drivers</a></li>
                @endif
                @unless ($anyRoute)
                    <li><span class="badge bad">!</span> No route is loaded. <a href="{{ route('admin.route') }}">Import the route</a></li>
                @endunless
            </ul>
        </div>
    @endif

    <div class="grid stats">
        <div class="card stat"><div class="n" id="live-waiting">{{ $active }}</div><div class="muted">Waiting passengers now</div></div>
        <a class="card stat link" href="{{ route('admin.vehicles') }}"><div class="n">{{ $vehicles }}</div><div class="muted">Jeepneys</div></a>
        <a class="card stat link" href="{{ route('admin.drivers') }}"><div class="n">{{ $drivers }}</div><div class="muted">Drivers</div></a>
        <a class="card stat link" href="{{ route('admin.stops') }}"><div class="n">{{ $stops }}</div><div class="muted">Logged stops</div></a>
        <a class="card stat link" href="{{ route('admin.sus') }}"><div class="n">{{ $sus }}</div><div class="muted">SUS responses</div></a>
    </div>

    <div class="card">
        <div class="row" style="justify-content:space-between">
            <h3 class="mb0">Live map</h3>
            <span class="muted"><span class="livedot" aria-hidden="true"></span> <span id="live-info">Loading...</span></span>
        </div>
        <div id="map" class="livemap" role="application" aria-label="Live map of jeepneys and waiting passengers"></div>
        <p class="muted mb0">Jeepneys (square pins, plate and passengers on board) and waiting passengers (round pins). Updates every 10 seconds. Faded pins have an old position.</p>
    </div>

    <div class="card">
        <h3>Established route</h3>
        @php $any = false; @endphp
        @foreach ($routes as $line => $r)
            @if (!$r->isEmpty())
                @php $any = true; @endphp
                <p>Line {{ $line }} ({{ $names[$line] }}): {{ count($r->points()) }} points, {{ number_format($r->length(), 0) }} m long.</p>
            @endif
        @endforeach
        @if (!$any)
            <p class="muted">None loaded yet.</p>
        @endif
    </div>
@endsection

@push('scripts')
    @include('partials.leaflet', ['part' => 'js', 'cluster' => false])
    <script>
    (function () {
      var map, jeeps = {}, waits = {}, timer = null;
      function sync(items, store, make, update) {
        var seen = {};
        items.forEach(function (it) { seen[it.id] = 1; if (!store[it.id]) store[it.id] = make(it).addTo(map); else update(store[it.id], it); });
        Object.keys(store).forEach(function (id) { if (!seen[id]) { map.removeLayer(store[id]); delete store[id]; } });
      }
      // phones: labels show on tap (plate only), so nearby jeepneys do not cover each other; wider screens keep plate and count always visible
      function lab(v) { return window.matchMedia('(max-width: 600px)').matches ? v.plate : v.plate + ' · ' + v.on_board + '/' + v.capacity; }
      async function tick() {
        clearTimeout(timer);
        try {
          var d = await PS.api('GET', '/admin/live');
          sync(d.vehicles, jeeps, function (v) {
            return L.marker([v.lat, v.lng], { icon: PS.icon('', 'jeep'), zIndexOffset: 1000 })   // jeepneys above waiting pins
              .bindTooltip(lab(v), { permanent: !window.matchMedia('(max-width: 600px)').matches, direction: 'top', offset: [0, -18], className: 'dist-tip' });
          }, function (m, v) { PS.glide(m, [v.lat, v.lng]); m.setTooltipContent(lab(v)); });
          Object.keys(jeeps).forEach(function (id) {
            var v = d.vehicles.find(function (x) { return String(x.id) === id; }), el = jeeps[id].getElement();
            if (v && el) el.classList.toggle('stale', v.stale);
          });
          sync(d.waiting, waits, function (w) { return L.marker([w.lat, w.lng], { icon: PS.icon('', 'wait drop') }); }, function (m, w) { m.setLatLng([w.lat, w.lng]); });
          PS.roll(document.getElementById('live-waiting'), d.waiting.length);
          var nLive = d.vehicles.filter(function (v) { return !v.stale; }).length;
          document.getElementById('live-info').textContent = nLive + (nLive === 1 ? ' jeepney' : ' jeepneys') + ' live, ' + d.waiting.length + ' waiting';
        } catch (e) {
          document.getElementById('live-info').textContent = e.network ? 'Offline' : 'Could not load';
        }
        if (!document.hidden) timer = setTimeout(tick, 10000);
      }
      document.addEventListener('DOMContentLoaded', async function () {
        map = PS.makeMap('map', await PS.loadRoute());
        document.addEventListener('visibilitychange', function () { if (!document.hidden) tick(); });
        tick();
      });
    })();
    </script>
@endpush
