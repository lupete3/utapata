<?php

namespace Tests\Feature;

use Database\Seeders\CategorySeeder;
use Database\Seeders\CommuneSeeder;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * En ligne, le nouveau code arrive avant la migration : les pages publiques doivent quand même s'afficher.
 */
class MissingSettingsTableTest extends TestCase
{
    use DatabaseMigrations;

    public function test_public_pages_use_the_default_number_before_the_migration(): void
    {
        $this->seed([CategorySeeder::class, CommuneSeeder::class]);
        Schema::drop('settings');

        $this->get('/fr')->assertOk()->assertSee('https://wa.me/243978333654?text=', false);
    }
}
