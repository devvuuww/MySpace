<?php

namespace App\Services;

use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SetupResponse;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ConflictService
{
    /**
     * Lock the room row for atomic conflict checking inside a transaction.
     */
    public function lockRoom(int $roomId): Room
    {
        return Room::where('id', $roomId)->lockForUpdate()->firstOrFail();
    }

    /**
     * R4. Overlap: a room booking blocks a slot when another room_bookings row has the same room_id
     * and event_date, its request status is PENDING or APPROVED, and start_time < new end_time AND end_time > new start_time.
     */
    public function hasRoomConflict(int $roomId, string $eventDate, string $startTime, string $endTime, ?int $ignoreRequestId = null): bool
    {
        if (DB::transactionLevel() > 0) {
            Room::where('id', $roomId)->lockForUpdate()->first();
        }

        $formattedStart = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
        $formattedEnd = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;

        $query = RoomBooking::where('room_id', $roomId)
            ->whereDate('event_date', $eventDate)
            ->whereHas('request', function ($q) {
                $q->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]);
            })
            ->where('start_time', '<', $formattedEnd)
            ->where('end_time', '>', $formattedStart);

        if ($ignoreRequestId) {
            $query->where('request_id', '!=', $ignoreRequestId);
        }

        return $query->exists();
    }

    public function checkSlotAvailability(int $roomId, string $eventDate, string $startTime, string $endTime, ?int $ignoreRequestId = null): bool
    {
        return ! $this->hasRoomConflict($roomId, $eventDate, $startTime, $endTime, $ignoreRequestId);
    }

    public function findConflictingBookings(int $roomId, string $eventDate, string $startTime, string $endTime, ?int $ignoreRequestId = null): Collection
    {
        $formattedStart = strlen($startTime) === 5 ? $startTime . ':00' : $startTime;
        $formattedEnd = strlen($endTime) === 5 ? $endTime . ':00' : $endTime;

        $query = RoomBooking::with('request.requester')
            ->where('room_id', $roomId)
            ->whereDate('event_date', $eventDate)
            ->whereHas('request', function ($q) {
                $q->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]);
            })
            ->where('start_time', '<', $formattedEnd)
            ->where('end_time', '>', $formattedStart);

        if ($ignoreRequestId) {
            $query->where('request_id', '!=', $ignoreRequestId);
        }

        return $query->get();
    }

    /**
     * R5. Find all pending/approved bookings on the same room and date with a different room_setup.
     */
    public function detectSetupConflict(RoomBooking $booking): Collection
    {
        return RoomBooking::with('request')
            ->where('room_id', $booking->room_id)
            ->whereDate('event_date', $booking->event_date)
            ->where('request_id', '!=', $booking->request_id)
            ->whereHas('request', function ($q) {
                $q->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]);
            })
            ->where('room_setup', '!=', $booking->room_setup)
            ->get();
    }

    /**
     * R5. Find another APPROVED booking on the same room and date with a different room_setup.
     */
    public function findApprovedSetupConflict(RoomBooking $booking): ?RoomBooking
    {
        return RoomBooking::with('request')
            ->where('room_id', $booking->room_id)
            ->whereDate('event_date', $booking->event_date)
            ->where('request_id', '!=', $booking->request_id)
            ->whereHas('request', function ($q) {
                $q->where('status', RequestModel::APPROVED);
            })
            ->where('room_setup', '!=', $booking->room_setup)
            ->first();
    }

    /**
     * Hardcoded room setup options used when GA proposes a room arrangement.
     *
     * @return array<int, string>
     */
    public static function setupOptions(): array
    {
        return [
            'Classroom',
            'Stage',
            'Theater',
            'U-Shape',
            'Roundtable',
            'Boardroom',
            'Open Space',
        ];
    }

    /**
     * Find other PENDING or APPROVED bookings on the same room_id and event_date
     * that have a GA setup proposal in setup_responses (single query with eager loading).
     */
    public function findSameRoomDateSetupProposals(RoomBooking $booking): Collection
    {
        return RoomBooking::with([
                'request.requester:id,name,email',
                'setupResponse',
            ])
            ->where('room_id', $booking->room_id)
            ->whereDate('event_date', $booking->event_date)
            ->where('request_id', '!=', $booking->request_id)
            ->whereHas('request', function ($q) {
                $q->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]);
            })
            ->whereHas('setupResponse', function ($q) {
                $q->whereNotNull('proposed_room_setup')
                    ->where('proposed_room_setup', '!=', '');
            })
            ->orderBy('start_time', 'asc')
            ->get();
    }

    /**
     * Compare the current booking's GA setup proposal (if any) against same-room, same-date candidates.
     * Returns true only when the current booking also has a GA proposal and at least one candidate's
     * proposed setup differs (case-insensitively).
     */
    public function hasProposalSetupConflict(RoomBooking $booking, Collection $candidates): bool
    {
        $currentSetup = strtolower(trim((string) ($booking->setupResponse?->proposed_room_setup ?? '')));
        if ($currentSetup === '' || $candidates->isEmpty()) {
            return false;
        }

        return $candidates->contains(function (RoomBooking $candidate) use ($currentSetup): bool {
            $candidateSetup = strtolower(trim((string) ($candidate->setupResponse?->proposed_room_setup ?? '')));

            return $candidateSetup !== '' && $candidateSetup !== $currentSetup;
        });
    }
}
