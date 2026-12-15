@extends('layouts.app')
@section('title', __('Map'))
@section('main_class', 'app passenger')

@push('head')
    @include('partials.leaflet', ['part' => 'css', 'cluster' => false])
@endpush

@section('content')
    {{-- "Malapit na": slides in when the nearest jeepney coming your way is close (only while waiting) --}}
    <div id="near-alert" class="near-alert" role="alert" hidden>
        @include('partials.icon', ['ic' => 'bus', 'sz' => 34])
        <div><b>{{ __('Almost here!') }}</b><div id="near-text"></div></div>
    </div>

    <div class="statusrow">
        <span id="net" class="badge">...</span>
        <span id="gps" class="badge">GPS...</span>
        @guest <span class="badge">{{ __('Guest') }}</span> @endguest
        <span id="updated" class="muted"></span>
    </div>

    {{-- First visit only: three steps. "Got it" is remembered on the phone. --}}
    <div id="guide" class="card guide" hidden>
        <h3>{{ __('How it works') }}</h3>
        <ol class="steps big">
            <li>{{ __('Allow location when your phone asks.') }}</li>
            <li>{{ __('At the roadside, tap "I am waiting here".') }}</li>
            <li>{{ __('Keep this page open until you board.') }}</li>
        </ol>
        <button id="btn-guide-ok" class="btn block" type="button">{{ __('Got it') }}</button>
    </div>

    <div id="gps-help" class="stale-note" role="alert" hidden></div>

    {{-- The one answer most commuters want: the nearest jeepney coming toward them --}}
    <div id="nearest" class="card nearest" role="status" aria-live="polite" hidden>
        <div class="muted">{{ __('Next jeepney') }}</div>
        <div class="nearest-dist" id="nearest-dist"></div>
        <div id="nearest-plate"></div>
    </div>

    <div class="mapwrap">
        <div id="map" role="application" aria-label="{{ __('Map of the route') }}"></div>
        <button id="btn-showme" class="btn small mapbtn" type="button">@include('partials.icon', ['ic' => 'pin', 'sz' => 20]) {{ __('Show me') }}</button>
    </div>

    @include('partials.install')

    <div class="card">
        <h3 class="mb-xs">{{ __('Jeepneys on the route') }}</h3>
        <details class="how"><summary>{{ __('About these distances') }}</summary>
            <p class="muted mt0">{{ __('Distances are measured along the route from the last position each jeepney sent. They are estimates and can lag behind.') }}</p>
        </details>
        <ul id="vehicles" class="list"><li class="skel" aria-label="{{ __('Loading') }}"><span></span></li><li class="skel s2"><span></span></li></ul>
        <details id="others" class="how" hidden>
            <summary id="others-sum"></summary>
            <ul id="vehicles-other" class="list"></ul>
        </details>
    </div>

    {{-- Action sheet: stays at the bottom of the screen, so the main button is always under the thumb --}}
    <div class="sheet">
        <div id="board-ask" class="stale-note" hidden>
            {{ __('Did you board the jeepney?') }}
            <div class="row" style="margin-top:8px">
                <button id="btn-board-yes" class="btn small" type="button">{{ __('Yes, I boarded') }}</button>
                <button id="btn-board-no" class="btn small grey" type="button">{{ __('No, still waiting') }}</button>
            </div>
        </div>
        {{-- Shown before the first "I am waiting" on this phone --}}
        <div id="consent" class="consent" hidden>
            <b>{{ __('Before you start') }}</b>
            <p class="mt0 mb0">{{ __('While you wait, your location is recorded so drivers can see a pin where you are. Your name is not shown.') }} <a href="{{ route('privacy') }}">{{ __('Read more') }}</a></p>
            <div class="row">
                <button id="btn-consent-ok" class="btn" type="button">{{ __('I agree, start waiting') }}</button>
                <button id="btn-consent-no" class="btn grey" type="button">{{ __('Not now') }}</button>
            </div>
        </div>
        <div id="wait-card" class="waitcard" hidden>
            <span class="dot" aria-hidden="true"></span>
            <div>
                <div class="muted">{{ __('Waiting for') }}</div>
                <div id="wait-time" class="wait-time">00:00</div>
            </div>
        </div>
        <p id="wait-info" class="muted mt0 mb0">{{ __('Tap the button when you are waiting for a PASIJODA jeepney.') }}</p>
        {{-- Direction: one button per route direction, plus Auto. Built by passenger.js from the route. --}}
        <div id="line" class="seg" role="radiogroup" aria-label="{{ __('Which way do you want to go?') }}"></div>
        <button id="btn-wait" class="btn big" type="button">@include('partials.icon', ['ic' => 'pin']) {{ __('I am waiting here') }}</button>
        <button id="btn-pickedup" class="btn big out" type="button" hidden>@include('partials.icon', ['ic' => 'bus']) {{ __('I was picked up') }}</button>
        <button id="btn-cancel" class="btn big danger" type="button" hidden>@include('partials.icon', ['ic' => 'x']) {{ __('Cancel waiting') }}</button>
        <div id="msg" class="msg" role="status" aria-live="polite"></div>
    </div>
@endsection

@push('scripts')
    @include('partials.leaflet', ['part' => 'js', 'cluster' => false])
    <script>window.PS_PAGE = { syncInterval: {{ (int) $syncInterval }} };</script>
    <script src="{{ asset('js/passenger.js') }}?v={{ filemtime(public_path('js/passenger.js')) }}"></script>
@endpush
