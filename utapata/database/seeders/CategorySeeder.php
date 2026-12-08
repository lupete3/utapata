<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

/**
 * Secteurs d'activité. Seule la pharmacie est active au lancement ; les autres sont prêts pour l'extension.
 */
class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['slug' => 'pharmacie', 'icon' => 'pharmacy', 'is_active' => true, 'name' => ['fr' => 'Pharmacie', 'sw' => 'Duka la dawa', 'en' => 'Pharmacy']],
            ['slug' => 'hopital', 'icon' => 'hospital', 'is_active' => false, 'name' => ['fr' => 'Hôpital', 'sw' => 'Hospitali', 'en' => 'Hospital']],
            ['slug' => 'ecole', 'icon' => 'school', 'is_active' => false, 'name' => ['fr' => 'École', 'sw' => 'Shule', 'en' => 'School']],
            ['slug' => 'universite', 'icon' => 'university', 'is_active' => false, 'name' => ['fr' => 'Université', 'sw' => 'Chuo kikuu', 'en' => 'University']],
            ['slug' => 'bar', 'icon' => 'bar', 'is_active' => false, 'name' => ['fr' => 'Bar', 'sw' => 'Baa', 'en' => 'Bar']],
        ];

        foreach ($categories as $order => $category) {
            Category::updateOrCreate(['slug' => $category['slug']], [...$category, 'sort_order' => $order]);
        }
    }
}
