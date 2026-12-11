<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Support\Facades\App;

class SetLocale
{
    public function handle($request, Closure $next)
    {
        $locale = session('locale');

        if (!in_array($locale, ['en', 'ar'], true)) {
            $locale = $request->cookie('locale');
        }

        if (!in_array($locale, ['en', 'ar'], true)) {
            $locale = 'ar';
        }

        session(['locale' => $locale]);
        App::setLocale($locale);

        return $next($request);
    }
}
