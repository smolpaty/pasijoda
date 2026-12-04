@extends('layouts.app')
@section('title', 'Route')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    @include('admin._nav')
    <h2>Established route</h2>

    @if ($route->isEmpty())
        <div class="card"><p>No route is loaded yet.</p></div>
    @else
        <div class="card">
            <p>{{ count($route->points()) }} points, {{ number_format($route->length(), 1) }} m long (haversine, computed once at import).</p>
            <div id="map"></div>
        </div>
    @endif

    <div class="card">
        <h3>Import the route</h3>
        <p class="muted">
            Paste a GeoJSON <strong>LineString</strong> (coordinates as [longitude, latitude]) or upload a .geojson file.
            You can also paste one <code>latitude,longitude</code> pair per line.
            Importing replaces the current route, cancels active waiting indications and clears jeepney route positions.
        </p>
        <form method="POST" action="{{ route('admin.route.import') }}" enctype="multipart/form-data">
            @csrf
            <label for="file">GeoJSON file</label>
            <input id="file" type="file" name="file" accept=".geojson,.json,.txt">
            <label for="geojson">Or paste the route</label>
            <textarea id="geojson" name="geojson" placeholder='{"type":"LineString","coordinates":[[120.9367,14.3294],[120.9440,14.3260]]}'></textarea>
            <p><button class="btn" type="submit" onclick="return confirm('Replace the current route?')">Import route</button></p>
        </form>
    </div>
@endsection

@if (!$route->isEmpty())
@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            var pts = @json(array_map(fn ($p) => [$p['lat'], $p['lng']], $route->points()));

            var map = L.map('map', {
                inertia: false,            // titigil agad kapag binitawan mo
                maxBoundsViscosity: 1.0    // hindi makakalabas sa hangganan
            });
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            var line = L.polyline(pts, { color: '#1f3a5f', weight: 5 }).addTo(map);
            var bounds = line.getBounds();

            map.fitBounds(bounds, { padding: [30, 30] });
            map.setMaxBounds(bounds.pad(0.1));   // kaunting palugit sa paligid ng route
            map.setMinZoom(map.getZoom());       // hindi makaka-zoom out nang lampas sa buong route
        })();
    </script>
@endpush
@endif  
