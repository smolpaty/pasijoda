{{-- Map library. Uses the copy in public/vendor/leaflet when it exists (run scripts/get-leaflet.ps1 once), otherwise the CDN.
     Usage: @include('partials.leaflet', ['part' => 'css'|'js', 'cluster' => false|true]) --}}
@php
    $local = file_exists(public_path('vendor/leaflet/leaflet.js'));
    $lb = $local ? asset('vendor/leaflet') : 'https://unpkg.com/leaflet@1.9.4/dist';
    $cb = $local ? asset('vendor/leaflet') : 'https://unpkg.com/leaflet.markercluster@1.5.3/dist';
    $cluster = $cluster ?? false;
@endphp
@if ($part === 'css')
    <link rel="stylesheet" href="{{ $lb }}/leaflet.css">
    @if ($cluster)
        <link rel="stylesheet" href="{{ $cb }}/MarkerCluster.css">
        <link rel="stylesheet" href="{{ $cb }}/MarkerCluster.Default.css">
    @endif
@else
    <script src="{{ $lb }}/leaflet.js"></script>
    @if ($cluster)
        <script src="{{ $cb }}/leaflet.markercluster.js"></script>
    @endif
@endif
