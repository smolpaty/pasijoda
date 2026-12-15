<?php

namespace App\Http\Controllers;

use App\Models\Setting;

class DriverController extends Controller
{
    /** Driver interface (role: driver). */
    public function index()
    {
        $user = auth()->user();
        return view('driver', [
            'vehicle' => $user->vehicle,
            'approved' => (bool) $user->approved,   //15122026 ai
            'syncInterval' => (int) Setting::val('sync_interval_s'),
        ]);
    }
}
