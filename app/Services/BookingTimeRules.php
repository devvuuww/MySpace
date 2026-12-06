<?php

namespace App\Services;

use App\Models\Room;
use App\Support\RoomHours;

class BookingTimeRules
{
    /**
     * Validate a requested start and end time for a room.
     * Returns null when valid, or the exact error message string when a rule fails.
     *
     * Rules:
     * - start and end must be on a 30-minute mark: "Start and end must be on a 30-minute mark."
     * - end must be after start: "Choose an end time after the start time."
     * - inside operating hours: "Outside operating hours (HH:MM–HH:MM)."
     * - duration at least 30 minutes: "Duration must be at least 30 minutes."
     * - duration at most rooms.max_booking_hours when it is set: "This room allows at most N hours per booking."
     * - every cell in [start, end) must be available: "This time overlaps another booking." Never name the other requester.
     *
     * @param  array<int, array<string, mixed>>|null  $cells
     */
    public function validate(
        Room $room,
        ?string $startTime,
        ?string $endTime,
        ?array $cells = null,
        ?string $eventDate = null,
        ?int $ignoreRequestId = null
    ): ?string {
        $startMinutes = RoomHours::toMinutes($startTime);
        $endMinutes = RoomHours::toMinutes($endTime);

        if ($startMinutes === null || $endMinutes === null || ($startMinutes % 30 !== 0) || ($endMinutes % 30 !== 0)) {
            return 'Start and end must be on a 30-minute mark.';
        }

        if ($endMinutes <= $startMinutes) {
            return __('errors_myspace.event.end_after_start');
        }

        $durationMinutes = $endMinutes - $startMinutes;
        if ($durationMinutes < 30) {
            return 'Duration must be at least 30 minutes.';
        }

        $hours = RoomHours::forRoom($room);
        if ($startMinutes < $hours['open'] || $endMinutes > $hours['close']) {
            return __('errors_myspace.event.outside_hours', [
                'open' => $hours['open_time'],
                'close' => $hours['close_time'],
            ]);
        }

        $maxHours = $room->max_booking_hours;
        if ($maxHours !== null && $maxHours > 0) {
            $maxMinutes = (int) round($maxHours * 60);
            if ($durationMinutes > $maxMinutes) {
                return "This room allows at most {$maxHours} hours per booking.";
            }
        }

        if ($cells === null && $eventDate !== null) {
            $cells = app(AvailabilityService::class)->cellsForRoomDate($room, $eventDate, $ignoreRequestId);
        }

        if (is_array($cells)) {
            $cellsByStart = [];
            foreach ($cells as $cell) {
                $cStart = $cell['start_minutes'] ?? RoomHours::toMinutes($cell['start'] ?? null);
                if ($cStart !== null) {
                    $cellsByStart[$cStart] = $cell;
                }
            }

            for ($m = $startMinutes; $m < $endMinutes; $m += 30) {
                $cell = $cellsByStart[$m] ?? null;
                if (! $cell || strtolower((string) ($cell['status'] ?? '')) !== 'available') {
                    return __('errors_myspace.event.overlap');
                }
            }
        }

        return null;
    }

    /**
     * Build the UI selection matrix for a room and its 30-minute day cells using BookingTimeRules::validate().
     * This ensures the UI and the server share the exact same rules class without copying logic.
     *
     * @param  array<int, array<string, mixed>>  $cells
     * @return array{
     *     start_options: array<int, array{time: string, label: string, disabled: bool, valid_ends: array<int, array{time: string, label: string, duration_minutes: int, duration_label: string}>}>,
     *     all_end_marks: array<int, array{time: string, label: string}>,
     *     errors_by_pair: array<string, string>,
     *     default_start: string,
     *     default_end: string
     * }
     */
    public function buildUiMatrix(Room $room, array $cells): array
    {
        $hours = RoomHours::forRoom($room);
        $open = $hours['open'];
        $close = $hours['close'];

        $startMarks = [];
        for ($m = $open; $m + 30 <= $close; $m += 30) {
            $startMarks[] = RoomHours::formatMinutes($m);
        }

        $endMarks = [];
        $allEndMarks = [];
        for ($m = $open + 30; $m <= $close; $m += 30) {
            $t = RoomHours::formatMinutes($m);
            $endMarks[] = $t;
            $allEndMarks[] = [
                'time' => $t,
                'label' => $t . ' WIB',
            ];
        }

        $startOptions = [];
        $errorsByPair = [];
        $suggestedStart = '';
        $suggestedEnd = '';

        foreach ($startMarks as $sTime) {
            $validEnds = [];
            foreach ($endMarks as $eTime) {
                $err = $this->validate($room, $sTime, $eTime, $cells);
                if ($err === null) {
                    $sMin = RoomHours::toMinutes($sTime) ?? 0;
                    $eMin = RoomHours::toMinutes($eTime) ?? 0;
                    $durMin = max(30, $eMin - $sMin);

                    $validEnds[] = [
                        'time' => $eTime,
                        'label' => $eTime . ' WIB',
                        'duration_minutes' => $durMin,
                        'duration_label' => self::formatDurationLabel($durMin),
                    ];
                } else {
                    $errorsByPair[$sTime . '-' . $eTime] = $err;
                }
            }

            if ($suggestedStart === '' && ! empty($validEnds)) {
                $suggestedStart = $sTime;
                $chosenEnd = $validEnds[0]['time'];
                foreach ($validEnds as $ve) {
                    if ($ve['duration_minutes'] <= 120) {
                        $chosenEnd = $ve['time'];
                    }
                    if ($ve['duration_minutes'] === 120) {
                        break;
                    }
                }
                $suggestedEnd = $chosenEnd;
            }

            $startOptions[] = [
                'time' => $sTime,
                'label' => $sTime . ' WIB',
                'disabled' => empty($validEnds),
                'valid_ends' => $validEnds,
            ];
        }

        return [
            'start_options' => $startOptions,
            'all_end_marks' => $allEndMarks,
            'errors_by_pair' => $errorsByPair,
            'default_start' => '',
            'default_end' => '',
            'suggested_start' => $suggestedStart,
            'suggested_end' => $suggestedEnd,
        ];
    }

    /**
     * Format duration in minutes as "30 minutes", "1 hour", "1.5 hours", "2 hours", etc.
     */
    public static function formatDurationLabel(int $durationMinutes): string
    {
        if ($durationMinutes === 30) {
            return '30 minutes';
        }

        if ($durationMinutes === 60) {
            return '1 hour';
        }

        if ($durationMinutes % 60 === 0) {
            return intdiv($durationMinutes, 60) . ' hours';
        }

        return number_format($durationMinutes / 60, 1) . ' hours';
    }
}
