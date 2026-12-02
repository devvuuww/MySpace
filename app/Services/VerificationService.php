<?php

namespace App\Services;

use App\Models\ClassroomVerification;
use App\Models\Request as RequestModel;
use App\Models\RoomBooking;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class VerificationService
{
    /**
     * R14. No-show flag: at start + 30 min, an APPROVED booking in a requires_checkin room
     * with no check_ins row gets a classroom_verifications row (flagged_at = now, result NULL).
     * It is NOT released automatically.
     */
    public function flagDueNoShows(): int
    {
        return DB::transaction(function (): int {
            $now = Carbon::now('Asia/Jakarta');
            $today = $now->toDateString();
            $cutoffTime = $now->copy()->subMinutes(30)->format('H:i:s');

            $bookings = RoomBooking::whereDate('event_date', $today)
                ->whereHas('request', fn ($q) => $q->where('status', RequestModel::APPROVED))
                ->whereDoesntHave('checkIn')
                ->whereDoesntHave('classroomVerification')
                ->whereHas('room.category', fn ($q) => $q->where('requires_checkin', true))
                ->where('start_time', '<=', $cutoffTime)
                ->lockForUpdate()
                ->get();

            $count = 0;
            foreach ($bookings as $booking) {
                ClassroomVerification::create([
                    'request_id' => $booking->request_id,
                    'flagged_at' => $now,
                    'result' => null,
                ]);
                $count++;
            }

            return $count;
        });
    }

    /**
     * R15. GA verification:
     * - IN_USE = keep APPROVED, no penalty.
     * - EMPTY = request status RELEASED, slot and equipment released, NO_SHOW violation recorded via R10,
     *   one NO_SHOW_RELEASED notification.
     */
    public function verifyClassroom(
        RoomBooking $booking,
        string $result,
        User $staff,
        PenaltyService $penaltyService,
        NotificationService $notificationService,
        ?string $note = null
    ): array {
        $normalizedResult = strtoupper(trim($result));
        $nowWib = Carbon::now('Asia/Jakarta');

        if ($normalizedResult === ClassroomVerification::IN_USE) {
            DB::transaction(function () use ($booking, $staff, $nowWib, $note) {
                ClassroomVerification::updateOrCreate(
                    ['request_id' => $booking->request_id],
                    [
                        'flagged_at' => $booking->flagged_at ?? $nowWib,
                        'verified_at' => $nowWib,
                        'verified_by' => $staff->id,
                        'result' => ClassroomVerification::IN_USE,
                        'note' => $note ?: 'On-site verification confirmed: classroom is in use.',
                    ]
                );

                StatusHistory::create([
                    'request_id' => $booking->request_id,
                    'from_status' => RequestModel::APPROVED,
                    'to_status' => RequestModel::APPROVED,
                    'changed_by' => $staff->id,
                    'changed_at' => $nowWib,
                    'reason' => 'On-site verification confirmed: classroom is in use.',
                ]);
            });

            return [
                'result' => ClassroomVerification::IN_USE,
                'notice' => null,
            ];
        }

        $penaltyNotice = null;

        DB::transaction(function () use ($booking, $staff, $nowWib, $penaltyService, $note, &$penaltyNotice) {
            $prevStatus = $booking->status;

            $booking->request->update([
                'status' => RequestModel::RELEASED,
                'reviewed_by' => $staff->id,
            ]);

            ClassroomVerification::updateOrCreate(
                ['request_id' => $booking->request_id],
                [
                    'flagged_at' => $booking->flagged_at ?? $nowWib,
                    'verified_at' => $nowWib,
                    'verified_by' => $staff->id,
                    'result' => ClassroomVerification::EMPTY,
                    'note' => $note ?: 'Classroom empty on site',
                ]
            );

            StatusHistory::create([
                'request_id' => $booking->request_id,
                'from_status' => $prevStatus,
                'to_status' => RequestModel::RELEASED,
                'changed_by' => $staff->id,
                'changed_at' => $nowWib,
                'reason' => 'On-site verification confirmed classroom empty (No-Show). Released by GA.',
            ]);

            $penaltyResult = $penaltyService->recordNoShow($booking);
            $penaltyNotice = $penaltyResult['notice'];
        });

        $booking->load(['request.requester', 'room']);
        $notificationService->sendBookingReleasedNotification($booking, $penaltyNotice);

        return [
            'result' => ClassroomVerification::EMPTY,
            'notice' => $penaltyNotice,
        ];
    }
}
