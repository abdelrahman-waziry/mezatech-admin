<?php

namespace App\Enums\Grading;

enum BatchItemStatus: string
{
    case QUEUED = 'queued';
    case LABELLED = 'labelled';
    case FAILED = 'failed';
}
