@extends('layouts.app')
@section('title', 'Route')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    @include('admin._nav')
    <h2>Established route</h2>

{{--12102026 start pat (lines)--}}
    @if (!$routes)
        <div class="card"><p>No route is loaded yet.</p></div>
    @else
        <div class="card">
            @foreach ($routes as $n => $route)
                <p><strong style="color:{{ $n === 1 ? '#1f3a5f' : '#c2410c' }}">{{ config('pickup.line_names.' . $n) }}</strong>: {{ count($route->points()) }} points, {{ number_format($route->length(), 1) }} m.</p>
            @endforeach
            <div id="map"></div>
        </div>
    @endif
{{--12102026 end pat--}}

    <div class="card">
        <h3>Import the route</h3>
        <p class="muted">
            Paste a GeoJSON <strong>LineString</strong> (coordinates as [longitude, latitude]) or upload a .geojson file.
            You can also paste one <code>latitude,longitude</code> pair per line.
            Importing replaces each line you provide, cancels active waiting indications and clears jeepney route positions.
        </p>
        <form method="POST" action="{{ route('admin.route.import') }}" enctype="multipart/form-data">
            @csrf
{{--12102026 start pat (two lines)--}}
            @foreach ([1, 2] as $n)
                <label for="file{{ $n }}">{{ config('pickup.line_names.' . $n) }}: GeoJSON file</label>
                <input id="file{{ $n }}" type="file" name="file{{ $n }}" accept=".geojson,.json,.txt">
                <label for="geojson{{ $n }}">Or paste this line</label>
                <textarea id="geojson{{ $n }}" name="geojson{{ $n }}"></textarea>
            @endforeach
{{--12102026 end pat--}}
            <p><button class="btn" type="submit" onclick="return confirm('Replace the current route?')">Import route</button></p>
        </form>
    </div>
@endsection

@if ($routes)
@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        (function () {
            //12102026 start pat (lines)
            var lines = @json(array_values(array_map(fn ($r) => array_map(fn ($p) => [$p['lat'], $p['lng']], $r->points()), $routes)));
//12102026 end pat

            var map = L.map('map', {
                inertia: false,            // titigil agad kapag binitawan mo
                maxBoundsViscosity: 1.0    // hindi makakalabas sa hangganan
            });
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            //12102026 start pat (lines)
            var bounds = L.latLngBounds([].concat.apply([], lines));
            lines.forEach(function (pts, i) { L.polyline(pts, { color: i ? '#c2410c' : '#1f3a5f', weight: 5 }).addTo(map); });
//12102026 end pat

            map.fitBounds(bounds, { padding: [30, 30] });
            map.setMaxBounds(bounds.pad(0.1));   // kaunting palugit sa paligid ng route
            map.setMinZoom(map.getZoom());       // hindi makaka-zoom out nang lampas sa buong route
        })();
    </script>
@endpush
@endif  
