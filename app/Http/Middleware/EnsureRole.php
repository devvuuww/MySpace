<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        $allowedRoles = [];
        foreach ($roles as $role) {
            foreach (explode(',', $role) as $r) {
                $allowedRoles[] = strtoupper(trim($r));
            }
        }

        if (! in_array(strtoupper((string) $user->role), $allowedRoles, true)) {
            abort(403, 'Unauthorized role access.');
        }

        return $next($request);
    }
}
