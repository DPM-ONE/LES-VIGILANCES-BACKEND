# Basculer vers un serveur de test (formations)

Ce guide décrit, pas à pas, comment lancer une instance **complètement isolée** du système en parallèle du serveur principal, destinée aux sessions de formation. Les deux serveurs tournent en même temps, sur des ports et des bases de données différents, sans jamais interférer.

---

## Principe

| | Serveur principal | Serveur de test |
|---|---|---|
| Base de données | `pharmacovigilance_dpm` | `pharmacovigilance_test` |
| Port API | `8000` | `8001` |
| Port Frontend | `3000` | `3001` |
| Données | Réelles | Fictives (seeders) |
| Fichier .env | `.env` | `.env.test` |

---

## Étape 1 — Créer la base de données de test

Ouvrir **phpMyAdmin** (ou un terminal MySQL) et exécuter :

```sql
CREATE DATABASE pharmacovigilance_test
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
```

---

## Étape 2 — Créer le fichier `.env.test`

À la racine du projet backend (`c:\laragon\www\vigilances-dpm`), dupliquer le fichier `.env` :

```powershell
Copy-Item .env .env.test
```

Ouvrir `.env.test` et modifier **uniquement** ces lignes :

```dotenv
APP_ENV=testing
APP_DEBUG=true
APP_URL=http://localhost:8001

# Base de données de test (isolée)
DB_DATABASE=pharmacovigilance_test

# Frontend de test
FRONTEND_URL=http://localhost:3001

SANCTUM_STATEFUL_DOMAINS=localhost:8001
SESSION_DOMAIN=localhost
```

> **Ne pas modifier** `APP_KEY` — utiliser la même clé que le serveur principal.

---

## Étape 3 — Lancer les migrations sur la base de test

Dans un **nouveau terminal**, depuis la racine du projet backend :

```powershell
# Migrer la base de test
php artisan migrate --env=testing

# Peupler avec les données de démo (géographie + comptes utilisateurs)
php artisan db:seed --env=testing
```

Cela crée automatiquement les départements, districts, communes, arrondissements et les trois comptes de démonstration :

| Rôle | Email | Mot de passe |
|---|---|---|
| Super Admin | `superadmin@vigilances.cd` | `Admin@2025` |
| Validateur | `validateur@vigilances.cd` | `Admin@2025` |
| Agent | `agent@vigilances.cd` | `Admin@2025` |

---

## Étape 4 — Démarrer le serveur backend de test

Ouvrir un **deuxième terminal** (laisser le premier avec le serveur principal sur le port 8000) :

```powershell
php artisan serve --env=testing --port=8001
```

Le serveur de test est maintenant accessible à : `http://localhost:8001`

> Pour vérifier : ouvrir `http://localhost:8001/api/v1/user` dans le navigateur — vous devez voir une réponse JSON (401 Unauthorized est normal).

---

## Étape 5 — Configurer le frontend pour pointer vers le serveur de test

Dans le projet frontend (`c:\laragon\www\vigilances-frontend`), créer un fichier `.env.test` :

```dotenv
NUXT_PUBLIC_API_BASE=http://localhost:8001/api/v1
```

Puis démarrer le frontend de test sur un port différent :

```powershell
$env:NUXT_PUBLIC_API_BASE = "http://localhost:8001/api/v1"
npx nuxt dev --port 3001
```

Le frontend de test est accessible à : `http://localhost:3001`

---

## Étape 6 — Vérification finale

| Vérification | URL attendue |
|---|---|
| API de test répond | `http://localhost:8001/api/v1` |
| Frontend de test s'ouvre | `http://localhost:3001` |
| Connexion avec compte démo | `superadmin@vigilances.cd` / `Admin@2025` |
| Le serveur principal fonctionne toujours | `http://localhost:3000` |

---

## Réinitialiser les données de test

À tout moment, pour repartir d'une base propre (entre deux sessions de formation) :

```powershell
# Recrée toutes les tables et resème les données de démo
php artisan migrate:fresh --seed --env=testing
```

> ⚠️ Cette commande **efface toutes les données** de `pharmacovigilance_test`. Elle n'affecte jamais la base principale.

---

## Arrêter le serveur de test

Dans le terminal où tourne le serveur de test, appuyer sur `Ctrl + C`.

Le serveur principal sur le port 8000 continue de fonctionner normalement.

---

## Résumé des commandes

```powershell
# 1. Créer la BDD de test (une seule fois)
#    → Dans phpMyAdmin : CREATE DATABASE pharmacovigilance_test ...

# 2. Migrer et seeder (une seule fois, ou pour réinitialiser)
php artisan migrate --env=testing
php artisan db:seed --env=testing

# 3. Réinitialisation complète entre sessions
php artisan migrate:fresh --seed --env=testing

# 4. Démarrer le backend de test
php artisan serve --env=testing --port=8001

# 5. Démarrer le frontend de test (dans le dossier vigilances-frontend)
$env:NUXT_PUBLIC_API_BASE = "http://localhost:8001/api/v1"
npx nuxt dev --port 3001
```
