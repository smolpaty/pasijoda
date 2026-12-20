{{-- Privacy notice for commuters (source: docs/PRIVACY_DATA.md). Draft wording: the classmates confirm it (consent wording is pending). --}}
@extends('layouts.app')
@section('title', __('Privacy'))
@section('main_class', 'app')

@section('content')
    <div class="card">
        <h2>{{ __('Your privacy') }}</h2>
        <p>{{ __('PASIJODA is a student research project. When you tap "I am waiting here", it records:') }}</p>
        <ul>
            <li>{{ __('Your location while you wait, so drivers know someone is waiting there.') }}</li>
            <li>{{ __('When you started and stopped waiting, and whether you boarded.') }}</li>
        </ul>
        <p>{{ __('You do not need an account. Your name is not recorded unless you register. The GPS trail of your wait is deleted shortly after you board; the waiting record is deleted after :days days.', ['days' => $keepDays]) }}</p>
        <p>{{ __('Drivers see only a pin on the map, not who you are. The records are used only to measure how well the system works.') }}</p>
        <p class="muted">{{ __('You can stop at any time: hold "Cancel waiting". If you only close the page, drivers can still see your pin for up to :min minutes.', ['min' => $windowMin]) }}</p>
        <a class="btn big" href="{{ route('passenger') }}">@include('partials.icon', ['ic' => 'pin']) {{ __('Back to the map') }}</a>
    </div>
@endsection
