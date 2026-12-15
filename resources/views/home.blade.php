{{-- Start screen: who are you? (restyled 15122026; was 12102026 pat Unified Auth) --}}
@extends('layouts.app')
@section('title', 'PASIJODA')
@section('main_class', 'app')

@section('content')
    <h2 class="center" style="margin-top:6px">{{ __('Who are you?') }}</h2>
    @if ($live > 0)
        <p class="center livecount"><span class="livedot" aria-hidden="true"></span> {{ trans_choice(':count jeepney on the route now|:count jeepneys on the route now', $live, ['count' => $live]) }}</p>
    @endif
    <div class="tiles">
        <a class="tile" href="{{ route('passenger') }}">
            <span class="circle">@include('partials.icon', ['ic' => 'pin', 'sz' => 56])</span>
            <b>{{ __('Commuter') }}</b>
            <span>{{ __('See jeepneys and say you are waiting. No account needed.') }}</span>
        </a>
        <a class="tile" href="{{ route('login', ['role' => 'driver']) }}">
            <span class="circle">@include('partials.icon', ['ic' => 'wheel', 'sz' => 56])</span>
            <b>{{ __('Driver') }}</b>
            <span>{{ __('Log in or create a driver account.') }}</span>
        </a>
    </div>
    <p class="center">
        @if (app()->getLocale() === 'fil')
            <a href="{{ route('lang', 'en') }}" lang="en">English</a>
        @else
            <a href="{{ route('lang', 'fil') }}" lang="fil">Tagalog</a>
        @endif
    </p>
@endsection
