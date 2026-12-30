<?php

namespace App\Enums\Laptop;

enum QuoteState: string
{
    case FINAL = 'final';
    case PROVISIONAL = 'provisional';
    case MANUAL_REVIEW = 'manual_review';
    case SAFETY_REVIEW = 'safety_review';
    /** A person set the price. */
    case REVIEWED = 'reviewed';

    /** States that wait for a person to set a price. */
    public const WAITING = [self::MANUAL_REVIEW, self::SAFETY_REVIEW];

    public function label(): string
    {
        return match ($this) {
            self::FINAL => 'Final estimate',
            self::PROVISIONAL => 'Provisional',
            self::MANUAL_REVIEW => 'Manual review',
            self::SAFETY_REVIEW => 'Safety review',
            self::REVIEWED => 'Priced by staff',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::FINAL, self::REVIEWED => 'success',
            self::PROVISIONAL => 'info',
            self::MANUAL_REVIEW => 'warning',
            self::SAFETY_REVIEW => 'danger',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return array_column(array_map(fn (self $case) => [$case->value, $case->label()], self::cases()), 1, 0);
    }
}
