<?php

namespace App\Services;

use App\Models\Room;
use App\Support\BookingWindow;
use Carbon\Carbon;

class BookingRulesService
{
    /**
     * R20. Rooms with status UNDER_RENOVATION or CLOSED cannot be booked.
     */
    public function isRoomBookable(Room $room): bool
    {
        return $room->status === Room::AVAILABLE;
    }

    /**
     * R2. Lead time: event_date >= today (Asia/Jakarta) + rooms.lead_time_days.
     * Use rooms.lead_time_days, not the category default.
     */
    public function getEarliestBookableDate(Room $room): Carbon
    {
        return BookingWindow::earliestBookableDate($room);
    }

    /**
     * R3. Maximum advance: event_date <= today + 1 month.
     */
    public function getLatestBookableDate(): Carbon
    {
        return BookingWindow::latestBookableDate();
    }

    /**
     * R2 & R3 check.
     */
    public function isWithinAllowedWindow(Room $room, string $eventDate): bool
    {
        $target = Carbon::parse($eventDate, 'Asia/Jakarta')->startOfDay();

        return BookingWindow::isBookable($room, $target);
    }

    /**
     * R7. Auditorium requirements are stored only when the room's category is_auditorium = 1.
     */
    public function shouldStoreAuditoriumRequirements(Room $room): bool
    {
        $room->loadMissing('category');
        return (bool) ($room->category?->is_auditorium);
    }

    /**
     * R8. Vendor & mandatory documents check.
     */
    public function validateMandatoryDocuments(array $documents, bool $hasVendor, bool $hasGoodsInOut = false, bool $rulesConfirmed = true): bool
    {
        if (empty($documents['room_permission']) && empty($documents['ROOM_PERMISSION_FORM'])) {
            return false;
        }

        if ($hasVendor) {
            if (! $rulesConfirmed) {
                return false;
            }
            $hasWorkPermit = ! empty($documents['work_permit']) || ! empty($documents['WORK_PERMIT_FORM']);
            $hasJsa = ! empty($documents['jsa']) || ! empty($documents['JSA']);
            $hasWorkerId = ! empty($documents['ktp']) || ! empty($documents['WORKER_ID']);

            if (! $hasWorkPermit || ! $hasJsa || ! $hasWorkerId) {
                return false;
            }

            if ($hasGoodsInOut) {
                $hasGoodsForm = ! empty($documents['goods_in_out']) || ! empty($documents['GOODS_IN_OUT_FORM']);
                if (! $hasGoodsForm) {
                    return false;
                }
            }
        }

        return true;
    }
}
