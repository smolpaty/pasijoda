@extends('layouts.app')
@section('title', 'SUS results')

@section('content')
    <h2>SUS results</h2>

    <div class="grid stats">
        <div class="card stat"><div class="n">{{ $n }}</div><div class="muted">Responses counted</div></div>
        <div class="card stat"><div class="n">{{ $overall !== null ? number_format($overall, 1) : '-' }}</div><div class="muted">Mean SUS (all)</div></div>
        <div class="card stat"><div class="n">{{ $byType['passenger']['mean'] !== null ? number_format($byType['passenger']['mean'], 1) : '-' }}</div><div class="muted">Commuters (n = {{ $byType['passenger']['n'] }})</div></div>
        <div class="card stat"><div class="n">{{ $byType['driver']['mean'] !== null ? number_format($byType['driver']['mean'], 1) : '-' }}</div><div class="muted">Drivers (n = {{ $byType['driver']['n'] }})</div></div>
    </div>

    <div class="card">
        <p style="margin:0">
            SUS is the System Usability Scale, 0 to 100. Benchmark: {{ $benchmark }} (Hyzy et al., 2022; a general reference from digital health apps, not a transport standard).
            @if ($overall !== null)
                The overall mean is {{ $overall > $benchmark ? 'above' : ($overall == $benchmark ? 'equal to' : 'below') }} the benchmark ({{ $overall > $benchmark ? 'above average' : ($overall == $benchmark ? 'average' : 'below average') }}).
            @endif
        </p>
    </div>

    @php $maxBand = max(1, max($bands)); @endphp
    <div class="card">
        <h3>Score spread</h3>
        <p class="muted mt0">Counted responses per score band. The dashed line is the benchmark ({{ $benchmark }}).@if ($nExcluded) {{ $nExcluded }} excluded response(s) are not shown.@endif</p>
        <div class="vbars" style="--bench: {{ $benchmark }}%" role="img" aria-label="SUS score spread in bands of 10, with the benchmark at {{ $benchmark }}">
            @foreach ($bands as $i => $c)
                <div class="vbar" title="{{ $i * 10 }}–{{ $i === 9 ? 100 : $i * 10 + 9 }}: {{ $c }}">
                    <span class="vcount">{{ $c ?: '' }}</span>
                    <span class="vfill {{ ($i * 10 + 5) >= $benchmark ? 'above' : '' }}" style="--h: {{ round($c / $maxBand * 100) }}%; --i: {{ $i }}"></span>
                    <span class="vlabel">{{ $i * 10 }}</span>
                </div>
            @endforeach
            <span class="benchline" aria-hidden="true"></span>
        </div>
    </div>

    <div class="card scroll">
        <table class="stack">
            <thead><tr><th>#</th><th>Type</th><th>Answers (items 1–10)</th><th>Score</th><th>Date</th><th>Counted</th></tr></thead>
            <tbody>
            @forelse ($all as $r)
                <tr class="{{ $r->excluded ? 'is-excluded' : '' }}">
                    <td data-label="#">{{ $r->id }}</td>
                    <td data-label="Type">{{ $r->respondent_type === 'passenger' ? 'Commuter' : ucfirst($r->respondent_type) }}</td>
                    <td data-label="Answers">{{ implode(', ', $r->answers) }}</td>
                    <td data-label="Score">{{ number_format($r->score, 1) }}</td>
                    <td data-label="Date">{{ $r->created_at->format('Y-m-d H:i') }}</td>
                    <td data-label="Counted">
                        <form method="POST" action="{{ route('admin.sus.exclude', $r) }}" class="row">
                            @csrf
                            <span class="badge {{ $r->excluded ? 'warn' : 'ok' }}">{{ $r->excluded ? 'Excluded' : 'Counted' }}</span>
                            <button class="btn small grey" type="submit">{{ $r->excluded ? 'Count again' : 'Exclude' }}</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No responses yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
