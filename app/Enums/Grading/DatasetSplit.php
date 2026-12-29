<?php

namespace App\Enums\Grading;

enum DatasetSplit: string
{
    case TRAIN = 'train';
    case VAL = 'val';
    case TEST = 'test';

    public function label(): string
    {
        return match ($this) {
            self::TRAIN => 'Train',
            self::VAL => 'Validation',
            self::TEST => 'Test',
        };
    }
}
