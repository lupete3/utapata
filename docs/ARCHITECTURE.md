# Architecture technique — Utapata

## Vue d'ensemble

```
business-seo/
├── Cartographie des business de Bukavu — PWA Pharmacies.md   ← cahier de charges
├── docs/                                                      ← documentation (ce dossier)
└── utapata/                                                   ← application Laravel
    ├── app/Enums/          statuts, motifs, rôles, moyens de paiement
    ├── app/Models/         modèles et règles métier
    ├── app/Filament/       panneau d'administration (/admin)
    ├── database/           migrations, factories, seeders, data/ (pharmacies importées)
    └── tests/Feature/      tests automatiques
```

| Couche | Choix | Version |
|---|---|---|
| Framework | Laravel | 13.45 |
| Administration | Filament (avec Livewire, admin seulement) | 5.12 |
| Base de données | MySQL | 8.4 |
| Front public | Blade + Alpine.js + Leaflet (PWA à venir) | Alpine 3.17, Leaflet 1.9 |
| CSS / build | Tailwind CSS 4, Vite 8 | — |
| Aide IA | Laravel Boost (dev) | 2.11 |

## Modèle de données

```
categories ─┐
communes ───┼──< businesses >── users (owner_id, created_by, verified_by)
quartiers ──┘        │
                     ├──< contributions   (journal des ajouts et modifications)
                     ├──< reports         (signalements)
                     ├──< edit_suggestions(modifications proposées)
                     ├──< claims          (revendications « C'est ma pharmacie »)
                     └──< payments        (paiements premium)
```

### `businesses` — la fiche
| Champ | Obligatoire | Note |
|---|---|---|
| `name`, `city`, `commune_id`, `category_id` | **oui** | ville par défaut : Bukavu |
| `slug` | auto | généré depuis le nom, unique (`pharmacie-la-grace-2`) |
| `quartier_id`, `avenue`, `landmark` | non | `landmark` = repère (« en face de… ») |
| `latitude`, `longitude` | non | décimal à 7 chiffres (≈ 1 cm) |
| `phone`, `whatsapp`, `email`, `opening_hours` (JSON), `description`, `photo_path` | non | |
| `status` | auto | `unverified` (défaut), `verified`, `hidden` |
| `owner_id` | non | rempli quand une revendication est acceptée |
| `created_by` / `created_device_hash` | auto | utilisateur connecté, ou empreinte de l'appareil si anonyme |
| `premium_until` | non | date de fin du premium |
| `deleted_at` | — | suppression douce : l'admin peut restaurer |

### Tables de modération
`reports`, `edit_suggestions`, `claims` et `payments` partagent les champs `status` (`pending`, `approved`, `rejected`), `reviewed_by` et `reviewed_at`.

### Utilisateurs
`users.role` : `admin`, `moderator`, `owner`, `contributor` (défaut). `users.locale` : langue préférée (`fr` par défaut).

## Règles métier codées

| Règle | Où | Testée dans |
|---|---|---|
| Slug unique généré depuis le nom | `Business::uniqueSlug()` | `BusinessTest` |
| Recherche par distance (Haversine, en mètres) | `Business::scopeWithinMeters()` | `BusinessTest` |
| Doublon possible : même catégorie, nom proche (inclusion ou 80 % de similarité, sans les mots « pharmacie », « la », « de »…) et à moins de **50 m**, ou même commune sans GPS | `Business::possibleDuplicates()` | `BusinessTest` |
| Fiches visibles par le public = non masquées | `Business::scopePubliclyVisible()` | `BusinessTest` |
| Liens d'itinéraire Google Maps et `geo:` | `Business::directionsUrl()`, `geoUri()` | `BusinessTest` |
| Premium actif jusqu'à la fin du jour payé | `Business::isPremium()` | `BusinessTest` |
| **3 signalements** « fermée » ou « n'existe pas » venant de 3 appareils ou comptes différents → fiche masquée, sauf si son propriétaire la gère | `Report::hideBusinessIfThresholdReached()` (lancé à chaque nouveau signalement) | `ReportAutoHideTest` |
| Accès à `/admin` réservé aux admins et modérateurs | `User::canAccessPanel()` | `AdminPanelAccessTest` |
| Prix du premium : 2 $/mois | `Payment::MONTHLY_PRICE_USD` | — |

