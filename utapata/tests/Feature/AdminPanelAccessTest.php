<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Business;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\CommuneSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_the_admin_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_contributors_cannot_open_the_admin_panel(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Contributor]))
            ->get('/admin')
            ->assertForbidden();
    }

    public function test_admins_and_moderators_can_open_the_admin_panel(): void
    {
        foreach ([UserRole::Admin, UserRole::Moderator] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))
                ->get('/admin')
                ->assertOk();
        }
    }

    public function test_admin_can_open_every_admin_page(): void
    {
        $this->seed([CategorySeeder::class, CommuneSeeder::class]);
        $business = Business::factory()->create();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));

        foreach ([
            '/admin/businesses',
            '/admin/businesses/create',
            "/admin/businesses/{$business->id}",
            "/admin/businesses/{$business->id}/edit",
            '/admin/categories',
            '/admin/communes',
            '/admin/reports',
            '/admin/claims',
            '/admin/payments',
            '/admin/edit-suggestions',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }
}
