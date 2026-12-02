<?php

namespace App\Services;

use App\Models\Request as RequestModel;
use App\Models\RoomBooking;
use App\Models\SetupResponse;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SetupResponseService
{
    /**
     * R21. GA can propose a different setup for a PENDING booking.
     * Creates or updates setup_responses with response = PENDING, proposed_room_setup, proposed_note, proposed_by, proposed_at.
     */
    public function proposeSetup(RoomBooking $booking, User $gaStaff, string $proposedSetup, ?string $proposedNote = null): SetupResponse
    {
        return DB::transaction(function () use ($booking, $gaStaff, $proposedSetup, $proposedNote): SetupResponse {
            if ($booking->status !== RequestModel::PENDING) {
                throw ValidationException::withMessages([
                    'proposed_room_setup' => 'Setup can only be proposed for a PENDING booking.',
                ]);
            }

            $now = Carbon::now('Asia/Jakarta');

            return SetupResponse::updateOrCreate(
                ['request_id' => $booking->request_id],
                [
                    'proposed_room_setup' => trim($proposedSetup),
                    'proposed_note' => $proposedNote,
                    'proposed_by' => $gaStaff->id,
                    'proposed_at' => $now,
                    'response' => SetupResponse::PENDING,
                    'response_note' => null,
                    'responded_at' => null,
                ]
            );
        });
    }

    /**
     * R21. The requester answers AGREED or DISAGREED with an optional note.
     */
    public function respondToSetup(RoomBooking $booking, User $requester, string $decision, ?string $responseNote = null): SetupResponse
    {
        return DB::transaction(function () use ($booking, $requester, $decision, $responseNote): SetupResponse {
            if ((int) $booking->user_id !== (int) $requester->id) {
                abort(403, 'Only the booking owner can respond to a setup proposal.');
            }

            $normalized = match (strtoupper(trim($decision))) {
                'AGREE', 'AGREED' => SetupResponse::AGREED,
                'DISAGREE', 'DISAGREED' => SetupResponse::DISAGREED,
                default => throw ValidationException::withMessages([
                    'response' => 'Response must be AGREED or DISAGREED.',
                ]),
            };

            $now = Carbon::now('Asia/Jakarta');
            $existing = SetupResponse::where('request_id', $booking->request_id)->lockForUpdate()->first();

            $proposedSetup = $existing?->proposed_room_setup;
            if (! $proposedSetup) {
                $conflict = RoomBooking::where('room_id', $booking->room_id)
                    ->whereDate('event_date', $booking->event_date)
                    ->where('request_id', '!=', $booking->request_id)
                    ->whereHas('request', fn ($q) => $q->where('status', RequestModel::APPROVED))
                    ->where('room_setup', '!=', $booking->room_setup)
                    ->first();
                $proposedSetup = $conflict?->room_setup ?? $booking->room_setup;
            }

            $setupResponse = SetupResponse::updateOrCreate(
                ['request_id' => $booking->request_id],
                [
                    'proposed_room_setup' => $proposedSetup,
                    'proposed_note' => $existing?->proposed_note,
                    'proposed_by' => $existing?->proposed_by,
                    'proposed_at' => $existing?->proposed_at ?? $now,
                    'response' => $normalized,
                    'response_note' => $responseNote,
                    'responded_at' => $now,
                ]
            );

            return $setupResponse;
        });
    }
}
