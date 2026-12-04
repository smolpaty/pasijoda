@extends('layouts.app')
@section('title', 'Thank you')

@section('content')
    <div class="card" style="text-align:center">
        <h2>Thank you</h2>
        <p>Your answers were saved.</p>
        <a class="btn" href="{{ route('home') }}">Back to home</a>
    </div>
@endsection
