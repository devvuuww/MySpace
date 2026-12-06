<?php

namespace App\Services;

use App\Models\BannerRequest;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SetupResponse;
use App\Models\StatusHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StatusService
{
    public function __construct(
        protected ConflictService $conflictService,
        protected EquipmentStockService $stockService
    ) {}

    /**
     * R5, R16, R21. Approve a room booking inside a DB::transaction after re-running R4, R6, R5, and R21.
     */
    public function approveBooking(
        RoomBooking $booking,
        User $staff,
        bool $setupAgreedFlag = false,
        ?string $overrideReason = null
    ): void {
        DB::transaction(function () use ($booking, $staff, $setupAgreedFlag, $overrideReason) {
            Room::where('id', $booking->room_id)->lockForUpdate()->firstOrFail();

            $eventDateStr = $booking->event_date instanceof Carbon
                ? $booking->event_date->toDateString()
                : (string) $booking->event_date;

            // R16 -> R4 overlap re-check ignoring the request being reviewed
            if ($this->conflictService->hasRoomConflict(
                $booking->room_id,
                $eventDateStr,
                $booking->start_time,
                $booking->end_time,
                $booking->request_id
            )) {
                throw ValidationException::withMessages([
                    'status' => 'Cannot approve: this time slot has an active overlapping booking.',
                ]);
            }

            // R16 -> R6 equipment stock re-check ignoring the request being reviewed
            $booking->loadMissing('bookingEquipments.equipmentItem');
            foreach ($booking->bookingEquipments as $eq) {
                $available = $this->stockService->getAvailableStock(
                    $eq->equipmentItem,
                    $eventDateStr,
                    $booking->start_time,
                    $booking->end_time,
                    $booking->request_id
                );

                if ($eq->quantity > $available) {
                    throw ValidationException::withMessages([
                        'status' => "Cannot approve: insufficient stock for {$eq->equipmentItem->standard_name}. Only {$available} units available.",
                    ]);
                }
            }

            // R21: GA cannot approve while setup_responses.response is PENDING
            $setupResponse = SetupResponse::where('request_id', $booking->request_id)->lockForUpdate()->first();
            if ($setupResponse && $setupResponse->response === SetupResponse::PENDING && ! $setupAgreedFlag && empty(trim((string) $overrideReason))) {
                throw ValidationException::withMessages([
                    'status' => 'Approval blocked: a setup proposal is still PENDING response from the requester.',
                ]);
            }

            // R5: GA cannot APPROVE a booking while another APPROVED booking on that room and date
            // has a different room_setup, unless setup_responses for this booking is AGREED,
            // or GA overrides with a required reason saved in status_histories.
            $setupConflict = $this->conflictService->findApprovedSetupConflict($booking);
            $nowWib = Carbon::now('Asia/Jakarta');
            $historyReason = 'Approved by GA Staff';

            if ($setupConflict) {
                $isAgreedInTable = $setupResponse && $setupResponse->response === SetupResponse::AGREED;
                $hasOverrideReason = ! empty(trim((string) $overrideReason));

                if (! $isAgreedInTable && ! $setupAgreedFlag && ! $hasOverrideReason) {
                    throw ValidationException::withMessages([
                        'status' => "Approval blocked: room setup conflict with approved booking {$setupConflict->reference_no} ({$setupConflict->room_setup}). Approval requires confirming that the requester agreed to the setup or providing an override reason.",
                    ]);
                }

                if ($setupAgreedFlag && ! $isAgreedInTable) {
                    SetupResponse::updateOrCreate(
                        ['request_id' => $booking->request_id],
                        [
                            'proposed_room_setup' => $setupConflict->room_setup,
                            'proposed_by' => $staff->id,
                            'proposed_at' => $nowWib,
                            'response' => SetupResponse::AGREED,
                            'responded_at' => $nowWib,
                        ]
                    );
                }

                if ($hasOverrideReason) {
                    $historyReason = 'Approved by GA Staff (Setup conflict override: ' . trim((string) $overrideReason) . ')';
                } else {
                    $historyReason = "Approved by GA Staff - Requester agreed to the setup ({$setupConflict->room_setup})";
                }
            } elseif (! empty(trim((string) $overrideReason))) {
                $historyReason = 'Approved by GA Staff (Setup conflict override: ' . trim((string) $overrideReason) . ')';
            }

            $prevStatus = $booking->status;

            $booking->request->update([
                'status' => RequestModel::APPROVED,
                'reviewed_by' => $staff->id,
                'rejection_reason' => null,
            ]);

            StatusHistory::create([
                'request_id' => $booking->request_id,
                'from_status' => $prevStatus,
                'to_status' => RequestModel::APPROVED,
                'changed_by' => $staff->id,
                'changed_at' => $nowWib,
                'reason' => $historyReason,
            ]);
        });
    }

    /**
     * R16. Reject a room booking with a mandatory reason (BRULE-12).
     */
    public function rejectBooking(RoomBooking $booking, string $reason, User $staff): void
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'A rejection reason is mandatory when rejecting a booking.',
            ]);
        }

        DB::transaction(function () use ($booking, $trimmed, $staff) {
            $prevStatus = $booking->status;
            $nowWib = Carbon::now('Asia/Jakarta');

            $booking->request->update([
                'status' => RequestModel::REJECTED,
                'reviewed_by' => $staff->id,
                'rejection_reason' => $trimmed,
            ]);

            StatusHistory::create([
                'request_id' => $booking->request_id,
                'from_status' => $prevStatus,
                'to_status' => RequestModel::REJECTED,
                'changed_by' => $staff->id,
                'changed_at' => $nowWib,
                'reason' => $trimmed,
            ]);
        });
    }

    /**
     * R16. Approve a banner request.
     */
    public function approveBanner(BannerRequest $banner, User $staff): void
    {
        DB::transaction(function () use ($banner, $staff) {
            $prevStatus = $banner->status;
            $nowWib = Carbon::now('Asia/Jakarta');

            $banner->request->update([
                'status' => RequestModel::APPROVED,
                'reviewed_by' => $staff->id,
                'rejection_reason' => null,
            ]);

            StatusHistory::create([
                'request_id' => $banner->request_id,
                'from_status' => $prevStatus,
                'to_status' => RequestModel::APPROVED,
                'changed_by' => $staff->id,
                'changed_at' => $nowWib,
                'reason' => 'Approved by GA Staff',
            ]);
        });
    }

    /**
     * R16. Reject a banner request with mandatory reason.
     */
    public function rejectBanner(BannerRequest $banner, string $reason, User $staff): void
    {
        $trimmed = trim($reason);
        if ($trimmed === '') {
            throw ValidationException::withMessages([
                'rejection_reason' => 'A rejection reason is mandatory when rejecting a banner request.',
            ]);
        }

        DB::transaction(function () use ($banner, $trimmed, $staff) {
            $prevStatus = $banner->status;
            $nowWib = Carbon::now('Asia/Jakarta');

            $banner->request->update([
                'status' => RequestModel::REJECTED,
                'reviewed_by' => $staff->id,
                'rejection_reason' => $trimmed,
            ]);

            StatusHistory::create([
                'request_id' => $banner->request_id,
                'from_status' => $prevStatus,
                'to_status' => RequestModel::REJECTED,
                'changed_by' => $staff->id,
                'changed_at' => $nowWib,
                'reason' => $trimmed,
            ]);
        });
    }
}
