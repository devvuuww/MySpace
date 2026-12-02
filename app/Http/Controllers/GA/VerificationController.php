<?php

namespace App\Http\Controllers\GA;

use App\Exceptions\SemesterNotConfiguredException;
use App\Http\Controllers\Controller;
use App\Models\ClassroomVerification;
use App\Models\Request as RequestModel;
use App\Models\RoomBooking;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PenaltyService;
use App\Services\VerificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class VerificationController extends Controller
{
    public function index(): View
    {
        $flaggedBookings = RoomBooking::with(['room.category', 'request.requester', 'classroomVerification'])
            ->whereHas('classroomVerification', fn ($q) => $q->whereNull('result'))
            ->orderBy('event_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->paginate(15);

        return view('ga.verification.index', compact('flaggedBookings'));
    }

    public function verify(
        Request $request,
        RoomBooking $booking,
        VerificationService $verificationService,
        PenaltyService $penaltyService,
        NotificationService $notificationService
    ): RedirectResponse {
        $user = auth()->user();

        if ($user->role !== User::GA_STAFF) {
            abort(403, 'Unauthorized. Only GA Staff can record verification results.');
        }

        if ($booking->status !== RequestModel::APPROVED) {
            return redirect()->route('ga.verification.index')
                ->with('info', 'This booking no longer needs verification.');
        }

        if ($request->has('result') && is_string($request->input('result'))) {
            $request->merge(['result' => strtoupper($request->input('result'))]);
        }

        $request->validate([
            'result' => ['required', Rule::in([ClassroomVerification::IN_USE, ClassroomVerification::EMPTY])],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $outcome = $verificationService->verifyClassroom(
                $booking,
                (string) $request->input('result'),
                $user,
                $penaltyService,
                $notificationService,
                $request->input('note')
            );
        } catch (SemesterNotConfiguredException $e) {
            return redirect()->route('ga.verification.index')
                ->with('error', $e->getMessage());
        }

        if ($outcome['result'] === ClassroomVerification::IN_USE) {
            return redirect()->route('ga.verification.index')
                ->with('success', "Booking {$booking->reference_no} verified as IN USE. Room remains approved.");
        }

        return redirect()->route('ga.verification.index')
            ->with('success', "Booking {$booking->reference_no} verified as EMPTY. Room has been released and violation recorded. ({$outcome['notice']})");
    }
}
