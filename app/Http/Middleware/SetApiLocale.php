<?php

namespace App\Http\Middleware;

use App\Support\Locales;
use Closure;
use Illuminate\Http\Request;

class SetApiLocale
{
    public function handle(Request $request, Closure $next)
    {
        $supported = Locales::configured();
        $default   = Locales::EN;

        $header = (string) $request->header('Accept-Language', $default);
        $first  = strtolower(trim(explode(',', $header)[0]));
        $locale = explode('-', $first)[0];

        if (!in_array($locale, $supported, true)) {
            $locale = $default;
        }

        app()->setLocale($locale);

        return $next($request);
    }
}
