@extends('layouts.app')
@section('title', 'Jeepneys')

@section('content')
    <h2>Jeepneys</h2>

    <div class="card scroll">
        <table class="stack">
            <thead><tr><th>Plate</th><th>Name</th><th>Capacity</th><th>On board</th><th>Last position</th><th></th></tr></thead>
            <tbody>
            @forelse ($vehicles as $v)
                <tr>
                    <td data-label="Plate"><strong>{{ $v->plate }}</strong></td>
                    <td data-label="Name"><input type="text" name="name" form="uf{{ $v->id }}" value="{{ $v->name }}" style="min-width:120px"></td>
                    <td data-label="Capacity"><input type="number" name="capacity" form="uf{{ $v->id }}" value="{{ $v->capacity }}" min="1" max="60" style="width:80px"></td>
                    <td data-label="On board">{{ $v->on_board }}</td>
                    <td data-label="Last position">{{ $v->position_at ? $v->position_at->diffForHumans() : 'never' }}</td>
                    <td class="row">
                        <button class="btn small grey" type="submit" form="uf{{ $v->id }}">Save</button>
                        <button class="btn small danger" type="submit" form="df{{ $v->id }}">Delete</button>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No jeepneys yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @foreach ($vehicles as $v)
        <form id="uf{{ $v->id }}" method="POST" action="{{ route('admin.vehicles.update', $v) }}">@csrf @method('PUT')</form>
        <form id="df{{ $v->id }}" method="POST" action="{{ route('admin.vehicles.destroy', $v) }}" onsubmit="return confirm('Delete this jeepney?')">@csrf @method('DELETE')</form>
    @endforeach

    <div class="card">
        <h3>Add a jeepney</h3>
        <form method="POST" action="{{ route('admin.vehicles.store') }}">
            @csrf
            <div class="grid two">
                <div><label for="plate">Plate number</label><input id="plate" type="text" name="plate" required maxlength="20" autocapitalize="characters" autocorrect="off" spellcheck="false" class="plate"></div>
                <div><label for="name">Name (optional)</label><input id="name" type="text" name="name"></div>
                <div><label for="capacity">Capacity (passengers)</label><input id="capacity" type="number" name="capacity" value="18" min="1" max="60" required></div>
            </div>
            <p><button class="btn" type="submit">Add</button></p>
        </form>
    </div>
@endsection
