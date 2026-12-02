<?php

namespace App\Services;

use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Support\BookingWindow;
use App\Support\RoomHours;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class AvailabilityService
{
    /**
     * Evaluate a single day's calendar status and short reason for a room.
     *
     * Status is one of:
     *   available, pending, full, closed_past, closed_lead_time, closed_window, room_unavailable
     *
     * When $ignoreBookingWindow is true (GA read-only mode):
     *   - Past dates (< today) return closed_past.
     *   - Unavailable rooms return room_unavailable.
     *   - All other dates (>= today) are not limited by lead time or the one-month window and return their slot status.
     *
     * @param  Collection<int, \App\Models\RoomBooking>  $dayBookings
     * @return array{date: string, day: int, bookable: bool, status: string, reason: string}
     */
    public function evaluateDay(Room $room, Carbon $dayObj, Collection $dayBookings, bool $ignoreBookingWindow = false): array
    {
        $target = $dayObj->copy()->timezone('Asia/Jakarta')->startOfDay();
        $dateStr = $target->toDateString();
        $today = BookingWindow::today();
        $earliest = BookingWindow::earliestBookableDate($room);
        $latest = BookingWindow::latestBookableDate();
        $leadDays = (int) $room->lead_time_days;
        $isPast = $target->lt($today);

        if ($room->status !== Room::AVAILABLE) {
            $statusLabel = $room->status === Room::UNDER_RENOVATION ? 'Under renovation' : 'Closed';

            return [
                'date' => $dateStr,
                'day' => (int) $target->day,
                'bookable' => false,
                'is_past' => $isPast,
                'status' => 'room_unavailable',
                'reason' => "This room is currently {$statusLabel} and cannot be booked.",
            ];
        }

        if (! $ignoreBookingWindow && $isPast) {
            return [
                'date' => $dateStr,
                'day' => (int) $target->day,
                'bookable' => false,
                'is_past' => true,
                'status' => 'closed_past',
                'reason' => "Not bookable until {$earliest->format('d M Y')}. Select an eligible date on the calendar ({$earliest->format('d M Y')} to {$latest->format('d M Y')}) to view bookable times.",
            ];
        }

        if (! $ignoreBookingWindow && ! BookingWindow::isBookable($room, $target)) {
            if ($target->lt($earliest)) {
                return [
                    'date' => $dateStr,
                    'day' => (int) $target->day,
                    'bookable' => false,
                    'is_past' => false,
                    'status' => 'closed_lead_time',
                    'reason' => "Not bookable until {$earliest->format('d M Y')} (minimum {$leadDays} days in advance). Select an eligible date on the calendar ({$earliest->format('d M Y')} to {$latest->format('d M Y')}) to view bookable times.",
                ];
            }

            return [
                'date' => $dateStr,
                'day' => (int) $target->day,
                'bookable' => false,
                'is_past' => false,
                'status' => 'closed_window',
                'reason' => "This date is outside the allowed booking window ({$earliest->format('d M Y')} to {$latest->format('d M Y')}). Select an eligible date on the calendar to book.",
            ];
        }

        $cells = $this->buildCells($room, $dayBookings, true, $ignoreBookingWindow);
        $freeMin = $this->freeMinutes($cells);
        $hasPending = $dayBookings->contains(fn ($b) => strtoupper((string) $b->status) === RequestModel::PENDING);
        $hasApproved = $dayBookings->contains(fn ($b) => strtoupper((string) $b->status) === RequestModel::APPROVED);

        if ($freeMin === 0 && ! $hasPending) {
            return [
                'date' => $dateStr,
                'day' => (int) $target->day,
                'bookable' => true,
                'is_past' => $isPast,
                'status' => $ignoreBookingWindow ? 'approved' : 'full',
                'reason' => 'All operating hours are booked.',
            ];
        }

        if ($hasPending) {
            return [
                'date' => $dateStr,
                'day' => (int) $target->day,
                'bookable' => true,
                'is_past' => $isPast,
                'status' => 'pending',
                'reason' => 'Has pending booking',
            ];
        }

        if ($ignoreBookingWindow && $hasApproved) {
            return [
                'date' => $dateStr,
                'day' => (int) $target->day,
                'bookable' => true,
                'is_past' => $isPast,
                'status' => 'approved',
                'reason' => 'Has approved booking',
            ];
        }

        return [
            'date' => $dateStr,
            'day' => (int) $target->day,
            'bookable' => true,
            'is_past' => $isPast,
            'status' => 'available',
            'reason' => 'Available times',
        ];
    }

    /**
     * Build the full month calendar payload for a room and YYYY-MM month string.
     */
    public function monthGrid(Room $room, string $month, bool $ignoreBookingWindow = false): array
    {
        $monthStart = Carbon::createFromFormat('!Y-m-d', $month . '-01', 'Asia/Jakarta')->startOfMonth();
        $monthEnd = $monthStart->copy()->endOfMonth();

        $monthBookings = $room->roomBookings()
            ->with('request')
            ->whereBetween('event_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->whereHas('request', fn ($q) => $q->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]))
            ->get()
            ->groupBy(fn ($b) => $b->event_date->toDateString());

        $days = [];
        $daysInMonth = $monthStart->daysInMonth;

        for ($d = 1; $d <= $daysInMonth; $d++) {
            $dayObj = $monthStart->copy()->day($d)->startOfDay();
            $dayStr = $dayObj->toDateString();
            $dayBks = $monthBookings->get($dayStr, collect());
            $days[] = $this->evaluateDay($room, $dayObj, $dayBks, $ignoreBookingWindow);
        }

        $earliest = BookingWindow::earliestBookableDate($room);
        $latest = BookingWindow::latestBookableDate();

        return [
            'month' => $monthStart->format('Y-m'),
            'month_label' => $monthStart->format('F Y'),
            'prev_month' => $monthStart->copy()->subMonth()->format('Y-m'),
            'next_month' => $monthStart->copy()->addMonth()->format('Y-m'),
            'start_day_of_week' => (int) $monthStart->dayOfWeek,
            'days_in_month' => (int) $daysInMonth,
            'earliest_bookable_date' => $earliest->toDateString(),
            'latest_bookable_date' => $latest->toDateString(),
            'days' => $days,
        ];
    }

    /**
     * Build the 30-minute timeline grid, booking blocks, summary metrics, and BookingTimeRules UI matrix for a specific day on a room.
     */
    public function dayGrid(Room $room, Carbon $selectedDate, ?Collection $bookings = null, bool $ignoreBookingWindow = false): array
    {
        $target = $selectedDate->copy()->timezone('Asia/Jakarta')->startOfDay();
        $dateStr = $target->toDateString();

        if ($bookings === null) {
            $bookings = $room->roomBookings()
                ->with('request')
                ->whereDate('event_date', $dateStr)
                ->whereHas('request', fn ($q) => $q->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]))
                ->orderBy('start_time')
                ->get();
        }

        $hours = RoomHours::forRoom($room);
        $today = BookingWindow::today();
        $isPast = $target->lt($today);
        $dayEval = $this->evaluateDay($room, $target, $bookings, $ignoreBookingWindow);
        $isDateAllowed = $ignoreBookingWindow
            ? ($room->status === Room::AVAILABLE)
            : BookingWindow::isBookable($room, $target);

        if (! $isDateAllowed) {
            $closedCells = $this->buildCells($room, $bookings, false, $ignoreBookingWindow);

            return [
                'date' => $dateStr,
                'date_label' => $target->format('D d M Y'),
                'bookable' => false,
                'is_past' => $isPast,
                'room_bookable' => $room->status === Room::AVAILABLE,
                'status' => $dayEval['status'],
                'reason' => $dayEval['reason'],
                'operating_hours' => $hours,
                'max_booking_hours' => $room->max_booking_hours,
                'cells' => $closedCells,
                'blocks' => [],
                'slots' => [],
                'free_minutes' => 0,
                'free_hours' => 0,
                'free_hours_display' => '0',
                'next_free_start' => null,
                'next_free' => null,
                'time_rules_matrix' => null,
            ];
        }

        $cells = $this->buildCells($room, $bookings, true, $ignoreBookingWindow);
        $blocks = $this->buildBlocks($bookings, $ignoreBookingWindow);
        $freeMin = $this->freeMinutes($cells);
        $freeHrs = round($freeMin / 60, 1);
        $freeHrsDisplay = ($freeMin % 60 === 0) ? (string) intdiv($freeMin, 60) : number_format($freeMin / 60, 1);
        $nextFreeStart = $this->nextFreeStart($cells);
        $timeRulesMatrix = $ignoreBookingWindow ? null : app(BookingTimeRules::class)->buildUiMatrix($room, $cells);

        return [
            'date' => $dateStr,
            'date_label' => $target->format('D d M Y'),
            'bookable' => true,
            'is_past' => $isPast,
            'room_bookable' => $room->status === Room::AVAILABLE,
            'status' => $dayEval['status'],
            'reason' => $dayEval['reason'],
            'operating_hours' => $hours,
            'max_booking_hours' => $room->max_booking_hours,
            'cells' => $cells,
            'blocks' => $blocks,
            'slots' => $cells,
            'free_minutes' => $freeMin,
            'free_hours' => $freeHrs,
            'free_hours_display' => $freeHrsDisplay,
            'next_free_start' => $nextFreeStart,
            'next_free' => $nextFreeStart ? ($nextFreeStart . ' WIB') : null,
            'time_rules_matrix' => $timeRulesMatrix,
        ];
    }

    /**
     * Build 30-minute cells for a room and date string (used by BookingTimeRules on the server).
     *
     * @return array<int, array<string, mixed>>
     */
    public function cellsForRoomDate(Room $room, string $eventDate, ?int $ignoreRequestId = null): array
    {
        $query = $room->roomBookings()
            ->with('request')
            ->whereDate('event_date', $eventDate)
            ->whereHas('request', fn ($q) => $q->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]))
            ->orderBy('start_time');

        if ($ignoreRequestId !== null) {
            $query->where('request_id', '!=', $ignoreRequestId);
        }

        $bookings = $query->get();

        return $this->buildCells($room, $bookings, $room->status === Room::AVAILABLE, false);
    }

    /**
     * Total free minutes across a day's 30-minute cells.
     *
     * @param  array<int, array<string, mixed>>  $cells
     */
    public function freeMinutes(array $cells): int
    {
        $count = 0;
        foreach ($cells as $cell) {
            if (($cell['status'] ?? '') === 'available') {
                $count++;
            }
        }

        return $count * 30;
    }

    /**
     * Earliest start time ("HH:MM") with at least 30 free minutes, or null if none.
     *
     * @param  array<int, array<string, mixed>>  $cells
     */
    public function nextFreeStart(array $cells): ?string
    {
        foreach ($cells as $cell) {
            if (($cell['status'] ?? '') === 'available') {
                return (string) $cell['start'];
            }
        }

        return null;
    }

    /**
     * Precompute the 30-minute schedule summary per room for a given date (used by Home, rooms.index, and ga.availability.index).
     *
     * @param  Collection<int, Room>  $rooms
     */
    public function summaryForDate(Collection $rooms, Carbon $chosenDate, bool $ignoreBookingWindow = false): array
    {
        $targetDateObj = $chosenDate->copy()->timezone('Asia/Jakarta')->startOfDay();
        $targetDateStr = $targetDateObj->toDateString();
        $today = BookingWindow::today();

        $dayBookingsByRoom = RoomBooking::with('request')
            ->whereDate('event_date', $targetDateStr)
            ->whereHas('request', fn ($q) => $q->whereIn('status', [RequestModel::PENDING, RequestModel::APPROVED]))
            ->orderBy('start_time')
            ->get()
            ->groupBy('room_id');

        $roomSummaries = [];
        foreach ($rooms as $r) {
            $rBookings = $dayBookingsByRoom->get($r->id, collect());
            $roomEarliest = BookingWindow::earliestBookableDate($r);
            $isDateBookableForRoom = $ignoreBookingWindow
                ? ($r->status === Room::AVAILABLE)
                : BookingWindow::isBookable($r, $targetDateObj);

            $hours = RoomHours::forRoom($r);
            $cells = $this->buildCells($r, $rBookings, $isDateBookableForRoom, $ignoreBookingWindow);
            $freeMin = $isDateBookableForRoom ? $this->freeMinutes($cells) : 0;
            $freeHrs = round($freeMin / 60, 1);
            $freeHrsDisplay = ($freeMin % 60 === 0) ? (string) intdiv($freeMin, 60) : number_format($freeMin / 60, 1);
            $nextFreeStart = $isDateBookableForRoom ? $this->nextFreeStart($cells) : null;

            $roomSummaries[$r->id] = [
                'operating_hours' => $hours,
                'cells' => $cells,
                'segments' => $cells,
                'free_minutes' => $freeMin,
                'free_hours' => $freeHrs,
                'free_hours_display' => $freeHrsDisplay,
                'next_free_start' => $nextFreeStart,
                'next_free' => $nextFreeStart ? ($nextFreeStart . ' WIB') : null,
                'earliest_date' => $roomEarliest,
                'earliest_formatted' => $roomEarliest->format('d M Y'),
                'is_bookable_on_date' => $isDateBookableForRoom,
            ];
        }

        return $roomSummaries;
    }

    /**
     * Build 30-minute cells from room open to room close.
     * Status of each cell is one of: available, pending, approved, closed.
     * A booking blocks a cell when cell.start < booking.end AND cell.end > booking.start (using only PENDING and APPROVED bookings).
     *
     * @param  Collection<int, \App\Models\RoomBooking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    protected function buildCells(Room $room, Collection $bookings, bool $isOpenForBooking = true, bool $includeGaDetails = false): array
    {
        $hours = RoomHours::forRoom($room);
        $open = $hours['open'];
        $close = $hours['close'];
        $roomAvailable = $room->status === Room::AVAILABLE;

        $normalizedBookings = [];
        foreach ($bookings as $b) {
            $statusUpper = strtoupper((string) $b->status);
            if (! in_array($statusUpper, [RequestModel::PENDING, RequestModel::APPROVED], true)) {
                continue;
            }
            $bStartMin = RoomHours::toMinutes(substr((string) $b->start_time, 0, 5));
            $bEndMin = RoomHours::toMinutes(substr((string) $b->end_time, 0, 5));
            if ($bStartMin === null || $bEndMin === null) {
                continue;
            }
            $normalizedBookings[] = [
                'model' => $b,
                'start_min' => $bStartMin,
                'end_min' => $bEndMin,
                'status_upper' => $statusUpper,
            ];
        }

        $cells = [];
        for ($m = $open; $m + 30 <= $close; $m += 30) {
            $cStart = $m;
            $cEnd = $m + 30;
            $cStartStr = RoomHours::formatMinutes($cStart);
            $cEndStr = RoomHours::formatMinutes($cEnd);

            if (! $roomAvailable || ! $isOpenForBooking) {
                $cells[] = [
                    'start' => $cStartStr,
                    'end' => $cEndStr,
                    'start_minutes' => $cStart,
                    'end_minutes' => $cEnd,
                    'label' => "{$cStartStr}–{$cEndStr} WIB",
                    'status' => 'closed',
                    'bookable' => false,
                    'booking_id' => null,
                    'reference_no' => null,
                    'event_name' => null,
                    'requester_type' => null,
                    'review_url' => null,
                ];
                continue;
            }

            $cellStatus = 'available';
            $primaryBooking = null;

            foreach ($normalizedBookings as $nb) {
                // cell.start < booking.end AND cell.end > booking.start
                if ($cStart < $nb['end_min'] && $cEnd > $nb['start_min']) {
                    if ($primaryBooking === null || $nb['status_upper'] === RequestModel::APPROVED) {
                        $primaryBooking = $nb['model'];
                        $cellStatus = $nb['status_upper'] === RequestModel::APPROVED ? 'approved' : 'pending';
                    }
                }
            }

            $cells[] = [
                'start' => $cStartStr,
                'end' => $cEndStr,
                'start_minutes' => $cStart,
                'end_minutes' => $cEnd,
                'label' => "{$cStartStr}–{$cEndStr} WIB",
                'status' => $cellStatus,
                'bookable' => $cellStatus === 'available',
                'booking_id' => $primaryBooking?->id,
                'reference_no' => $primaryBooking?->reference_no,
                'event_name' => $includeGaDetails ? $primaryBooking?->event_name : null,
                'requester_type' => ($includeGaDetails && $primaryBooking) ? ucfirst(strtolower((string) $primaryBooking->requester_type)) : null,
                'review_url' => ($includeGaDetails && $primaryBooking) ? route('ga.bookings.review', $primaryBooking) : null,
            ];
        }

        return $cells;
    }

    /**
     * Build timeline blocks for pending and approved bookings on the day.
     * On Requester view ($includeGaDetails = false), shows only time range and status (no requester names or private details).
     * On GA view ($includeGaDetails = true), includes event name, requester type, and link to the GA review page.
     *
     * @param  Collection<int, \App\Models\RoomBooking>  $bookings
     * @return array<int, array<string, mixed>>
     */
    protected function buildBlocks(Collection $bookings, bool $includeGaDetails = false): array
    {
        $activeBookings = $bookings->filter(function ($b) {
            return in_array(strtoupper((string) $b->status), [RequestModel::PENDING, RequestModel::APPROVED], true);
        })->values();

        $blocks = [];
        foreach ($activeBookings as $b) {
            $bStart = substr((string) $b->start_time, 0, 5);
            $bEnd = substr((string) $b->end_time, 0, 5);
            $statusUpper = strtoupper((string) $b->status);
            $statusLower = $statusUpper === RequestModel::APPROVED ? 'approved' : 'pending';

            $otherBookings = [];
            if ($includeGaDetails) {
                foreach ($activeBookings as $ob) {
                    if ((int) $ob->id === (int) $b->id) {
                        continue;
                    }
                    $obStart = substr((string) $ob->start_time, 0, 5);
                    $obEnd = substr((string) $ob->end_time, 0, 5);
                    if ($bStart < $obEnd && $bEnd > $obStart) {
                        $otherBookings[] = [
                            'booking_id' => $ob->id,
                            'reference_no' => $ob->reference_no,
                            'status' => strtolower((string) $ob->status),
                            'event_name' => $ob->event_name,
                            'requester_type' => ucfirst(strtolower((string) $ob->requester_type)),
                            'review_url' => route('ga.bookings.review', $ob),
                        ];
                    }
                }
            }

            $blocks[] = [
                'start' => $bStart,
                'end' => $bEnd,
                'label' => "{$bStart}–{$bEnd} WIB",
                'status' => $statusLower,
                'status_label' => $statusLower === 'approved' ? 'Approved' : 'Pending',
                'booking_id' => $includeGaDetails ? $b->id : null,
                'reference_no' => $includeGaDetails ? $b->reference_no : null,
                'event_name' => $includeGaDetails ? $b->event_name : null,
                'requester_type' => $includeGaDetails ? ucfirst(strtolower((string) $b->requester_type)) : null,
                'review_url' => $includeGaDetails ? route('ga.bookings.review', $b) : null,
                'other_bookings' => $otherBookings,
            ];
        }

        return $blocks;
    }
}
