# Travailler avec Git — Utapata

Le dépôt est à la racine `business-seo/` : il contient la documentation **et** le code (`utapata/`).

## Organisation des branches

| Branche | Rôle |
|---|---|
| `main` | Version stable, qui fonctionne toujours. On n'y travaille pas directement. |
| `feature/<sujet>` | Une nouvelle fonctionnalité (ex. `feature/carte-publique`) |
| `fix/<sujet>` | Une correction (ex. `fix/doublons-sans-gps`) |
| `docs/<sujet>` | Documentation seule |

## Le cycle d'une tâche

1. Partir de `main` à jour :
   ```powershell
   git switch main
   ```
   ```powershell
   git pull
   ```
2. Créer sa branche :
   ```powershell
   git switch -c feature/carte-publique
   ```
3. Coder, puis vérifier :
   ```powershell
   cd utapata; vendor/bin/pint --dirty --format agent; php artisan test --compact; cd ..
   ```
4. **Documenter** : ajouter une entrée dans `docs/JOURNAL.md`, et dans `docs/DECISIONS.md` si un choix a été fait.
5. Enregistrer :
   ```powershell
   git add -A
   ```
   ```powershell
   git commit -m "Ajoute la carte publique des pharmacies"
   ```
6. Envoyer et ouvrir une Pull Request vers `main` :
   ```powershell
   git push -u origin feature/carte-publique
   ```
7. Un autre membre relit la Pull Request avant de la fusionner.

## Messages de commit

- En français, au présent, en commençant par un verbe : « Ajoute… », « Corrige… », « Documente… ».
- Une première ligne courte (moins de 70 caractères), puis le détail si besoin.

## Ce qui n'est jamais versionné

Déjà exclu par les fichiers `.gitignore` :
- `utapata/.env` (mots de passe, clé de l'application) : chacun garde le sien, copié depuis `.env.example` ;
- `utapata/vendor/` et `utapata/node_modules/` : se réinstallent avec `composer install` et `npm install` ;
- les fichiers compilés (`public/build`, assets Filament) et les caches.

Si une nouvelle variable est ajoutée au `.env`, l'ajouter aussi, **sans sa valeur secrète**, dans `.env.example`.

## Dépôt distant

Pas encore créé. À faire : créer un dépôt **privé** (GitHub ou GitLab), y inviter les 3 membres, puis :
```powershell
git remote add origin <url-du-depot>
```
```powershell
git push -u origin main
```
Ensuite, protéger `main` (fusion uniquement par Pull Request relue).
