# Journal de bord — Utapata

Chaque étape du projet est notée ici : la date, ce qui a été fait, pourquoi, les commandes lancées et le résultat. Les entrées les plus récentes sont en haut.

---

## 2026-12-22 — Pharmacie mise en avant sur la carte (branche `claude/project-thread-juihkg`)

- **Demande** : au survol d'une pharmacie, son marqueur change, s'agrandit et affiche les détails sur la carte.
- **Ordinateur** : survoler une fiche de la liste (ou un marqueur) agrandit le marqueur en rouge et ouvre une bulle : statut, distance, adresse, repère, fiche, itinéraire, appel, WhatsApp. La carte se déplace si la bulle sort du cadre. La bulle reste ouverte jusqu'à la pharmacie suivante, pour pouvoir cliquer dedans.
- **Téléphone** : pas de survol, donc un bouton « Voir sur la carte » sur chaque fiche. Il ouvre l'onglet Carte centré sur la pharmacie ; le retour à la liste retrouve la fiche.
- Aucune migration.

---

## 2026-12-22 — Bouton « Voir sur le site » dans l'administration (branche `claude/project-thread-pkob3v`)

- **Demande** : ouvrir une fiche publique directement depuis l'administration, pour la vérifier.
- Bouton « Voir sur le site » (nouvel onglet) dans la liste des fiches, sur leurs pages détail et modification, et dans « Dernières fiches ajoutées » du tableau de bord. Absent pour une fiche masquée ou supprimée, dont la page publique répond 404. Dans la liste, les actions passent au début des lignes : le tableau est très large.
- **Statistiques** : les vues et clics des administrateurs et modérateurs connectés ne sont plus comptés, pour que ces vérifications ne gonflent pas les chiffres.
- Aucune migration.

---

## 2026-12-22 — Bouton WhatsApp pour les avis et plaintes (branche `claude/project-thread-pkob3v`)

