<?php

namespace App\Http\Controllers\GA;

use App\Http\Controllers\Controller;
use App\Models\Request as RequestModel;
use App\Models\RoomBooking;
use App\Models\User;
use App\Services\ConflictService;
use App\Services\NotificationService;
use App\Services\SetupResponseService;
use App\Services\StatusService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingReviewController extends Controller
{
    public function show(RoomBooking $booking, ConflictService $conflictService): View
    {
        $booking->load([
            'room.category',
            'request.requester.facultyUnit',
            'eventType',
            'activities',
            'bookingEquipments.equipmentItem',
            'auditoriumRequirement',
            'vendorInfo',
            'documents',
            'statusHistories.changedByUser',
            'setupResponse',
        ]);

        $setupConflict = $conflictService->findApprovedSetupConflict($booking);
        $setupProposalCandidates = $conflictService->findSameRoomDateSetupProposals($booking);
        $hasProposalConflict = $conflictService->hasProposalSetupConflict($booking, $setupProposalCandidates);
        $setupOptions = ConflictService::setupOptions();

        return view('ga.bookings.review', compact(
            'booking',
            'setupConflict',
            'setupProposalCandidates',
            'hasProposalConflict',
            'setupOptions'
        ));
    }

    public function updateStatus(
        Request $request,
        RoomBooking $booking,
        StatusService $statusService,
        NotificationService $notificationService
    ): RedirectResponse {
        $user = auth()->user();

        if ($user->role !== User::GA_STAFF) {
            abort(403, 'Unauthorized. Only General Affairs staff are authorized to decide booking requests.');
        }

        if ($request->has('status') && is_string($request->input('status'))) {
            $request->merge(['status' => strtoupper($request->input('status'))]);
        }

        $isRejecting = $request->input('status') === RequestModel::REJECTED;

        $request->validate([
            'status' => ['required', Rule::in([RequestModel::APPROVED, RequestModel::REJECTED, RequestModel::PENDING])],
            'rejection_reason' => array_merge(
                ['required_if:status,' . RequestModel::REJECTED, 'nullable', 'string'],
                $isRejecting ? ['min:10'] : []
            ),
            'setup_agreed' => ['nullable', 'boolean'],
            'override_reason' => ['nullable', 'string', 'max:255'],
        ], [
            'rejection_reason.required_if' => __('errors_myspace.ga.rejection_reason_min'),
            'rejection_reason.min' => __('errors_myspace.ga.rejection_reason_min'),
        ]);

        $newStatus = $request->input('status');

        if ($newStatus === RequestModel::REJECTED) {
            $reason = trim((string) $request->input('rejection_reason', ''));
            if ($reason === '') {
                return back()->withInput()->with('error', 'A rejection reason is required to reject a booking.');
            }

            $statusService->rejectBooking($booking, $reason, $user);

            $booking->load(['request.requester', 'room']);
            $notificationService->sendBookingRejectedNotification($booking, $reason);

            return redirect()->route('ga.bookings.review', $booking)
                ->with('success', "Booking {$booking->reference_no} has been rejected.");
        }

        if ($newStatus === RequestModel::APPROVED) {
            try {
                $statusService->approveBooking(
                    $booking,
                    $user,
                    $request->boolean('setup_agreed'),
                    $request->input('override_reason')
                );
            } catch (ValidationException $e) {
                $firstMsg = collect($e->errors())->flatten()->first() ?? 'Cannot approve booking.';
                return back()->with('error', $firstMsg);
            }

            $booking->load(['request.requester', 'room']);
            $notificationService->sendBookingApprovedNotification($booking);

            return redirect()->route('ga.bookings.review', $booking)
                ->with('success', "Booking {$booking->reference_no} has been approved.");
        }

        return redirect()->route('ga.bookings.review', $booking)
            ->with('info', "Booking {$booking->reference_no} kept pending.");
    }

    /**
     * R21. GA can propose a different setup for a PENDING booking.
     */
    public function proposeSetup(
        Request $request,
        RoomBooking $booking,
        SetupResponseService $setupResponseService
    ): RedirectResponse {
        $user = auth()->user();

        if ($user->role !== User::GA_STAFF) {
            abort(403, 'Unauthorized.');
        }

        $request->validate([
            'proposed_room_setup' => ['required', 'string', 'max:40'],
            'proposed_note' => ['nullable', 'string', 'max:255'],
        ]);

        $setupResponseService->proposeSetup(
            $booking,
            $user,
            (string) $request->input('proposed_room_setup'),
            $request->input('proposed_note')
        );

        return redirect()->route('ga.bookings.review', $booking)
            ->with('success', "Setup proposal sent to requester for booking {$booking->reference_no}.");
    }
}
