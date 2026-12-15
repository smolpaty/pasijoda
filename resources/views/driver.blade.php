@extends('layouts.app')
@section('title', 'Driver')
@section('main_class', 'app')

@push('head')
    @if ($approved && $vehicle)
        @include('partials.leaflet', ['part' => 'css', 'cluster' => true])
    @endif
@endpush

@section('content')
    @if (!$approved)
        <div class="banner warn" role="status">
            <span class="ico"></span>
            <div>
                <div class="action" style="font-size:1.6rem">Waiting for approval</div>
                <div class="detail">Your account is waiting for admin approval. The admin checks your plate number{{ $vehicle ? ' (' . $vehicle->plate . ')' : '' }}. Check again later.</div>
            </div>
        </div>
        <p><a class="btn big out" href="{{ route('driver') }}">Check again</a></p>
    @elseif (!$vehicle)
        <div class="banner warn" role="status">
            <span class="ico"></span>
            <div>
                <div class="action" style="font-size:1.6rem">No jeepney yet</div>
                <div class="detail">No jeepney is assigned to your account. Enter your plate number under Account, or ask the admin.</div>
            </div>
        </div>
        <p><a class="btn big" href="{{ route('account') }}">Open Account</a></p>
    @else
        <div class="statusrow">
            <strong>{{ $vehicle->plate }}</strong>
            <span id="net" class="badge">...</span>
            <span id="gps" class="badge">GPS...</span>
            <button id="btn-night" class="btn small grey" type="button" aria-label="Night mode" style="margin-left:auto">@include('partials.icon', ['ic' => 'moon', 'sz' => 20])</button>
        </div>
        <div class="statusline"><span id="line-info"></span><span id="run-info"></span><span id="pos-age"></span><span id="updated"></span></div>

        {{-- Glance first: the big status, then the passenger counter --}}
        <div id="banner" class="banner go" role="status" aria-live="polite">
            <span class="ico"></span>
            <div>
                <div id="banner-action" class="action">CONTINUE</div>
                <div id="banner-detail" class="detail">Waiting for data...</div>
            </div>
        </div>
        <div id="stale-note" class="stale-note" hidden></div>

        <div id="auto-note" class="stale-note" hidden>
            A passenger boarded and <strong>+1</strong> was added automatically.
            <div class="row" style="margin-top:8px">
                <button id="btn-undo" class="btn small grey" type="button" data-id="">Undo</button>
                <button id="btn-undo-ok" class="btn small" type="button">OK</button>
            </div>
        </div>

        <div class="card">
            <h3 class="center mb-xs">Passengers on board</h3>
            <div class="counter">
                <button id="btn-minus" class="btn grey" type="button" aria-label="Remove one passenger">&minus;</button>
                <div class="num" id="onboard">{{ $vehicle->on_board }}</div>
                <button id="btn-plus" class="btn" type="button" aria-label="Add one passenger">+</button>
            </div>
            <p class="muted center mb0">Capacity <span id="capacity">{{ $vehicle->capacity }}</span></p>
            <div id="quick" class="quick" aria-label="Set passengers on board"></div>
        </div>

        <div class="grid stats three">
            <div class="card stat"><div class="n" id="n-ahead">0</div><div class="muted">Waiting ahead</div></div>
            <div class="card stat"><div class="n" id="n-route">0</div><div class="muted">On the route</div></div>
            <div class="card stat" id="stat-free"><div class="n" id="crem">0</div><div class="muted">Free seats</div></div>
        </div>

        <div id="msg" class="msg" role="status" aria-live="polite"></div>

        <div id="map" role="application" aria-label="Map of the route"></div>

        <div class="card" id="list-card">
            <h3 class="mb-xs">Waiting passengers ahead (in route order)</h3>
            <ol id="stop-list" class="list" style="padding-left:22px"><li class="skel" aria-label="Loading"><span></span></li><li class="skel s2"><span></span></li></ol>
            <div id="list-more" class="muted"></div>
        </div>

        <div class="card">
            <div id="stop-timer" class="stop-timer" aria-live="off"></div>
            <div id="stop-info" class="muted"></div>
            <details class="backup">
                <summary>Backup tools</summary>
                <p class="muted mt0">Stops are detected automatically and logged for the study. Use these buttons only if detection fails.</p>
                <button id="btn-stop-start" class="btn big out" type="button">@include('partials.icon', ['ic' => 'clock']) Start stop</button>
                <button id="btn-stop-end" class="btn big danger" type="button" hidden>@include('partials.icon', ['ic' => 'x']) End stop</button>
            </details>
        </div>
    @endif
@endsection

@if ($approved && $vehicle)
@push('scripts')
    @include('partials.leaflet', ['part' => 'js', 'cluster' => true])
    <script>window.PS_PAGE = { syncInterval: {{ (int) $syncInterval }} };</script>
    <script src="{{ asset('js/stopdetect.js') }}?v={{ filemtime(public_path('js/stopdetect.js')) }}"></script>
    <script src="{{ asset('js/driver.js') }}?v={{ filemtime(public_path('js/driver.js')) }}"></script>
@endpush
@endif
