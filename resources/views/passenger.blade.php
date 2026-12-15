@extends('layouts.app')
@section('title', 'Map')
@section('main_class', 'app passenger')

@push('head')
    @include('partials.leaflet', ['part' => 'css', 'cluster' => false])
@endpush

@section('content')
    <div class="statusrow">
        <span id="net" class="badge">...</span>
        <span id="gps" class="badge">GPS...</span>
        @guest <span class="badge">Guest</span> @endguest
        <span id="updated" class="muted"></span>
    </div>

    <div id="gps-help" class="stale-note" role="alert" hidden></div>

    <div id="map" role="application" aria-label="Map of the route"></div>

    <div class="card">
        <h3 class="mb-xs">Jeepneys on the route</h3>
        <details class="how"><summary>About these distances</summary>
            <p class="muted mt0">Distances are measured along the route from the last position each jeepney sent. They are estimates and can lag behind.</p>
        </details>
        <ul id="vehicles" class="list"><li class="skel" aria-label="Loading"><span></span></li><li class="skel s2"><span></span></li></ul>
    </div>

    {{-- Action sheet: stays at the bottom of the screen, so the main button is always under the thumb --}}
    <div class="sheet">
        <div id="board-ask" class="stale-note" hidden>
            Did you board the jeepney?
            <div class="row" style="margin-top:8px">
                <button id="btn-board-yes" class="btn small" type="button">Yes, I boarded</button>
                <button id="btn-board-no" class="btn small grey" type="button">No, still waiting</button>
            </div>
        </div>
        <p id="wait-info" class="muted mt0 mb0">Tap the button when you are waiting for a PASIJODA jeepney.</p>
        <label for="line" class="sr">Which way do you want to go?</label>
        <select id="line"><option value="">Direction: automatic</option></select>
        <button id="btn-wait" class="btn big" type="button">@include('partials.icon', ['ic' => 'pin']) I am waiting here</button>
        <button id="btn-pickedup" class="btn big out" type="button" hidden>@include('partials.icon', ['ic' => 'bus']) I was picked up</button>
        <button id="btn-cancel" class="btn big danger" type="button" hidden>@include('partials.icon', ['ic' => 'x']) Cancel waiting</button>
        <div id="msg" class="msg" role="status" aria-live="polite"></div>
    </div>
@endsection

@push('scripts')
    @include('partials.leaflet', ['part' => 'js', 'cluster' => false])
    <script>window.PS_PAGE = { syncInterval: {{ (int) $syncInterval }} };</script>
    <script src="{{ asset('js/passenger.js') }}?v={{ filemtime(public_path('js/passenger.js')) }}"></script>
@endpush
