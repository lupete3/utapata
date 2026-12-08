<?php

namespace App\Http\Controllers;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\Commune;
use Illuminate\View\View;

/**
 * Page d'accueil : liste triée par distance et carte des pharmacies.
 */
class HomeController extends Controller
{
    public function __invoke(): View
    {
        $category = Category::query()->where('slug', 'pharmacie')->firstOrFail();

        $businesses = Business::query()
            ->publiclyVisible()
            ->whereBelongsTo($category)
            ->with(['category', 'commune', 'quartier'])
            ->orderBy('name')
            ->get();

        return view('home', [
            'category' => $category,
            'communes' => Commune::query()->orderBy('name')->get(),
            'businesses' => $businesses,
            'directoryItems' => $businesses->map(fn (Business $business): array => $this->toDirectoryItem($business))->values(),
        ]);
    }

    /**
     * Version compacte d'une fiche pour la liste côté téléphone (gardée légère pour les petits forfaits).
     *
     * @return array{id: int, name: string, url: string, commune: string, communeSlug: string, quartier: ?string, avenue: ?string, landmark: ?string, lat: ?float, lng: ?float, tel: ?string, whatsapp: ?string, directions: ?string, verified: bool, premium: bool}
     */
    private function toDirectoryItem(Business $business): array
    {
        return [
            'id' => $business->id,
            'name' => $business->name,
            'url' => $business->publicUrl(),
            'commune' => $business->commune->name,
            'communeSlug' => $business->commune->slug,
            'quartier' => $business->quartier?->name,
            'avenue' => $business->avenue,
            'landmark' => $business->landmark,
            'lat' => $business->latitude === null ? null : (float) $business->latitude,
            'lng' => $business->longitude === null ? null : (float) $business->longitude,
            'tel' => $business->telUrl(),
            'whatsapp' => $business->whatsappUrl(),
            'directions' => $business->directionsUrl(),
            'verified' => $business->status === BusinessStatus::Verified,
            'premium' => $business->isPremium(),
        ];
    }
}
