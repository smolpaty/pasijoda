<?php

namespace App\Http\Controllers;

use App\Models\Setting;

class PassengerController extends Controller
{
    /** Passenger interface. Works in guest mode or logged in. */
    public function index()
    {
        return view('passenger', ['syncInterval' => (int) Setting::val('sync_interval_s')]);
    }
}
