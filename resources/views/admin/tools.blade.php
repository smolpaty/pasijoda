{{-- 12102026 start pat Admin Tools --}}
@extends('layouts.app')
@section('title', 'Data & admins')

@section('content')
    <h2>Data &amp; admins</h2>
    <h3>Clear test data</h3>
    <p class="muted">Use before the formal evaluation. This cannot be undone.</p>
    @if ($locked)<div class="stale-note" role="status"><strong>Settings are locked, so clearing is blocked.</strong></div>@endif
    <div class="card">
        @foreach ([
            'stops' => 'Stop logs',
            'runs' => 'Test runs (with scenario marks and observer notes)',
            'sus' => 'SUS survey responses',
            'history' => 'Waiting indications, GPS positions and on-board taps',
        ] as $key => $label)
            <form method="POST" action="{{ route('admin.tools.clear') }}" class="row mb-s" onsubmit="return confirm('Delete all: {{ $label }}? This cannot be undone.')">
                @csrf
                <input type="hidden" name="what" value="{{ $key }}">
                <input type="hidden" name="confirm" value="DELETE">
                <span style="min-width:280px">{{ $label }} ({{ $counts[$key] }} {{ $key === 'history' ? 'waiting records' : 'rows' }})</span>
                <button class="btn small danger" type="submit">Clear</button>
            </form>
        @endforeach
    </div>

    <h3>Administrators</h3>
    <div class="card scroll">
        <table class="stack">
            <thead><tr><th>Name</th><th>Email</th><th></th></tr></thead>
            <tbody>
            @foreach ($admins as $a)
                <tr>
                    <td data-label="Name">{{ $a->name }}</td>
                    <td data-label="Email">{{ $a->email }}</td>
                    <td>
                        @if ($a->id !== auth()->id())
                            <form method="POST" action="{{ route('admin.tools.admins.destroy', $a) }}" onsubmit="return confirm('Delete this admin account?')">@csrf @method('DELETE')<button class="btn small danger" type="submit">Delete</button></form>
                        @else
                            <span class="muted">you</span>
                        @endif
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card">
        <h3>Create an admin account</h3>
        <form method="POST" action="{{ route('admin.tools.admins.store') }}">
            @csrf
            <label for="an">Name</label>
            <input id="an" type="text" name="name" required>
            <label for="ae">Email</label>
            <input id="ae" type="email" name="email" required>
            @include('partials.password', ['id' => 'ap', 'name' => 'password', 'label' => 'Password (at least 8 characters)', 'auto' => 'new-password', 'errorOnTop' => true])
            <p><button class="btn" type="submit">Create admin</button></p>
        </form>
    </div>
@endsection
{{-- 12102026 end pat --}}
