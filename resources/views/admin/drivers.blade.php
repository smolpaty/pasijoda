@extends('layouts.app')
@section('title', 'Drivers')

@section('content')
    @include('admin._nav')
    <h2>Driver accounts</h2>
    <p class="muted">Only the administrator creates driver accounts. Each driver is linked to one jeepney.</p>

    <div class="card scroll">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Jeepney</th><th>New password (optional)</th><th></th></tr></thead>
            <tbody>
            @forelse ($drivers as $d)
                <tr>
                    <td>{{ $d->name }} {{-- 12102026 start pat Driver Register --}}@unless ($d->vehicle_id)<span class="badge">Pending</span>@endunless{{-- 12102026 end pat --}}</td>
                    <td>{{ $d->email }}</td>
                    <td>
                        <select name="vehicle_id" form="uf{{ $d->id }}">
                            <option value="">- none -</option>
                            @foreach ($vehicles as $v)
                                <option value="{{ $v->id }}" @selected($d->vehicle_id === $v->id)>{{ $v->plate }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input type="password" name="password" form="uf{{ $d->id }}" placeholder="leave empty to keep"></td>
                    <td class="row">
                        <button class="btn small" type="submit" form="uf{{ $d->id }}">Save</button>
                        <button class="btn small amber" type="submit" form="df{{ $d->id }}">Delete</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="muted">No driver accounts yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @foreach ($drivers as $d)
        <form id="uf{{ $d->id }}" method="POST" action="{{ route('admin.drivers.update', $d) }}">@csrf @method('PUT')</form>
        <form id="df{{ $d->id }}" method="POST" action="{{ route('admin.drivers.destroy', $d) }}" onsubmit="return confirm('Delete this driver account?')">@csrf @method('DELETE')</form>
    @endforeach

    <div class="card">
        <h3>Create a driver account</h3>
        <form method="POST" action="{{ route('admin.drivers.store') }}">
            @csrf
            <div class="grid two">
                <div><label for="name">Name</label><input id="name" type="text" name="name" required></div>
                <div><label for="email">Email</label><input id="email" type="email" name="email" required></div>
                <div><label for="password">Password (at least 8 characters)</label><input id="password" type="password" name="password" required></div>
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
            <p><button class="btn" type="submit">Create driver</button></p>
        </form>
    </div>
@endsection
