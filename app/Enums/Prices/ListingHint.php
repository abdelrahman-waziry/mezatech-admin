<?php

namespace App\Enums\Prices;

use Filament\Support\Contracts\HasLabel;

/** What the matcher makes of a listing before a person has looked. */
enum ListingHint: string implements HasLabel
{
    case PART = 'part';
    case UNSURE = 'unsure';
    case OTHER_DEVICE = 'other_device';
    case NOT_A_PART = 'not_a_part';

    public function getLabel(): string
    {
        return match ($this) {
            self::PART => 'Suggested',
            self::UNSURE => 'Not sure',
            self::OTHER_DEVICE => 'Device or its parts not in the catalogue',
            self::NOT_A_PART => 'Probably not a part we price',
        };
    }
}
