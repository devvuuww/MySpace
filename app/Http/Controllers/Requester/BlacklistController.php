<?php

namespace App\Http\Controllers\Requester;

use App\Http\Controllers\Controller;
use App\Models\Violation;
use App\Services\PenaltyService;
use Illuminate\View\View;

class BlacklistController extends Controller
{
    public function index(PenaltyService $penaltyService): View
    {
        $user = auth()->user();

        $activeBlacklist = $penaltyService->getActiveBlacklist($user);
        $violations = Violation::with(['booking.room', 'booking.request'])
            ->where('user_id', $user->id)
            ->orderByDesc('confirmed_at')
            ->get();

        if ($activeBlacklist) {
            $status = 'blacklisted';
        } elseif ($violations->count() === 1) {
            $status = Violation::WARNING;
        } else {
            $status = 'clean';
        }

        return view('blacklist.index', compact('user', 'status', 'activeBlacklist', 'violations'));
    }
}
