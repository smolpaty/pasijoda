@extends('layouts.app')
@section('title', 'SUS results')

@section('content')
    @include('admin._nav')
    <h2>System Usability Scale results</h2>

    <div class="grid stats">
        <div class="card stat"><div class="n">{{ $n }}</div><div class="muted">Responses</div></div>
        <div class="card stat"><div class="n">{{ $overall !== null ? number_format($overall, 1) : '-' }}</div><div class="muted">Mean SUS (all)</div></div>
        <div class="card stat"><div class="n">{{ $byType['passenger']['mean'] !== null ? number_format($byType['passenger']['mean'], 1) : '-' }}</div><div class="muted">Passengers (n = {{ $byType['passenger']['n'] }})</div></div>
        <div class="card stat"><div class="n">{{ $byType['driver']['mean'] !== null ? number_format($byType['driver']['mean'], 1) : '-' }}</div><div class="muted">Drivers (n = {{ $byType['driver']['n'] }})</div></div>
    </div>

    <div class="card">
        <p style="margin:0">
            Benchmark: {{ $benchmark }} (Hyzy et al., 2022; a general reference from digital health apps, not a transport standard).
            @if ($overall !== null)
                The overall mean is {{ $overall > $benchmark ? 'above' : ($overall == $benchmark ? 'equal to' : 'below') }} the benchmark ({{ $overall > $benchmark ? 'above average' : ($overall == $benchmark ? 'average' : 'below average') }}).
            @endif
        </p>
    </div>

    <div class="card scroll">
        <table>
            <thead><tr><th>#</th><th>Type</th><th>Answers (items 1–10)</th><th>Score</th><th>Date</th></tr></thead>
            <tbody>
            @forelse ($all as $r)
                <tr>
                    <td>{{ $r->id }}</td>
                    <td>{{ ucfirst($r->respondent_type) }}</td>
                    <td>{{ implode(', ', $r->answers) }}</td>
                    <td>{{ number_format($r->score, 1) }}</td>
                    <td>{{ $r->created_at->format('Y-m-d H:i') }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No responses yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
