<?php

namespace App\Providers\Filament;

use App\Filament\Hub\Pages\Home;
use App\Http\Controllers\Grading\GradingImageController;
use App\Http\Controllers\Prices\PriceReceiptController;
use App\Http\Middleware\AuditFilamentActivity;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/** The Data Hub: collecting, checking and approving data. See docs/data-hub-plan.md. */
class HubPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('hub')
            ->path('hub')
            ->login()
            ->brandName('MezaTech Data Hub')
            ->colors([
                'primary' => '#00FB02',
            ])
            ->discoverResources(in: app_path('Filament/Hub/Resources'), for: 'App\Filament\Hub\Resources')
            ->discoverPages(in: app_path('Filament/Hub/Pages'), for: 'App\Filament\Hub\Pages')
            ->discoverWidgets(in: app_path('Filament/Hub/Widgets'), for: 'App\Filament\Hub\Widgets')
            ->pages([
                Home::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                AuditFilamentActivity::class,
            ])
            ->authenticatedRoutes(function (): void {
                // One request per thumbnail, so these are kept out of the page view log.
                Route::get('/cosmetic-grading/photos/{image}/file', GradingImageController::class)
                    ->name('grading.photo')
                    ->withoutMiddleware(AuditFilamentActivity::class);
                Route::get('/part-prices/{price}/receipt', PriceReceiptController::class)->whereNumber('price')->name('prices.receipt');
            })
            ->authMiddleware([
                Authenticate::class,
            ])
            ->navigationItems([
                self::linkTo('admin', 'Back to admin', 'heroicon-o-arrow-left')->sort(100),
            ])
            ->navigationGroups([
                'Part Prices',
                'Cosmetic Grading',
            ]);
    }

    /** A menu link to another panel, shown only to people who can open it. */
    public static function linkTo(string $panel, string $label, string $icon): NavigationItem
    {
        return NavigationItem::make($label)
            ->icon($icon)
            ->url(fn (): string => url(Filament::getPanel($panel)->getPath()))
            ->visible(fn (): bool => auth()->user() instanceof User && auth()->user()->canAccessPanel(Filament::getPanel($panel)));
    }
}
