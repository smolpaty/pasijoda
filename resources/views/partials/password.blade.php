{{-- Password field with a Show/Hide button and its own error line. Vars: id, name, label, auto --}}
<label for="{{ $id }}">{{ $label }}</label>
<div class="pw">
    <input id="{{ $id }}" type="password" name="{{ $name }}" required autocomplete="{{ $auto }}" class="@error($name) is-bad @enderror">
    <button type="button" class="pwtoggle" aria-pressed="false" aria-controls="{{ $id }}">Show</button>
</div>
@error($name)<div class="field-err" role="alert">{{ $message }}</div>@enderror
@once
    @push('scripts')
        <script>
            document.querySelectorAll('.pwtoggle').forEach(function (b) {
                b.addEventListener('click', function () {
                    var i = document.getElementById(b.getAttribute('aria-controls')), show = i.type === 'password';
                    i.type = show ? 'text' : 'password'; b.textContent = show ? 'Hide' : 'Show'; b.setAttribute('aria-pressed', show ? 'true' : 'false');
                });
            });
        </script>
    @endpush
@endonce
