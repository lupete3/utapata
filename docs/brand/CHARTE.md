# Charte du logo — Utapata

## Le logo

![Logo Utapata](../../utapata/public/images/logo-mark.svg)

**Un repère de carte avec un « u » à l'intérieur.**
- Le **repère** dit tout de suite « un lieu sur une carte », quel que soit le secteur : pharmacies aujourd'hui, puis hôpitaux, écoles, universités, bars. Aucun symbole propre à un secteur (croix verte, livre, verre…) n'y figure.
- Le **« u »** est l'initiale d'Utapata (« tu trouveras » en swahili). Sa forme ouverte vers le haut évoque aussi un réceptacle : « ce que vous cherchez est ici ».
- Deux formes simples, deux couleurs : il reste lisible en icône d'onglet (16 px) et se dessine facilement à la main, sur une enseigne ou un autocollant.

Les deux autres pistes étudiées (« U » repère, loupe-repère) sont dans [comparaison.html](comparaison.html). Pourquoi la piste C a été retenue : voir la décision D28 dans [../DECISIONS.md](../DECISIONS.md).

## Couleurs

| Nom | Code | Usage |
|---|---|---|
| Bleu lac | `#0f6f7e` | Repère, boutons, couleur principale |
| Bleu lac foncé | `#0b4650` | Nom « utapata » sur fond clair |
| Blanc | `#ffffff` | « u » dans le repère ; repère sur fond foncé |
| Papier | `#f6f4ee` | Fond des pages |
| Ambre | `#d97706` | Fiches non vérifiées uniquement (pas dans le logo) |

## Nom

« **utapata** » en minuscules, en gras (graisse 800), avec un espacement légèrement resserré, toujours à droite du repère. Sur le site, il utilise la police système du téléphone.

## Fichiers

| Fichier | Usage |
|---|---|
| `utapata/public/images/logo-mark.svg` | Repère bleu, sur fond clair |
| `utapata/public/images/logo-mark-white.svg` | Repère blanc et « u » bleu, sur fond foncé ou photo |
| `utapata/public/favicon.svg` | Icône d'onglet (trait du « u » un peu plus épais pour les petites tailles) |
| `utapata/public/favicon.ico` | Icône d'onglet pour les anciens navigateurs (16, 32 et 48 px) |
| `utapata/public/apple-touch-icon.png` | Icône d'écran d'accueil iPhone (180 px) |
| `utapata/public/images/app-icon.svg` | Icône d'application : repère blanc sur carré bleu |
| `utapata/public/images/icon-192.png`, `icon-512.png` | Icônes d'application Android et PWA |

Les PNG ont été générés à partir des SVG avec Edge en mode sans fenêtre (`--headless --screenshot`), et le `.ico` avec Pillow. Après une modification du logo, les régénérer de la même façon.

## À faire / à ne pas faire

- ✅ Laisser autour du logo une marge au moins égale à la largeur du « u ».
- ✅ Sur fond foncé ou sur photo, utiliser la version blanche.
- ✅ Taille minimale : 16 px pour le repère seul, 24 px de haut pour le repère avec le nom.
- ❌ Ne pas ajouter de symbole de secteur dans le repère (croix, etc.) : le logo doit servir pour tous les business.
- ❌ Ne pas déformer, incliner, ni changer les couleurs du repère.
- ❌ Ne pas mettre le repère bleu sur un fond bleu ou foncé.