- **Demande** : un bouton qui ouvre WhatsApp pour recueillir les avis et les plaintes des visiteurs, avec un numéro modifiable dans l'administration.
- **Site** : widget flottant vert « Assistance » (icône WhatsApp), toujours visible en bas à droite de toutes les pages publiques (au-dessus de « Ajouter une pharmacie » sur l'accueil) et lien « Un avis, une plainte ? » en pied de page, en `fr`, `sw` et `en`. La discussion s'ouvre avec un message déjà commencé.
- **Administration** : page « Contact WhatsApp » (`/admin/contact-whatsapp`), réservée au rôle `admin`. Formats acceptés : `243…`, `+243…`, `00243…`, `09…`. Un champ vide masque le bouton.
- **Base** : nouvelle table `settings` (migration `2026_12_22_120000`), qui ne touche à aucune table existante. Numéro par défaut dans `config/utapata.php`.
- **Vérifié** : 66 tests au vert, lancés sur une instance MySQL temporaire (`utapata_testing` n'existe pas sur ce PC) ; bouton vu en local sur ordinateur et téléphone ; changement de numéro fait dans l'admin d'une copie de test et repris par le site.
- **À la mise en ligne** : lancer `php artisan migrate --force` en SSH. Avant la migration, le site reste en ligne avec le numéro par défaut (leçon de l'incident du 14 décembre) ; seul l'enregistrement dans l'admin échoue. Décision D33.

---

## 2026-12-14 — Mise en ligne des statistiques

- `feature/dashboard-stats` fusionnée dans `main` (`609d226`), 59 tests au vert, branche supprimée en local et sur GitHub ; GitHub Actions a reconstruit `deploy` (`0378593`), puis hPanel le site.
- **Incident court** : entre la mise à jour du site et la migration, les pages des fiches renvoyaient 500 (table `business_events` absente). Résolu par `php artisan migrate --force` en SSH. Pour la prochaine migration : prévenir avant la fusion et lancer la commande dès l'arrivée de la version (ou rendre le code tolérant à une table absente).
- Vérifié sur https://utapata.com : fiches en `fr` et `sw` 200, accueil 200 avec les liens `data-track`, `/admin/login` 200, `/stats/clic` refuse un type invalide (422). Une vue de test a été comptée sur la fiche « Angophar ».

---

## 2026-12-14 — Statistiques du tableau de bord admin (branche `feature/dashboard-stats`)

- **Demande** : voir dans l'admin les chiffres des pharmacies, les nouvelles fiches et le taux de clic.
- **Constat** : rien n'enregistrait encore les visites ni les clics. Ajout d'une table `business_events` (migration `2026_12_14_115053`) :
  - une **vue** est comptée à l'ouverture d'une fiche (`BusinessController@show`) ;
  - un **clic de contact** (Appeler, WhatsApp, Itinéraire, « autre appli de cartes ») est envoyé en arrière-plan par `resources/js/track.js` vers `POST /stats/clic`, depuis la liste, la carte ou la fiche ;
  - même appareil + même fiche + même action en moins de 30 min = un seul comptage ; robots ignorés ; aucune donnée personnelle (seulement l'empreinte anonyme de l'appareil).
- **Tableau de bord** (`/admin`), 5 widgets : chiffres clés (pharmacies en ligne, nouvelles fiches sur 30 j, vérifiées, vues et visiteurs uniques, clics et taux de clic, éléments à modérer), courbe d'activité par jour (7/30/90 j), top 10 des fiches les plus vues, pharmacies par commune, dernières fiches ajoutées (terrain ou import). Le widget « compte » de Filament a été retiré (la déconnexion reste dans le menu).
- **Taux de clic** = clics faits sur la page d'une fiche ÷ vues de la fiche (détail dans ARCHITECTURE.md).
- **Vérifié** : 59 tests au vert (`BusinessStatisticsTest` : comptage et dédoublonnage des vues, robots, clics et leur source, refus des types inconnus, fiches masquées, attributs `data-track`, contenu des widgets). En local, un clic sur « Appeler » envoie bien `POST /stats/clic` → 204. Le rendu visuel du tableau de bord n'a pas été vu (connexion admin nécessaire).
- **À la mise en ligne** : lancer `php artisan migrate --force` en SSH (nouvelle table). Les chiffres partent de zéro : les vues d'avant ce jour n'ont pas été enregistrées. Décision D32.

---

## 2026-12-09 — Mise en ligne de la liste affichée au défilement

- Coupure réseau vers GitHub pendant la fusion : le `git pull` a échoué, donc la fusion n'a pas eu lieu, mais la commande suivante a quand même supprimé la branche locale. Rien de perdu : branche recréée depuis son commit (`3e9e65d`), fusion refaite ensuite (`cf12344`). Leçon : ne pas enchaîner la suppression d'une branche après « ; » ; seulement après la réussite de la fusion et du push.
- 51 tests au vert sur `main`, push, branche `deploy` reconstruite (`6f7bede`) puis site mis à jour par hPanel.
- Vérifié sur https://utapata.com : la page contient la liste progressive (`x-ref="listEnd"`, script `app-DRIOo0M0.js`), 53 fiches ; `/fr/ajouter` et `/admin/login` 200, `/.env` 403.

---

## 2026-12-09 — Liste affichée au défilement (branche `feature/liste-progressive`)

- **Question de l'équipe** : toutes les pharmacies sont-elles chargées d'un coup, et est-ce que ça plantera avec beaucoup de données ?
- **Mesure sur utapata.com** (53 fiches) : page de 48 Ko (10 Ko transférés) ; ~420 octets par fiche, ~55 octets compressés. Estimation : 200 fiches ≈ 12 Ko, 1 000 ≈ 60 Ko, 5 000 ≈ 300 Ko transférés. Les **données** restent légères ; c'est l'**affichage** de toutes les cartes d'un coup qui ralentirait les petits téléphones.
- **Changement** : la liste n'affiche plus que **20 cartes**, puis 20 de plus à l'approche du bas (`IntersectionObserver`, 600 px d'avance), avec un bouton « Afficher plus (N) » en secours. La recherche, le filtre par commune, le tri par distance, la carte et le hors ligne portent toujours sur **toutes** les fiches. Une nouvelle recherche ou commune repart à 20 cartes.
- **Au passage** : la liste filtrée et triée est calculée une seule fois par changement (et non à chaque lecture).
- **Piège rencontré** : l'observateur ne prévient qu'au moment où le bas de liste entre ou sort de l'écran ; en ajoutant des cartes tout en bas, ce passage pouvait être manqué et la liste restait bloquée. Corrigé en réobservant le bas de liste après chaque tranche.
- **Vérifié dans le navigateur** (écran de téléphone, 1 000 fiches fictives ajoutées en mémoire, rien en base) : 20 cartes au départ ; +20 à chaque descente ; 160 après un long défilement ; recherche sur les 1 043 fiches ; la fiche la plus proche passe en tête quand la position arrive.
- **Tests** : `PublicHomeTest` (51 tests). Texte « Afficher plus » traduit (en : Show more, sw : Onyesha zaidi, à faire relire). Décision D31.

---

## 2026-12-09 — Mise en ligne de l'anti double clic et du correctif `.htaccess`

- `fix/htaccess-slash` et `feature/anti-double-clic` fusionnées dans `main` (commits `33e3aa6` et `8884821`), 50 tests au vert ; branches supprimées en local et sur GitHub.
- GitHub Actions a mis à jour la branche `deploy` (`0e43532`), puis hPanel le site.
- Vérifié sur https://utapata.com : `/fr` (53 fiches, dont celles déjà collectées sur le terrain), `/fr/ajouter` et `/admin/login` répondent 200 ; le script contient l'anti double clic (`data-busy`) ; `/fr/` redirige vers `/fr` (plus de « /public/ ») ; `/.env` 403 et `/docs/…` 404.

---

## 2026-12-09 — Anti double clic (branche `feature/anti-double-clic`)

- **Constat de l'équipe** pendant la collecte : sur un téléphone lent, on recliquait sur « Détails », « Ajouter une pharmacie » ou « Publier la fiche » en croyant que le premier clic n'avait pas marché, ce qui envoyait plusieurs requêtes (et pouvait déclencher la limite « trop de requêtes »).
- **Solution** (`resources/js/busy.js`, chargé sur toutes les pages) :
  - tout formulaire envoyé (ajout d'une fiche, signalement) bloque ses boutons, avec une roue sur le bouton utilisé ; les boutons sont bloqués juste **après** l'envoi, pour que la valeur du bouton cliqué parte bien (« créer quand même » sur l'écran des doublons) ;
  - les liens marqués `data-busy` (« Détails » dans la liste et sur la carte, « Ajouter une pharmacie ») ne réagissent qu'une fois et affichent une roue ;
  - déblocage au retour arrière (page restaurée par le navigateur) ou après 20 s par sécurité ; Ctrl/Cmd/clic du milieu (nouvel onglet) non bloqués.
- **Vérifié dans le navigateur** : 3 clics rapides → 1 seule requête, avec la valeur du bouton ; 2 clics sur « Publier la fiche » → 1 seul envoi, bouton grisé avec roue ; 2 clics sur « Détails » → le second est ignoré.
- **Test** : `PublicHomeTest` vérifie que les liens portent `data-busy`.

---

## 2026-12-08 — Fusion du déploiement dans `main`

- Premier passage sur GitHub Actions en échec : `phpunit.xml` attend `tests/Unit`, dossier vide donc absent de Git. Corrigé avec `tests/Unit/.gitkeep` ; ensuite les tests passent sur GitHub.
- `feature/deploiement` fusionnée dans `main` (`git merge --no-ff`, commit `4be2916`) et poussée ; branche supprimée en local et sur GitHub.
- Le push sur `main` a fabriqué la branche `deploy` (commit `1304898`, « Déploiement de 4be2916 »). Contrôlé : 15 011 fichiers, dont `public/build/manifest.json`, les fichiers de Filament, `vendor/autoload.php`, le `.htaccess` racine et `.env.production.example` ; **aucun** `.env`, CSV, test, `node_modules` ni paquet de développement (PHPUnit, Boost).
- Reste à faire dans hPanel (à la main, connecteur Hostinger non autorisé) : site utapata.com, SSL, PHP 8.3, base MySQL, SSH, Git sur la branche `deploy` + webhook, puis `.env` et commandes du premier déploiement (voir [DEPLOIEMENT.md](DEPLOIEMENT.md)).

---

## 2026-12-08 — Préparation du déploiement (branche `feature/deploiement`)

- **Cible** : utapata.com, ajouté à l'hébergement Hostinger de phtecho.com (valable jusqu'en 2029).
- **Méthode retenue** (demande : « déployer via GitHub ») : GitHub Actions lance les tests, puis, sur `main`, fabrique la version de production dans la branche `deploy` ; hPanel récupère cette branche dans `public_html`. Détails : [DEPLOIEMENT.md](DEPLOIEMENT.md), décision D30.
- **Fichiers ajoutés** :
  - `.github/workflows/deploy.yml` (tests avec MySQL 8.4, puis branche `deploy`) ;
  - `utapata/deploy/build-release.php` : version de production à partir des fichiers commités, en `.zip` ou dans un dossier (`--dir=`) ;
  - `utapata/deploy/root.htaccess` : tout vers `public/`, HTTPS, sans « www », fichiers cachés refusés ;
  - `utapata/.env.production.example` : modèle du `.env` du serveur (`APP_DEBUG=false`, cookies sécurisés…).
- **Code** :
  - HTTPS forcé dans les liens en production (`AppServiceProvider`) ;
  - `AdminUserSeeder` lit `config/utapata.php` au lieu de `env()`, pour fonctionner même avec la configuration en cache ; nouveau test `AdminUserSeederTest` (49 tests).
- **Essai local du zip** abandonné : l'installation de `vendor/` est très lente sous Windows ; c'est GitHub (Linux) qui fabrique la version.
- **Connecteur Hostinger** de Claude : pas encore autorisé ; la mise en place dans hPanel (site, base, SSH, Git, webhook) se fait à la main en suivant DEPLOIEMENT.md.

---

## 2026-12-08 — Premier envoi sur GitHub

- Dépôt distant **privé** : `https://github.com/lupete3/utapata.git` (`origin`).
- **Avant l'envoi**, contrôle des fichiers suivis : le CSV brut de prospection (`maps-prospect-all-20261208-1357.csv`) avait été commité avec l'interface publique, avant l'ajout de la règle `.gitignore`. Il a été **retiré de tout l'historique** (`git filter-branch --index-filter 'git rm --cached …'`) avant le premier envoi, conformément à la décision D27. Le fichier est conservé sur le disque et reste ignoré.
- Conséquence : les identifiants des commits à partir de l'interface publique ont changé ; ceux cités dans ce journal ont été corrigés.
- Envoi : `git push -u origin main`.
- Leçon : vérifier `git ls-files` avant chaque premier envoi, et ajouter les règles `.gitignore` **avant** de déposer un fichier sensible dans le dossier.

---

## 2026-12-08 — Fusion de la PWA dans `main`

- `feature/pwa` fusionnée dans `main` (`git merge --no-ff`, commit `963326b`). Les 47 tests passent sur `main`, puis la branche a été supprimée (`git branch -d`).

---

## 2026-12-08 — PWA (branche `feature/pwa`)

- **But** : installer Utapata sur l'écran d'accueil et consulter la liste des pharmacies sans connexion (décision « hors ligne = la liste seulement »).
- **Manifeste** : `ManifestController`, une version par langue (`/fr/manifest.webmanifest`), icônes 192/512 du logo, couleur `#0f6f7e`, raccourci « Ajouter une pharmacie ».
- **Service worker** (`public/sw.js`, sans dépendance) :
  - pages : réseau d'abord, repli après 4 s sur la dernière copie, puis sur `offline.html` ;
  - CSS, JS, images : cache d'abord ;
  - `/admin`, `/livewire`, `/filament` jamais interceptés ;
  - la page courante et ses fichiers `/build` sont enregistrés dès la première visite (message `cache-current-page`).
- **Page hors ligne** `public/offline.html` en français, swahili et anglais.
- **Bandeaux** (composant Alpine `appShell`) : hors ligne avec l'heure de la version affichée, proposition d'installation sur Android, aide pour iPhone ; un refus masque la proposition 30 jours.
- **Sécurité du cache** : middleware `PreventCachingPersonalPages` → `no-store` sur les pages avec message flash, erreurs ou doublons.
- **Traductions** : 7 nouveaux textes en `en.json` et `sw.json` (swahili à faire relire).
- **Tests** : `PwaTest` (manifeste par langue, lien dans la page, service worker et page hors ligne servis, `no-store` après un ajout). 47 tests au vert.
- **Vérifié dans le navigateur** (localhost) : service worker actif et contrôlant la page, `/fr` dans le cache des pages, CSS/JS/logo/`offline.html` dans le cache statique ; serveur arrêté, l'accueil s'affiche encore et une fiche jamais visitée montre la page hors ligne.
- Choix expliqué : [DECISIONS.md](DECISIONS.md) D29 ; fonctionnement : [ARCHITECTURE.md](ARCHITECTURE.md#pwa-mode-hors-ligne-et-installation).

---

## 2026-12-08 — Fusion du logo dans `main`

- `feature/logo` fusionnée dans `main` (`git merge --no-ff`, commit `0455e8e`). Les 43 tests passent sur `main`, puis la branche a été supprimée (`git branch -d`).

---

## 2026-12-08 — Logo (branche `feature/logo`)

- **Demande** : un logo simple et parlant, valable aussi pour les secteurs qui viendront après les pharmacies.
- **Trois pistes** dessinées en SVG et comparées à 128, 48, 32 et 16 px, sur fond clair et sur fond foncé (`docs/brand/comparaison.html`) :
  - A, « U » repère : original, mais illisible à 16 px ;
  - B, loupe-repère : l'idée de loupe ne se voit pas, on ne voit qu'un repère générique ;
  - **C, repère avec un « u » : retenue.** Elle se comprend tout de suite, reste nette à 16 px et ne dépend d'aucun secteur.
- **Fichiers créés** dans `utapata/public` : `images/logo-mark.svg`, `images/logo-mark-white.svg`, `favicon.svg`, `favicon.ico` (remplace celui de Laravel), `apple-touch-icon.png`, `images/app-icon.svg`, `images/icon-192.png`, `images/icon-512.png`.
- **Génération des PNG** : Edge en mode sans fenêtre (`msedge --headless=new --screenshot`) à partir des SVG, puis Pillow pour le `.ico` multi-tailles.
- **Intégration** :
  - l'en-tête du site affiche le nouveau repère (à la place de la croix de pharmacie) ;
  - le `<head>` déclare `favicon.ico`, `favicon.svg` et `apple-touch-icon.png` ;
  - le panneau Filament utilise `favicon.svg`.
- Les icônes 192/512 serviront au manifest de la PWA (étape suivante).
- Charte complète (couleurs, fichiers, règles d'usage) : [brand/CHARTE.md](brand/CHARTE.md).
- Vérifié : tous les fichiers d'icônes sont servis (HTTP 200), le logo s'affiche dans l'en-tête, les 43 tests passent.

---

## 2026-12-08 — Fusion dans `main`

- La branche `feature/interface-publique` (interface publique + import des 43 pharmacies) est fusionnée dans `main` avec un commit de fusion (`git merge --no-ff`, commit `550b30a`).
- Les 43 tests passent sur `main`.
- La branche, entièrement fusionnée, a été supprimée (`git branch -d`).
- Aucune Pull Request : il n'y a pas encore de dépôt distant. La relecture par un autre membre se fera dès que le dépôt partagé existera (voir [GIT.md](GIT.md)).

---

## 2026-12-08 — Import des pharmacies de la prospection Google Maps

- **Quoi** : les fiches de démonstration sont remplacées par les pharmacies du fichier `maps-prospect-all-20261208-1357.csv` (export de prospection Google Maps, recherche « pharmacie » à Bukavu, 46 lignes).
- **Filtre** : une ligne est gardée si sa catégorie est « Pharmacie » ou si son nom contient « pharm »/« phar ». **43 gardées, 3 écartées** :
  - « Canal+/ Marché nyawera » (boutique de magazines) ;
  - « ORDRE DES PHRAMACIENS » (conseiller santé, ce n'est pas une officine) ;
  - « Saint Ignas » (sans catégorie, nom sans rapport) : à ajouter à la main si c'est bien une pharmacie.
- **Commune** : absente du CSV, elle a été déduite des coordonnées avec OpenStreetMap Nominatim (champ `city_district`), une requête par seconde, en n'envoyant que les coordonnées. Résultat : **27 à Ibanda, 16 à Kadutu, aucune à Bagira**. OpenStreetMap ne donne pas les quartiers : ils restent vides.
- **Nettoyage** : téléphones sans le format Excel (`="0997…"`), codes Plus Google (`GV44+H5H`) retirés des adresses, avenue extraite de l'adresse (sinon la route trouvée par OpenStreetMap), le reste de l'adresse mis en repère, emoji retiré d'un nom, deux repères inutiles supprimés (« N3 », doublon de l'avenue). Les notes et avis Google ne sont **pas** repris.
- **Script de préparation** : lancé une seule fois. Le résultat est versionné dans `utapata/database/data/pharmacies-bukavu.json`, avec sa source et sa date. Le seeder n'a donc pas besoin d'internet.
- **Seeder** `BukavuPharmacySeeder`, appelé par `DatabaseSeeder` :
  - crée uniquement les fiches absentes (même nom dans la même commune) et **ne modifie jamais une fiche existante** ;
  - toutes les fiches sont « Non vérifiées » ;
  - chaque création est notée dans `contributions` avec l'action `imported`.
- **Base locale** : 8 fiches « (démo) » supprimées définitivement, `DemoBusinessSeeder` supprimé. 42 pharmacies créées ; « Société Shalina Pharmacy », saisie à la main avant l'import (repère « Avant BOA »), a été conservée telle quelle. **Total : 43.**
```powershell
php artisan db:seed --class=BukavuPharmacySeeder
```
- **Amélioration de l'accueil** : l'avenue s'affiche dans la liste et la recherche porte aussi sur l'avenue (le champ l'annonçait mais ne le faisait pas).
- **Tests** : `BukavuPharmacySeederTest` (43 fiches non vérifiées avec commune et position, pas de doublon si relancé, fiche existante jamais modifiée). **43 tests, tous verts.**
- Le CSV brut n'est pas versionné (`.gitignore`) : il contient des données de prospection (e-mails, téléphones).

### À vérifier sur le terrain
- **Positions approximatives** : « Camp TV patricee crg house », « Erick pharma » et « Pharmacie Safi » ont exactement les mêmes coordonnées (-2.5123095, 28.8479715). Google a sans doute mis un point par défaut.
- **Fiches douteuses** :
  - « Pharmacie » : nom générique, classée « Médecin » par Google, mêmes coordonnées que « ELIPHAR HEALTH CARE » ;
  - « Camp TV patricee crg house » : nom sans rapport ;
  - « Pharmacie La Grâce Divine » : classée « Édifice à appartements » ;
  - « PHARMACIE COMMUNALE » : grossiste ;
  - « DCMP » : dépôts pharmaceutiques.
- « UPENDO PHARMACY » a un numéro rwandais (+250).
- Aucune pharmacie à **Bagira** : la recherche Google n'a pas couvert cette commune.

---

## 2026-12-08 — Interface publique (branche `feature/interface-publique`)

### Ce qui a été construit
| Page | Adresse | Contenu |
|---|---|---|
| Accueil | `/fr`, `/sw`, `/en` (`/` redirige selon la langue du navigateur) | Recherche sans accents (nom, quartier, repère), filtre par commune, liste triée par distance après « Me localiser », carte avec marqueurs (bleu = vérifiée, orange = non vérifiée), bouton « Ajouter une pharmacie » |
| Fiche | `/fr/pharmacie/ibanda/pharmacie-la-grace` | Badge vérifiée/non vérifiée, distance, repère, boutons Itinéraire / Appeler / WhatsApp / Partager, lien `geo:` (autre appli de cartes), mini-carte, horaires, date de mise à jour, formulaire « Signaler un problème » |
| Ajout | `/fr/ajouter` | Nom, ville, commune obligatoires ; quartiers filtrés par commune ; « Prendre ma position » (GPS, avec la précision affichée) ou point placé en touchant la carte ; écran « Cette pharmacie existe peut-être déjà » si doublon à moins de 50 m |

- L'adresse d'une fiche contient la catégorie au singulier (`/pharmacie/`), car c'est le slug de la catégorie. Une mauvaise commune dans l'adresse redirige (301) vers la bonne.
- Une fiche masquée renvoie une page 404.

### Fichiers principaux
- Routes : `routes/web.php` (préfixe `{locale}` limité à `fr|sw|en`).
- Middlewares : `SetLocale` (langue depuis l'URL, langue implicite pour `route()`), `EnsureDeviceId` (cookie anonyme `utapata_device` de 2 ans ; seule une empreinte HMAC est enregistrée).
- Contrôleurs : `HomeController`, `BusinessController` (show, create, store), `ReportController`.
- Validation : `StoreBusinessRequest`, `StoreReportRequest`, avec messages traduits.
- Vues : `components/layouts/app.blade.php`, `home.blade.php`, `businesses/show.blade.php`, `businesses/create.blade.php`.
- JavaScript : `resources/js/app.js` (composants Alpine), `geo.js` (distance Haversine, format « 350 m / 1,2 km », recherche sans accents), `map.js` (Leaflet).
- Traductions : `lang/en.json`, `lang/sw.json` (100 textes). Les clés sont les textes français.
- Modèle `Business` : ajout de `publicUrl()`, `telUrl()`, `whatsappUrl()` et `internationalNumber()` (« 099… » devient « +24399… »).

### Choix techniques
- **Leaflet chargé à la demande** : sur téléphone, la carte n'est téléchargée qu'en ouvrant l'onglet « Carte ». Sur ordinateur, elle s'affiche à côté de la liste.
- **Poids de la page d'accueil** (compressé) : CSS 5,5 Ko + JS 21,5 Ko. Leaflet ajoute ≈ 47 Ko seulement quand une carte s'affiche.
- **Police système** au lieu d'une police web (rien à télécharger) : la police Instrument Sans a été retirée de `vite.config.js`.
- **Marqueurs dessinés en CSS** : aucune image à charger.
- Liste des pharmacies **intégrée à la page** en JSON : pas de requête supplémentaire. Elle sera mise en cache pour le hors ligne à l'étape PWA.
- **Anti-abus** : champ piège invisible (`website`), limite de 10 ajouts/heure par appareil (30 par IP), 20 signalements/heure par appareil (60 par IP), un seul signalement par appareil, par fiche et par motif.
- **SEO** : balises `hreflang` vers les 3 langues, `canonical`, `description`, données structurées schema.org `Pharmacy` sur chaque fiche, liste de liens dans `<noscript>`.
- Tailwind 4 : composants (`btn-primary`, `field`…) déclarés avec `@utility` (la v4 refuse `@apply` sur une classe maison). Les sources `storage/framework/views` ont été retirées : elles ajoutaient les classes de Filament (CSS passé de 51 Ko à 25 Ko).
- Dépendances npm ajoutées : `alpinejs` 3.17, `leaflet` 1.9 (prévues par la décision D3).

### Données de démonstration
```powershell
php artisan db:seed --class=DemoBusinessSeeder
```
8 pharmacies **fictives**, marquées « (démo) », pour tester en local. Le seeder refuse de tourner en production et n'est pas appelé par `DatabaseSeeder`.

### Prévisualisation
`.claude/launch.json` (racine) lance `php utapata/artisan serve` pour le navigateur intégré de Claude Code.

### Tests
- 5 nouveaux fichiers : `PublicHomeTest`, `PublicBusinessPageTest`, `AddBusinessTest`, `ReportBusinessTest`, `TranslationsTest` (vérifie que chaque texte existe en swahili et en anglais). Le test d'exemple de Laravel a été supprimé.
- **40 tests, tous verts.**
- Vérifié à la main dans le navigateur (ordinateur et téléphone 375 px) : liste, recherche, filtres, onglet carte, fiche en swahili, formulaire, écran de doublon, point placé sur la carte. Aucune erreur dans la console.
- Corrigé pendant la vérification : les coordonnées tapées à la main ne déplaçaient pas le point sur la carte.

### À faire / à vérifier
- **Traductions swahilies à faire relire** par un locuteur (swahili du Congo).
- Serveur de tuiles OpenStreetMap : il convient au lancement, mais sa politique d'usage limite le trafic. Au-delà, prévoir un fournisseur de tuiles.
- Étape suivante : PWA (manifest, service worker, liste hors ligne), actions de modération dans Filament.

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
