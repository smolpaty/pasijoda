{{-- Start screen: who are you? (redesign 19122026; was 15122026 restyle of 12102026 pat Unified Auth)
     Wide screens (1024 px and up) add a live route map on the right; phones never load the map. --}}
@extends('layouts.app')
@section('title', 'PASIJODA')
@section('main_class', 'app start home')
@section('h1', '1')

@php
    $lb = file_exists(public_path('vendor/leaflet/leaflet.js')) ? asset('vendor/leaflet') : 'https://unpkg.com/leaflet@1.9.4/dist';
@endphp

@section('content')
    <div class="home-grid">
        <div class="home-intro">
            <h1>{{ __('Who are you?') }}</h1>
            <p class="tagline">{{ __('Jeepneys stop where people are actually waiting.') }}</p>
            {{-- phones (19122026): a small fixed map of the route with the jeepneys on it now. The commuter screen
                 opened next reuses the same map files and tiles. --}}
            <figure id="routestrip" class="routestrip">
                <div id="stripmap" class="stripmap" role="img" aria-labelledby="rs-cap"><span class="maploading">{{ __('Loading map...') }}</span></div>
                <figcaption id="rs-cap" class="rs-cap"></figcaption>
            </figure>
            @if ($live > 0)
                <p class="livecount"><span class="livedot" aria-hidden="true"></span> {{ trans_choice(':count jeepney on the route now|:count jeepneys on the route now', $live, ['count' => $live]) }}</p>
            @endif
            <div class="tiles">
                <a class="tile" href="{{ route('passenger') }}">
                    <span class="circle">@include('partials.icon', ['ic' => 'pin', 'sz' => 30])</span>
                    <span><b>{{ __('Commuter') }}</b><span class="sub">{{ __('See jeepneys and say you are waiting. No account needed.') }}</span></span>
                    <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                </a>
                <a class="tile" href="{{ route('login', ['role' => 'driver']) }}">
                    <span class="circle">@include('partials.icon', ['ic' => 'wheel', 'sz' => 30])</span>
                    <span><b>{{ __('Driver') }}</b><span class="sub">{{ __('Log in or create a driver account.') }}</span></span>
                    <svg class="chev" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg>
                </a>
            </div>
            <p class="langrow">
                @if (app()->getLocale() === 'fil')
                    <a href="{{ route('lang', 'en') }}" lang="en">English</a>
                @else
                    <a href="{{ route('lang', 'fil') }}" lang="fil">Tagalog</a>
                @endif
            </p>
        </div>
        <div id="homemap" class="homemap" role="img" aria-label="{{ __('Map of the route') }}" data-css="{{ $lb }}/leaflet.css" data-js="{{ $lb }}/leaflet.js">
            <span class="maploading">{{ __('Loading map...') }}</span>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/home.js') }}?v={{ filemtime(public_path('js/home.js')) }}" defer></script>
@endpush
