@extends('layouts.app')
@section('title', 'Stop logs')
@section('main_class', 'wide')

@section('content')
    <h2>Stop logs</h2>

    <div class="card">
        <form method="GET" class="row">
            <select name="run"><option value="">All runs</option>
                @foreach ($runs as $r)<option value="{{ $r->id }}" @selected($filters['run'] == $r->id)>Run #{{ $r->id }} ({{ $r->mode }}, trip {{ $r->trip_no }})</option>@endforeach
            </select>
            <select name="scenario"><option value="">All scenarios</option>
                @foreach (['S1','S2','S3','S4','S5'] as $c)<option @selected($filters['scenario'] == $c)>{{ $c }}</option>@endforeach
            </select>
            <button class="btn small" type="submit">Filter</button>
        </form>
    </div>

    <div class="grid stats">
        <div class="card stat"><div class="n">{{ $nPickups }}</div><div class="muted">Pickup stops (outside terminals)</div></div>
        <div class="card stat"><div class="n">{{ $z }}</div><div class="muted">Zero demand stops (Z)</div></div>
        <div class="card stat"><div class="n">{{ $zPercent === null ? '-' : $zPercent . '%' }}</div><div class="muted">Zero demand percentage = Z / pickup stops</div></div>
        <div class="card stat"><div class="n">{{ number_format($staObserved / 60, 1) }} min</div><div class="muted">Stop time avoided = Z &times; t&#772; (t&#772; = {{ $tBar }} s, from Settings)</div></div>
    </div>

    <div class="card">
        <p class="muted mt0">
            Stops logged: {{ $counts['all'] }} (pickup {{ $counts['pickup'] }}, drop-off {{ $counts['dropoff'] }}, no boarding or alighting {{ $counts['none'] }}, terminal {{ $counts['terminal'] }}, needs review {{ $counts['review'] }}).
            A zero demand stop is a pickup stop outside the terminals where no active waiting passenger was recorded at the stop position when the stop started.
            Drop-off, terminal and unclassified stops are not counted in Z or in the percentage.
            @if ($meanPickup !== null)
                For comparison, the mean duration of the pickup stops logged here is {{ number_format($meanPickup, 1) }} s, which would give {{ number_format($staLogged / 60, 1) }} min.
            @endif
        </p>
        @if ($byScenario)
            <table style="max-width:420px"><thead><tr><th>Scenario</th><th>Pickup stops</th><th>Zero demand</th></tr></thead><tbody>
                @foreach ($byScenario as $code => $v)<tr><td>{{ $code }}</td><td>{{ $v['pickups'] }}</td><td>{{ $v['z'] }}</td></tr>@endforeach
            </tbody></table>
        @endif
        <p><a class="btn small" href="{{ route('admin.stops.csv') }}">Download CSV</a></p>
    </div>

    @if ($byRun || count($byScenario) > 1)
        <div class="grid two">
            @foreach (['Zero demand % by test run' => ['rows' => $byRun, 'label' => 'Run #'], 'Zero demand % by scenario' => ['rows' => $byScenario, 'label' => '']] as $title => $chart)
                @if ($chart['rows'])
                    <div class="card">
                        <h3>{{ $title }}</h3>
                        <div class="hbars">
                            @foreach ($chart['rows'] as $key => $v)
                                @php $pct = $v['pickups'] > 0 ? round($v['z'] / $v['pickups'] * 100, 1) : 0; @endphp
                                <div class="hbar">
                                    <span class="hlabel">{{ $chart['label'] }}{{ $key }}</span>
                                    <span class="htrack"><span class="hfill" style="--w: {{ $pct }}%; --i: {{ $loop->index }}"></span></span>
                                    <span class="hval">{{ $pct }}% <span class="muted">({{ $v['z'] }}/{{ $v['pickups'] }})</span></span>
                                </div>
                            @endforeach
                        </div>
                        <p class="muted mb0">Z / pickup stops outside terminals.</p>
                    </div>
                @endif
            @endforeach
        </div>
    @endif

    <div class="card scroll">
        <table class="cards">
            <thead><tr><th>#</th><th>Run</th><th>Scen.</th><th>Jeepney</th><th>Line</th><th>Started</th><th>Dur. (s)</th><th>Type</th><th>Terminal</th><th>Board/Alight</th><th>Waiting at start</th><th>Nearest (m)</th><th>Zero demand</th><th>Advice shown</th><th>Review</th></tr></thead>
            <tbody>
            @forelse ($logs as $l)
                <tr>
                    <td data-label="#">{{ $l->id }}</td>
                    <td data-label="Run">{{ $l->run_id }}</td>
                    <td data-label="Scenario">{{ $l->scenario_code }}</td>
                    <td data-label="Jeepney">{{ $l->vehicle?->plate }}</td>
                    <td data-label="Line">{{ $l->line }}</td>
                    <td data-label="Started">{{ $l->started_at->format('Y-m-d H:i:s') }}</td>
                    <td data-label="Duration (s)">{{ $l->duration_s ?? 'in progress' }}</td>
                    <td data-label="Type">{{ $l->stop_type }}</td>
                    <td data-label="Terminal">{{ $l->in_terminal ? 'Yes' : '' }}</td>
                    <td data-label="Board/Alight">{{ $l->boarded_count }}/{{ $l->alighted_count }}</td>
                    <td data-label="Waiting at start">{{ $l->active_at_start }}</td>
                    <td data-label="Nearest (m)">{{ $l->nearest_indication_m === null ? '' : number_format($l->nearest_indication_m, 0) }}</td>
                    <td data-label="Zero demand">{{ $l->is_zero_demand ? 'Yes' : 'No' }}</td>
                    <td data-label="Advice shown">{{ $l->recommendation_at_start }}</td>
                    <td data-label="Review">{{ $l->needs_review ? 'Check' : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="15" class="muted">No stops logged yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endsection
