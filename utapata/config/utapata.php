<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Premier compte administrateur
    |--------------------------------------------------------------------------
    |
    | Lu par AdminUserSeeder. Passer par la configuration (et non par env()
    | dans le seeder) permet de lancer les seeders en production même quand
    | la configuration est mise en cache (php artisan config:cache).
    |
    */

    'admin' => [
        'name' => env('ADMIN_NAME', 'Administrateur'),
        'email' => env('ADMIN_EMAIL'),
        'password' => env('ADMIN_PASSWORD'),
    ],

];
