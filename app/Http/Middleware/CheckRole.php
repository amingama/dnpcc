<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        if (!$user->is_active) {
            auth()->logout();
            return redirect()->route('login')->withErrors(['username' => 'Ita-boot nia konta dezativadu ona husi administradór.']);
        }

        if ($user->isSuperAdmin()) {
            return $next($request);
        }

        $userRole = $user->role?->name;

        if (in_array($userRole, $roles)) {
            return $next($request);
        }

        abort(403, 'Ita-boot la iha autorizasaun atu asesu pájina ida ne\'e.');
    }
}
