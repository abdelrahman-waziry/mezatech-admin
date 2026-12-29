<?php

namespace App\Enums\Grading;

enum AnnotationSource: string
{
    case AI = 'ai';
    case HUMAN = 'human';

    public function label(): string
    {
        return match ($this) {
            self::AI => 'AI',
            self::HUMAN => 'Human',
        };
    }
}
