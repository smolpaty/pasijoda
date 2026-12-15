<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

//12102026 start pat Admin Tools
class ToolsController extends Controller
{
    private const CLEARABLE = [
        'stops' => ['stop_logs'],
        'runs' => ['scenario_marks', 'observer_notes', 'runs'],
        'sus' => ['sus_responses'],
        'history' => ['passenger_tracks', 'waiting_indications', 'vehicle_positions', 'on_board_events'],
    ];

    public function index()
    {
        $counts = [];
        foreach (self::CLEARABLE as $key => $tables) {
            $counts[$key] = DB::table($tables[count($tables) - 1])->count();
        }
        return view('admin.tools', [
            'counts' => $counts,
            'admins' => User::where('role', User::ROLE_ADMIN)->orderBy('name')->get(),
            'locked' => Setting::locked(),
        ]);
    }

    public function clear(Request $request)
    {
        $data = $request->validate(['what' => 'required|in:stops,runs,sus,history', 'confirm' => 'required|in:DELETE']);
        if (Setting::locked()) {
            return back()->withErrors(['what' => 'Settings are locked for the evaluation. Unlock them first.']);
        }
        DB::transaction(function () use ($data) {
            foreach (self::CLEARABLE[$data['what']] as $table) {
                DB::table($table)->delete();
            }
        });
        return back()->with('status', 'Cleared: ' . $data['what'] . '.');
    }

    public function adminStore(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8',
        ]);
        User::create([
            'name' => $data['name'], 'email' => $data['email'],
            'password' => Hash::make($data['password']), 'role' => User::ROLE_ADMIN,
        ]);
        return back()->with('status', 'Admin account created.');
    }

    public function adminDestroy(Request $request, User $user)
    {
        abort_unless($user->isAdmin(), 404);
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['admin' => 'You cannot delete your own account.']);
        }
        $user->delete();
        return back()->with('status', 'Admin account deleted.');
    }
}
//12102026 end pat
