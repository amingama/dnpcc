<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $available = array_keys(config('app.available_locales', ['tet' => []]));

        // Priority 1: Direct query parameter ?lang=xx
        if ($request->has('lang') && in_array($request->get('lang'), $available)) {
            $locale = $request->get('lang');
            session(['locale' => $locale]);

            // Persist to user record if logged in
            if (Auth::check()) {
                $user = Auth::user();
                if (property_exists($user, 'locale') || $user->getConnection()->getSchemaBuilder()->hasColumn($user->getTable(), 'locale')) {
                    $user->update(['locale' => $locale]);
                }
            }
        }
        // Priority 2: Authenticated user profile preference
        elseif (Auth::check() && !empty(Auth::user()->locale) && in_array(Auth::user()->locale, $available)) {
            $locale = Auth::user()->locale;
            session(['locale' => $locale]);
        }
        // Priority 3: Session (e.g. guest language choice)
        elseif (session()->has('locale') && in_array(session('locale'), $available)) {
            $locale = session('locale');
        }
        // Priority 4: Default application locale (Tetum)
        else {
            $locale = config('app.locale', 'tet');
        }

        App::setLocale($locale);

        return $next($request);
    }
}
