<?php

namespace Database\Seeders;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\Commune;
use Illuminate\Database\Seeder;

/**
 * Pharmacies FICTIVES pour tester l'interface en local. Jamais en production.
 * Lancement : php artisan db:seed --class=DemoBusinessSeeder
 */
class DemoBusinessSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->error('Données de démonstration refusées en production.');

            return;
        }

        $pharmacy = Category::query()->where('slug', 'pharmacie')->firstOrFail();

        $demo = [
            ['Pharmacie Lumière (démo)', 'ibanda', 'Nyalukemba', 'En face de la cathédrale', -2.5079, 28.8622, true],
            ['Pharmacie du Lac (démo)', 'ibanda', 'Ndendere', 'Près du rond-point Place du 24', -2.5012, 28.8575, true],
            ['Pharmacie Neema (démo)', 'ibanda', 'Panzi', 'À côté de l’hôpital', -2.5300, 28.8620, false],
            ['Pharmacie Tumaini (démo)', 'kadutu', 'Nyamugo', 'Derrière le marché de Nyawera', -2.4990, 28.8480, true],
            ['Pharmacie Amani (démo)', 'kadutu', 'Kasali', null, -2.5060, 28.8505, false],
            ['Pharmacie Sainte Famille (démo)', 'kadutu', 'Cimpunda', 'Avenue principale', -2.5120, 28.8440, false],
            ['Pharmacie Furaha (démo)', 'bagira', 'Lumumba', 'Arrêt des bus', -2.4730, 28.8330, true],
            ['Pharmacie Baraka (démo)', 'bagira', 'Nyakavogo', null, null, null, false],
        ];

        foreach ($demo as [$name, $communeSlug, $quartierName, $landmark, $lat, $lng, $verified]) {
            $commune = Commune::query()->where('slug', $communeSlug)->firstOrFail();

            Business::query()->updateOrCreate(['name' => $name], [
                'category_id' => $pharmacy->id,
                'city' => 'Bukavu',
                'commune_id' => $commune->id,
                'quartier_id' => $commune->quartiers()->where('name', $quartierName)->value('id'),
                'landmark' => $landmark,
                'latitude' => $lat,
                'longitude' => $lng,
                'phone' => '+243 990 000 000',
                'whatsapp' => '+243 990 000 000',
                'status' => $verified ? BusinessStatus::Verified : BusinessStatus::Unverified,
                'verified_at' => $verified ? now() : null,
            ]);
        }
    }
}
