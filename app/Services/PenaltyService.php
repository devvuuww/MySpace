<?php

namespace App\Services;

use App\Exceptions\SemesterNotConfiguredException;
use App\Models\Blacklist;
use App\Models\EventType;
use App\Models\Request as RequestModel;
use App\Models\Room;
use App\Models\RoomBooking;
use App\Models\SemesterConfig;
use App\Models\User;
use App\Models\Violation;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PenaltyService
{
    /**
     * R10d. Reference semester: the semester_configs row containing today (Asia/Jakarta).
     * If none, the nearest upcoming one (smallest start_date > today).
     */
    public function resolveReferenceSemester(string $today): ?SemesterConfig
    {
        $current = SemesterConfig::whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderBy('start_date', 'asc')
            ->first();

        if ($current) {
            return $current;
        }

        return SemesterConfig::whereDate('start_date', '>', $today)
            ->orderBy('start_date', 'asc')
            ->first();
    }

    /**
     * Reference semester length in days (inclusive): DATEDIFF(end_date, start_date) + 1.
     */
    public function calculateSemesterPeriodDays(SemesterConfig $semester): int
    {
        $semStart = Carbon::parse($semester->start_date, 'Asia/Jakarta')->startOfDay();
        $semEnd = Carbon::parse($semester->end_date, 'Asia/Jakarta')->startOfDay();

        return ((int) $semStart->diffInDays($semEnd)) + 1;
    }

    /**
     * Blacklist end date (inclusive count from violation date):
     * violation_date + periodLengthDays - 1 day.
     */
    public function calculateBlacklistEndDate(Carbon|string $violationDate, SemesterConfig $semester): Carbon
    {
        $vDate = ($violationDate instanceof Carbon
            ? $violationDate->copy()
            : Carbon::parse($violationDate, 'Asia/Jakarta')
        )->startOfDay();

        $periodLengthDays = $this->calculateSemesterPeriodDays($semester);

        return $vDate->addDays($periodLengthDays - 1)->startOfDay();
    }

    public function determineOutcome(User $user): string
    {
        $previousConfirmedCount = Violation::where('user_id', $user->id)->count();

        return $previousConfirmedCount === 0 ? Violation::WARNING : Violation::BLACKLIST;
    }

    /**
     * R10 & R11. Record a confirmed violation (D_DAY_CANCELLATION or NO_SHOW) inside a DB::transaction.
     */
    public function recordViolation(
        User|RoomBooking $userOrBooking,
        RoomBooking|string|null $bookingOrType = null,
        RoomBooking|string|null $typeOrBooking = null
    ): Violation {
        if ($userOrBooking instanceof RoomBooking) {
            $booking = $userOrBooking;
            $user = $booking->user;
            $violationType = is_string($bookingOrType)
                ? $bookingOrType
                : (is_string($typeOrBooking) ? $typeOrBooking : Violation::D_DAY_CANCELLATION);
        } else {
            $user = $userOrBooking;
            if ($bookingOrType instanceof RoomBooking) {
                $booking = $bookingOrType;
                $violationType = is_string($typeOrBooking) ? $typeOrBooking : Violation::D_DAY_CANCELLATION;
            } else {
                $violationType = is_string($bookingOrType) ? $bookingOrType : Violation::D_DAY_CANCELLATION;
                $booking = $typeOrBooking instanceof RoomBooking ? $typeOrBooking : null;
            }
        }

        $normalizedType = match (strtoupper($violationType)) {
            'DDAY_CANCELLATION', 'D_DAY_CANCELLATION' => Violation::D_DAY_CANCELLATION,
            'CLASSROOM_NO_SHOW', 'NO_SHOW' => Violation::NO_SHOW,
            default => Violation::D_DAY_CANCELLATION,
        };

        return DB::transaction(function () use ($user, $booking, $normalizedType): Violation {
            // R10a. Lock the user row first. Count the user's existing violations (all semesters).
            $lockedUser = User::where('id', $user->id)->lockForUpdate()->firstOrFail();

            $now = Carbon::now('Asia/Jakarta');
            $today = $now->toDateString();
            $todayCarbon = Carbon::parse($today, 'Asia/Jakarta')->startOfDay();

            // R10d. Reference semester check BEFORE creating any row.
            $referenceSemester = $this->resolveReferenceSemester($today);
            if (! $referenceSemester) {
                throw new SemesterNotConfiguredException(
                    'Semester dates are not configured. Please ask ITD to add the semester first.'
                );
            }

            $existingCount = Violation::where('user_id', $lockedUser->id)->count();
            $sequenceNo = $existingCount + 1;

            // R10b & R10c. sequence_no = 1 -> WARNING, sequence_no >= 2 -> BLACKLIST
            $outcome = $sequenceNo === 1 ? Violation::WARNING : Violation::BLACKLIST;

            $requestId = $booking?->request_id;
            if (! $requestId || Violation::where('request_id', $requestId)->exists()) {
                $req = RequestModel::create([
                    'reference_no' => 'MS-' . $now->format('ym') . '-' . random_int(1000, 9999),
                    'request_type' => RequestModel::ROOM_BOOKING,
                    'requester_id' => $lockedUser->id,
                    'status' => $normalizedType === Violation::NO_SHOW ? RequestModel::RELEASED : RequestModel::CANCELLED,
                    'submitted_at' => $now,
                ]);
                $roomId = Room::orderBy('id')->value('id') ?? 1;
                $eventTypeId = EventType::orderBy('id')->value('id') ?? 1;
                RoomBooking::create([
                    'request_id' => $req->id,
                    'room_id' => $roomId,
                    'event_name' => 'Recorded Violation Event',
                    'event_type_id' => $eventTypeId,
                    'participant_count' => 10,
                    'event_date' => $today,
                    'start_time' => '09:00:00',
                    'end_time' => '11:00:00',
                    'requester_type' => RoomBooking::STUDENT,
                    'room_setup' => 'Default',
                ]);
                $requestId = $req->id;
            }

            $violation = Violation::create([
                'user_id' => $lockedUser->id,
                'request_id' => $requestId,
                'violation_type' => $normalizedType,
                'confirmed_at' => $now,
                'sequence_no' => $sequenceNo,
                'outcome' => $outcome,
            ]);

            if ($outcome === Violation::BLACKLIST) {
                // R10e. Reference semester length in days (inclusive) = DATEDIFF(end_date, start_date) + 1.
                // Inclusive blacklist end date = violation_date + periodLengthDays - 1 day.
                $newEnd = $this->calculateBlacklistEndDate($todayCarbon, $referenceSemester);

                // R10f & R10g. If the user already has an active blacklist (end_date >= today), keep ONE row
                // and set end_date = max(existing end_date, new end_date).
                $existingBlacklist = Blacklist::where('user_id', $lockedUser->id)
                    ->whereDate('end_date', '>=', $today)
                    ->lockForUpdate()
                    ->orderByDesc('end_date')
                    ->first();

                if ($existingBlacklist) {
                    $existingEnd = Carbon::parse($existingBlacklist->end_date, 'Asia/Jakarta')->startOfDay();
                    $laterEnd = $newEnd->gt($existingEnd) ? $newEnd : $existingEnd;

                    $existingBlacklist->update([
                        'violation_id' => $violation->id,
                        'semester_config_id' => $referenceSemester->id,
                        'end_date' => $laterEnd->toDateString(),
                    ]);
                } else {
                    Blacklist::create([
                        'user_id' => $lockedUser->id,
                        'violation_id' => $violation->id,
                        'semester_config_id' => $referenceSemester->id,
                        'start_date' => $today,
                        'end_date' => $newEnd->toDateString(),
                    ]);
                }
            }

            return $violation;
        });
    }

    public function formatPenaltyBlockForViolation(Violation $violation, User $user): string
    {
        if ($violation->outcome === Violation::BLACKLIST) {
            $blacklist = Blacklist::where('violation_id', $violation->id)->first()
                ?? $this->activeBlacklist($user);
            $endDateFormatted = $blacklist
                ? Carbon::parse($blacklist->end_date, 'Asia/Jakarta')->format('d M Y')
                : '';

            return "Blacklisted until {$endDateFormatted}. Room booking is blocked until then.";
        }

        $confirmedDate = $violation->confirmed_at
            ? Carbon::parse($violation->confirmed_at, 'Asia/Jakarta')->toDateString()
            : Carbon::now('Asia/Jakarta')->toDateString();
        $referenceSemester = $this->resolveReferenceSemester($confirmedDate);
        $projectedEndFormatted = $referenceSemester
            ? $this->calculateBlacklistEndDate($confirmedDate, $referenceSemester)->format('d M Y')
            : '';

        return "Warning: this cancellation is recorded as a violation. Your next violation will result in a blacklist until {$projectedEndFormatted}.";
    }

    public function buildPenaltyBlockForRequest(?int $requestId, ?User $user = null): ?string
    {
        if (! $requestId) {
            return null;
        }

        $violation = Violation::where('request_id', $requestId)->latest('id')->first();
        if (! $violation) {
            return null;
        }

        $targetUser = $user ?? $violation->user ?? User::find($violation->user_id);
        if (! $targetUser) {
            return null;
        }

        return $this->formatPenaltyBlockForViolation($violation, $targetUser);
    }

    public function recordCancellation(RoomBooking $booking): array
    {
        $user = $booking->user;
        $violation = $this->recordViolation($user, $booking, Violation::D_DAY_CANCELLATION);
        $blacklist = $violation->outcome === Violation::BLACKLIST ? $this->activeBlacklist($user) : null;
        $notice = $this->formatPenaltyBlockForViolation($violation, $user);

        return [
            'violation' => $violation,
            'blacklist' => $blacklist,
            'notice' => $notice,
        ];
    }

    public function recordNoShow(RoomBooking $booking): array
    {
        $user = $booking->user;
        $violation = $this->recordViolation($user, $booking, Violation::NO_SHOW);
        $blacklist = $violation->outcome === Violation::BLACKLIST ? $this->activeBlacklist($user) : null;
        $notice = $this->formatPenaltyBlockForViolation($violation, $user);

        return [
            'violation' => $violation,
            'blacklist' => $blacklist,
            'notice' => $notice,
        ];
    }

    /**
     * R10h. A blacklist is active when start_date <= today <= end_date.
     */
    public function activeBlacklist(User $user): ?Blacklist
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        return Blacklist::where('user_id', $user->id)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->orderByDesc('end_date')
            ->first();
    }

    public function getActiveBlacklist(User $user): ?Blacklist
    {
        return $this->activeBlacklist($user);
    }

    public function isUserBlacklisted(User $user): bool
    {
        return $this->activeBlacklist($user) !== null;
    }

    public function getBlacklistEndDate(User $user): ?Carbon
    {
        $active = $this->activeBlacklist($user);
        return $active ? Carbon::parse($active->end_date, 'Asia/Jakarta') : null;
    }
}
