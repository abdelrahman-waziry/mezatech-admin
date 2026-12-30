<?php

namespace App\Filament\Widgets\Concerns;

use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Illuminate\Support\Carbon;

/** The period chosen at the top of the dashboard. */
trait UsesDashboardPeriod
{
    use InteractsWithPageFilters;

    protected function days(): int
    {
        // It comes from the address bar, so anything can be in it.
        $days = $this->pageFilters['period'] ?? null;

        return is_scalar($days) && in_array((int) $days, [7, 30, 90], true) ? (int) $days : 30;
    }

    protected function periodStart(): Carbon
    {
        return now()->subDays($this->days());
    }

    protected function previousStart(): Carbon
    {
        return now()->subDays($this->days() * 2);
    }

    protected function periodLabel(): string
    {
        return "Last {$this->days()} days";
    }
}
