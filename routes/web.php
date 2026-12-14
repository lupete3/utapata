<?php

use App\Http\Controllers\BusinessController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ManifestController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TrackEventController;
use App\Http\Middleware\EnsureDeviceId;
use App\Http\Middleware\PreventCachingPersonalPages;
use App\Http\Middleware\SetLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn (Request $request) => redirect()->route('home', ['locale' => SetLocale::preferredFrom($request)]));

// Clics de contact envoyés en arrière-plan (navigator.sendBeacon), hors préfixe de langue.
Route::post('/stats/clic', TrackEventController::class)
    ->middleware([EnsureDeviceId::class, 'throttle:events'])
    ->name('events.track');

Route::prefix('{locale}')
    ->where(['locale' => implode('|', array_keys(SetLocale::SUPPORTED))])
    ->middleware([SetLocale::class, EnsureDeviceId::class, PreventCachingPersonalPages::class])
    ->group(function (): void {
        Route::get('/', HomeController::class)->name('home');
        Route::get('/manifest.webmanifest', ManifestController::class)->name('manifest');

        Route::get('/ajouter', [BusinessController::class, 'create'])->name('businesses.create');
        Route::post('/ajouter', [BusinessController::class, 'store'])
            ->middleware('throttle:contributions')
            ->name('businesses.store');

        Route::post('/fiche/{business}/signaler', [ReportController::class, 'store'])
            ->middleware('throttle:reports')
            ->name('businesses.report');

        Route::get('/{category:slug}/{commune:slug}/{business:slug}', [BusinessController::class, 'show'])
            ->withoutScopedBindings()
            ->name('businesses.show');
    });
