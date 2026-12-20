@extends('layouts.app')
@section('title', 'Calibration')
@section('main_class', 'wide')

@section('content')
    <h2>Calibration</h2>
    <details class="how"><summary>How this works</summary>
        <p class="muted mt0">Tunes the stop detection. Pick a recorded run. The page replays its GPS trail with the values below and compares the detected stops with the observer notes ("it stopped now" taps). Change the values, press Replay, and when the match is good copy them to the Settings page.</p>
    </details>

    <div class="card">
        <label for="run" class="mt0">Run to replay</label>
        <div class="row">
            <select id="run">@if ($runs->isEmpty())<option value="">No recorded runs yet</option>@endif @foreach ($runs as $r)<option value="{{ $r->id }}">Run #{{ $r->id }} · {{ $r->vehicle?->plate }} · {{ $r->mode }} · {{ $r->started_at->format('m-d H:i') }}</option>@endforeach</select>
            <button class="btn" id="load" type="button">Load</button>
            <span id="info" class="muted"></span>
        </div>
        <div class="row" style="margin-top:10px">
            @foreach ([['slowSpeed','Slow speed (m/s)'],['stopMove','Moved less than (m)'],['stopWindow','Window (s)'],['minStop','Shortest stop (s)'],['resume','Moving again (m)'],['maxAcc','Worst accuracy (m)']] as [$k,$l])
                <label style="min-width:130px">{{ $l }}<input type="number" step="any" min="0" id="p_{{ $k }}" value="{{ $params[$k] }}"></label>
            @endforeach
        </div>
        <p><button class="btn" id="replay" type="button">Replay</button></p>
    </div>

    <div class="card" id="result" style="display:none">
        <h3>Result</h3>
        <p id="summary"></p>
        <div class="scroll"><table><thead><tr><th>Detected stop start</th><th>Duration (s)</th><th>Matches a note?</th><th>Recorded by the live app?</th></tr></thead><tbody id="rows"></tbody></table></div>
        <p class="muted">Observer notes without a detected stop (missed): <span id="missed">-</span></p>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/stopdetect.js') }}?v={{ filemtime(public_path('js/stopdetect.js')) }}"></script>
    <script>
        (function () {
            var data = null, tol = 15;
            function $(id) { return document.getElementById(id); }
            function ts(t) { var d = new Date(t * 1000); return d.toLocaleTimeString(); }
            $('load').onclick = function () {
                $('info').textContent = 'Loading...';
                fetch('{{ route('admin.calibration.data') }}?run=' + $('run').value, { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (r) { return r.json(); })
                    .then(function (d) { data = d; $('info').textContent = d.fixes.length + ' GPS points, ' + d.notes.length + ' observer notes, ' + d.stops.length + ' live stops.'; })
                    .catch(function () { $('info').textContent = 'Could not load the run.'; });
            };
            $('replay').onclick = function () {
                if (!data) { $('info').textContent = 'Load a run first.'; return; }
                var p = {};
                ['slowSpeed', 'stopMove', 'stopWindow', 'minStop', 'resume', 'maxAcc'].forEach(function (k) { p[k] = parseFloat($('p_' + k).value); });
                var stops = StopDetect.run(data.fixes, p), usedNotes = {}, matched = 0, rows = '';
                stops.forEach(function (s) {
                    var hit = null;
                    data.notes.forEach(function (n, i) { if (n.t >= s.t - tol && n.t <= s.tEnd + tol) { hit = i; } });
                    if (hit !== null) { usedNotes[hit] = true; matched++; }
                    var live = data.stops.some(function (l) { return Math.abs(l.start - s.t) <= tol; });
                    rows += '<tr><td>' + ts(s.t) + '</td><td>' + s.durationS + '</td><td>' + (hit !== null ? 'Yes' : 'No note') + '</td><td>' + (live ? 'Yes' : 'No') + '</td></tr>';
                });
                var missed = [];
                data.notes.forEach(function (n, i) { if (!usedNotes[i]) { missed.push(ts(n.t)); } });
                $('rows').innerHTML = rows || '<tr><td colspan="4" class="muted">No stops detected.</td></tr>';
                $('missed').textContent = missed.length ? missed.join(', ') : 'none';
                var prec = stops.length ? Math.round(matched / stops.length * 100) : 0;
                var rec = data.notes.length ? Math.round((data.notes.length - missed.length) / data.notes.length * 100) : 0;
                $('summary').textContent = stops.length + ' stops detected, ' + data.notes.length + ' observer notes. Detected stops with a note: ' + prec + '%. Notes found: ' + rec + '%. (Notes match within ' + tol + ' s.)';
                $('result').style.display = '';
            };
        })();
    </script>
@endpush
