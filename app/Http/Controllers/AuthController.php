<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $cred = $request->validate(['email' => 'required|email', 'password' => 'required|string']);

        // At most 5 wrong passwords per email and IP address, then a wait (stops password guessing).
        $key = 'login|' . Str::lower($cred['email']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            return back()->withErrors(['email' => 'Too many tries. Wait ' . RateLimiter::availableIn($key) . ' seconds and try again.'])->onlyInput('email');
        }
        if (!Auth::attempt($cred, $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            return back()->withErrors(['email' => 'These credentials do not match our records.'])->onlyInput('email');
        }
        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended($this->home(Auth::user()));
    }

    public function showRegister(Request $request)
    {
        return view('auth.register', ['role' => $request->query('role') === 'driver' ? 'driver' : 'passenger']);
    }

    //12102026 start pat Unified Auth
    /** Passenger or driver accounts. Admin accounts are only created by an admin. */
    public function register(Request $request)
    {
        $data = $request->validate([
            'role' => 'required|in:passenger,driver',
            'name' => 'required|string|max:100',
            'email' => 'required|email|max:150|unique:users,email',
            'password' => 'required|string|min:8|confirmed',
            'plate' => ['required_if:role,driver', 'nullable', 'string', 'min:3', 'max:20', 'regex:/^[A-Za-z0-9 \-]+$/'],
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => $data['role'] === 'driver' ? User::ROLE_DRIVER : User::ROLE_PASSENGER,
            'vehicle_id' => $data['role'] === 'driver' ? Vehicle::findOrCreateByPlate($data['plate'])->id : null,
            'approved' => $data['role'] !== 'driver',   //15122026 ai: a driver waits for admin approval
        ]);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route($user->isDriver() ? 'driver' : 'passenger');
    }
    //12102026 end pat

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('home');
    }

    private function home(User $user): string
    {
        return match ($user->role) {
            User::ROLE_ADMIN => route('admin.dashboard'),
            User::ROLE_DRIVER => route('driver'),
            default => route('passenger'),
        };
    }
}
