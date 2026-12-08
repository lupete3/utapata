<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

/**
 * Manifest de la PWA, dans la langue de l'URL : nom, page de départ et raccourcis traduits.
 */
class ManifestController extends Controller
{
    public const THEME_COLOR = '#0f6f7e';

    public const BACKGROUND_COLOR = '#f6f4ee';

    public function __invoke(string $locale): JsonResponse
    {
        $icons = [
            ['src' => asset('images/icon-192.png'), 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => asset('images/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any'],
            ['src' => asset('images/icon-512.png'), 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'maskable'],
        ];

        $manifest = [
            'id' => '/',
            'name' => 'Utapata — '.__('Pharmacies de Bukavu'),
            'short_name' => 'Utapata',
            'description' => __('Trouvez une pharmacie près de vous à Bukavu : distance, itinéraire, téléphone et WhatsApp.'),
            'lang' => $locale,
            'dir' => 'ltr',
            'start_url' => route('home', ['locale' => $locale, 'source' => 'pwa'], false),
            'scope' => '/',
            'display' => 'standalone',
            'orientation' => 'portrait',
            'theme_color' => self::THEME_COLOR,
            'background_color' => self::BACKGROUND_COLOR,
            'categories' => ['health', 'navigation', 'medical'],
            'icons' => $icons,
            'shortcuts' => [
                [
                    'name' => __('Ajouter une pharmacie'),
                    'url' => route('businesses.create', ['locale' => $locale], false),
                    'icons' => [$icons[0]],
                ],
            ],
        ];

        return response()->json($manifest, options: JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            ->header('Content-Type', 'application/manifest+json')
            ->header('Cache-Control', 'public, max-age=86400');
    }
}
