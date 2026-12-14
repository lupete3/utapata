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

    /*
    |--------------------------------------------------------------------------
    | Fuseau horaire des statistiques
    |--------------------------------------------------------------------------
    |
    | L'application reste en UTC ; seules les journées du tableau de bord
    | sont découpées à l'heure de Bukavu (UTC+2).
    |
    */

    'timezone' => 'Africa/Lubumbashi',

];
