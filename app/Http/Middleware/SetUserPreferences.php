<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

class SetUserPreferences
{
    public function handle(Request $request, Closure $next): Response
    {
        $profile = $request->user()?->profile;
        $locale = $profile?->locale ?: $request->session()->get('locale', config('app.locale'));
        $locale = in_array($locale, ['en', 'ar'], true) ? $locale : 'en';
        App::setLocale($locale);
        Carbon::setLocale($locale);

        return $next($request);
    }
}
