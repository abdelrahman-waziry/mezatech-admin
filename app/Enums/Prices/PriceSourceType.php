<?php

namespace App\Enums\Prices;

use Filament\Support\Contracts\HasLabel;

enum PriceSourceType: string implements HasLabel
{
    case SHOP = 'shop';
    case SUPPLIER = 'supplier';
    case WEBSITE = 'website';

    public function getLabel(): string
    {
        return match ($this) {
            self::SHOP => 'Shop',
            self::SUPPLIER => 'Supplier',
            self::WEBSITE => 'Website',
        };
    }
}
