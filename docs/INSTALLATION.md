# Installer Utapata en local

Guide pour qu'un membre de l'équipe lance le projet sur son ordinateur (Windows + Laragon).

## Prérequis

| Outil | Version utilisée |
|---|---|
| PHP | 8.3 (extensions intl, zip, gd, mbstring, pdo_mysql, fileinfo) |
| Composer | 2.8 |
| Node.js / npm | 22 / 11 |
| MySQL | 8.4 |

Laragon fournit tout cela. Démarrer Laragon (bouton **Start All**) avant de continuer.

## Étapes

1. **Récupérer le code** dans `C:\laragon\www\business-seo\utapata`.

2. **Installer les dépendances**
   ```powershell
   composer install
   npm install
   ```

3. **Créer le fichier `.env`**
   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```
   Dans `.env`, renseigner `ADMIN_EMAIL` et `ADMIN_PASSWORD` (le compte admin local).

4. **Créer les deux bases MySQL** (HeidiSQL, phpMyAdmin ou ligne de commande) :
   ```sql
   CREATE DATABASE utapata CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE DATABASE utapata_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```

5. **Créer les tables et les données de départ**
   ```powershell
   php artisan migrate:fresh --seed
   ```
   Cette commande crée aussi les **43 pharmacies de Bukavu** issues de la prospection Google Maps (toutes « Non vérifiées »). Pour les ajouter à une base existante sans rien effacer :
   ```powershell
   php artisan db:seed --class=BukavuPharmacySeeder
   ```

6. **Lancer l'application**
   ```powershell
   composer run dev
   ```
   - Site : http://localhost:8000 (redirige vers `/fr`, `/sw` ou `/en`)
   - Sans `composer run dev`, compiler d'abord le CSS et le JS avec `npm run build`, puis lancer `php artisan serve`.
   - Administration : http://localhost:8000/admin (identifiants : `ADMIN_EMAIL` / `ADMIN_PASSWORD` du `.env`)

## Vérifier que tout marche

```powershell
php artisan test --compact
```
Tous les tests doivent être verts. Ils utilisent la base `utapata_testing` et la vident à chaque passage : ne jamais y mettre de vraies données.

## Avant chaque envoi de code

```powershell
vendor/bin/pint --dirty --format agent
```
```powershell
php artisan test --compact
```

## Problèmes fréquents

- **« Access denied for user root »** : vérifier `DB_USERNAME` et `DB_PASSWORD` dans `.env` (par défaut sous Laragon : `root`, sans mot de passe).
- **« Unable to locate file in Vite manifest »** : lancer `npm run build` ou `composer run dev`.
- **403 sur `/admin`** : le compte n'a pas le rôle `admin` ou `moderator`.
