<?php

namespace App\Http\Controllers;

use App\Models\Setting;

class DriverController extends Controller
{
    /** Driver interface (role: driver). */
    public function index()
    {
        $vehicle = auth()->user()->vehicle;
        return view('driver', ['vehicle' => $vehicle, 'syncInterval' => (int) Setting::val('sync_interval_s')]);
    }
}
