<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

//12102026 start pat Account
class AccountController extends Controller
{
    public function show()
    {
        return view('account');
    }

    //12102026 start pat Plate Assign
    public function vehicle(Request $request)
    {
        $user = $request->user();
        abort_unless($user->isDriver(), 403);
        $data = $request->validate(['plate' => ['required', 'string', 'min:3', 'max:20', 'regex:/^[A-Za-z0-9 \-]+$/']]);
        if ($user->hasOpenRun()) {
            return back()->withErrors(['plate' => 'A test run is still open for your jeepney. Ask the admin to end it first.']);
        }
        $newId = \App\Models\Vehicle::findOrCreateByPlate($data['plate'])->id;
        if ((int) $newId === (int) $user->vehicle_id) {
            return back()->with('status', 'That is already your jeepney.');
        }
        //15122026 ai: a changed jeepney must be approved again
        $user->vehicle_id = $newId;
        $user->approved = false;
        $user->save();

        return back()->with('status', 'Jeepney changed. The admin must approve it before you can drive.');
    }
    //12102026 end pat

    public function password(Request $request)
    {
        $request->validate([
            'current_password' => 'required|string',
            'password' => 'required|string|min:8|confirmed',
        ]);
        $user = $request->user();
        if (!Hash::check($request->input('current_password'), $user->password)) {
            return back()->withErrors(['current_password' => 'The current password is not correct.']);
        }
        $user->password = Hash::make($request->input('password'));
        $user->save();

        return back()->with('status', 'Password changed.');
    }
}
//12102026 end pat
