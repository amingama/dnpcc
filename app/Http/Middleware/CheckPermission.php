<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        if (!$user->is_active) {
            auth()->logout();
            return redirect()->route('login')->withErrors(['username' => 'Ita-boot nia konta dezativadu ona husi administradór.']);
        }

        if ($user->hasPermission($permission)) {
            return $next($request);
        }

        abort(403, "Ita-boot la iha lisensa ({$permission}) atu hala'o asaun ida ne'e.");
    }
}
