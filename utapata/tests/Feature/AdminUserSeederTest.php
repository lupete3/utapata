<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_admin_from_the_configuration(): void
    {
        config([
            'utapata.admin.name' => 'Admin Test',
            'utapata.admin.email' => 'admin@example.test',
            'utapata.admin.password' => 'mot-de-passe-de-test',
        ]);

        $this->seed(AdminUserSeeder::class);

        $admin = User::sole();
        $this->assertSame('admin@example.test', $admin->email);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('mot-de-passe-de-test', $admin->password));
    }

    public function test_it_creates_nobody_without_a_password(): void
    {
        config(['utapata.admin.email' => 'admin@example.test', 'utapata.admin.password' => null]);

        $this->seed(AdminUserSeeder::class);

        $this->assertSame(0, User::count());
    }
}
