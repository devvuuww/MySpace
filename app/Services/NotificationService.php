<?php

namespace App\Services;

use App\Mail\BannerRequestReceived;
use App\Mail\BookingCancelled;
use App\Mail\CheckInReminder;
use App\Mail\DailyRecap;
use App\Mail\NoShowReleased;
use App\Mail\RequestApproved;
use App\Mail\RequestRejected;
use App\Mail\RoomBookingReceived;
use App\Models\BannerRequest;
use App\Models\Notification;
use App\Models\Request as RequestModel;
use App\Models\RoomBooking;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class NotificationService
{
    public static function makeDedupeKey(string $type, ?int $requestId, ?int $userId, ?string $dateStr = null): ?string
    {
        if ($type === Notification::DAILY_RECAP) {
            $d = $dateStr ?: Carbon::now('Asia/Jakarta')->toDateString();

            return $userId ? "DAILY_RECAP:{$d}:{$userId}" : null;
        }

        if ($requestId !== null && $userId !== null) {
            return "{$type}:{$requestId}:{$userId}";
        }

        return null;
    }

    protected function sendMailableAndLog(
        ?int $userId,
        ?int $requestId,
        string $recipient,
        string $notificationType,
        string $subject,
        Mailable $mailable,
        ?string $dedupeKey = null
    ): bool {
        $now = Carbon::now('Asia/Jakarta');
        $resolvedUserId = $userId
            ?? User::where('email', $recipient)->value('id')
            ?? User::where('role', User::GA_STAFF)->orderBy('id')->value('id')
            ?? User::orderBy('id')->value('id');

        $dedupeKey ??= self::makeDedupeKey($notificationType, $requestId, $resolvedUserId, $now->toDateString());

        $existing = null;
        if ($dedupeKey !== null) {
            $existing = Notification::where('dedupe_key', $dedupeKey)->first();
            if ($existing && $existing->send_status === Notification::SENT) {
                return false;
            }
        }

        try {
            Mail::to($recipient)->send($mailable);

            if ($existing) {
                $existing->update([
                    'subject' => $subject,
                    'sent_at' => $now,
                    'send_status' => Notification::SENT,
                    'error_message' => null,
                ]);
            } elseif ($resolvedUserId) {
                Notification::create([
                    'user_id' => $resolvedUserId,
                    'request_id' => $requestId,
                    'notification_type' => $notificationType,
                    'subject' => $subject,
                    'sent_at' => $now,
                    'send_status' => Notification::SENT,
                    'error_message' => null,
                    'dedupe_key' => $dedupeKey,
                ]);
            }

            return true;
        } catch (\Throwable $e) {
            Log::warning("Email sending failed for {$recipient} ({$notificationType}): {$e->getMessage()}");

            if ($existing) {
                $existing->update([
                    'subject' => $subject,
                    'sent_at' => $now,
                    'send_status' => Notification::FAILED,
                    'error_message' => $e->getMessage(),
                ]);
            } elseif ($resolvedUserId) {
                Notification::create([
                    'user_id' => $resolvedUserId,
                    'request_id' => $requestId,
                    'notification_type' => $notificationType,
                    'subject' => $subject,
                    'sent_at' => $now,
                    'send_status' => Notification::FAILED,
                    'error_message' => $e->getMessage(),
                    'dedupe_key' => $dedupeKey,
                ]);
            }

            return false;
        }
    }

    public function sendBookingReceivedNotification(RoomBooking $booking): bool
    {
        $booking->loadMissing(['request.requester', 'room']);
        $recipient = $booking->user?->email ?? '';
        $mailable = new RoomBookingReceived($booking);
        $subject = "Your room booking request {$booking->reference_no} is received";
        $dedupeKey = self::makeDedupeKey(Notification::RECEIVED, $booking->request_id, $booking->user_id);

        return $this->sendMailableAndLog(
            $booking->user_id,
            $booking->request_id,
            $recipient,
            Notification::RECEIVED,
            $subject,
            $mailable,
            $dedupeKey
        );
    }

    public function sendBannerReceivedNotification(BannerRequest $banner): bool
    {
        $banner->loadMissing(['request.requester', 'bannerLocation', 'bannerType']);
        $recipient = $banner->user?->email ?? '';
        $mailable = new BannerRequestReceived($banner);
        $subject = "Your banner request {$banner->reference_no} is received";
        $dedupeKey = self::makeDedupeKey(Notification::RECEIVED, $banner->request_id, $banner->user_id);

        return $this->sendMailableAndLog(
            $banner->user_id,
            $banner->request_id,
            $recipient,
            Notification::RECEIVED,
            $subject,
            $mailable,
            $dedupeKey
        );
    }

    public function sendBookingApprovedNotification(RoomBooking $booking): bool
    {
        $booking->loadMissing(['request.requester', 'room']);
        $recipient = $booking->user?->email ?? '';
        $mailable = new RequestApproved($booking);
        $subject = "Your request {$booking->reference_no} is approved";
        $dedupeKey = self::makeDedupeKey(Notification::APPROVED, $booking->request_id, $booking->user_id);

        return $this->sendMailableAndLog(
            $booking->user_id,
            $booking->request_id,
            $recipient,
            Notification::APPROVED,
            $subject,
            $mailable,
            $dedupeKey
        );
    }

    public function sendBannerApprovedNotification(BannerRequest $banner): bool
    {
        $banner->loadMissing(['request.requester', 'bannerLocation', 'bannerType']);
        $recipient = $banner->user?->email ?? '';
        $mailable = new RequestApproved($banner);
        $subject = "Your request {$banner->reference_no} is approved";
        $dedupeKey = self::makeDedupeKey(Notification::APPROVED, $banner->request_id, $banner->user_id);

        return $this->sendMailableAndLog(
            $banner->user_id,
            $banner->request_id,
            $recipient,
            Notification::APPROVED,
            $subject,
            $mailable,
            $dedupeKey
        );
    }

    public function sendBookingRejectedNotification(RoomBooking $booking, string $reason): bool
    {
        $booking->loadMissing(['request.requester', 'room']);
        $recipient = $booking->user?->email ?? '';
        $mailable = new RequestRejected($booking, $reason);
        $subject = "Your request {$booking->reference_no} is rejected";
        $dedupeKey = self::makeDedupeKey(Notification::REJECTED, $booking->request_id, $booking->user_id);

        return $this->sendMailableAndLog(
            $booking->user_id,
            $booking->request_id,
            $recipient,
            Notification::REJECTED,
            $subject,
            $mailable,
            $dedupeKey
        );
    }

    public function sendBannerRejectedNotification(BannerRequest $banner, string $reason): bool
    {
        $banner->loadMissing(['request.requester', 'bannerLocation', 'bannerType']);
        $recipient = $banner->user?->email ?? '';
        $mailable = new RequestRejected($banner, $reason);
        $subject = "Your request {$banner->reference_no} is rejected";
        $dedupeKey = self::makeDedupeKey(Notification::REJECTED, $banner->request_id, $banner->user_id);

        return $this->sendMailableAndLog(
            $banner->user_id,
            $banner->request_id,
            $recipient,
            Notification::REJECTED,
            $subject,
            $mailable,
            $dedupeKey
        );
    }

    protected function resolvePenaltyBlock(RoomBooking $booking, ?string $penaltyNotice = null): ?string
    {
        $fromDb = app(PenaltyService::class)->buildPenaltyBlockForRequest($booking->request_id, $booking->user);
        if ($fromDb !== null) {
            return $fromDb;
        }

        if ($penaltyNotice !== null && (str_starts_with($penaltyNotice, 'Warning:') || str_starts_with($penaltyNotice, 'Blacklisted until'))) {
            return $penaltyNotice;
        }

        return null;
    }

    public function sendBookingCancelledNotification(RoomBooking $booking, ?string $penaltyNotice = null): bool
    {
        $booking->loadMissing(['request.requester', 'room']);
        $recipient = $booking->user?->email ?? '';
        $penaltyBlock = $this->resolvePenaltyBlock($booking, $penaltyNotice);
        $mailable = new BookingCancelled($booking, $penaltyBlock);
        $subject = "Your booking {$booking->reference_no} is cancelled";
        $dedupeKey = self::makeDedupeKey(Notification::CANCELLED, $booking->request_id, $booking->user_id);

        return $this->sendMailableAndLog(
            $booking->user_id,
            $booking->request_id,
            $recipient,
            Notification::CANCELLED,
            $subject,
            $mailable,
            $dedupeKey
        );
    }

    public function sendBookingReleasedNotification(RoomBooking $booking, ?string $penaltyNotice = null): bool
    {
        $booking->loadMissing(['request.requester', 'room']);
        $recipient = $booking->user?->email ?? '';
        $penaltyBlock = $this->resolvePenaltyBlock($booking, $penaltyNotice);
        $mailable = new NoShowReleased($booking, $penaltyBlock);
        $subject = "Your booking {$booking->reference_no} was released (no-show)";
        $dedupeKey = self::makeDedupeKey(Notification::NO_SHOW_RELEASED, $booking->request_id, $booking->user_id);

        return $this->sendMailableAndLog(
            $booking->user_id,
            $booking->request_id,
            $recipient,
            Notification::NO_SHOW_RELEASED,
            $subject,
            $mailable,
            $dedupeKey
        );
    }

    public function sendCheckInReminder(RoomBooking $booking): bool
    {
        $booking->loadMissing(['request.requester', 'room']);
        $recipient = $booking->user?->email ?? '';
        $mailable = new CheckInReminder($booking);
        $roomName = $booking->room?->name ?? 'Classroom';
        $startTime = substr((string) $booking->start_time, 0, 5);
        $subject = "Check-in reminder: {$roomName} starts at {$startTime} WIB";
        $dedupeKey = self::makeDedupeKey(Notification::CHECK_IN_REMINDER, $booking->request_id, $booking->user_id);

        return $this->sendMailableAndLog(
            $booking->user_id,
            $booking->request_id,
            $recipient,
            Notification::CHECK_IN_REMINDER,
            $subject,
            $mailable,
            $dedupeKey
        );
    }

    public function sendBlacklistNotification(User $user, string $endDate, ?int $requestId = null): bool
    {
        $booking = $requestId ? RoomBooking::with(['request.requester', 'room'])->where('request_id', $requestId)->first() : null;
        $penaltyBlock = "Blacklisted until {$endDate}. Room booking is blocked until then.";

        if ($booking) {
            $mailable = new BookingCancelled($booking, $penaltyBlock);
        } else {
            $fallbackBooking = RoomBooking::with(['request.requester', 'room'])->first();
            $mailable = $fallbackBooking
                ? new BookingCancelled($fallbackBooking, $penaltyBlock)
                : new DailyRecap(Carbon::now('Asia/Jakarta')->format('d M Y'), [], $user->name, 0);
        }

        $subject = "Blacklisted until {$endDate}";
        $dedupeKey = self::makeDedupeKey(Notification::BLACKLIST_APPLIED, $requestId ?? 0, $user->id);

        return $this->sendMailableAndLog(
            $user->id,
            $requestId,
            $user->email,
            Notification::BLACKLIST_APPLIED,
            $subject,
            $mailable,
            $dedupeKey
        );
    }

    public function sendGaDailyRecap(array $recapData = []): bool
    {
        $targetDate = isset($recapData['date']) && $recapData['date'] instanceof Carbon
            ? $recapData['date']->copy()->setTimezone('Asia/Jakarta')
            : Carbon::now('Asia/Jakarta');

        $dateKey = $targetDate->toDateString();
        $dateFormatted = $targetDate->format('d M Y');

        $items = $recapData['items'] ?? [];
        if (empty($items) && (! empty($recapData['bookings']) || ! empty($recapData['banners']))) {
            $items = $this->buildRecapItems(
                collect($recapData['bookings'] ?? []),
                collect($recapData['banners'] ?? [])
            );
        }

        $totalCount = ! empty($items)
            ? count($items)
            : (int) (($recapData['pending_bookings_count'] ?? 0) + ($recapData['pending_banners_count'] ?? 0));

        $subject = "Pending requests for {$dateFormatted}: {$totalCount} request(s)";

        $gaUsers = User::where('role', User::GA_STAFF)
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        if ($gaUsers->isEmpty()) {
            $fallbackGa = User::where('role', User::GA_STAFF)->orderBy('id')->first();
            if ($fallbackGa) {
                $gaUsers = collect([$fallbackGa]);
            }
        }

        $sentAny = false;
        foreach ($gaUsers as $gaUser) {
            $dedupeKey = self::makeDedupeKey(Notification::DAILY_RECAP, null, $gaUser->id, $dateKey);
            $mailable = new DailyRecap($dateFormatted, $items, $gaUser->name, $totalCount);

            $sent = $this->sendMailableAndLog(
                $gaUser->id,
                null,
                $gaUser->email,
                Notification::DAILY_RECAP,
                $subject,
                $mailable,
                $dedupeKey
            );

            if ($sent) {
                $sentAny = true;
            }
        }

        return $sentAny;
    }

    /**
     * Build sorted recap items from pending room bookings and banner requests.
     *
     * @param  \Illuminate\Support\Collection<int, RoomBooking>  $bookings
     * @param  \Illuminate\Support\Collection<int, BannerRequest>  $banners
     * @return array<int, array<string, mixed>>
     */
    public function buildRecapItems($bookings, $banners): array
    {
        $urgencyService = app(UrgencyService::class);
        $items = [];

        foreach ($bookings as $booking) {
            $eventDateObj = $booking->event_date instanceof Carbon
                ? $booking->event_date
                : Carbon::parse((string) $booking->event_date, 'Asia/Jakarta');

            $items[] = [
                'type' => 'Room Booking',
                'reference' => (string) $booking->reference_no,
                'title' => (string) $booking->event_name,
                'location' => $booking->room?->name ?? 'Room',
                'event_date' => $eventDateObj->format('d M Y'),
                'sort_date' => $eventDateObj->toDateString(),
                'urgency' => $urgencyService->calculateUrgency($booking->room?->category, $eventDateObj),
            ];
        }

        foreach ($banners as $banner) {
            $startDateObj = $banner->start_date instanceof Carbon
                ? $banner->start_date
                : Carbon::parse((string) $banner->start_date, 'Asia/Jakarta');
            $endDateObj = $banner->end_date instanceof Carbon
                ? $banner->end_date
                : Carbon::parse((string) $banner->end_date, 'Asia/Jakarta');

            $items[] = [
                'type' => 'Banner Request',
                'reference' => (string) $banner->reference_no,
                'title' => (string) $banner->title,
                'location' => $banner->bannerLocation?->name ?: ($banner->placement_location ?: 'Campus Location'),
                'event_date' => $startDateObj->format('d M Y') . ' – ' . $endDateObj->format('d M Y'),
                'sort_date' => $startDateObj->toDateString(),
                'urgency' => $urgencyService->calculateUrgency('BANNER', $startDateObj),
            ];
        }

        usort($items, function (array $a, array $b): int {
            $cmp = strcmp($a['sort_date'], $b['sort_date']);

            return $cmp !== 0 ? $cmp : strcmp($a['reference'], $b['reference']);
        });

        return $items;
    }

    /**
     * Resend a FAILED notification row using the same Mailable and dedupe key rule.
     * Updates the same row to SENT on success, and keeps FAILED with the new error on failure.
     */
    public function resend(Notification $notification): bool
    {
        $notification->loadMissing(['user', 'request.roomBooking.room', 'request.bannerRequest.bannerLocation']);
        $user = $notification->user;
        $recipient = $user?->email ?? '';
        $mailable = $this->buildMailableForNotification($notification);
        $now = Carbon::now('Asia/Jakarta');

        try {
            Mail::to($recipient)->send($mailable);

            $notification->update([
                'sent_at' => $now,
                'send_status' => Notification::SENT,
                'error_message' => null,
            ]);

            return true;
        } catch (\Throwable $e) {
            Log::warning("Email resend failed for notification #{$notification->id} ({$recipient}): {$e->getMessage()}");

            $notification->update([
                'sent_at' => $now,
                'send_status' => Notification::FAILED,
                'error_message' => $e->getMessage(),
            ]);

            return false;
        }
    }

    protected function buildMailableForNotification(Notification $notification): Mailable
    {
        $type = $notification->notification_type;
        $req = $notification->request;
        $booking = $req?->roomBooking;
        $banner = $req?->bannerRequest;

        if ($booking) {
            $booking->loadMissing(['request.requester', 'room']);
        }
        if ($banner) {
            $banner->loadMissing(['request.requester', 'bannerLocation', 'bannerType']);
        }

        return match ($type) {
            Notification::RECEIVED => $banner
                ? new BannerRequestReceived($banner)
                : new RoomBookingReceived($booking ?? RoomBooking::with(['request.requester', 'room'])->firstOrFail()),

            Notification::APPROVED => new RequestApproved(
                $banner ?? $booking ?? RoomBooking::with(['request.requester', 'room'])->firstOrFail()
            ),

            Notification::REJECTED => new RequestRejected(
                $banner ?? $booking ?? RoomBooking::with(['request.requester', 'room'])->firstOrFail(),
                (string) (StatusHistory::where('request_id', $notification->request_id)
                    ->where('to_status', RequestModel::REJECTED)
                    ->latest('id')
                    ->value('reason') ?: 'Rejected by General Affairs')
            ),

            Notification::CANCELLED => new BookingCancelled(
                $booking ?? RoomBooking::with(['request.requester', 'room'])->firstOrFail(),
                $booking ? $this->resolvePenaltyBlock($booking) : null
            ),

            Notification::CHECK_IN_REMINDER => new CheckInReminder(
                $booking ?? RoomBooking::with(['request.requester', 'room'])->firstOrFail()
            ),

            Notification::NO_SHOW_RELEASED => new NoShowReleased(
                $booking ?? RoomBooking::with(['request.requester', 'room'])->firstOrFail(),
                $booking ? $this->resolvePenaltyBlock($booking) : null
            ),

            default => $this->buildDailyRecapMailableForResend($notification),
        };
    }

    protected function buildDailyRecapMailableForResend(Notification $notification): DailyRecap
    {
        $pendingBookings = RoomBooking::with(['room.category', 'request.requester'])
            ->whereHas('request', fn ($q) => $q->where('status', RequestModel::PENDING))
            ->orderBy('event_date', 'asc')
            ->orderBy('start_time', 'asc')
            ->get();

        $pendingBanners = BannerRequest::with(['bannerLocation', 'bannerType', 'request.requester'])
            ->whereHas('request', fn ($q) => $q->where('status', RequestModel::PENDING))
            ->orderBy('start_date', 'asc')
            ->get();

        $items = $this->buildRecapItems($pendingBookings, $pendingBanners);
        $dateFormatted = ($notification->sent_at ?? Carbon::now('Asia/Jakarta'))
            ->copy()
            ->setTimezone('Asia/Jakarta')
            ->format('d M Y');

        return new DailyRecap($dateFormatted, $items, $notification->user?->name, count($items));
    }
}
