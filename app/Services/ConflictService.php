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
}
