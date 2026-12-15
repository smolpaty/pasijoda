@php
    $groups = [
        'Setup' => [['admin.route', 'Route'], ['admin.vehicles', 'Jeepneys'], ['admin.drivers', 'Drivers'], ['admin.settings', 'Settings']],
        'Study' => [['admin.runs', 'Test runs'], ['admin.stops', 'Stop logs'], ['admin.calibration', 'Calibration'], ['admin.sus', 'SUS results']],
        'Tools' => [['admin.tools', 'Data & admins']],
    ];
@endphp
<nav aria-label="Admin">
    <a class="{{ request()->routeIs('admin.dashboard') ? 'on' : '' }}" href="{{ route('admin.dashboard') }}">Dashboard</a>
    @foreach ($groups as $title => $items)
        <b class="g">{{ $title }}</b>
        @foreach ($items as [$name, $label])
            <a class="{{ request()->routeIs($name) ? 'on' : '' }}" href="{{ route($name) }}">{{ $label }}</a>
        @endforeach
    @endforeach
</nav>
