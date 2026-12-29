<?php

namespace App\Enums\Prices;

use Filament\Support\Contracts\HasLabel;

enum ListingStatus: string implements HasLabel
{
    case PENDING = 'pending';
    case MATCHED = 'matched';
    case IGNORED = 'ignored';

    public function getLabel(): string
    {
        return match ($this) {
            self::PENDING => 'To match',
            self::MATCHED => 'Matched',
            self::IGNORED => 'Ignored',
        };
    }
}
