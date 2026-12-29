<?php

namespace App\Enums\Prices;

use Filament\Support\Contracts\HasLabel;

/** Quoted is what a shop asked. Paid is what we really paid. Listed is what a website showed. */
enum PriceKind: string implements HasLabel
{
    case QUOTED = 'quoted';
    case PAID = 'paid';
    case LISTED = 'listed';

    public function getLabel(): string
    {
        return match ($this) {
            self::QUOTED => 'Quoted',
            self::PAID => 'Paid',
            self::LISTED => 'Listed online',
        };
    }

    /** @return array<string, string> the kinds a person can enter */
    public static function manual(): array
    {
        return [self::QUOTED->value => self::QUOTED->getLabel(), self::PAID->value => self::PAID->getLabel()];
    }
}