## Pages publiques

| Route | Nom | Contrôleur |
|---|---|---|
| `GET /` | — | redirige vers `/fr`, `/sw` ou `/en` selon le navigateur |
| `GET /{locale}` | `home` | `HomeController` |
| `GET /{locale}/manifest.webmanifest` | `manifest` | `ManifestController` (manifeste PWA dans la langue de la page) |
| `GET /{locale}/ajouter` | `businesses.create` | `BusinessController@create` |
| `POST /{locale}/ajouter` | `businesses.store` | `BusinessController@store` (limite `contributions`) |
| `POST /{locale}/fiche/{business}/signaler` | `businesses.report` | `ReportController@store` (limite `reports`) |
| `GET /{locale}/{category}/{commune}/{business}` | `businesses.show` | `BusinessController@show` |

Middlewares du groupe : `SetLocale`, `EnsureDeviceId`, puis `PreventCachingPersonalPages` (ajoute `Cache-Control: no-store` quand la page affiche un message flash, des erreurs ou des doublons, pour que le service worker ne la garde pas). Grâce à `URL::defaults`, `route('home')` n'a pas besoin du paramètre `locale`.

### JavaScript (`resources/js`)
| Fichier | Rôle | Chargé |
|---|---|---|
| `app.js` | Composants Alpine `directory` (accueil : liste affichée par tranches de 20 au défilement), `businessPage` (fiche), `addBusinessForm` (ajout), `appShell` (bandeaux hors ligne et installation), enregistrement du service worker | sur toutes les pages |
| `busy.js` | Anti double clic : un formulaire envoyé bloque ses boutons (roue sur le bouton utilisé) ; un lien `data-busy` ne réagit qu'une fois. Déblocage au retour arrière ou après 20 s | avec `app.js` |
| `geo.js` | Distance Haversine, format des distances, recherche sans accents, géolocalisation | avec `app.js` |
| `map.js` | Cartes Leaflet : accueil, mini-carte, sélection d'un point | à la demande (import dynamique) |

Les textes utilisés par le JavaScript sont passés par `window.utapata.strings` dans le layout.

## PWA (mode hors ligne et installation)

| Élément | Fichier | Rôle |
|---|---|---|
| Manifeste | `ManifestController` | Nom, icônes 192/512 (dont une « maskable »), couleurs, raccourci « Ajouter une pharmacie ». Un manifeste par langue (`/fr/manifest.webmanifest`…) pour que l'appli installée s'ouvre dans la bonne langue. |
| Service worker | `public/sw.js` | Pages : **réseau d'abord**, avec repli sur la copie enregistrée après 4 s ou sans réseau, puis sur `offline.html`. Fichiers `/build`, `/images`, icônes : **cache d'abord**. Ignore `/admin`, `/livewire`, `/filament`. N'enregistre jamais une réponse `no-store`. Garde au plus 60 pages. |
| Page hors ligne | `public/offline.html` | Page autonome en trois langues, affichée pour une page jamais visitée. |
| Bandeaux | layout + `appShell` | « Hors ligne : dernière version enregistrée », proposition d'installation (Android), aide pour iPhone (Partager → Sur l'écran d'accueil). Un refus masque la proposition pendant 30 jours. |

Pour changer de stratégie ou de fichiers pré-enregistrés, augmenter `CACHE_VERSION` dans `sw.js` : les anciens caches sont supprimés à l'activation.

## Langues
- Interface : la langue vient de l'URL (`/fr`, `/sw`, `/en`). Les textes sont écrits en français dans le code (`__('Itinéraire')`) et traduits dans `lang/sw.json` et `lang/en.json`. `TranslationsTest` échoue si un texte n'est pas traduit.
- Contenu : le nom des catégories est stocké par langue (`{"fr": "Pharmacie", "sw": "Duka la dawa", "en": "Pharmacy"}`) et lu avec `Category::translatedName()`. Les fiches restent telles que saisies.

## Tests
- Base dédiée MySQL `utapata_testing` (réglée dans `phpunit.xml`), vidée à chaque test (`RefreshDatabase`).
- Pourquoi pas SQLite : la version fournie avec PHP n'a pas les fonctions `ASIN`, `RADIANS`, etc. utilisées par le calcul de distance.
