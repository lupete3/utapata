<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Crée le premier compte administrateur à partir de ADMIN_NAME, ADMIN_EMAIL et ADMIN_PASSWORD du fichier .env,
 * lus via config/utapata.php pour fonctionner aussi quand la configuration est en cache.
 */
class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = config('utapata.admin.email');
        $password = config('utapata.admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn('ADMIN_EMAIL ou ADMIN_PASSWORD absent du .env : aucun administrateur créé.');

            return;
        }

        User::updateOrCreate(['email' => $email], [
            'name' => config('utapata.admin.name'),
            'password' => $password,
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
        ]);
    }
}
