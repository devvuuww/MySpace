<?php

namespace App\Services;

use App\Models\BannerRequest;
use App\Models\ClassroomVerification;
use App\Models\Request as RequestModel;
use App\Models\RoomBooking;
use App\Models\RoomCategory;
use Carbon\Carbon;

class UrgencyService
{
    public const HIGH = 'HIGH';
    public const MEDIUM = 'MEDIUM';
    public const LOW = 'LOW';

    /**
     * R19. Urgency: days = event_date (or banner start_date) - today.
     * - Classroom and banner: HIGH if days <= 3, MEDIUM if 4 to 7, LOW if > 7.
     * - Auditorium (room_categories.is_auditorium = 1): HIGH if days <= 5, MEDIUM if 6 to 7, LOW if > 7.
     * - Other categories follow classroom thresholds.
     */
    public function calculateUrgency(RoomCategory|string|bool|null $category, $targetDate): string
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();
        $target = ($targetDate instanceof Carbon)
            ? $targetDate->copy()->startOfDay()
            : Carbon::parse($targetDate, 'Asia/Jakarta')->startOfDay();

        $days = (int) $today->diffInDays($target, false);

        $isAuditorium = false;
        if ($category instanceof RoomCategory) {
            $isAuditorium = (bool) $category->is_auditorium || $category->code === 'AUDITORIUM';
        } elseif (is_bool($category)) {
            $isAuditorium = $category;
        } elseif (is_string($category)) {
            $isAuditorium = strtoupper($category) === 'AUDITORIUM';
        }

        if ($isAuditorium) {
            if ($days <= 5) {
                return self::HIGH;
            }
            if ($days <= 7) {
                return self::MEDIUM;
            }
            return self::LOW;
        }

        if ($days <= 3) {
            return self::HIGH;
        }
        if ($days <= 7) {
            return self::MEDIUM;
        }

        return self::LOW;
    }

    public function getDashboardUrgencySummary(): array
    {
        $pendingBookings = RoomBooking::with(['room.category', 'request'])
            ->whereHas('request', fn ($q) => $q->where('status', RequestModel::PENDING))
            ->get();

        $pendingBanners = BannerRequest::with('request')
            ->whereHas('request', fn ($q) => $q->where('status', RequestModel::PENDING))
            ->get();

        $high = 0;
        $medium = 0;
        $low = 0;

        foreach ($pendingBookings as $b) {
            $urgency = $this->calculateUrgency($b->room?->category, $b->event_date);
            if ($urgency === self::HIGH) {
                $high++;
            } elseif ($urgency === self::MEDIUM) {
                $medium++;
            } else {
                $low++;
            }
        }

        foreach ($pendingBanners as $bnr) {
            $urgency = $this->calculateUrgency('BANNER', $bnr->start_date);
            if ($urgency === self::HIGH) {
                $high++;
            } elseif ($urgency === self::MEDIUM) {
                $medium++;
            } else {
                $low++;
            }
        }

        $flaggedNoShows = ClassroomVerification::whereNull('result')->count();

        return [
            'total_pending' => $pendingBookings->count() + $pendingBanners->count(),
            'high' => $high,
            'medium' => $medium,
            'low' => $low,
            'HIGH' => $high,
            'MEDIUM' => $medium,
            'LOW' => $low,
            'flagged' => $flaggedNoShows,
        ];
    }
}
