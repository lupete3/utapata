# Journal de bord — Utapata

Chaque étape du projet est notée ici : la date, ce qui a été fait, pourquoi, les commandes lancées et le résultat. Les entrées les plus récentes sont en haut.

---

## 2026-12-08 — Mise sous Git

- **Quoi** : dépôt Git unique à la racine `business-seo/` (documentation + code), branche `main`.
- **Pourquoi** : 3 personnes vont travailler sur le même code ; il faut un historique et un moyen de partager.
```powershell
git init -b main
git add -A
git commit -m "Mise en place du projet Utapata"
```
- `.gitignore` racine ajouté (fichiers système, réglages locaux des éditeurs et de Claude Code). Celui de `utapata/` exclut déjà `.env`, `vendor/`, `node_modules/` et les fichiers compilés.
- Vérifié avant le commit : 180 fichiers, aucun `.env`, aucune dépendance, `ADMIN_PASSWORD` vide dans `.env.example`.
- Premier commit : `596bd22`.
- Règles de travail (branches, commits, Pull Requests) : voir [GIT.md](GIT.md).
- **Reste à faire** : créer le dépôt distant privé (GitHub ou GitLab), y inviter les 2 autres membres, protéger `main`.

---

## 2026-12-08 — Mise en place du projet

### 1. Cahier de charges v2
- **Quoi** : mise à jour de `Cartographie des business de Bukavu — PWA Pharmacies.md` avec les réponses de l'équipe (25 questions).
- **Décisions clés** : nom Utapata (utapata.com), équipe de 3 à 4 h/semaine chacun, 3 langues (fr/sw/en), contribution ouverte sans compte (Nom, Ville, Commune obligatoires), doublons détectés à moins de 50 m, revendication des fiches, signalements sur le modèle de Google Maps, premium à 2 $/mois payé manuellement avec preuve, import Excel du catalogue (phase 3).
- Détail des choix : voir [DECISIONS.md](DECISIONS.md).

### 2. Vérification de l'environnement (Laragon)
- PHP 8.3.16 (extensions intl, zip, gd, mbstring, pdo_mysql, fileinfo), Composer 2.8.10, Node 22.18 / npm 11.10, MySQL 8.4.3 en marche.

### 3. Création du projet Laravel
```powershell
composer create-project laravel/laravel utapata --prefer-dist --no-interaction
```
- Résultat : Laravel **13.45.0** dans `business-seo/utapata/`.
- Le code est dans un sous-dossier, pour séparer la documentation (`business-seo/`) de l'application.

### 4. Laravel Boost (aide pour les assistants IA)
```powershell
composer require laravel/boost --dev
php artisan boost:install --guidelines --skills --no-interaction
```
- Recommandé par le `CLAUDE.md` du squelette Laravel. Génère `CLAUDE.md`, `AGENTS.md`, `boost.json` et `.claude/skills/` (règles de code pour Claude).
- Le serveur MCP de Boost (`--mcp`) n'a **pas** été installé : à décider plus tard.

### 5. Base de données MySQL
```sql
CREATE DATABASE utapata CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE DATABASE utapata_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```
- `.env` et `.env.example` : `APP_NAME=Utapata`, `APP_LOCALE=fr`, `APP_FALLBACK_LOCALE=fr`, `APP_FAKER_LOCALE=fr_FR`, `DB_CONNECTION=mysql`, `DB_DATABASE=utapata`. Le fichier SQLite créé par défaut a été supprimé.
- `APP_URL=http://localhost:8000` : Laragon ne crée pas d'hôte `.test` automatique pour un sous-dossier, on utilise `php artisan serve`.
- Fuseau horaire laissé en **UTC** pour le stockage ; l'affichage se fera en heure de Bukavu (`Africa/Lubumbashi`, UTC+2).

