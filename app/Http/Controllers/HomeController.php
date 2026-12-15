<?php

namespace App\Http\Controllers;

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
        return view('home');
    }
}
