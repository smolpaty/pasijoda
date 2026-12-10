@extends('layouts.app')
@section('title', 'Passenger')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    <div class="row" style="margin-bottom:8px">
        <span id="net" class="badge">...</span>
        <span id="gps" class="badge">GPS...</span>
        @guest <span class="badge">Guest mode</span> @endguest
        <span id="queued" class="muted"></span>
        <span id="updated" class="muted"></span>
    </div>

    <div id="map"></div>

    <div class="card">
        <p id="wait-info" style="margin-top:0">Tap the button when you are waiting for a PASIJODA jeepney.</p>
        <label for="line" class="muted">Which way do you want to go?</label>
        <select id="line"><option value="">Direction: automatic</option></select>
        <div id="board-ask" class="stale-note" hidden style="margin-top:10px">
            Did you board the jeepney?
            <button id="btn-board-yes" class="btn small" type="button">Yes, I boarded</button>
            <button id="btn-board-no" class="btn small grey" type="button">No, still waiting</button>
        </div>
        <button id="btn-wait" class="btn green big" type="button">I am waiting here</button>
        <button id="btn-cancel" class="btn amber big" type="button" hidden>Cancel waiting</button>
        <button id="btn-pickedup" class="btn grey" type="button" hidden>I was picked up</button>
        <div id="msg" class="msg"></div>
    </div>

    <div class="card">
        <h3 style="margin-bottom:4px">Jeepneys on the route</h3>
        <p class="muted" style="margin-top:0">The distance is measured along the route from the last position the jeepney sent. It is an estimate and can lag behind the real position.</p>
        <ul id="vehicles" class="list"><li class="muted">Loading...</li></ul>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>window.PS_PAGE = { syncInterval: {{ (int) $syncInterval }} };</script>
    <script src="{{ asset('js/passenger.js') }}"></script>
@endpush
