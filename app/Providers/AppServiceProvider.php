<?php

namespace App\Providers;

use App\Services\Grading\Contracts\DamageLabeler;
use App\Services\Grading\FakeDamageLabeler;
use App\Services\Grading\OpenRouterDamageLabeler;
use App\Support\VendorContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Only the exact name turns on paid labelling. Anything else is the fake one.
        $this->app->bind(DamageLabeler::class, fn ($app): DamageLabeler => config('grading.labeler') === OpenRouterDamageLabeler::PROVIDER
            ? $app->make(OpenRouterDamageLabeler::class, ['model' => (string) config('grading.openrouter.model')])
            : $app->make(FakeDamageLabeler::class));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        \Illuminate\Support\Facades\Event::subscribe(\App\Listeners\AuditAuthenticationListener::class);

        \Illuminate\Support\Facades\Mail::extend('brevo', function (array $config = []) {
            $transportFactory = new \Symfony\Component\Mailer\Bridge\Brevo\Transport\BrevoTransportFactory();
            
            return $transportFactory->create(
                new \Symfony\Component\Mailer\Transport\Dsn(
                    'brevo+api',
                    'default',
                    config('services.brevo.key')
                )
            );
        });

        RateLimiter::for('vendor-api', function (Request $request) {
            $vendor = VendorContext::current();

            return Limit::perMinute(60)->by($vendor?->id ?? $request->ip());
        });

        // Collecting all labels is heavy, and nobody needs them often.
        RateLimiter::for('grading-export', fn (Request $request) => Limit::perMinute(10)->by($request->ip()));

        // Public laptop trade-in. Mobile networks share addresses, so each limit leaves room for several customers.
        RateLimiter::for('laptop-read', fn (Request $request) => Limit::perMinute(60)->by($request->ip()));
        // Submitting can send an email to any address typed in, so each address is limited too.
        RateLimiter::for('laptop-submit', fn (Request $request) => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perHour(60)->by('ip-hour:'.$request->ip()),
            Limit::perDay(5)->by('email:'.mb_strtolower(is_string($email = $request->input('customer.email')) ? trim($email) : '')),
        ]);

        // Public endpoints used by the desktop station: two requests per phone.
        RateLimiter::for('diagnostics', fn (Request $request) => Limit::perMinute(30)->by($request->ip()));
    }
}
