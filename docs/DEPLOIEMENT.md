# Déploiement — utapata.com (Hostinger, via GitHub)

Utapata est hébergé chez Hostinger, sur l'hébergement de phtecho.com (valable jusqu'en 2029), comme site supplémentaire `utapata.com`. Le code part de GitHub (`lupete3/utapata`, dépôt privé).

## Principe

```
push sur main ──► GitHub Actions : tests ──► version de production ──► branche « deploy »
                                                                          │
                              hPanel (Git, déploiement automatique) ◄─────┘
                                          │
                              public_html de utapata.com
```

- **Chaque envoi** sur GitHub lance les tests (`.github/workflows/deploy.yml`).
- **Sur `main` seulement**, si les tests passent, GitHub fabrique la version de production avec `utapata/deploy/build-release.php` et la dépose dans la branche **`deploy`** :
  - fichiers commités uniquement : jamais de `.env` ni de CSV de prospection ;
  - CSS/JS compilés (`public/build`), fichiers de Filament, `vendor/` sans les outils de développement ;
  - `.htaccess` racine (copie de `utapata/deploy/root.htaccess`) qui envoie tout vers `public/`, force le HTTPS et retire le « www ».
- **hPanel** récupère la branche `deploy` dans `public_html` à chaque mise à jour.
- On ne travaille jamais à la main dans la branche `deploy` : elle est réécrite par GitHub.

Donc, pour mettre en ligne : fusionner dans `main` et pousser. Rien d'autre, sauf quand une migration de base est ajoutée (voir plus bas).

## Mise en place (une seule fois)

### Dans hPanel

1. **Site** : ajouter `utapata.com` à l'hébergement de phtecho.com. Vérifier que le domaine pointe vers Hostinger et activer le **SSL**.
2. **PHP** : version **8.3** (Avancé → Configuration PHP), pour utapata.com.
3. **Base de données** : créer une base MySQL et son utilisateur. Garder le nom, l'utilisateur et le mot de passe : ils ne vont que dans le `.env` du serveur.
4. **Accès SSH** : l'activer (Avancé → Accès SSH) pour lancer les commandes Laravel.
5. **Git** (Avancé → Git) :
   - générer la **clé SSH** proposée par hPanel, puis l'ajouter dans GitHub : dépôt → Settings → Deploy keys → Add deploy key (lecture seule) ;
   - dépôt : `git@github.com:lupete3/utapata.git`, branche **`deploy`**, dossier : `public_html` de utapata.com (il doit être vide : supprimer la page par défaut d'Hostinger) ;
   - activer le **déploiement automatique** : hPanel donne une adresse de webhook, à coller dans GitHub : Settings → Webhooks → Add webhook (type `application/json`, événement « push »).

### Sur le serveur (SSH), après le premier déploiement

```bash
cd ~/domains/utapata.com/public_html
cp .env.production.example .env
nano .env        # remplir DB_DATABASE, DB_USERNAME, DB_PASSWORD, ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD
php artisan key:generate --force
php artisan migrate --force
php artisan db:seed --force
```

- `db:seed` crée les catégories, les communes, l'administrateur et importe les 43 pharmacies. Il ne modifie jamais une fiche existante : on peut le relancer sans risque.
- Le `.env` n'est pas suivi par Git : les déploiements suivants le gardent.

## À chaque déploiement

- Automatique après un push sur `main` (compter quelques minutes : tests puis fabrication). Suivre l'avancement dans l'onglet **Actions** du dépôt.
- **Si la version ajoute une migration**, la lancer ensuite sur le serveur :

  ```bash
  cd ~/domains/utapata.com/public_html && php artisan migrate --force
  ```

- On **ne lance pas** `php artisan optimize` (ni `config:cache` / `route:cache`) : hPanel ne relance aucune commande après une mise à jour, des caches resteraient sur l'ancienne version. Le site est assez petit pour s'en passer.

## Vérifier

- `https://utapata.com` redirige vers `https://utapata.com/fr` et affiche les vraies pharmacies (pas la page d'attente d'Hostinger).
- `https://utapata.com/.env` renvoie une erreur 403 ou 404, **jamais** le contenu du fichier.
- `https://utapata.com/admin` affiche la connexion Filament.
- Sur un téléphone : le site propose l'installation et la liste reste visible sans connexion.

## Sans GitHub (secours)

`php deploy/build-release.php` (depuis `utapata/`) fabrique la même version dans un `.zip` (`releases/`, ignoré par Git), à envoyer et extraire dans `public_html` avec le gestionnaire de fichiers de hPanel. Lent sous Windows (installation de `vendor/`).

## En cas de problème

- Page blanche ou erreur 500 : lire `storage/logs/laravel-AAAA-MM-JJ.log` sur le serveur.
- Les tests échouent sur GitHub : rien n'est déployé, le site garde la version précédente.
- Maintenance : `php artisan down`, puis `php artisan up`.
