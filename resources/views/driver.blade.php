@extends('layouts.app')
@section('title', __('Driver'))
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
                <div class="action" style="font-size:1.6rem">{{ __('Waiting for approval') }}</div>
                <div class="detail">{{ __('Your account is waiting for admin approval.') }} {{ __('The admin checks your plate number') }}{{ $vehicle ? ' (' . $vehicle->plate . ')' : '' }}. {{ __('Check again later.') }}</div>
            </div>
        </div>
        <p><a class="btn big out" href="{{ route('driver') }}">{{ __('Check again') }}</a></p>
    @elseif (!$vehicle)
        <div class="banner warn" role="status">
            <span class="ico"></span>
            <div>
                <div class="action" style="font-size:1.6rem">{{ __('No jeepney yet') }}</div>
                <div class="detail">{{ __('No jeepney is assigned to your account. Enter your plate number under Account, or ask the admin.') }}</div>
            </div>
        </div>
        <p><a class="btn big" href="{{ route('account') }}">{{ __('Open Account') }}</a></p>
    @else
        <div class="statusrow">
            <strong>{{ $vehicle->plate }}</strong>
            <span id="net" class="badge">...</span>
            <span id="gps" class="badge">GPS...</span>
            <button id="btn-night" class="btn small grey" type="button" aria-label="{{ __('Night mode') }}" style="margin-left:auto">@include('partials.icon', ['ic' => 'moon', 'sz' => 20])</button>
        </div>
        <div class="statusline"><span id="line-info"></span><span id="run-info"></span><span id="pos-age"></span><span id="updated"></span></div>

        {{-- Glance first: the big status, then the passenger counter. In landscape (phone on the dashboard) .drv puts them side by side. --}}
        <div class="drv">
        <div class="drv-a">
        <div id="banner" class="banner go" role="status" aria-live="polite">
            <span class="ico"></span>
            <div>
                <div id="banner-action" class="action">{{ __('CONTINUE') }}</div>
                <div id="banner-detail" class="detail">{{ __('Waiting for data...') }}</div>
                <div id="banner-bar" class="parabar" role="img" hidden><span></span></div>
            </div>
        </div>
        <div id="stale-note" class="stale-note" hidden></div>

        <div id="auto-note" class="stale-note" hidden>
            {!! __('A passenger boarded and <strong>+1</strong> was added automatically.') !!}
            <div class="row" style="margin-top:8px">
                <button id="btn-undo" class="btn small grey" type="button" data-id="">{{ __('Undo') }}</button>
                <button id="btn-undo-ok" class="btn small" type="button">OK</button>
            </div>
        </div>

        </div>{{-- /drv-a --}}
        <div class="drv-b">
        <div class="card">
            <h3 class="center mb-xs">{{ __('Passengers on board') }}</h3>
            <div class="counter">
                <button id="btn-minus" class="btn grey" type="button" aria-label="{{ __('Remove one passenger') }}">&minus;</button>
                <div class="num" id="onboard">{{ $vehicle->on_board }}</div>
                <button id="btn-plus" class="btn" type="button" aria-label="{{ __('Add one passenger') }}">+</button>
            </div>
            <p class="muted center mb0">{{ __('Capacity') }} <span id="capacity">{{ $vehicle->capacity }}</span></p>
            <div id="quick" class="quick" aria-label="{{ __('Set passengers on board') }}"></div>
        </div>

        <div class="grid stats three">
            <div class="card stat"><div class="n" id="n-ahead">0</div><div class="muted">{{ __('Waiting ahead') }}</div></div>
            <div class="card stat"><div class="n" id="n-route">0</div><div class="muted">{{ __('On the route') }}</div></div>
            <div class="card stat" id="stat-free"><div class="n" id="crem">0</div><div class="muted">{{ __('Free seats') }}</div></div>
        </div>
        </div>{{-- /drv-b --}}
        </div>{{-- /drv --}}

        <div id="msg" class="msg" role="status" aria-live="polite"></div>

        <div id="map" role="application" aria-label="{{ __('Map of the route') }}"></div>

        @include('partials.install')

        <div class="card" id="list-card">
            <h3 class="mb-xs">{{ __('Waiting passengers ahead (in route order)') }}</h3>
            <ol id="stop-list" class="list" style="padding-left:22px"><li class="skel" aria-label="{{ __('Loading') }}"><span></span></li><li class="skel s2"><span></span></li></ol>
            <div id="list-more" class="muted"></div>
        </div>

        <div class="card">
            <div id="stop-timer" class="stop-timer" aria-live="off"></div>
            <div id="stop-info" class="muted"></div>
            <details class="backup">
                <summary>{{ __('Backup tools') }}</summary>
                <p class="muted mt0">{{ __('Stops are detected automatically and logged for the study. Use these buttons only if detection fails.') }}</p>
                <button id="btn-stop-start" class="btn big out" type="button">@include('partials.icon', ['ic' => 'clock']) {{ __('Start stop') }}</button>
                <button id="btn-stop-end" class="btn big danger" type="button" hidden>@include('partials.icon', ['ic' => 'x']) {{ __('End stop') }}</button>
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
