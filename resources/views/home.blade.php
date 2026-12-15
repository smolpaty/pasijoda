{{-- Start screen: who are you? (restyled 15122026; was 12102026 pat Unified Auth) --}}
@extends('layouts.app')
@section('title', 'PASIJODA')
@section('main_class', 'app')

@section('content')
    <h2 class="center" style="margin-top:6px">Who are you?</h2>
    <div class="tiles">
        <a class="tile" href="{{ route('passenger') }}">
            <span class="circle">@include('partials.icon', ['ic' => 'pin', 'sz' => 56])</span>
            <b>Commuter</b>
            <span>See jeepneys and say you are waiting. No account needed.</span>
        </a>
        <a class="tile" href="{{ route('login', ['role' => 'driver']) }}">
            <span class="circle">@include('partials.icon', ['ic' => 'wheel', 'sz' => 56])</span>
            <b>Driver</b>
            <span>Log in or create a driver account.</span>
        </a>
    </div>
@endsection
