# Registre des décisions — Utapata

Chaque décision importante est notée ici avec sa date, ce qui a été choisi, pourquoi, et ce qui a été écarté. Une décision n'est jamais effacée : si elle change, on ajoute une nouvelle entrée qui la remplace.

| # | Date | Décision | Pourquoi | Écarté |
|---|---|---|---|---|
| D1 | 2026-12-08 | **PWA** plutôt qu'appli Android native | Un seul code pour Android, iPhone et ordinateur ; partage par lien ; référencement Google | Appli native d'abord (TWA Play Store plus tard) |
| D2 | 2026-12-08 | Nom **Utapata**, domaine **utapata.com** | « Tu trouveras » en swahili, facile à retenir | — |
| D3 | 2026-12-08 | **Laravel + Blade/Alpine.js + Leaflet** pour l'appli publique | Fonctionne hors ligne avec un service worker ; léger pour les Android à faible mémoire | **Livewire** pour le public : dépend du serveur à chaque action, ne marche pas hors ligne |
| D4 | 2026-12-08 | **Filament** pour l'administration | Admin complète rapidement ; l'admin est toujours en ligne, donc Livewire n'y pose pas de problème | Admin faite à la main |
| D5 | 2026-12-08 | **Leaflet + OpenStreetMap** pour la carte | Gratuit, sans clé | API Google Maps (payante) |
| D6 | 2026-12-08 | Itinéraire par **lien Google Maps** + lien `geo:` | Gratuit, Google calcule le trajet et la durée ; `geo:` ouvre aussi les applis hors ligne | Calcul d'itinéraire dans l'appli |
| D7 | 2026-12-08 | **3 langues** : français, swahili, anglais | Habitants et visiteurs (humanitaires) | Français seul |
| D8 | 2026-12-08 | **Consultation libre** sans compte | Aucun frein à l'usage | — |
| D9 | 2026-12-08 | **Ajout ouvert sans compte**, publication immédiate avec badge « Non vérifiée », suppression par l'admin si fausse ou signalée | Remplir vite la carte (plus de 200 pharmacies), comme Google Maps | Validation obligatoire avant publication |
| D10 | 2026-12-08 | Champs obligatoires : **Nom, Ville, Commune** | Rendre l'ajout le plus simple possible | GPS obligatoire |
| D11 | 2026-12-08 | **Doublon possible** si même catégorie, nom proche et moins de **50 m** (même commune si pas de GPS) ; l'utilisateur choisit | Éviter les doublons sans bloquer | Blocage automatique |
| D12 | 2026-12-08 | **Revendication** de fiche avec preuve, validée par l'admin | Le propriétaire gère sa fiche ; base du premium | — |
| D13 | 2026-12-08 | **3 signalements graves** (fermée, n'existe pas) d'appareils différents → fiche masquée en attendant l'admin ; jamais automatique pour une fiche gérée par son propriétaire | Inspiré de Google Maps ; protège la confiance sans permettre de faire tomber un concurrent | Masquage au premier signalement |
| D14 | 2026-12-08 | **Hors ligne : seulement la liste** des fiches | Léger pour les téléphones à faible mémoire | Tuiles de carte hors ligne |
| D15 | 2026-12-08 | **Premium 2 $/mois**, paiement **manuel** par mobile money avec preuve | Démarrer sans intégration de paiement | Agrégateur de paiement dès le départ |
| D16 | 2026-12-08 | Catalogue : saisie manuelle **ou import Excel** selon un modèle | Adapté aux pharmacies qui ont déjà un fichier | — |
| D17 | 2026-12-08 | **MySQL** aussi pour les tests (`utapata_testing`) | Calcul de distance impossible sous SQLite ; même moteur qu'en production | SQLite en mémoire |
| D18 | 2026-12-08 | Code dans `business-seo/utapata/`, documentation dans `business-seo/docs/` | Séparer le code de la documentation | — |
| D19 | 2026-12-08 | Dates stockées en **UTC**, affichées en heure de Bukavu | Standard, évite les erreurs de fuseau | — |
| D20 | 2026-12-08 | Adresse des fiches : `/{langue}/{catégorie}/{commune}/{slug}` (ex. `/fr/pharmacie/ibanda/pharmacie-la-grace`), redirection 301 si la commune ne correspond pas | Une seule forme d'URL pour tous les secteurs ; bonne pour le référencement | `/pharmacies/` en dur |
| D21 | 2026-12-08 | Leaflet **chargé à la demande** (onglet Carte sur téléphone) | Économise ≈ 47 Ko par visite sur les petits forfaits | Carte toujours chargée |
| D22 | 2026-12-08 | **Police système**, pas de police web | Rien à télécharger, affichage immédiat | Instrument Sans (police par défaut de Laravel) |
| D23 | 2026-12-08 | Contributions anonymes identifiées par un **cookie d'appareil**, dont seule l'empreinte HMAC est stockée | Limiter les abus et compter un signalement par appareil, sans données personnelles | Compte obligatoire ; adresse IP seule |
| D24 | 2026-12-08 | Détection des doublons **côté serveur** à l'envoi du formulaire | Marche aussi sans JavaScript, une seule logique testée | Vérification en direct pendant la saisie |
| D25 | 2026-12-08 | Liste des pharmacies **intégrée à la page** en JSON | Pas de requête supplémentaire ; base du mode hors ligne | API JSON séparée (à créer si l'appli Play Store en a besoin) |
| D26 | 2026-12-08 | Données de départ : **pharmacies de la prospection Google Maps** (43), importées « Non vérifiées », commune déduite par OpenStreetMap | Remplir la carte tout de suite avec de vraies pharmacies, en attendant la collecte sur le terrain | Garder des fiches fictives ; saisie manuelle complète |
| D27 | 2026-12-08 | L'import **ne modifie jamais une fiche existante** et le CSV brut n'est pas versionné | Protéger les corrections faites à la main ; ne pas diffuser les données de prospection | Écraser à chaque import |
| D28 | 2026-12-08 | **Logo** : repère de carte bleu lac avec un « u » blanc (piste C) | Se comprend tout de suite (un lieu), valable pour tous les secteurs, lisible à 16 px, simple à reproduire | « U » repère (illisible en petit), loupe-repère (idée peu visible), croix de pharmacie (limitée à un secteur) |
| D29 | 2026-12-08 | **PWA** : pages en « réseau d'abord » (4 s max, puis copie enregistrée), fichiers statiques en « cache d'abord », manifeste par langue, pas d'enregistrement des pages personnelles (`no-store`) | Toujours la liste à jour quand le réseau répond, la dernière liste sinon ; petit cache adapté aux téléphones à faible mémoire ; jamais de message « fiche ajoutée » rejoué hors ligne | Cache d'abord pour les pages (liste périmée) ; Workbox (dépendance et poids en plus) ; tout pré-enregistrer, y compris les fiches |
| D30 | 2026-12-08 | **Hébergement et mise en ligne** : Hostinger, sur l'hébergement de phtecho.com (jusqu'en 2029). GitHub Actions teste puis fabrique la version de production dans une branche `deploy`, que hPanel (Git) récupère dans `public_html` ; un `.htaccess` racine envoie tout vers `public/` | Aucun coût en plus ; mise en ligne = push sur `main` ; aucun secret Hostinger stocké sur GitHub ; tests obligatoires avant la mise en ligne ; impossible d'envoyer le `.env` ou le CSV | Envoi manuel d'un zip ; GitHub Actions en SSH (clé du serveur à stocker sur GitHub) ; compiler sur le serveur (pas de Node.js sur l'hébergement mutualisé) ; VPS |
