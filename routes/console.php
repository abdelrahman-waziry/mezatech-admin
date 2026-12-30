<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Schedule audit log pruning to run daily
Schedule::command('audit:prune')->daily();

Schedule::command('trade-in:prune-photos')->daily();

// Early on Saturday, so new listings are ready to match when the week starts.
Schedule::command('prices:sync')->weeklyOn(6, '4:00')->timezone('Africa/Cairo');
