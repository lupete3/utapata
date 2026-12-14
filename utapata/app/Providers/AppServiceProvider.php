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
     * Clics de contact enregistrés par minute et par appareil (5 fois plus par adresse IP).
     */
    public const EVENTS_PER_MINUTE = 30;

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

        RateLimiter::for('events', fn (Request $request): array => [
            Limit::perMinute(self::EVENTS_PER_MINUTE)->by('device:'.EnsureDeviceId::hashFor($request)),
            Limit::perMinute(self::EVENTS_PER_MINUTE * 5)->by('ip:'.$request->ip()),
        ]);

        RateLimiter::for('reports', fn (Request $request): array => [
            Limit::perHour(self::REPORTS_PER_HOUR)->by('device:'.EnsureDeviceId::hashFor($request)),
            Limit::perHour(self::REPORTS_PER_HOUR * 3)->by('ip:'.$request->ip()),
        ]);
    }
}
