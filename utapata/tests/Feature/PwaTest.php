<?php

namespace Tests\Feature;

use App\Models\Business;
use App\Models\Category;
use App\Models\Commune;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CommuneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, CommuneSeeder::class]);
    }

    public function test_manifest_is_translated_and_installable(): void
    {
        $response = $this->get('/sw/manifest.webmanifest');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJsonPath('short_name', 'Utapata')
            ->assertJsonPath('name', 'Utapata — Maduka ya dawa ya Bukavu')
            ->assertJsonPath('lang', 'sw')
            ->assertJsonPath('start_url', '/sw?source=pwa')
            ->assertJsonPath('display', 'standalone')
            ->assertJsonPath('shortcuts.0.url', '/sw/ajouter');

        $sizes = collect($response->json('icons'))->pluck('sizes')->unique()->values()->all();
        $this->assertSame(['192x192', '512x512'], $sizes);
        $this->assertContains('maskable', collect($response->json('icons'))->pluck('purpose')->all());
    }

    public function test_pages_link_the_manifest_of_their_language(): void
    {
        $this->get('/en')->assertSee('<link rel="manifest" href="'.url('/en/manifest.webmanifest').'">', false);
    }

    public function test_service_worker_icons_and_offline_page_exist(): void
    {
        foreach (['sw.js', 'offline.html', 'favicon.svg', 'apple-touch-icon.png', 'images/icon-192.png', 'images/icon-512.png'] as $file) {
            $this->assertFileExists(public_path($file));
        }

        $serviceWorker = file_get_contents(public_path('sw.js'));
        $this->assertStringContainsString("'/offline.html'", $serviceWorker);
        $this->assertStringContainsString("'/admin'", $serviceWorker, 'L’administration ne doit jamais être mise en cache.');
    }

    public function test_pages_showing_a_one_time_message_are_never_cached(): void
    {
        $business = Business::factory()
            ->for(Category::where('slug', 'pharmacie')->first())
            ->for(Commune::where('slug', 'ibanda')->first())
            ->create();

        $this->withSession(['status' => 'Merci !'])
            ->get($business->publicUrl('fr'))
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->flushSession();
        $this->assertStringNotContainsString('no-store', (string) $this->get($business->publicUrl('fr'))->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('no-store', (string) $this->get('/fr')->headers->get('Cache-Control'));
    }
}
