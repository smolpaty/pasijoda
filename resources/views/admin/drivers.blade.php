@extends('layouts.app')
@section('title', 'Drivers')

@section('content')
    <h2>Drivers</h2>
    <details class="how"><summary>How this works</summary>
        <p class="muted mt0">Drivers can register themselves with their plate number. A new account stays <strong>Pending</strong> until you approve it here. You can also create driver accounts yourself.</p>
        <p class="muted">To approve a driver, check that the plate number is really theirs. Choose a different jeepney and press Save first if it is wrong, then Approve.</p>
    </details>

    @if ($shared->isNotEmpty())
        <div class="stale-note" role="status">
            Some drivers use the same jeepney. This is fine for two shifts, but check it is not a mistake:
            @foreach ($shared as $vid => $names)
                <strong>{{ $vehicles->firstWhere('id', $vid)?->plate }}</strong> ({{ implode(', ', $names) }}){{ $loop->last ? '.' : ';' }}
            @endforeach
        </div>
    @endif

    <div class="card scroll">
        <table class="cards roomy">
            <thead><tr><th>Name</th><th>Email</th><th>Status</th><th>Jeepney</th><th>New password (optional)</th><th></th></tr></thead>
            <tbody>
            @forelse ($drivers as $d)
                <tr @class(['hl' => session('hl') === $d->id])>
                    <td data-label="Name">{{ $d->name }}</td>
                    <td data-label="Email">{{ $d->email }}</td>
                    <td data-label="Status">
                        @if (!$d->approved)<span class="badge warn">Pending</span>@else<span class="badge ok">Approved</span>@endif
                        @if ($d->vehicle_id && $shared->has($d->vehicle_id))<span class="badge">Same jeepney as another driver</span>@endif
                    </td>
                    <td data-label="Jeepney">
                        <select name="vehicle_id" form="uf{{ $d->id }}" aria-label="Jeepney for {{ $d->name }}">
                            <option value="">- none -</option>
                            @foreach ($vehicles as $v)
                                <option value="{{ $v->id }}" @selected($d->vehicle_id === $v->id)>{{ $v->plate }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td data-label="New password (optional)"><input type="password" name="password" form="uf{{ $d->id }}" placeholder="leave empty to keep" autocomplete="new-password"></td>
                    <td class="row">
                        @if (!$d->approved)
                            <button class="btn small" type="submit" form="af{{ $d->id }}">Approve</button>
                        @endif
                        <button class="btn small grey" type="submit" form="uf{{ $d->id }}">Save</button>
                        <button class="btn small danger" type="submit" form="df{{ $d->id }}">{{ $d->approved ? 'Delete' : 'Reject' }}</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No driver accounts yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @foreach ($drivers as $d)
        <form id="uf{{ $d->id }}" method="POST" action="{{ route('admin.drivers.update', $d) }}">@csrf @method('PUT')</form>
        <form id="af{{ $d->id }}" method="POST" action="{{ route('admin.drivers.approve', $d) }}">@csrf</form>
        <form id="df{{ $d->id }}" method="POST" action="{{ route('admin.drivers.destroy', $d) }}" onsubmit="return confirm('{{ $d->approved ? 'Delete this driver account?' : 'Reject and delete this account?' }}')">@csrf @method('DELETE')</form>
    @endforeach

    <div class="card">
        <h3>Create a driver account</h3>
        <form method="POST" action="{{ route('admin.drivers.store') }}">
            @csrf
            <div class="grid two">
                <div><label for="name">Name</label><input id="name" type="text" name="name" required></div>
                <div><label for="email">Email</label><input id="email" type="email" name="email" required></div>
                <div>@include('partials.password', ['id' => 'password', 'name' => 'password', 'label' => 'Password (at least 8 characters)', 'auto' => 'new-password', 'errorOnTop' => true])</div>
                <div>
                    <label for="vehicle_id">Jeepney</label>
                    <select id="vehicle_id" name="vehicle_id">
                        <option value="">- none -</option>
                        @foreach ($vehicles as $v)
                            <option value="{{ $v->id }}">{{ $v->plate }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <p class="mb0"><button class="btn" type="submit">Create driver</button></p>
        </form>
    </div>
@endsection
