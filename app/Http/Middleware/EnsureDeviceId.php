<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Donne à chaque appareil un identifiant anonyme (cookie) pour les contributions sans compte :
 * limiter les abus et compter un seul signalement par appareil. Seule son empreinte est stockée.
 */
class EnsureDeviceId
{
    public const COOKIE = 'utapata_device';

    /**
     * Durée de vie du cookie : 2 ans, en minutes.
     */
    private const LIFETIME_MINUTES = 60 * 24 * 365 * 2;

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $deviceId = $request->cookie(self::COOKIE);

        if (! is_string($deviceId) || ! Str::isUuid($deviceId)) {
            $deviceId = (string) Str::uuid();
            Cookie::queue(self::COOKIE, $deviceId, self::LIFETIME_MINUTES);
        }

        $request->attributes->set('device_hash', self::hash($deviceId));

        return $next($request);
    }

    /**
     * Empreinte non réversible de l'identifiant, liée à la clé de l'application.
     */
    public static function hash(string $deviceId): string
    {
        return hash_hmac('sha256', $deviceId, (string) config('app.key'));
    }

    /**
     * Empreinte de l'appareil de la requête en cours.
     */
    public static function hashFor(Request $request): string
    {
        return (string) $request->attributes->get('device_hash', self::hash((string) $request->ip()));
    }
}
