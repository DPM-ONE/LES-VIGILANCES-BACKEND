# Pharmacovigilance DPM Congo — Backend API

> Système national de pharmacovigilance de la République du Congo, géré par la Direction de la Pharmacie et du Médicament (DPM). Ce projet constitue l'**API REST** qui alimente le tableau de bord frontend.

---

## Table des matières

1. [Présentation](#1-présentation)
2. [Stack technique](#2-stack-technique)
3. [Structure du projet](#3-structure-du-projet)
4. [Modèles de données](#4-modèles-de-données)
5. [Endpoints API](#5-endpoints-api)
6. [Workflow des fiches](#6-workflow-des-fiches)
7. [Authentification & Autorisation](#7-authentification--autorisation)
8. [Fonctionnalités clés](#8-fonctionnalités-clés)
9. [Statistiques & Dashboard](#9-statistiques--dashboard)
10. [Configuration](#10-configuration)
11. [Base de données](#11-base-de-données)
12. [Lancer le projet](#12-lancer-le-projet)
13. [Dépendances](#13-dépendances)

---

## 1. Présentation

L'application permet de **collecter, suivre et analyser** deux types de déclarations :

| Type | Sigle | Description |
|------|-------|-------------|
| Effets Indésirables Médicamenteux | **EIM** | Réactions indésirables à un médicament |
| Manifestations Post-Vaccinales Indésirables | **MAPI** | Effets indésirables post-vaccination |

Les déclarations suivent les lignes directrices **ICH E2A** et utilisent les critères de causalité **OMS** (rechallenge/dechallenge).

**Périmètre géographique :** République du Congo (Brazzaville) — découpage en Départements → Districts → Communes → Arrondissements.

---

## 2. Stack technique

| Composant | Technologie | Version |
|-----------|-------------|---------|
| Framework backend | **Laravel** | 11 |
| Langage | **PHP** | ^8.2 |
| Base de données | **MySQL** (prod) / SQLite (dev) | — |
| Authentification | **Laravel Sanctum** | ^4.0 |
| Contrôle d'accès | **Spatie Laravel Permission** | ^6.24 |
| Filtrage avancé | **Spatie Query Builder** | ^6.4 |
| Audit trail | **Owen-it Laravel Auditing** | ^14.0 |
| Documentation API | **Dedoc Scramble** | ^0.13.14 |
| Tests | **PHPUnit** | ^11.0 |
| Dev local | **Laragon** | — |

---

## 3. Structure du projet

```
vigilances-dpm/
├── app/
│   ├── Enums/                    # Valeurs métier typées
│   ├── Http/
│   │   ├── Controllers/Api/V1/   # Contrôleurs API
│   │   ├── Requests/V1/          # Validation des entrées
│   │   └── Resources/V1/         # Transformateurs JSON
│   ├── Models/                   # Modèles Eloquent
│   └── Providers/
├── bootstrap/
│   └── app.php                   # Gestion globale des exceptions (JSON)
├── config/                       # Configurations (cors, sanctum, audit…)
├── database/
│   ├── migrations/               # Schéma de la base
│   ├── factories/
│   └── seeders/                  # Données géographiques initiales
├── routes/
│   └── api.php                   # Routes API v1
├── tests/
├── .env                          # Variables d'environnement
└── composer.json
```

### Enums disponibles

| Enum | Valeurs |
|------|---------|
| `TypeVigilanceEnum` | `EIM`, `MAPI` |
| `StatutFicheEnum` | `brouillon`, `soumise`, `en_cours`, `validee`, `rejetee`, `archivee` |
| `OutcomeEnum` | `gueri`, `gueri_sequelles`, `decede`, `aggravation`, `inconnu` |
| `SexeEnum` | `M`, `F`, `indetermine` |
| `ProfessionEnum` | Médecin, Dentiste, Pharmacien, Sage-femme, Infirmier, Autre |
| `TypeCentreEnum` | `public`, `prive`, `campagne_masse` |
| `VoieAdministrationEnum` | 13 voies (orale, IV, IM, SC, ID, topique…) |
| `AgeUniteEnum` | `jours`, `mois`, `ans` |
| `DelaiUniteEnum` | `heures`, `jours`, `mois` |
| `TypePrescriptionEnum` | Types de prescriptions médicales |
| `StrategieVaccinaleEnum` | Stratégies de vaccination |
| `ModePlanteEnum` | Modes de préparation des plantes médicinales |

---

## 4. Modèles de données

### FicheNotification

La fiche principale, structurée en **7 blocs** conformément à ICH E2A :

| Bloc | Contenu |
|------|---------|
| **A — Patient** | Âge, sexe, grossesse, antécédents, identité pseudonymisée |
| **B — Événement** | Description, date, délai d'apparition |
| **C — Conduite** | Arrêt du produit, réduction de dose, hospitalisation |
| **D — Évolution** | Outcome (guéri, décédé, séquelles, aggravation…) |
| **E — Contexte** | Type de centre, stratégie vaccinale |
| **F — Plantes** | Plantes médicinales impliquées (mode, préparation) |
| **G — Rechallenge/Dechallenge** | Critères de causalité OMS |

**Accesseurs calculés (sans stockage DB) :**
- `identite_patient` — identité pseudonymisée
- `est_grave` — booléen dérivé de l'outcome
- `rechallenge_positif` / `dechallenge_positif` — critères OMS
- `delai_formate` — délai lisible (ex : "3 jours")

**Scopes Eloquent :**
- `scopeEim()` / `scopeMapi()` — filtrage par type
- `scopeValidees()` / `scopeEnAttente()` — filtrage par statut
- `scopeCasGraves()` — cas graves (décès, séquelles, aggravation)
- `scopeRecherche($terme)` — recherche full-text

### ProduitAdministre

Chaque produit administré au patient, lié à une fiche.

| Champ clé | Description |
|-----------|-------------|
| `ordre_suspicion` | Rang du suspect (principal, co-suspect, diluant) |
| `est_diluant` | Flag pour les diluants |
| `numero_lot` | Numéro de lot (alertes qualité) |
| `voie_administration` | Route d'administration (13 types) |
| `dates d'administration` | Date début / fin |

### Notificateur

Professionnel de santé déclarant.

- Appartient à un `CentreSante`
- Possède une `profession` et optionnellement une `specialisation`
- A plusieurs `FicheNotification`

### CentreSante

Établissement de santé.

- Ancré géographiquement (district, commune ou arrondissement)
- Possède plusieurs `Notificateur`

### MedicamentEssentiel

Table `medicaments_essentiels` (sans timestamps). Champs : `id`, `nom`, `forme`, `dosage`.  
Recherche via `GET /medicaments-essentiels?q=` — utilisée dans le combobox du formulaire fiche (étape 5).

### Hiérarchie géographique

```
Departement → District → Commune → Arrondissement
```

---

## 5. Endpoints API

**Base URL :** `http://localhost:8000/api/v1`

### Authentification

| Méthode | Route | Auth | Description |
|---------|-------|------|-------------|
| POST | `/auth/login` | ✗ | Connexion, retourne un token |
| POST | `/auth/logout` | ✓ | Déconnexion, révoque le token |
| GET | `/auth/me` | ✓ | Informations de l'utilisateur courant |

### Référentiel géographique (lecture publique)

```
GET  /geo/departements
GET  /geo/departements/{id}
GET  /geo/departements/{id}/districts
GET  /geo/departements/{id}/communes
GET  /geo/districts
GET  /geo/districts/{id}
GET  /geo/communes
GET  /geo/communes/{id}
GET  /geo/communes/{id}/arrondissements
GET  /geo/arrondissements
GET  /geo/arrondissements/{id}
```

### Centres de santé (Auth requis)

```
GET    /centres-sante              # Liste paginée et filtrable
GET    /centres-sante/enums        # Enums disponibles
POST   /centres-sante              # Création
GET    /centres-sante/{id}         # Lecture
PUT    /centres-sante/{id}         # Mise à jour complète
PATCH  /centres-sante/{id}         # Mise à jour partielle
DELETE /centres-sante/{id}         # Suppression
```

### Notificateurs (Auth requis)

```
GET    /notificateurs              # Liste paginée
GET    /notificateurs/enums        # Enums disponibles
POST   /notificateurs              # Création
GET    /notificateurs/{id}         # Lecture
GET    /notificateurs/{id}/fiches  # Fiches du notificateur
PUT    /notificateurs/{id}         # Mise à jour
DELETE /notificateurs/{id}         # Suppression (si aucune fiche)
```

### Fiches de notification (Auth requis)

```
GET    /fiches                     # Liste avec filtres multiples
GET    /fiches/check-code?code=    # Vérification unicité du code fiche
POST   /fiches                     # Création
GET    /fiches/{id}                # Lecture
PUT    /fiches/{id}                # Mise à jour
DELETE /fiches/{id}                # Suppression (brouillon seulement)

PATCH  /fiches/{id}/soumettre      # brouillon → soumise
PATCH  /fiches/{id}/en-cours       # soumise → en_cours
PATCH  /fiches/{id}/valider        # en_cours → validee
PATCH  /fiches/{id}/rejeter        # soumise|en_cours → rejetee
PATCH  /fiches/{id}/brouillon      # rejetee → brouillon
PATCH  /fiches/{id}/archiver       # validee → archivee
```

### Produits administrés (Auth requis)

```
GET    /fiches/{id}/produits
POST   /fiches/{id}/produits
GET    /fiches/{id}/produits/{produitId}
PUT    /fiches/{id}/produits/{produitId}
DELETE /fiches/{id}/produits/{produitId}
```

### Médicaments essentiels (Auth requis)

```
GET  /medicaments-essentiels?q=    # Recherche par nom (limite 30 résultats)
```

### Statistiques (Auth requis)

```
GET  /stats/dashboard?periode=week|month|year|all
```

---

## 6. Workflow des fiches

```
brouillon ──► soumise ──► en_cours ──► validee ──► archivee
                │                         │
                └──────── rejetee ◄────────┘
                              │
                              └──► brouillon (correction)
```

**Règles métier :**
- Seules les fiches `brouillon` peuvent être supprimées
- Les fiches `validee` et `archivee` sont en lecture seule
- Les transitions sont gérées par `StatutFicheEnum::transitionsAutorisees()`

**Format du code fiche :** `DEP/000/000/EIM|MAPI/0000`  
Exemple : `BZV/001/012/EIM/0042`

---

## 7. Authentification & Autorisation

- **Tokens Sanctum** (`Bearer`) — générés à la connexion, révoqués à la déconnexion
- Toutes les routes sauf `/geo/*` nécessitent `auth:sanctum` (important : sans ce middleware, `Gate::allows()` retourne toujours false)
- **Policies** : `FicheNotificationPolicy` enregistrée dans `AppServiceProvider` — `update`/`delete` vérifiés via `$this->authorize()`
- Le base `Controller` doit avoir `use AuthorizesRequests` sinon `$this->authorize()` = méthode indéfinie
- **Spatie Laravel Permission** pour la gestion des rôles et permissions (RBAC)
- Tables de permissions créées via la migration `2026_03_06_153708`
- Tables de tokens créées via la migration `2026_03_08_103249`

---

## 8. Fonctionnalités clés

### Filtres épidémiologiques sur les fiches

| Filtre | Description |
|--------|-------------|
| `type_vigilance` | EIM ou MAPI |
| `statut` | État du workflow |
| `outcome` | Évolution du patient |
| `notificateur` | Par identifiant notificateur |
| `cas_graves` | Cas graves uniquement |
| `hospitalisation` | Patients hospitalisés |
| `plante_medicinale` | Implication de plante médicinale |
| `grossesse` | Patientes enceintes |
| `date_debut` / `date_fin` | Plage de dates d'apparition |
| `recherche` | Recherche textuelle |

### Critères de sévérité (ICH E2A)

Un cas est **grave** si l'outcome est :
- Décès (`decede`)
- Guéri avec séquelles (`gueri_sequelles`)
- Aggravation / détérioration (`aggravation`)

### Critères de causalité OMS

| Critère | Condition |
|---------|-----------|
| **Rechallenge positif** | Réadministration + réapparition de l'EI |
| **Dechallenge positif** | Arrêt du produit + disparition de l'EI |
| `null` = non évaluable | Acceptable |

### Traçabilité des lots

Le champ `numero_lot` sur `ProduitAdministre` permet d'identifier les lots apparaissant dans plusieurs cas (alertes qualité — visible dans le dashboard).

---

## 9. Statistiques & Dashboard

L'endpoint `/stats/dashboard` retourne des métriques complètes regroupées en sections :

| Section | Contenu |
|---------|---------|
| `vue_ensemble` | Total fiches, EIM, MAPI, graves, par outcome |
| `pipeline` | Répartition par statut, taux de validation/rejet |
| `produits` | Top 5 produits suspects, lots suspects, voies d'admin |
| `geographie` | Top 5 départements, centres actifs |
| `notificateurs` | Actifs, inactifs (>90 jours), répartition professions |
| `temporalite` | Fiches ce mois, 7 derniers jours, délai moyen d'apparition, délai de soumission |

---

## 10. Configuration

### Variables d'environnement clés (`.env`)

```env
APP_NAME="Pharmacovigilance DPM Congo"
APP_ENV=local
APP_TIMEZONE=Africa/Brazzaville

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=vigilances_dpm
DB_USERNAME=root
DB_PASSWORD=

FRONTEND_URL=http://localhost:3000
SANCTUM_STATEFUL_DOMAINS=localhost:8000

SCRAMBLE_API_PATH=api/v1

CACHE_STORE=database
SESSION_DRIVER=database
QUEUE_CONNECTION=database
```

### Fichiers de configuration notables

| Fichier | Rôle |
|---------|------|
| `config/cors.php` | Autorisation du frontend (`FRONTEND_URL`) |
| `config/sanctum.php` | Durée de vie des tokens |
| `config/audit.php` | Journal des modifications |
| `config/permission.php` | Tables et modèles RBAC |
| `config/scramble.php` | Documentation API auto-générée |

---

## 11. Base de données

### Migrations (dans l'ordre)

| Migration | Table créée |
|-----------|-------------|
| `0001_01_01_000000` | `users` |
| `0001_01_01_000001` | `cache` |
| `0001_01_01_000002` | `jobs` |
| `2024_01_01_000001` | `departements` |
| `2024_01_01_000002` | `districts` |
| `2024_01_01_000003` | `communes` |
| `2024_01_01_000004` | `arrondissements` |
| `2024_01_01_000005` | `centres_sante` |
| `2024_01_01_000006` | `notificateurs` |
| `2024_01_01_000007` | `fiches_notification` |
| `2024_01_01_000008` | `produits_administres` |
| `2026_03_06_153708` | Tables de permissions (Spatie) |
| `2026_03_08_103249` | `personal_access_tokens` |
| `2026_05_06_130449` | `medicaments_essentiels` (guard `hasTable` — table déjà existante avec données) |

### Seeders disponibles

- `DepartementSeeder` — Départements du Congo
- `DistrictSeeder` — Districts
- `CommuneSeeder` — Communes
- `ArrondissementSeeder` — Arrondissements

---

## 12. Lancer le projet

```bash
# Installer les dépendances PHP
composer install

# Copier et configurer l'environnement
cp .env.example .env
php artisan key:generate

# Migrer et seeder la base de données
php artisan migrate
php artisan db:seed

# Lancer le serveur de développement
php artisan serve
# → http://localhost:8000

# Lancer avec le frontend en parallèle
composer run dev
```

**Pré-requis :** PHP 8.2+, MySQL, Composer, Node.js (pour les assets)

---

## 13. Dépendances

### PHP / Composer

| Package | Version | Rôle |
|---------|---------|------|
| `laravel/framework` | ^11.31 | Framework principal |
| `laravel/sanctum` | ^4.0 | Auth par tokens |
| `spatie/laravel-permission` | ^6.24 | RBAC (rôles & permissions) |
| `spatie/laravel-query-builder` | ^6.4 | Filtrage avancé des requêtes |
| `owen-it/laravel-auditing` | ^14.0 | Audit trail (journal des modifs) |
| `dedoc/scramble` | ^0.13.14 | Documentation API auto-générée |
| `laravel/pail` | — | Visualisation des logs (dev) |
| `phpunit/phpunit` | ^11.0 | Tests unitaires |
| `laravel/sail` | — | Environnement Docker (dev) |

### Node.js (assets frontend embarqués)

| Package | Version | Rôle |
|---------|---------|------|
| `vite` | ^6.0 | Build tool |
| `tailwindcss` | ^3.4 | CSS utilitaire |
| `postcss` | — | Traitement CSS |

---

*Projet lié :* **vigilances-frontend** (`c:/laragon/www/vigilances-frontend`) — Interface Nuxt 4 qui consomme cette API.
