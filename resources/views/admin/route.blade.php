@extends('layouts.app')
@section('title', 'Route')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    @include('admin._nav')
    <h2>Established route</h2>

    @php $loaded = collect($routes)->filter(fn ($r) => !$r->isEmpty()); @endphp
    @if ($loaded->isEmpty())
        <div class="card"><p>No route is loaded yet.</p></div>
    @else
        <div class="card">
            @foreach ($routes as $line => $r)
                @if (!$r->isEmpty())
                    <p style="margin:2px 0"><strong>Line {{ $line }} ({{ $names[$line] }}):</strong> {{ count($r->points()) }} points, {{ number_format($r->length(), 0) }} m (haversine, computed once at import).</p>
                @endif
            @endforeach
            <div id="map"></div>
        </div>
    @endif

    @if ($loop)
        <div class="card">
            <h3>One line is loaded: split it into two directions?</h3>
            <p class="muted">The loaded line looks like an out-and-back loop. Its turnaround is at point {{ $loop['k'] }}, <strong>{{ number_format($loop['lat'], 6) }}, {{ number_format($loop['lng'], 6) }}</strong> (check it on a map).
                Splitting makes line 1 ({{ $loop['a'] }} points) from the start to the turnaround and line 2 ({{ $loop['b'] }} points) back.</p>
            <form method="POST" action="{{ route('admin.route.split') }}">
                @csrf
                <button class="btn" type="submit" onclick="return confirm('Split the route at the turnaround? Active waiting indications will be closed.')">Split into two lines</button>
            </form>
        </div>
    @endif

    <div class="card">
        <h3>Direction names</h3>
        <form method="POST" action="{{ route('admin.route.names') }}">
            @csrf
            <label for="line1_name">Line 1</label>
            <input id="line1_name" name="line1_name" maxlength="40" value="{{ \App\Models\Setting::str('line1_name', '') }}" placeholder="{{ $names[1] }}">
            <label for="line2_name">Line 2</label>
            <input id="line2_name" name="line2_name" maxlength="40" value="{{ \App\Models\Setting::str('line2_name', '') }}" placeholder="{{ $names[2] }}">
            <p><button class="btn small" type="submit">Save names</button> <span class="muted">Empty = automatic name.</span></p>
        </form>
    </div>

    <div class="card">
        <h3>Import a route</h3>
        <p class="muted">
            Paste a GeoJSON <strong>LineString</strong> (coordinates as [longitude, latitude]) or upload a .geojson file, or paste one <code>latitude,longitude</code> pair per line.
            Choose where it goes. Importing cancels active waiting indications and clears jeepney route positions.
        </p>
        <form method="POST" action="{{ route('admin.route.import') }}" enctype="multipart/form-data">
            @csrf
            <label for="target">This file is</label>
            <select id="target" name="target">
                <option value="1">Line 1 (one direction)</option>
                <option value="2">Line 2 (the other direction)</option>
                <option value="loop">One out-and-back line: split it at the turnaround</option>
            </select>
            <label for="file">GeoJSON file</label>
            <input id="file" type="file" name="file" accept=".geojson,.json,.txt">
            <label for="geojson">Or paste the route</label>
            <textarea id="geojson" name="geojson" placeholder='{"type":"LineString","coordinates":[[120.9367,14.3294],[120.9440,14.3260]]}'></textarea>
            @error('geojson') <p style="color:#b00020">{{ $message }}</p> @enderror
            <p><button class="btn" type="submit" onclick="return confirm('Import this route?')">Import route</button></p>
        </form>
    </div>
@endsection

@if ($loaded->isNotEmpty())
@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            var lines = @json(collect($routes)->map(fn ($r) => array_map(fn ($p) => [$p['lat'], $p['lng']], $r->points()))->all());
            var colors = { 1: '#1f3a5f', 2: '#c0392b' };
            var map = L.map('map', { inertia: false, maxBoundsViscosity: 1.0 });
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
            var bounds = null;
            Object.keys(lines).forEach(function (k) {
                if (!lines[k].length) { return; }
                var pl = L.polyline(lines[k], { color: colors[k] || '#555', weight: k == 2 ? 3 : 5, opacity: 0.85 }).addTo(map);
                bounds = bounds ? bounds.extend(pl.getBounds()) : pl.getBounds();
            });
            map.fitBounds(bounds, { padding: [30, 30] });
            map.setMaxBounds(bounds.pad(0.1));
            map.setMinZoom(map.getZoom());
        })();
    </script>
@endpush
@endif
