<?php

namespace App\Enums\Prices;

use Filament\Support\Contracts\HasLabel;

enum SyncStatus: string implements HasLabel
{
    case RUNNING = 'running';
    case SUCCEEDED = 'succeeded';
    case FAILED = 'failed';
    case STOPPED = 'stopped';

    public function getLabel(): string
    {
        return match ($this) {
            self::RUNNING => 'Running',
            self::SUCCEEDED => 'Succeeded',
            self::FAILED => 'Failed',
            self::STOPPED => 'Stopped',
        };
    }
}
