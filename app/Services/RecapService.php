<?php

namespace App\Services;

use App\Models\BannerRequest;
use App\Models\Holiday;
use App\Models\Request as RequestModel;
use App\Models\RoomBooking;
use Carbon\Carbon;

class RecapService
{
    public function __construct(
        protected NotificationService $notificationService
    ) {}

    /**
     * R18. Working day = Monday to Friday (Asia/Jakarta) AND date is not in holidays.
     */
    public function isWorkingDay(?Carbon $date = null): bool
    {
        $target = ($date ?? Carbon::now('Asia/Jakarta'))->copy()->setTimezone('Asia/Jakarta');

        if ($target->isWeekend()) {
            return false;
        }

        return ! Holiday::whereDate('holiday_date', $target->toDateString())->exists();
    }

    /**
     * R18. Send daily recap at 08:00 Asia/Jakarta on working days only,
     * and only when at least one PENDING room booking or banner request exists. Sort by event date.
     */
    public function sendDailyRecapIfDue(?Carbon $date = null): array
    {
        $target = ($date ?? Carbon::now('Asia/Jakarta'))->copy()->setTimezone('Asia/Jakarta');

        if (! $this->isWorkingDay($target)) {
            return [
                'sent' => false,
                'reason' => 'Not a working day (weekend or holiday).',
                'bookings_count' => 0,
                'banners_count' => 0,
            ];
        }

        $pendingBookings = RoomBooking::with(['room.category', 'request.requester'])
            ->whereHas('request', fn ($q) => $q->where('status', RequestModel::PENDING))
            ->orderBy('event_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();

        $pendingBanners = BannerRequest::with(['bannerLocation', 'bannerType', 'request.requester'])
            ->whereHas('request', fn ($q) => $q->where('status', RequestModel::PENDING))
            ->orderBy('start_date', 'asc')
            ->get();

        if ($pendingBookings->isEmpty() && $pendingBanners->isEmpty()) {
            return [
                'sent' => false,
                'reason' => 'No pending requests today.',
                'bookings_count' => 0,
                'banners_count' => 0,
            ];
        }

        $items = $this->notificationService->buildRecapItems($pendingBookings, $pendingBanners);

        $sent = $this->notificationService->sendGaDailyRecap([
            'date' => $target,
            'items' => $items,
            'pending_bookings_count' => $pendingBookings->count(),
            'pending_banners_count' => $pendingBanners->count(),
            'bookings' => $pendingBookings,
            'banners' => $pendingBanners,
        ]);

        return [
            'sent' => $sent,
            'reason' => 'Sent daily recap.',
            'bookings_count' => $pendingBookings->count(),
            'banners_count' => $pendingBanners->count(),
        ];
    }
}
