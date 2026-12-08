<?php

namespace Database\Seeders;

use App\Enums\BusinessStatus;
use App\Models\Business;
use App\Models\Category;
use App\Models\Commune;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Pharmacies de Bukavu issues de l'export de prospection Google Maps (database/data/pharmacies-bukavu.json).
 * Crée seulement les fiches absentes (même nom dans la même commune) : une fiche existante n'est jamais modifiée.
 * Toutes sont « Non vérifiées » tant qu'elles n'ont pas été confirmées sur le terrain.
 */
class BukavuPharmacySeeder extends Seeder
{
    public const DATA_FILE = 'data/pharmacies-bukavu.json';

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $pharmacy = Category::query()->where('slug', 'pharmacie')->firstOrFail();
        $communes = Commune::query()->pluck('id', 'name');

        /** @var array{pharmacies: list<array{name: string, commune: string, avenue: ?string, landmark: ?string, latitude: float, longitude: float, phone: ?string, email: ?string}>} $data */
        $data = json_decode(File::get(database_path(self::DATA_FILE)), true, flags: JSON_THROW_ON_ERROR);

        $created = 0;

        DB::transaction(function () use ($data, $pharmacy, $communes, &$created): void {
            foreach ($data['pharmacies'] as $row) {
                $communeId = $communes[$row['commune']] ?? null;

                if ($communeId === null) {
                    $this->command?->warn("Commune inconnue « {$row['commune']} » pour {$row['name']} : ignorée.");

                    continue;
                }

                $business = Business::withTrashed()->firstOrCreate(
                    ['category_id' => $pharmacy->id, 'commune_id' => $communeId, 'name' => $row['name']],
                    [
                        'city' => 'Bukavu',
                        'avenue' => $row['avenue'],
                        'landmark' => $row['landmark'],
                        'latitude' => $row['latitude'],
                        'longitude' => $row['longitude'],
                        'phone' => $row['phone'],
                        'email' => $row['email'],
                        'status' => BusinessStatus::Unverified,
                    ],
                );

                if ($business->wasRecentlyCreated) {
                    $business->contributions()->create(['action' => 'imported', 'changes' => $row]);
                    $created++;
                }
            }
        });

        $this->command?->info("{$created} pharmacie(s) créée(s) sur ".count($data['pharmacies']).'.');
    }
}
