<?php

namespace App\Http\Middleware;

use App\Services\PenaltyService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureNotBlacklisted
{
    /**
     * Handle an incoming request.
     * While blacklisted, booking submission and form access must be blocked with a message showing the end date.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user) {
            $penaltyService = app(PenaltyService::class);

            if ($penaltyService->isUserBlacklisted($user)) {
                $endDate = $penaltyService->getBlacklistEndDate($user);
                $endDateFormatted = $endDate ? $endDate->format('d M Y') : 'the end of semester';
                $message = "Blacklisted until {$endDateFormatted}. Room booking is prohibited during this period.";

                if ($request->expectsJson()) {
                    return response()->json(['message' => $message], 403);
                }

                return redirect()->route('blacklist.index')->with('error', $message);
            }
        }

        return $next($request);
    }
}
