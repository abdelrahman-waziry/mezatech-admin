<?php

namespace App\Enums\Prices;

use Filament\Support\Contracts\HasLabel;

/** Used original is a genuine part taken from another phone. */
enum PartQuality: string implements HasLabel
{
    case ORIGINAL = 'original';
    case USED_ORIGINAL = 'used_original';
    case HIGH_COPY = 'high_copy';
    case COPY = 'copy';

    public function getLabel(): string
    {
        return match ($this) {
            self::ORIGINAL => 'Original',
            self::USED_ORIGINAL => 'Used original',
            self::HIGH_COPY => 'High copy',
            self::COPY => 'Copy',
        };
    }
}
