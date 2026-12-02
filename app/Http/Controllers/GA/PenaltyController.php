<?php

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Violation;
use App\Support\ViolationLabel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PenaltyController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $selectedUserId = $request->query('user_id');
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        $activeBlacklistConstraint = function ($q) use ($today) {
            $q->whereDate('start_date', '<=', $today)
                ->whereDate('end_date', '>=', $today)
                ->with('violation')
                ->orderByDesc('end_date');
        };

        $query = Violation::with([
            'user' => function ($q) use ($activeBlacklistConstraint) {
                $q->with(['facultyUnit', 'blacklists' => $activeBlacklistConstraint])
                    ->withCount('violations');
            },
            'booking.room',
            'booking.request',
        ])->orderByDesc('confirmed_at');

        if ($search !== '') {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('npm_nik', 'like', "%{$search}%");
            });
        }

        if ($selectedUserId) {
            $query->where('user_id', $selectedUserId);
        }

        $violations = $query->paginate(20)->withQueryString();

        $selectedUser = null;
        $noMatchingRequester = false;

        if ($selectedUserId) {
            $selectedUser = User::with(['facultyUnit', 'blacklists' => $activeBlacklistConstraint])
                ->withCount('violations')
                ->find($selectedUserId);
            if (! $selectedUser) {
                $noMatchingRequester = true;
            }
        } elseif ($search !== '') {
            $matchingUsers = User::with(['facultyUnit', 'blacklists' => $activeBlacklistConstraint])
                ->withCount('violations')
                ->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('npm_nik', 'like', "%{$search}%");
                })
                ->get();

            if ($matchingUsers->isEmpty()) {
                $noMatchingRequester = true;
            } else {
                $selectedUser = $matchingUsers->first();
            }
        } else {
            $selectedUser = $violations->first()?->user
                ?? User::with(['facultyUnit', 'blacklists' => $activeBlacklistConstraint])
                    ->withCount('violations')
                    ->whereHas('blacklists', $activeBlacklistConstraint)
                    ->first();
        }

        $userBlacklist = null;
        $userViolations = collect();
        $userStanding = 'Good standing';
        $userBlacklistReason = null;

        if ($selectedUser) {
            if (! $selectedUser->relationLoaded('blacklists')) {
                $selectedUser->load(['blacklists' => $activeBlacklistConstraint]);
            }

            $userBlacklist = $selectedUser->blacklists->first();
            $userViolations = Violation::with(['booking.room', 'booking.request'])
                ->where('user_id', $selectedUser->id)
                ->orderByDesc('confirmed_at')
                ->get();

            if ($userBlacklist) {
                $userStanding = 'Blacklisted';
                $causeType = $userBlacklist->violation?->violation_type
                    ?? $userViolations->first()?->violation_type;
                $userBlacklistReason = $causeType
                    ? 'Reason: ' . ViolationLabel::for($causeType)
                    : 'Reason: Repeated policy violations in the current semester.';
            } elseif ($userViolations->isNotEmpty()) {
                $userStanding = 'Warning';
            } else {
                $userStanding = 'Good standing';
            }
        }

        $requesterStandings = [];
        foreach ($violations as $violation) {
            $reqUser = $violation->user;
            if (! $reqUser || isset($requesterStandings[$reqUser->id])) {
                continue;
            }
            $activeBl = $reqUser->blacklists->first();
            $vCount = (int) ($reqUser->violations_count ?? 1);
            $requesterStandings[$reqUser->id] = [
                'status' => $activeBl ? 'Blacklisted' : ($vCount > 0 ? 'Warning' : 'Good standing'),
                'active_blacklist' => $activeBl,
            ];
        }

        return view('ga.penalties.index', compact(
            'violations',
            'search',
            'selectedUserId',
            'selectedUser',
            'userBlacklist',
            'userViolations',
            'userStanding',
            'userBlacklistReason',
            'requesterStandings',
            'noMatchingRequester'
        ));
    }
}
