<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /** Usage: ->middleware('role:driver') or 'role:admin,driver'. */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (!$user) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Please log in.'], 401)
                : redirect()->guest(route('login'));   // remembers the page, so login returns there
        }
        if (!in_array($user->role, $roles, true)) {
            abort(403, 'You do not have access to this page.');
        }
        return $next($request);
    }
}
