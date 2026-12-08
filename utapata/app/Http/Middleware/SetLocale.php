<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applique la langue indiquée dans l'URL (/fr, /sw, /en) et la rend implicite pour route().
 */
class SetLocale
{
    /**
     * Langues proposées, dans l'ordre d'affichage.
     *
     * @var array<string, string>
     */
    public const SUPPORTED = [
        'fr' => 'Français',
        'sw' => 'Kiswahili',
        'en' => 'English',
    ];

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->route('locale');

        if (! is_string($locale) || ! array_key_exists($locale, self::SUPPORTED)) {
            abort(404);
        }

        app()->setLocale($locale);
        URL::defaults(['locale' => $locale]);

        return $next($request);
    }

    /**
     * Langue préférée du navigateur parmi celles proposées (français par défaut).
     */
    public static function preferredFrom(Request $request): string
    {
        return $request->getPreferredLanguage(array_keys(self::SUPPORTED)) ?? 'fr';
    }
}
