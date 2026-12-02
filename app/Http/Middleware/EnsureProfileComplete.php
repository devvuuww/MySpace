<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileComplete
{
    /**
     * Redirect every authenticated request to /profile/complete if npm_nik, faculty_unit_id, or phone is empty,
     * except /profile/complete, the profile update submission, and logout.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && (! $user->isProfileComplete() || empty($user->npm_nik) || empty($user->faculty_unit_id) || empty($user->phone))) {
            $isCompletePage = $request->is('profile/complete');
            $isProfileSubmit = ($request->is('profile') || $request->is('profile/complete'))
                && in_array($request->method(), ['PUT', 'PATCH', 'POST'], true);
            $isLogout = $request->is('logout');

            if (! $isCompletePage && ! $isProfileSubmit && ! $isLogout) {
                return redirect()->route('profile.complete');
            }
        }

        return $next($request);
    }
}
