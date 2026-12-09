@extends('layouts.app')
@section('title', 'Driver')
@section('main_class', 'wide')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css">
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css">
@endpush

@section('content')
    @if (!$vehicle)
        <div class="card">
            <h3>No jeepney assigned</h3>
            <p>Your account is not linked to a jeepney yet. Please ask the administrator.</p>
        </div>
    @else
        <div class="row" style="margin-bottom:8px">
            <strong>{{ $vehicle->plate }}</strong>
            <span id="net" class="badge">...</span>
            <span id="gps" class="badge">GPS...</span>
            <span id="pos-age" class="muted"></span>
            <span id="queued" class="muted"></span>
            <span id="updated" class="muted"></span>
        </div>

        <div id="banner" class="banner go" role="status" aria-live="polite">
            <div id="banner-action" class="action">CONTINUE</div>
            <div id="banner-detail">Waiting for data...</div>
        </div>
        <div id="stale-note" class="stale-note" hidden></div>

        <div class="grid two">
            <div>
                <div id="map"></div>
            </div>
            <div>
                <div class="grid stats">
                    <div class="card stat"><div class="n" id="n-ahead">0</div><div class="muted">Waiting passengers ahead</div></div>
                    <div class="card stat"><div class="n" id="n-route">0</div><div class="muted">Waiting along the route</div></div>
                    <div class="card stat" id="stat-free"><div class="n" id="crem">0</div><div class="muted">Free seats</div></div>
                </div>

{{--12102026 start pat (passenger list)--}}
                <div class="card">
                    <h3 style="margin-bottom:4px">Waiting ahead</h3>
                    <div id="line-name" class="muted"></div>
                    <ol id="wait-list" style="max-height:9em;overflow-y:auto;margin:4px 0"></ol>
                </div>
{{--12102026 end pat--}}

                <div class="card">
                    <h3 style="margin-bottom:4px">Passengers on board</h3>
                    <p class="muted" style="margin-top:0">You enter this number. Capacity: <span id="capacity">{{ $vehicle->capacity }}</span></p>
                    <div class="counter">
                        <button id="btn-minus" class="btn grey" type="button" aria-label="Remove one passenger">&minus;</button>
                        <div class="num" id="onboard">{{ $vehicle->on_board }}</div>
                        <button id="btn-plus" class="btn" type="button" aria-label="Add one passenger">+</button>
                    </div>
                    <div id="quick" class="quick" aria-label="Set passengers on board"></div>
                </div>

                <div class="card">
                    <h3 style="margin-bottom:4px">Pickup stop</h3>
{{--12102026 start pat (auto stops)--}}
                    <p class="muted" style="margin-top:0">Stops are detected automatically. Keep this screen open.</p>
                    <div id="stop-info" class="muted"></div>
{{--12102026 end pat--}}
                </div>

                <div id="msg" class="msg" role="status" aria-live="polite"></div>
            </div>
        </div>
    @endif
@endsection

@if ($vehicle)
@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>
    <script>window.PS_PAGE = { syncInterval: {{ (int) $syncInterval }}, stopSpeed: {{ \App\Models\Setting::val('stop_speed_kmh') }}, stopMinS: {{ \App\Models\Setting::val('stop_min_s') }} };</script>
    <script src="{{ asset('js/driver.js') }}"></script>
@endpush
@endif
