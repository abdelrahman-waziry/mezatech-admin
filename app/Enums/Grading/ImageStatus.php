<?php

namespace App\Enums\Grading;

enum ImageStatus: string
{
    case NEW = 'new';
    case QUEUED = 'queued';
    case NEEDS_REVIEW = 'needs_review';
    case NEEDS_DRAWING = 'needs_drawing';
    case REVIEWED = 'reviewed';
    case SKIPPED = 'skipped';
    case FAILED = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::NEW => 'New',
            self::QUEUED => 'Queued',
            self::NEEDS_REVIEW => 'Needs review',
            self::NEEDS_DRAWING => 'Needs drawing',
            self::REVIEWED => 'Reviewed',
            self::SKIPPED => 'Skipped',
            self::FAILED => 'Failed',
        };
    }
}
