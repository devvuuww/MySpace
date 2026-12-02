<?php

namespace App\Support;

use App\Models\Violation;

class ViolationLabel
{
    /**
     * Return the canonical human-readable label for a violation type.
     */
    public static function for(?string $type): string
    {
        return match ($type) {
            Violation::D_DAY_CANCELLATION => 'D-Day Cancellation',
            Violation::NO_SHOW => 'Classroom No-Show',
            default => ucwords(strtolower(str_replace('_', ' ', (string) $type))),
        };
    }
}
