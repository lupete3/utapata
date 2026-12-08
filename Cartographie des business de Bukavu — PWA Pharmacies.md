# Utapata — Cartographie des business de Bukavu (PWA Pharmacies)

Dec 8, 2026 · @Placide · v2 (décisions de l'équipe intégrées)

> **Utapata** (swahili : « tu trouveras ») · domaine : **utapata.com**

## 1. Le concept

Une carte de Bukavu pour trouver en quelques secondes le service le plus proche (d'abord les pharmacies), avec la distance et l'itinéraire. Les fiches sont ajoutées librement par la communauté, comme sur Google Maps, puis vérifiées. Ensuite, chaque commerce pourra revendiquer sa fiche et y publier son catalogue.

## 2. Cadre du projet

| Élément | Décision |
|---|---|
| Statut | Projet personnel |
| Équipe | 3 personnes |
| Temps disponible | 4 h par semaine et par personne (≈ 12 h/semaine au total) |
| Cible | Habitants de Bukavu **et** visiteurs (humanitaires, voyageurs) |
| Langues | Français, swahili, anglais (fichiers de langue dès le départ) |
| Appareils visés | Android d'entrée de gamme, peu de mémoire, connexion lente |
| Zone | Ville de Bukavu, les 3 communes : **Ibanda, Kadutu, Bagira** |
| Volume estimé | Plus de 200 pharmacies |

## 3. Pourquoi une PWA plutôt qu'une appli Android

- **Un seul code** pour Android, iPhone et ordinateur.
- **Pas besoin de store** : on partage un lien (WhatsApp, QR code collé en pharmacie) et la personne l'ouvre tout de suite.
- **Google référence les pages** : quelqu'un qui cherche « pharmacie Ibanda Bukavu » peut tomber directement sur la fiche.
- **Mises à jour instantanées**, sans téléchargement.
- **Plus tard**, quand tout fonctionnera bien, la même PWA sera emballée en appli Play Store (TWA), sans tout réécrire.

## 4. Règles de fonctionnement

### 4.1 Consultation
- **Libre, sans compte.** Carte, liste, recherche, fiche, distance et itinéraire accessibles à tous.

### 4.2 Ajout d'une fiche (contribution ouverte)
- N'importe qui peut ajouter une fiche, **sans compte obligatoire**, pour faciliter le remplissage au départ.
- **Champs obligatoires : Nom, Ville, Commune.** Tout le reste est facultatif : quartier, avenue, repère (« en face de… »), position GPS, téléphone, WhatsApp, horaires, photo de façade, catégorie, etc.
- La fiche est publiée tout de suite avec le badge **« Non vérifiée »**. Un administrateur la vérifie ensuite, ou la supprime si elle est fausse ou signalée.
- Anti-abus : limite d'ajouts par appareil/IP, champ piège anti-robot, journal des contributions.

### 4.3 Doublons
- À l'ajout, si une fiche existe déjà **à moins de 50 m** avec un nom proche, l'appli affiche : « Cette pharmacie existe peut-être déjà », avec la fiche existante. L'utilisateur choisit alors de la compléter ou de créer quand même.
- Sans position GPS, on compare le nom dans la même commune.
- L'administrateur peut **fusionner** deux fiches.

### 4.4 Revendiquer ma fiche
- Bouton **« C'est ma pharmacie »** sur chaque fiche.
- Le propriétaire crée un compte (téléphone ou e-mail) et envoie une preuve : photo de l'autorisation d'ouverture, photo de la façade avec lui, ou rappel au numéro affiché.
- Après validation par l'administrateur, il gère sa fiche lui-même. Elle reçoit le badge **« Gérée par le propriétaire »**.

### 4.5 Signalements (sur le modèle de Google Maps)
- Bouton **« Signaler un problème »** avec motifs : fermée définitivement, mauvais emplacement, n'existe pas, doublon, informations fausses, contenu inapproprié.
- Bouton **« Proposer une modification »** : la modification est mise en attente et n'est appliquée qu'après validation (admin ou propriétaire).
- **3 signalements « fermée » ou « n'existe pas » venant d'appareils différents** → la fiche est masquée automatiquement en attendant la revue de l'admin.
- Une fiche gérée par son propriétaire n'est jamais masquée automatiquement : l'admin tranche.
- Objectif : traiter les signalements sous **7 jours**.

## 5. Fonctionnement technique

- **Position à l'ajout** : bouton « Prendre ma position » (API Geolocation, exige HTTPS), puis ajustement du point à la main sur la carte.
- **Carte** : Leaflet + OpenStreetMap, gratuit et sans clé payante.
- **Distance** : calculée dans le téléphone (formule de Haversine, « à vol d'oiseau »).
- **Itinéraire** : lien Google Maps `https://www.google.com/maps/dir/?api=1&destination=LAT,LNG`, et sur Android le lien `geo:LAT,LNG`, qui ouvre n'importe quelle appli de cartes (y compris des applis hors ligne comme OsmAnd ou Maps.me).
- **Contact** : bouton WhatsApp `wa.me/…`, bouton Appeler, bouton Partager la fiche.
- **Hors ligne** : **seule la liste** des fiches est gardée dans le téléphone (léger). La carte demande une connexion.
- **Légèreté** (Android à faible mémoire) : pas de gros framework côté téléphone, JavaScript total visé sous 150 Ko, images en WebP compressées, liste paginée.

### Stack retenue
- **Laravel** (API + pages des fiches rendues côté serveur pour le référencement Google).
- **Front léger** : Blade + Alpine.js + Leaflet, liste en cache (IndexedDB) et service worker. *Livewire est écarté : il dépend du serveur à chaque action et ne fonctionne pas hors ligne.*
- **Filament** pour le panneau d'administration (validation, signalements, fusion, revendications, paiements).
- **MySQL**, hébergement existant avec HTTPS.
- **Traductions** : fichiers `lang/fr`, `lang/sw`, `lang/en` pour l'interface. Le contenu des fiches (noms, repères) reste tel que saisi.
- **Pages publiques SEO** : `utapata.com/{langue}/pharmacies/{commune}/{nom-de-la-pharmacie}`.

## 6. Modèle de données (prêt pour d'autres secteurs)

- `categories` : pharmacie, hôpital, école, université, bar… (seule « pharmacie » active au départ).
- `communes` (Ibanda, Kadutu, Bagira) et `quartiers`.
- `businesses` : nom, catégorie, ville, commune, quartier, avenue, repère, latitude, longitude, téléphone, WhatsApp, horaires, statut (non vérifiée / vérifiée / masquée / supprimée), propriétaire, premium jusqu'au…
- `contributions` : qui a ajouté ou modifié quoi, et quand.
- `reports` : signalements.
- `edit_suggestions` : modifications proposées.
- `claims` : demandes de revendication et preuves.
- `payments` : paiements premium et preuves.
- `products` (phase 3) : catalogue par commerce.

## 7. Contraintes à anticiper

- **Collecter les données, c'est le vrai travail.** Plus de 200 pharmacies dans 3 communes. Contribution bénévole ouverte + sorties terrain de l'équipe, en commençant par les axes principaux de chaque commune.
- **Temps limité (≈ 12 h/semaine)** : on garde un MVP strict, rien d'autre avant le lancement.
- **Sur iPhone, l'installation est manuelle** (Partager → « Sur l'écran d'accueil ») : tutoriel visuel dans l'appli.
- **Précision du GPS** à Bukavu (relief, adresses informelles) : le repère textuel est fortement encouragé.
- **Ouverture = risque de spam** : badge « Non vérifiée », signalements et modération compensent.

## 8. Points encore ouverts

- **Liste officielle des pharmacies** : pas encore disponible. À demander à l'Inspection provinciale de la santé ou à l'Ordre des pharmaciens.
- **Pharmacies de garde** : source du planning et fréquence de changement inconnues. À clarifier avant la phase 2.
- **Cadre légal en RDC** (promotion des pharmacies, affichage des médicaments) : à vérifier avant le catalogue (phase 3).
- **Partenaires** (grossistes, ONG santé) : aucun contact pour l'instant.

## 9. Modèle économique, par étapes

1. **Gratuit au départ** pour toutes les pharmacies.
2. **Fiche premium à 2 $/mois** : photos, horaires mis en avant, place en tête de liste, badge « Vérifiée ». **Paiement manuel par mobile money** : le pharmacien envoie la preuve (capture ou numéro de transaction), l'admin valide et active le premium pour la période payée.
3. **Catalogue et disponibilité** : saisie manuelle **ou import d'un fichier Excel** selon un modèle fourni (colonnes : nom du produit, dosage, forme, prix, disponible oui/non). Chaque produit affiche sa date de mise à jour, avec un avertissement (« disponibilité indicative, appelez avant de vous déplacer »).
4. **Pharmacies de garde** : fidélise les utilisateurs et sert de vitrine pour le premium.
5. **Extension** à d'autres secteurs, puis publicité ciblée et partenariats.

## 10. Feuille de route (au rythme de ≈ 12 h/semaine)

- **Phase 0 — Cadrage (semaines 1–2)** : maquette des écrans, modèle de données, fiche de collecte, mise en place du projet.
- **Phase 1 — MVP (semaines 3–10)** : carte, liste triée par distance, recherche, fiche (repère, appel, WhatsApp, itinéraire), ajout ouvert avec détection des doublons, badge « Non vérifiée », signalements, admin Filament, 3 langues, PWA installable, liste hors ligne. **Objectif de lancement : 50 pharmacies vérifiées**, réparties sur les 3 communes.
- **Phase 2 — Fidéliser** : revendication des fiches, propositions de modification, statistiques de vues pour les pharmacies, pharmacies de garde (si la source est trouvée).
- **Phase 3 — Gagner de l'argent** : premium à 2 $ avec paiement manuel, catalogue (saisie + import Excel), nouveaux secteurs.
- **Phase 4** : appli Play Store (TWA) quand tout fonctionne bien.
