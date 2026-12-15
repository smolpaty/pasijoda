@extends('errors.layout')
@section('code', '419')
@section('title', 'Page expired')
@section('message', 'The page was open too long, so it expired for your safety. Go back, reload the page and try again.')
@section('action')
    <a class="btn big" href="{{ url()->previous() !== url()->current() ? url()->previous() : url('/') }}">Go back and reload</a>
@endsection
