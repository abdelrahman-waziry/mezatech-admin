<?php

namespace App\Enums\Prices;

use Filament\Support\Contracts\HasLabel;

enum PartQuality: string implements HasLabel
{
    case ORIGINAL = 'original';
    case HIGH_COPY = 'high_copy';
    case COPY = 'copy';

    public function getLabel(): string
    {
        return match ($this) {
            self::ORIGINAL => 'Original',
            self::HIGH_COPY => 'High copy',
            self::COPY => 'Copy',
        };
    }
}
