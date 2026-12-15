{{-- 12102026 start pat Unified Auth --}}
<div class="row mb-m">
    <a class="btn small {{ request()->routeIs('login') ? '' : 'grey' }}" href="{{ route('login') }}">Log in</a>
    <a class="btn small {{ request()->routeIs('register') ? '' : 'grey' }}" href="{{ route('register') }}">Register</a>
</div>
{{-- 12102026 end pat --}}
