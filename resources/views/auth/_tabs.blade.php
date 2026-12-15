{{-- Log in | Create account switch, shown on both auth pages (restyled 15122026; was 12102026 pat Unified Auth) --}}
@php $roleQ = request('role') === 'driver' ? ['role' => 'driver'] : []; @endphp
<div class="seg">
    <a class="{{ request()->routeIs('login') ? 'on' : '' }}" href="{{ route('login', $roleQ) }}">Log in</a>
    <a class="{{ request()->routeIs('register') ? 'on' : '' }}" href="{{ route('register', $roleQ) }}">Create account</a>
</div>
