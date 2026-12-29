<?php

namespace App\Filament\Hub\Pages;

use App\Filament\Hub\Widgets\GradingOverview;
use Filament\Pages\Dashboard;

/** The first screen of the Data Hub: what is waiting for someone. */
class Home extends Dashboard
{
    protected static ?string $title = 'Home';

    public function getSubheading(): ?string
    {
        return GradingOverview::canView() ? null : 'Nothing to do here yet. The price screens are coming next.';
    }
}