### 6. Modèle de données
- 9 migrations : `categories`, `communes`, `quartiers`, `businesses`, `contributions`, `reports`, `edit_suggestions`, `claims`, `payments`. Table `users` complétée avec `phone`, `role` et `locale`.
- 5 énumérations dans `app/Enums` : `BusinessStatus`, `ReviewStatus`, `ReportReason`, `UserRole`, `PaymentProvider` (libellés en français).
- Modèles Eloquent avec relations et règles métier : slug unique, recherche par distance (Haversine), détection des doublons, masquage automatique après 3 signalements, liens d'itinéraire.
- Le catalogue (`products`) n'est **pas** encore créé : prévu en phase 3.
- Détail : voir [ARCHITECTURE.md](ARCHITECTURE.md).

### 7. Données de départ (seeders)
```powershell
php artisan migrate:fresh --seed
```
- `CategorySeeder` : pharmacie (active), hôpital, école, université, bar (inactifs), noms en fr/sw/en.
- `CommuneSeeder` : Ibanda, Kadutu, Bagira et 13 quartiers. **La liste des quartiers est à confirmer sur le terrain.**
- `AdminUserSeeder` : premier administrateur, créé à partir de `ADMIN_NAME`, `ADMIN_EMAIL` et `ADMIN_PASSWORD` du `.env`. Un mot de passe aléatoire a été généré dans le `.env` local.

### 8. Panneau d'administration Filament
```powershell
composer require filament/filament -W
php artisan filament:install --panels --no-interaction
php artisan make:filament-resource Business --generate --soft-deletes --view --record-title-attribute=name
php artisan make:filament-resource Report --generate --view    # idem Claim, Payment, EditSuggestion
php artisan make:filament-resource Category --generate --simple
php artisan make:filament-resource Commune --generate --simple
```
- Filament **5.12.5** (il utilise Livewire 4, mais **uniquement pour l'admin**, qui est toujours en ligne ; l'appli publique n'utilise pas Livewire).
- Panneau sur `/admin`, nommé « Utapata Admin », couleur émeraude. Accès réservé aux rôles `admin` et `moderator`.
- Corrections après génération :
  - formulaire des fiches réorganisé en sections (Identité, Adresse, Contact et horaires, Gestion), libellés en français, quartiers filtrés selon la commune choisie, horaires en clé/valeur, slug facultatif ;
  - nom des catégories éditable par langue (`name.fr`, `name.sw`, `name.en`) ;
  - énumérations reliées à Filament (`HasLabel`), pour afficher les libellés français.
- Les actions de modération (approuver une revendication, valider un paiement, traiter un signalement en un clic) restent à faire.

### 9. Tests
- Les tests tournent sur MySQL (`utapata_testing`, réglé dans `phpunit.xml`) : SQLite n'a pas les fonctions `ASIN`/`RADIANS` du calcul de distance.
- 3 fichiers de tests métier + le test d'exemple de Laravel : **16 tests, tous verts** :
  - `BusinessTest` : slug, distance, doublons (avec et sans GPS), visibilité, liens d'itinéraire, premium ;
  - `ReportAutoHideTest` : masquage après 3 signalements d'appareils différents, un même appareil compté une seule fois, motifs mineurs sans effet, fiche gérée par son propriétaire jamais masquée ;
  - `AdminPanelAccessTest` : accès refusé aux visiteurs et contributeurs, autorisé aux admins et modérateurs, toutes les pages de l'admin s'affichent.
```powershell
php artisan test --compact
```
- Code formaté avec Pint (`vendor/bin/pint --dirty --format agent`).

### Prochaines étapes
1. ~~Mettre le projet sous Git~~ (fait, voir plus haut) ; reste le dépôt distant partagé.
2. Interface publique : carte Leaflet, liste triée par distance, fiche, ajout ouvert avec détection des doublons.
3. Fichiers de langue `lang/fr`, `lang/sw`, `lang/en`.
4. PWA : manifest, service worker, liste hors ligne (IndexedDB).
5. Actions de modération dans Filament.
