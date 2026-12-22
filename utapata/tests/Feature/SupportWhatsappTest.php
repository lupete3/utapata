<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Filament\Pages\ContactSettings;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CommuneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SupportWhatsappTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([CategorySeeder::class, CommuneSeeder::class]);
    }

    private function actingAsRole(UserRole $role): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    public function test_public_pages_link_to_the_default_number_in_every_language(): void
    {
        foreach (['fr' => 'Écrivez-nous sur WhatsApp', 'sw' => 'Tuandikie kwenye WhatsApp', 'en' => 'Message us on WhatsApp'] as $locale => $label) {
            foreach (["/{$locale}", "/{$locale}/ajouter"] as $url) {
                $this->get($url)
                    ->assertOk()
                    ->assertSee('https://wa.me/243978333654?text=', false)
                    ->assertSee($label);
            }
        }
    }

    public function test_an_admin_can_change_the_number(): void
    {
        $this->actingAsRole(UserRole::Admin);

        Livewire::test(ContactSettings::class)
            ->assertSchemaStateSet([Setting::SUPPORT_WHATSAPP => '243978333654'])
            ->fillForm([Setting::SUPPORT_WHATSAPP => '+243 990 000 111'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/fr')
            ->assertSee('https://wa.me/243990000111?text=', false)
            ->assertDontSee('243978333654');
    }

    public function test_local_and_00_formats_become_international(): void
    {
        $this->actingAsRole(UserRole::Admin);

        foreach (['0990 000 111', '00243 990 000 111'] as $number) {
            Livewire::test(ContactSettings::class)
                ->fillForm([Setting::SUPPORT_WHATSAPP => $number])
                ->call('save')
                ->assertHasNoFormErrors();

            $this->assertSame('243990000111', Setting::supportWhatsapp());
        }
    }

    public function test_an_incomplete_number_is_refused(): void
    {
        $this->actingAsRole(UserRole::Admin);

        foreach (['12345', 'bonjour'] as $number) {
            Livewire::test(ContactSettings::class)
                ->fillForm([Setting::SUPPORT_WHATSAPP => $number])
                ->call('save')
                ->assertHasFormErrors([Setting::SUPPORT_WHATSAPP]);
        }

        $this->assertDatabaseCount('settings', 0);
    }

    public function test_an_empty_number_hides_the_button(): void
    {
        $this->actingAsRole(UserRole::Admin);

        Livewire::test(ContactSettings::class)
            ->fillForm([Setting::SUPPORT_WHATSAPP => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->get('/fr')->assertOk()->assertDontSee('Écrivez-nous sur WhatsApp');
    }

    public function test_only_admins_can_open_the_settings_page(): void
    {
        $this->actingAsRole(UserRole::Moderator);
        $this->get('/admin/contact-whatsapp')->assertForbidden();

        $this->actingAsRole(UserRole::Admin);
        $this->get('/admin/contact-whatsapp')->assertOk()->assertSee('Numéro WhatsApp');
    }
}
