<?php

namespace Database\Seeders;

use App\Models\Commune;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Les 3 communes de Bukavu et leurs quartiers. Liste des quartiers à faire confirmer sur le terrain.
 */
class CommuneSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $communes = [
            'Ibanda' => ['Ndendere', 'Nyalukemba', 'Panzi'],
            'Kadutu' => ['Cimpunda', 'Kajangu', 'Kasali', 'Mosala', 'Nkafu', 'Nyakaliba', 'Nyamugo'],
            'Bagira' => ['Lumumba', 'Nyakavogo', 'Kasha'],
        ];

        foreach ($communes as $communeName => $quartiers) {
            $commune = Commune::updateOrCreate(
                ['slug' => Str::slug($communeName)],
                ['city' => 'Bukavu', 'name' => $communeName],
            );

            foreach ($quartiers as $quartierName) {
                $commune->quartiers()->updateOrCreate(
                    ['slug' => Str::slug($quartierName)],
                    ['name' => $quartierName],
                );
            }
        }
    }
}
