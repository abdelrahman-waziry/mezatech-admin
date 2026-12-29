<?php

namespace App\Enums\Prices;

use Filament\Support\Contracts\HasLabel;

/** Quoted is what a shop asked. Paid is what we really paid. */
enum PriceKind: string implements HasLabel
{
    case QUOTED = 'quoted';
    case PAID = 'paid';

    public function getLabel(): string
    {
        return match ($this) {
            self::QUOTED => 'Quoted',
            self::PAID => 'Paid',
        };
    }
}
