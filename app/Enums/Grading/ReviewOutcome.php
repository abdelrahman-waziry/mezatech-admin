<?php

namespace App\Enums\Grading;

enum ReviewOutcome: string
{
    case APPROVED = 'approved';
    case CORRECTED = 'corrected';
    case MISSED_DAMAGE = 'missed_damage';
    case SKIPPED = 'skipped';

    public function label(): string
    {
        return match ($this) {
            self::APPROVED => 'Approved',
            self::CORRECTED => 'Corrected',
            self::MISSED_DAMAGE => 'Missed damage',
            self::SKIPPED => 'Skipped',
        };
    }
}
