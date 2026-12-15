<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Language of the commuter and driver screens: English (default) or Tagalog, chosen with /lang/{code} and kept in a cookie. */
class SetLocale
{
    public const LOCALES = ['en', 'fil'];

    public function handle(Request $request, Closure $next): Response
    {
        $lang = $request->cookie('ps_lang');
        if (in_array($lang, self::LOCALES, true)) {
            app()->setLocale($lang);
        }

        return $next($request);
    }
}
