@extends('layouts.app')
@section('title', 'Passenger')

@push('head')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
@endpush

@section('content')
    <div class="row" style="margin-bottom:8px">
        <span id="net" class="badge">...</span>
        <span id="gps" class="badge">GPS...</span>
        @guest <span class="badge">Guest mode</span> @endguest
        <span id="queued" class="muted"></span>
        <span id="updated" class="muted"></span>
    </div>

    <div id="map"></div>

    <div class="card">
        <p id="wait-info" style="margin-top:0">Tap the button when you are waiting for a PASIJODA jeepney.</p>
{{--12102026 start pat (direction, new spot)--}}
        <label for="line">Direction</label>
        <select id="line">
            <option value="">Choose your direction</option>
            @foreach (config('pickup.line_names') as $n => $name)
                <option value="{{ $n }}">{{ $name }}</option>
            @endforeach
        </select>
        <div id="move-box" hidden>
            <p>You are in a new spot. Move your pin here?</p>
            <button id="btn-move" class="btn green" type="button">Move pin</button>
            <button id="btn-keep" class="btn grey" type="button">Keep it</button>
        </div>
{{--12102026 end pat--}}
        <button id="btn-wait" class="btn green big" type="button">I am waiting here</button>
        <button id="btn-cancel" class="btn amber big" type="button" hidden>Cancel waiting</button>
        <div id="msg" class="msg"></div>
    </div>

    <div class="card">
        <h3 style="margin-bottom:4px">Jeepneys on the route</h3>
        <p class="muted" style="margin-top:0">The distance is measured along the route from the last position the jeepney sent. It is an estimate and can lag behind the real position.</p>
        <ul id="vehicles" class="list"><li class="muted">Loading...</li></ul>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>window.PS_PAGE = { syncInterval: {{ (int) $syncInterval }}, maxAcc: {{ \App\Models\Setting::val('max_accuracy_m') }} };</script>
    <script src="{{ asset('js/passenger.js') }}"></script>
@endpush
