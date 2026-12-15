{{-- "Add to home screen" offer. Hidden until the browser says the app can be installed (common.js, beforeinstallprompt). --}}
<div id="install" class="card" hidden>
    {{ __('Add PASIJODA to your home screen so it opens like an app.') }}
    <div class="row" style="margin-top:8px">
        <button id="btn-install" class="btn small" type="button">{{ __('Add to home screen') }}</button>
        <button id="btn-install-no" class="btn small grey" type="button">{{ __('Not now') }}</button>
    </div>
</div>
