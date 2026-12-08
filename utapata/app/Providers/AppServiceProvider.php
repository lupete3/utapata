<?php

namespace App\Providers;

use App\Http\Middleware\EnsureDeviceId;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Ajouts de fiches autorisés par heure et par appareil (et par adresse IP).
     */
    public const CONTRIBUTIONS_PER_HOUR = 10;

    /**
     * Signalements autorisés par heure et par appareil (et par adresse IP).
     */
    public const REPORTS_PER_HOUR = 20;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        if ($this->app->isProduction()) {
            URL::forceScheme('https');
        }

        RateLimiter::for('contributions', fn (Request $request): array => [
            Limit::perHour(self::CONTRIBUTIONS_PER_HOUR)->by('device:'.EnsureDeviceId::hashFor($request)),
            Limit::perHour(self::CONTRIBUTIONS_PER_HOUR * 3)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('reports', fn (Request $request): array => [
            Limit::perHour(self::REPORTS_PER_HOUR)->by('device:'.EnsureDeviceId::hashFor($request)),
            Limit::perHour(self::REPORTS_PER_HOUR * 3)->by('ip:'.$request->ip()),
        ]);
    }
}
