{{-- System Usability Scale. Statements stay in standard English wording (changing them affects validity, DECISIONS Q17).
     With JavaScript: one statement per screen, word-labelled answers, progress bar. Without it: one long form. --}}
@extends('layouts.app')
@section('title', 'Usability survey')
@section('main_class', 'app')
@section('inline_errors', 'answers')

@section('content')
    @if ($done)
        <div class="card center">
            <span class="ticksvg">@include('partials.icon', ['ic' => 'check', 'sz' => 56])</span>
            <h2>You already answered</h2>
            <p class="muted">This phone or account has already sent the survey. Thank you for your help.</p>
            <a class="btn big" href="{{ route('home') }}">@include('partials.icon', ['ic' => 'bus']) Back to start</a>
        </div>
    @else
    @php $scale = [1 => 'Strongly disagree', 2 => 'Disagree', 3 => 'Neutral', 4 => 'Agree', 5 => 'Strongly agree']; @endphp
    <div class="card sus">
        <h2>Usability survey</h2>
        <div class="progress" aria-hidden="true"><span id="sus-bar"></span></div>
        <p id="sus-count" class="muted mt0" aria-live="polite"></p>
        @error('answers')<div class="field-err">{{ $message }}</div>@enderror
        <form id="sus-form" method="POST" action="{{ route('sus.store') }}">
            @csrf
            <input type="hidden" name="device_token" id="device_token">
            <section class="sus-step" data-step="0">
                <h3>I am a</h3>
                <div class="choices">
                    <label class="choice"><input type="radio" name="respondent_type" value="passenger" required @checked(old('respondent_type', $type) === 'passenger')><span>Commuter</span></label>
                    <label class="choice"><input type="radio" name="respondent_type" value="driver" @checked(old('respondent_type', $type) === 'driver')><span>Jeepney driver</span></label>
                </div>
                <p class="muted">Next: 10 short statements. For each, choose how much you agree.</p>
            </section>
            @foreach ($items as $i => $text)
                <section class="sus-step" data-step="{{ $i + 1 }}">
                    <p class="muted mb-xs stepno">Statement {{ $i + 1 }} of {{ count($items) }}</p>
                    <h3 class="sus-q">{{ $text }}</h3>
                    <div class="choices" role="radiogroup" aria-label="Statement {{ $i + 1 }}">
                        @foreach ($scale as $v => $word)
                            <label class="choice"><input type="radio" name="answers[{{ $i }}]" value="{{ $v }}" required @checked((int) old('answers.' . $i) === $v)><span><b>{{ $v }}</b> {{ $word }}</span></label>
                        @endforeach
                    </div>
                </section>
            @endforeach
            <div class="sus-nav">
                <button id="sus-back" class="btn grey" type="button" hidden>Back</button>
                <button id="sus-next" class="btn" type="button" hidden>Next</button>
                <button id="sus-submit" class="btn" type="submit">Send answers</button>
            </div>
        </form>
    </div>
    @endif
@endsection

@unless ($done)
@push('scripts')
<script>
(function () {
  var form = document.getElementById('sus-form');
  if (!form) return;
  try { document.getElementById('device_token').value = PS.guestToken(); } catch (e) { /* storage blocked */ }
  var steps = [].slice.call(form.querySelectorAll('.sus-step'));
  var back = document.getElementById('sus-back'), next = document.getElementById('sus-next'), send = document.getElementById('sus-submit');
  var bar = document.getElementById('sus-bar'), count = document.getElementById('sus-count');
  var cur = 0, total = steps.length;
  form.classList.add('paged');
  var answered = function (s) { return !!s.querySelector('input:checked'); };
  // start at "I am a"; after a validation error (old answers kept) open at the first unanswered statement
  cur = 0;
  if (steps.slice(1).some(answered)) { for (cur = 1; cur < total - 1 && answered(steps[cur]); cur++) {} }

  function show(i, dir) {
    cur = Math.max(0, Math.min(total - 1, i));
    steps.forEach(function (s, k) {
      s.hidden = k !== cur;
      if (k === cur && dir) PS.bump(s, dir > 0 ? 'slide-l' : 'slide-r');
    });
    var done = steps.filter(answered).length;
    bar.style.width = Math.round(done / total * 100) + '%';
    count.textContent = cur === 0 ? 'Step 1 of ' + total : 'Statement ' + cur + ' of ' + (total - 1);
    back.hidden = cur === 0;
    var last = cur === total - 1;
    next.hidden = last;
    next.disabled = !answered(steps[cur]);
    send.hidden = !last;
    send.disabled = steps.some(function (s) { return !answered(s); });
  }
  form.addEventListener('change', function () {
    PS.buzz(15);
    show(cur);
    // move on by itself shortly after an answer, so each statement is one tap
    if (cur < total - 1) setTimeout(function () { if (answered(steps[cur])) show(cur + 1, 1); }, 280);
  });
  back.addEventListener('click', function () { show(cur - 1, -1); });
  next.addEventListener('click', function () { show(cur + 1, 1); });
  show(cur);
})();
</script>
@endpush
@endunless
