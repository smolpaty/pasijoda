{{-- Commuter screen (redesign 19122026): the map is the screen, one panel at the bottom answers "how far is my jeepney?".
     Every id used by passenger.js is kept. --}}
@extends('layouts.app')
@section('title', __('Map'))
@section('main_class', 'app passenger')

@push('head')
    @include('partials.leaflet', ['part' => 'css', 'cluster' => false])
@endpush

@section('content')
    <div id="map" role="application" aria-label="{{ __('Map of the route') }}"><span class="maploading">{{ __('Loading map...') }}</span></div>

    {{-- Status chips float over the map, out of the way --}}
    <div class="maptop">
        <span id="net" class="badge">...</span>
        <span id="updated" class="muted"></span>
    </div>

    {{-- "Malapit na": slides in when the nearest jeepney coming your way is close (only while waiting) --}}
    <div id="near-alert" class="near-alert" role="alert" hidden>
        @include('partials.icon', ['ic' => 'bus', 'sz' => 34])
        <div><b>{{ __('Almost here!') }}</b><div id="near-text"></div></div>
    </div>

    <button id="btn-showme" class="fab" type="button" aria-label="{{ __('Show me') }}" title="{{ __('Show me') }}">@include('partials.icon', ['ic' => 'pin', 'sz' => 22])</button>

    <section class="sheet" id="sheet" aria-label="{{ __('Next jeepney') }}">
        {{-- drag or tap the handle to fold the panel down to the distance and the main button (phones) --}}
        <button id="grab" class="grab-btn" type="button" aria-expanded="true" aria-controls="sheet" aria-label="{{ __('Show more of the map') }}"><span class="grab"></span></button>

        <div id="gps-help" class="stale-note" role="alert" hidden></div>

        <div id="board-ask" class="stale-note" hidden>
            {{ __('Did you board the jeepney?') }}
            <div class="row" style="margin-top:8px">
                <button id="btn-board-yes" class="btn small" type="button">{{ __('Yes, I boarded') }}</button>
                <button id="btn-board-no" class="btn small grey" type="button">{{ __('No, still waiting') }}</button>
            </div>
        </div>

        <div id="wait-card" class="waitcard" hidden>
            <span class="dot" aria-hidden="true"></span>
            <span class="lbl">{{ __('Waiting for') }}<span id="wait-dir" class="wait-dir"></span></span>
            <span id="wait-time" class="wait-time">00:00</span>
        </div>

        {{-- The one answer most commuters want: the nearest jeepney coming toward them --}}
        <div id="nearest" class="nearest" role="status" aria-live="polite" hidden>
            <span id="nearest-line" class="lbadge" aria-hidden="true">1</span>
            <span id="nearest-plate" class="nearest-plate"></span>
            <span id="nearest-dist" class="nearest-dist"></span>
            <div id="nearest-meta" class="nearest-meta"></div>
            {{-- this phone's GPS accuracy, kept small: drivers need the position, commuters need the distance --}}
            <span id="gps" class="gpsnote">GPS...</span>
        </div>
        <div id="nearest-then" class="nearest-then"></div>

        {{-- Shown before the first "I am waiting" on this phone --}}
        <div id="consent" class="consent" hidden>
            <b>{{ __('Before you start') }}</b>
            <p class="mt0 mb0">{{ __('While you wait, your location is recorded so drivers can see a pin where you are. Your name is not shown.') }} <a href="{{ route('privacy') }}">{{ __('Read more') }}</a></p>
            <div class="row">
                <button id="btn-consent-ok" class="btn" type="button">{{ __('I agree, start waiting') }}</button>
                <button id="btn-consent-no" class="btn grey" type="button">{{ __('Not now') }}</button>
            </div>
        </div>

        {{-- Direction: one button per route direction, plus Auto. Built by passenger.js from the route. --}}
        <div id="line" class="seg" role="radiogroup" aria-label="{{ __('Which way do you want to go?') }}"></div>
        <button id="btn-wait" class="btn big" type="button">@include('partials.icon', ['ic' => 'pin']) {{ __('I am waiting here') }}</button>
        <button id="btn-pickedup" class="btn big" type="button" hidden>@include('partials.icon', ['ic' => 'check']) {{ __('I was picked up') }}</button>
        <button id="btn-cancel" class="btn big danger" type="button" hidden>@include('partials.icon', ['ic' => 'x']) {{ __('Cancel waiting') }}</button>
        <div id="msg" class="msg" role="status" aria-live="polite"></div>
        {{-- First visit only: a one-line tip under the button (it used to push the button out of view). "Got it" is remembered on the phone. --}}
        <details id="guide" class="guidetip" hidden>
            <summary>{{ __('New here? How it works') }}</summary>
            <ol class="steps">
                <li>{{ __('Allow location when your phone asks.') }}</li>
                <li>{{ __('At the roadside, tap "I am waiting here".') }}</li>
                <li>{{ __('Keep this page open until you board.') }}</li>
            </ol>
            <button id="btn-guide-ok" class="btn small grey" type="button">{{ __('Got it') }}</button>
        </details>
        <p id="wait-info" class="muted mt0 mb0">{{ __('Tap the button when you are waiting for a PASIJODA jeepney.') }}</p>

        @include('partials.install')

        <details class="allj">
            <summary>{{ __('Jeepneys on the route') }}</summary>
            <ul id="vehicles" class="list"><li class="skel" aria-label="{{ __('Loading') }}"><span></span><span></span></li><li class="skel s2"><span></span><span></span></li><li class="skel"><span></span><span></span></li></ul>
            <details id="others" class="how" hidden>
                <summary id="others-sum"></summary>
                <ul id="vehicles-other" class="list"></ul>
            </details>
            <p class="muted mb0">{{ __('Distances are measured along the route from the last position each jeepney sent. They are estimates and can lag behind.') }}</p>
        </details>
    </section>
@endsection

@push('scripts')
    @include('partials.leaflet', ['part' => 'js', 'cluster' => false])
    <script>window.PS_PAGE = { syncInterval: {{ (int) $syncInterval }} };</script>
    <script src="{{ asset('js/passenger.js') }}?v={{ filemtime(public_path('js/passenger.js')) }}"></script>
@endpush
