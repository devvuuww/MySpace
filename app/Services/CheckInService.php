<?php

namespace App\Services;

use App\Models\CheckIn;
use App\Models\Notification;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class CheckInService
{
    /**
     * R13. Validate check-in scan window: start - 15 min to start + 30 min.
     */
    public function validateCheckInWindow(RoomBooking $booking, ?Carbon $now = null): bool
    {
        $nowWib = $now ?? Carbon::now('Asia/Jakarta');
        $dateStr = $booking->event_date instanceof Carbon ? $booking->event_date->toDateString() : (string) $booking->event_date;
        $startTimeStr = strlen($booking->start_time) === 5 ? $booking->start_time . ':00' : $booking->start_time;

        $eventStart = Carbon::parse($dateStr . ' ' . $startTimeStr, 'Asia/Jakarta');
        $windowStart = $eventStart->copy()->subMinutes(15);
        $windowEnd = $eventStart->copy()->addMinutes(30);

        return $nowWib->gte($windowStart) && $nowWib->lte($windowEnd);
    }

    public function validateRequester(RoomBooking $booking, User $user): bool
    {
        return (int) $booking->user_id === (int) $user->id;
    }

    /**
     * R13. Process QR token scan inside a DB::transaction.
     */
    public function processTokenScan(string $token, User $scanner): array
    {
        return DB::transaction(function () use ($token, $scanner): array {
            $room = Room::with('category')->where('qr_token', $token)->first();
            if (! $room) {
                return [
                    'success' => false,
                    'error' => 'Invalid or unknown QR code token.',
                    'room' => null,
                    'booking' => null,
                ];
            }

            if (! $room->requiresCheckin()) {
                return [
                    'success' => false,
                    'error' => 'Check-in is only available for classrooms.',
                    'room' => $room,
                    'booking' => null,
                ];
            }

            $now = Carbon::now('Asia/Jakarta');
            $today = $now->toDateString();

            $bookingsToday = RoomBooking::with(['request.requester', 'checkIn'])
                ->where('room_id', $room->id)
                ->whereDate('event_date', $today)
                ->whereHas('request', fn ($q) => $q->where('status', RequestModel::APPROVED))
                ->orderBy('start_time', 'asc')
                ->lockForUpdate()
                ->get();

            if ($bookingsToday->isEmpty()) {
                return [
                    'success' => false,
                    'error' => 'No approved booking found for this classroom today.',
                    'room' => $room,
                    'booking' => null,
                ];
            }

            // Prefer booking owned by scanner in window, or booking owned by scanner today, or first booking today
            $booking = $bookingsToday->first(fn ($b) => (int) $b->user_id === (int) $scanner->id && $this->validateCheckInWindow($b, $now))
                ?? $bookingsToday->first(fn ($b) => (int) $b->user_id === (int) $scanner->id)
                ?? $bookingsToday->first();

            if (! $this->validateRequester($booking, $scanner)) {
                return [
                    'success' => false,
                    'error' => 'You are not the designated owner of this booking.',
                    'room' => $room,
                    'booking' => $booking,
                ];
            }

            $existingCheckIn = CheckIn::where('request_id', $booking->request_id)->lockForUpdate()->first();
            if ($existingCheckIn) {
                return [
                    'success' => true,
                    'already_checked_in' => true,
                    'message' => 'Check-in was already completed at ' . $existingCheckIn->check_in_time->format('H:i') . ' WIB.',
                    'room' => $room,
                    'booking' => $booking,
                ];
            }

            $startTimeStr = strlen($booking->start_time) === 5 ? $booking->start_time . ':00' : $booking->start_time;
            $eventStart = Carbon::parse($today . ' ' . $startTimeStr, 'Asia/Jakarta');
            $windowStart = $eventStart->copy()->subMinutes(15);
            $windowEnd = $eventStart->copy()->addMinutes(30);

            if ($now->lt($windowStart)) {
                return [
                    'success' => false,
                    'error' => "Check-in is not open yet. Check-in opens 15 minutes before the event start time ({$windowStart->format('H:i')} WIB).",
                    'room' => $room,
                    'booking' => $booking,
                ];
            }

            if ($now->gt($windowEnd)) {
                return [
                    'success' => false,
                    'error' => "Check-in window expired. Check-in is only permitted up to 30 minutes after start time ({$windowEnd->format('H:i')} WIB).",
                    'room' => $room,
                    'booking' => $booking,
                ];
            }

            CheckIn::create([
                'request_id' => $booking->request_id,
                'check_in_time' => $now,
            ]);

            return [
                'success' => true,
                'message' => "Classroom check-in verified successfully for {$room->name} at {$now->format('H:i')} WIB.",
                'room' => $room,
                'booking' => $booking->fresh(['request.requester', 'checkIn']),
            ];
        });
    }

    /**
     * R13. Send reminder notification for each APPROVED classroom booking whose start time is
     * between now and 30 minutes from now, and whose dedupe key does not exist yet.
     * Skip bookings that are no longer APPROVED at send time.
     */
    public function sendDueReminders(NotificationService $notificationService): int
    {
        $now = Carbon::now('Asia/Jakarta');
        $today = $now->toDateString();

        $minTarget = $now->format('H:i:s');
        $maxTarget = $now->copy()->addMinutes(30)->format('H:i:s');

        $bookings = RoomBooking::with(['request.requester', 'room.category'])
            ->whereDate('event_date', $today)
            ->whereHas('request', fn ($q) => $q->where('status', RequestModel::APPROVED))
            ->whereHas('room.category', fn ($q) => $q->where('requires_checkin', true))
            ->where('start_time', '>=', $minTarget)
            ->where('start_time', '<=', $maxTarget)
            ->get();

        $count = 0;
        foreach ($bookings as $booking) {
            $freshBooking = $booking->fresh(['request.requester', 'room.category']);
            if (! $freshBooking || $freshBooking->status !== RequestModel::APPROVED || ! $freshBooking->room?->requiresCheckin()) {
                continue;
            }

            $dedupeKey = NotificationService::makeDedupeKey(
                Notification::CHECK_IN_REMINDER,
                $freshBooking->request_id,
                $freshBooking->user_id
            );

            $alreadySent = $dedupeKey !== null && Notification::where('dedupe_key', $dedupeKey)
                ->where('send_status', Notification::SENT)
                ->exists();

            if (! $alreadySent) {
                if ($notificationService->sendCheckInReminder($freshBooking)) {
                    $count++;
                }
            }
        }

        return $count;
    }
}
