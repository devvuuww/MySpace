<?php

namespace App\Support;

use App\Models\Room;
use App\Services\AvailabilityService;
use Carbon\Carbon;

class RoomBookability
{
    /**
     * Determine whether a room is bookable on the given date.
     *
     * A room is bookable on the date only when ALL are true:
     * - rooms.status is AVAILABLE (not UNDER_RENOVATION or CLOSED).
     * - BookingWindow::isBookable($room, $date) is true (lead time and one-month window).
     * - At least one free 30-minute cell inside the room's operating hours on that date,
     *   which is at least 30 minutes long, using AvailabilityService (pending and approved block).
     *
     * @param  array<string, mixed>|null  $roomSummary
     */
    public static function forDate(Room $room, Carbon $date, ?array $roomSummary = null): bool
    {
        if ($room->status !== Room::AVAILABLE) {
            return false;
        }

        $targetDate = $date->copy()->timezone('Asia/Jakarta')->startOfDay();

        if (! BookingWindow::isBookable($room, $targetDate)) {
            return false;
        }

        $availability = app(AvailabilityService::class);
        $cells = is_array($roomSummary['cells'] ?? null)
            ? $roomSummary['cells']
            : $availability->cellsForRoomDate($room, $targetDate->toDateString());

        foreach ($cells as $cell) {
            $isAvailable = strtolower((string) ($cell['status'] ?? '')) === 'available';
            $duration = (int) (($cell['end_minutes'] ?? 0) - ($cell['start_minutes'] ?? 0));
            if ($isAvailable && $duration >= 30) {
                return true;
            }
        }

        return false;
    }
}
