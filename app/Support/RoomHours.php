<?php

namespace App\Support;

use App\Models\Room;
use Illuminate\Support\Facades\Log;

class RoomHours
{
    public const DEFAULT_OPEN_MINUTES = 420;   // 07:00
    public const DEFAULT_CLOSE_MINUTES = 1020; // 17:00

    /**
     * Parse rooms.operating_hours in the form "HH:MM - HH:MM".
     * Returns open and close as minutes from midnight, along with formatted HH:MM strings.
     * If empty or unparseable, falls back to 07:00–17:00 and logs a warning with the room code.
     *
     * @return array{open: int, close: int, open_time: string, close_time: string, label: string}
     */
    public static function forRoom(Room $room): array
    {
        $raw = trim((string) ($room->operating_hours ?? ''));
        $roomCode = (string) ($room->code ?: $room->name ?: ('ID:' . $room->id));

        if ($raw !== '' && preg_match('/^(\d{2}):(\d{2})\s*[-–]\s*(\d{2}):(\d{2})(?:\s*WIB)?$/i', $raw, $m)) {
            $openH = (int) $m[1];
            $openM = (int) $m[2];
            $closeH = (int) $m[3];
            $closeM = (int) $m[4];

            $validOpen = $openH >= 0 && $openH <= 23 && in_array($openM, [0, 30], true);
            $validClose = (($closeH >= 0 && $closeH <= 23 && in_array($closeM, [0, 30], true)) || ($closeH === 24 && $closeM === 0));

            if ($validOpen && $validClose) {
                $openMinutes = ($openH * 60) + $openM;
                $closeMinutes = ($closeH * 60) + $closeM;

                if ($closeMinutes > $openMinutes) {
                    $openTime = self::formatMinutes($openMinutes);
                    $closeTime = self::formatMinutes($closeMinutes);

                    return [
                        'open' => $openMinutes,
                        'close' => $closeMinutes,
                        'open_time' => $openTime,
                        'close_time' => $closeTime,
                        'label' => "{$openTime}–{$closeTime}",
                    ];
                }
            }
        }

        Log::warning("Room {$roomCode} has empty or invalid operating_hours ('{$raw}'); falling back to 07:00–17:00.", [
            'room_code' => $roomCode,
            'operating_hours' => $room->operating_hours,
        ]);

        $openTime = self::formatMinutes(self::DEFAULT_OPEN_MINUTES);
        $closeTime = self::formatMinutes(self::DEFAULT_CLOSE_MINUTES);

        return [
            'open' => self::DEFAULT_OPEN_MINUTES,
            'close' => self::DEFAULT_CLOSE_MINUTES,
            'open_time' => $openTime,
            'close_time' => $closeTime,
            'label' => "{$openTime}–{$closeTime}",
        ];
    }

    /**
     * Convert "HH:MM" (or "HH:MM:00") to minutes from midnight, or null if invalid.
     */
    public static function toMinutes(?string $time): ?int
    {
        $raw = trim((string) $time);
        if ($raw === '' || ! preg_match('/^(\d{2}):(\d{2})(?::00)?$/', $raw, $m)) {
            return null;
        }

        $h = (int) $m[1];
        $min = (int) $m[2];

        if ($h === 24 && $min === 0) {
            return 1440;
        }

        if ($h < 0 || $h > 23 || $min < 0 || $min > 59) {
            return null;
        }

        return ($h * 60) + $min;
    }

    /**
     * Format minutes from midnight as "HH:MM".
     */
    public static function formatMinutes(int $minutes): string
    {
        $h = intdiv($minutes, 60);
        $m = $minutes % 60;

        return sprintf('%02d:%02d', $h, $m);
    }

    /**
     * Generate 30-minute time marks from $fromMinutes to $toMinutes (inclusive).
     *
     * @return array<int, string>
     */
    public static function marksBetween(int $fromMinutes, int $toMinutes): array
    {
        $marks = [];
        for ($m = $fromMinutes; $m <= $toMinutes; $m += 30) {
            $marks[] = self::formatMinutes($m);
        }

        return $marks;
    }
}
