@extends('layouts.app')
@section('title', 'Test runs')
@section('main_class', 'wide')

@section('content')
    <h2>Test runs</h2>
    <details class="how"><summary>How this works</summary>
        <p class="muted mt0">A run is one trip. In <strong>advice</strong> mode the driver sees STOP / CONTINUE. In <strong>record</strong> mode the advice is hidden and the system only records stops (the control condition). Tap a scenario at its start and end so the stops in between are tagged S1 to S5.</p>
    </details>
    @if ($locked)<p><strong>Settings are locked</strong> (evaluation mode).</p>@endif

    <div class="card">
        <h3>Start a run</h3>
        <form method="POST" action="{{ route('admin.runs.start') }}" class="row">
            @csrf
            <select name="vehicle_id" required>@foreach ($vehicles as $v)<option value="{{ $v->id }}">{{ $v->plate }}</option>@endforeach</select>
            <select name="mode"><option value="advice">Advice mode</option><option value="record">Record mode (advice hidden)</option></select>
            <input type="number" name="trip_no" min="1" value="1" style="width:90px" title="Trip number">
            <input name="notes" maxlength="200" placeholder="Notes (optional)">
            <button class="btn" type="submit">Start run</button>
        </form>
    </div>

    @foreach ($runs as $r)
        @php $open = is_null($r->ended_at); $mark = $r->marks->whereNull('ended_at')->first(); @endphp
        <div class="card">
            <p class="mt0"><strong>Run #{{ $r->id }}</strong> · {{ $r->vehicle?->plate }} · {{ $r->mode }} · trip {{ $r->trip_no }} ·
                {{ $r->started_at->format('Y-m-d H:i') }} {{ $open ? '(running)' : 'to ' . $r->ended_at->format('H:i') }}
                @if ($r->notes) · {{ $r->notes }} @endif</p>
            @if ($open)
                <div class="row">
                    @foreach ($scenarios as $code => $label)
                        <form method="POST" action="{{ route('admin.runs.scenario', $r) }}">@csrf
                            <input type="hidden" name="code" value="{{ $code }}">
                            <input type="hidden" name="action" value="{{ $mark && $mark->code === $code ? 'end' : 'start' }}">
                            <button class="btn small {{ $mark && $mark->code === $code ? '' : 'grey' }}" type="submit" title="{{ $label }}">{{ $mark && $mark->code === $code ? 'End ' . $code : 'Start ' . $code }}</button>
                        </form>
                    @endforeach
                    <form method="POST" action="{{ route('admin.runs.note', $r) }}" class="row">@csrf
                        <input type="hidden" name="note" value="stop">
                        <button class="btn small" type="submit" title="Tap when the jeepney really stops">Observer: it stopped now</button>
                    </form>
                    <form method="POST" action="{{ route('admin.runs.end', $r) }}">@csrf<button class="btn small grey" type="submit" data-hold="Hold to end the run">End run</button></form>
                </div>
                @if ($mark)<p class="muted">Scenario {{ $mark->code }} running since {{ $mark->started_at->format('H:i:s') }}.</p>@endif
            @endif
            @if ($r->marks->isNotEmpty())
                <p class="muted mb0">Scenarios: @foreach ($r->marks as $m){{ $m->code }} ({{ $m->started_at->format('H:i:s') }}–{{ $m->ended_at?->format('H:i:s') ?? '...' }}) @endforeach</p>
            @endif
        </div>
    @endforeach

    <p class="muted">Scenario meaning: @foreach ($scenarios as $label) {{ $label }}; @endforeach</p>
@endsection
