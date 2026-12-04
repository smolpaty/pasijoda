@extends('layouts.app')
@section('title', 'Usability survey')

@section('content')
    <div class="card">
        <h2>System Usability Scale</h2>
        <p class="muted">For each statement, choose from 1 (strongly disagree) to 5 (strongly agree).</p>
        <form method="POST" action="{{ route('sus.store') }}">
            @csrf
            <label for="respondent_type">I am a</label>
            <select id="respondent_type" name="respondent_type">
                <option value="passenger" @selected($type === 'passenger')>Passenger</option>
                <option value="driver" @selected($type === 'driver')>Jeepney driver</option>
            </select>

            @foreach ($items as $i => $text)
                <div class="sus-item">
                    <div><strong>{{ $i + 1 }}.</strong> {{ $text }}</div>
                    <div class="sus-scale">
                        @for ($v = 1; $v <= 5; $v++)
                            <label><input type="radio" name="answers[{{ $i }}]" value="{{ $v }}" required @checked((int) old('answers.' . $i) === $v)> {{ $v }}</label>
                        @endfor
                    </div>
                </div>
            @endforeach

            <p><button class="btn" type="submit">Submit</button></p>
        </form>
    </div>
@endsection
