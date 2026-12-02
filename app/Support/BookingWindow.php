<?php

namespace App\Support;

use App\Models\Room;
use Carbon\Carbon;

class BookingWindow
{
    /**
     * Today in Asia/Jakarta at 00:00:00.
     */
    public static function today(): Carbon
    {
        return Carbon::now('Asia/Jakarta')->startOfDay();
    }

    /**
     * Earliest bookable date for a specific room: today + $room->lead_time_days.
     */
    public static function earliestBookableDate(Room $room): Carbon
    {
        return self::today()->addDays((int) $room->lead_time_days);
    }

    /**
     * Earliest bookable date across any active room: today + smallest lead_time_days among AVAILABLE rooms.
     */
    public static function earliestBookableDateAny(): Carbon
    {
        $minLeadDays = Room::where('status', Room::AVAILABLE)->min('lead_time_days');

        return self::today()->addDays((int) ($minLeadDays ?? 3));
    }

    /**
     * Latest bookable date: today + 1 month.
     */
    public static function latestBookableDate(): Carbon
    {
        return self::today()->addMonth();
    }

    /**
     * True only if the room status is AVAILABLE, $date >= earliestBookableDate($room), and $date <= latestBookableDate().
     */
    public static function isBookable(Room $room, Carbon $date): bool
    {
        if ($room->status !== Room::AVAILABLE) {
            return false;
        }

        $target = $date->copy()->timezone('Asia/Jakarta')->startOfDay();

        return $target->gte(self::earliestBookableDate($room))
            && $target->lte(self::latestBookableDate());
    }
}
