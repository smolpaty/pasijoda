@extends('layouts.app')
@section('title', 'Thank you')
@section('main_class', 'app')

@section('content')
    <div class="card center">
        {{-- the tick draws itself once (motion: success tick) --}}
        <svg class="drawtick" viewBox="0 0 52 52" width="88" height="88" aria-hidden="true"><circle cx="26" cy="26" r="24"/><path d="M15 27l7 7 15-16"/></svg>
        <h2>Thank you</h2>
        <p>Your answers were saved. They help us measure how easy PASIJODA is to use.</p>
        <a class="btn big" href="{{ route('home') }}">@include('partials.icon', ['ic' => 'bus']) Back to start</a>
    </div>
@endsection
