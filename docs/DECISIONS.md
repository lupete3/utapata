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
