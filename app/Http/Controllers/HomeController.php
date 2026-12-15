<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\Vehicle;

class HomeController extends Controller
{
    public function index()
    {
        //12102026 start pat Home Rework
        if (auth()->check()) {
            $u = auth()->user();
            return redirect()->route($u->isAdmin() ? 'admin.dashboard' : ($u->isDriver() ? 'driver' : 'passenger'));
        }
        //12102026 end pat
        // jeepneys that sent a position recently (shown on the start screen)
        $live = Vehicle::where('position_at', '>=', now()->subSeconds((int) Setting::val('stale_after_s')))->count();
        return view('home', ['live' => $live]);
    }
}
