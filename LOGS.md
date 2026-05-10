# Guide des logs — Les Vigilances DPM

Ce document recense tous les journaux à consulter pour reconstituer ce qui s'est passé pendant une session : erreurs, actions utilisateur, connexions, modifications de données, problèmes serveur.

---

## Vue d'ensemble

```
┌─────────────────────────────────────────────────────────────┐
│  NIVEAU          SOURCE                    OÙ CONSULTER     │
├─────────────────────────────────────────────────────────────┤
│  Erreurs PHP     Laravel daily log         storage/logs/    │
│  Actions métier  Table audits (DB)         MySQL            │
│  Sessions        Table sessions (DB)       MySQL            │
│  Tokens API      Table personal_access…    MySQL            │
│  Jobs échoués    Table failed_jobs (DB)    MySQL            │
│  Serveur web     Logs Laragon              C:\laragon\logs\ │
│  Frontend JS     Console navigateur        DevTools F12     │
│  Frontend SSR    Terminal Nuxt             PowerShell       │
└─────────────────────────────────────────────────────────────┘
```

---

## 1. Logs Laravel — erreurs et exceptions

**Emplacement :** `storage/logs/laravel-YYYY-MM-DD.log`

Un fichier par jour (canal `daily` configuré dans `.env`). C'est le premier endroit à regarder en cas d'erreur 500 ou de comportement inattendu.

### Ce qu'on y trouve

| Niveau | Signification |
|--------|---------------|
| `ERROR` | Exception non gérée, erreur PHP, méthode introuvable |
| `WARNING` | Comportement anormal non bloquant |
| `INFO` | Événements métier loggés manuellement |
| `DEBUG` | Requêtes SQL, détails techniques (en dev) |

### Lire le log du jour

```powershell
# Tout le fichier du jour
Get-Content storage\logs\laravel-$(Get-Date -Format 'yyyy-MM-dd').log

# Seulement les lignes ERROR
Get-Content storage\logs\laravel-$(Get-Date -Format 'yyyy-MM-dd').log |
  Select-String "ERROR"

# Les 50 dernières lignes (live)
Get-Content storage\logs\laravel-$(Get-Date -Format 'yyyy-MM-dd').log -Tail 50

# Lister tous les fichiers de logs disponibles
Get-ChildItem storage\logs\*.log | Sort-Object LastWriteTime -Descending
```

### Format d'une entrée type

```
[2026-05-06 14:22:10] local.ERROR: Call to undefined method ... {
  "userId": 8,
  "exception": "...",
  "stacktrace": [...]
}
```

> Le champ `"userId"` indique quel utilisateur était connecté au moment de l'erreur.

### Ajouter un log métier dans le code

```php
use Illuminate\Support\Facades\Log;

Log::info('Fiche soumise', [
    'fiche_id' => $fiche->id,
    'user_id'  => auth()->id(),
]);
```

---

## 2. Table `audits` — traçabilité des modifications (owen-it/laravel-auditing)

**Base de données :** table `audits`

Enregistre automatiquement chaque **création, modification et suppression** sur les modèles qui utilisent le trait `Auditable`. C'est le journal de traçabilité métier le plus complet.

### ⚠️ Activation requise

Le package est installé mais pas encore activé sur les modèles. Pour l'activer :

**Étape 1 — Publier et exécuter la migration :**
```powershell
php artisan vendor:publish --provider="OwenIt\Auditing\AuditingServiceProvider" --tag="migrations"
php artisan migrate
```

**Étape 2 — Activer sur chaque modèle à surveiller :**
```php
// Exemple : app/Models/FicheNotification.php
use OwenIt\Auditing\Contracts\Auditable;
use OwenIt\Auditing\Auditable as AuditableTrait;

class FicheNotification extends Model implements Auditable
{
    use AuditableTrait;
}
```
Faire de même pour : `Notificateur`, `CentreSante`, `User`.

### Ce qu'on y trouve

| Colonne | Contenu |
|---------|---------|
| `user_id` | ID de l'utilisateur auteur de l'action |
| `user_type` | Classe du modèle utilisateur |
| `event` | `created`, `updated`, `deleted` |
| `auditable_type` | Modèle concerné (ex. `App\Models\FicheNotification`) |
| `auditable_id` | ID de l'enregistrement modifié |
| `old_values` | Valeurs **avant** modification (JSON) |
| `new_values` | Valeurs **après** modification (JSON) |
| `ip_address` | IP de l'utilisateur |
| `user_agent` | Navigateur / client |
| `created_at` | Horodatage exact |

### Requêtes utiles

```sql
-- Toutes les actions d'un utilisateur
SELECT * FROM audits
WHERE user_id = 8
ORDER BY created_at DESC;

-- Historique complet d'une fiche
SELECT * FROM audits
WHERE auditable_type = 'App\\Models\\FicheNotification'
  AND auditable_id = 42
ORDER BY created_at ASC;

-- Toutes les suppressions de la journée
SELECT * FROM audits
WHERE event = 'deleted'
  AND DATE(created_at) = CURDATE();

-- Modifications récentes avec nom utilisateur
SELECT a.*, u.name, u.email
FROM audits a
LEFT JOIN users u ON u.id = a.user_id
ORDER BY a.created_at DESC
LIMIT 50;
```

---

## 3. Table `sessions` — sessions navigateur actives

**Base de données :** table `sessions`

Chaque ligne représente une session navigateur ouverte (`SESSION_DRIVER=database` dans `.env`).

### Colonnes

| Colonne | Contenu |
|---------|---------|
| `id` | Identifiant unique de la session |
| `user_id` | ID de l'utilisateur connecté (`NULL` si non connecté) |
| `ip_address` | Adresse IP du client |
| `user_agent` | Navigateur et système d'exploitation |
| `last_activity` | Timestamp UNIX de la dernière activité |

### Requêtes utiles

```sql
-- Sessions actuellement actives (30 dernières minutes)
SELECT s.*, u.name, u.email
FROM sessions s
LEFT JOIN users u ON u.id = s.user_id
WHERE s.last_activity > UNIX_TIMESTAMP(NOW() - INTERVAL 30 MINUTE)
ORDER BY s.last_activity DESC;

-- Toutes les sessions d'un utilisateur
SELECT *, FROM_UNIXTIME(last_activity) AS derniere_activite
FROM sessions
WHERE user_id = 8;

-- Sessions par IP (détecter un accès suspect)
SELECT ip_address, COUNT(*) AS nb, MAX(FROM_UNIXTIME(last_activity)) AS derniere
FROM sessions
GROUP BY ip_address
ORDER BY nb DESC;
```

---

## 4. Table `personal_access_tokens` — tokens API (Sanctum)

**Base de données :** table `personal_access_tokens`

Un token est créé à chaque connexion via l'API (`/api/v1/login`). Il reste valide jusqu'à déconnexion ou expiration.

### Colonnes

| Colonne | Contenu |
|---------|---------|
| `tokenable_id` | ID de l'utilisateur |
| `name` | Nom du token (ex. `auth-token`) |
| `last_used_at` | Dernière utilisation du token |
| `created_at` | Date de connexion |
| `expires_at` | Date d'expiration (`NULL` = pas d'expiration) |

### Requêtes utiles

```sql
-- Tous les tokens actifs avec l'utilisateur associé
SELECT t.*, u.name, u.email, u.role
FROM personal_access_tokens t
JOIN users u ON u.id = t.tokenable_id
ORDER BY t.last_used_at DESC;

-- Tokens d'un utilisateur précis
SELECT *, last_used_at, created_at
FROM personal_access_tokens
WHERE tokenable_id = 8;

-- Tokens non utilisés depuis plus de 24h (potentiellement abandonnés)
SELECT t.*, u.name
FROM personal_access_tokens t
JOIN users u ON u.id = t.tokenable_id
WHERE t.last_used_at < NOW() - INTERVAL 24 HOUR
   OR t.last_used_at IS NULL;
```

---

## 5. Table `failed_jobs` — jobs échoués

**Base de données :** table `failed_jobs`

Si des tâches asynchrones (emails, exports lourds) sont ajoutées et échouent, elles apparaissent ici.

### Requêtes utiles

```sql
-- Tous les jobs échoués
SELECT id, queue, failed_at, LEFT(exception, 300) AS erreur
FROM failed_jobs
ORDER BY failed_at DESC;
```

### Relancer un job échoué

```powershell
# Relancer tous les jobs échoués
php artisan queue:retry all

# Relancer un job spécifique par son UUID
php artisan queue:retry <uuid>
```

---

## 6. Logs Laragon — serveur web local

**Emplacement :** `C:\laragon\logs\`

| Fichier | Contenu |
|---------|---------|
| `apache-error.log` | Erreurs Apache (502, erreurs de config) |
| `apache-access.log` | Toutes les requêtes HTTP reçues |
| `php-error.log` | Erreurs PHP fatales au niveau serveur |

### Lire en temps réel

```powershell
Get-Content "C:\laragon\logs\apache-error.log" -Tail 30 -Wait
```

> Utile quand Laravel lui-même ne démarre pas (erreur de syntaxe PHP, extension manquante).

---

## 7. Console navigateur — erreurs frontend (Nuxt)

**Accès :** `F12` → onglet **Console** et onglet **Network**

### Ce qu'on y trouve

| Onglet | Utile pour |
|--------|-----------|
| **Console** | Erreurs JavaScript, avertissements Vue, messages `console.log` |
| **Network** | Voir chaque appel API : URL, méthode, statut HTTP, payload, réponse |
| **Application** | Cookies de session, localStorage (token Sanctum) |

### Filtrer les erreurs réseau

Dans l'onglet **Network**, filtrer par `XHR` ou `Fetch` pour voir uniquement les appels API vers `http://localhost:8000/api/v1/...`.

Codes HTTP à surveiller :

| Code | Signification |
|------|--------------|
| `401` | Token expiré ou invalide → l'utilisateur doit se reconnecter |
| `403` | Action non autorisée pour ce rôle |
| `422` | Données du formulaire invalides (réponse JSON avec les erreurs) |
| `500` | Erreur serveur → consulter `storage/logs/laravel-YYYY-MM-DD.log` |

---

## 8. Terminal Nuxt — erreurs SSR (frontend serveur)

**Accès :** le terminal PowerShell où tourne `npm run dev`

Les erreurs qui se produisent lors du rendu côté serveur (SSR) n'apparaissent pas dans le navigateur — elles s'affichent uniquement ici.

Exemple typique :
```
ERROR  usePhone is not defined
  at ... pages/notificateurs.vue
```

> Toujours garder ce terminal visible pendant le développement.

---

## Récapitulatif — que consulter selon la situation

| Situation | Où regarder en premier |
|-----------|----------------------|
| Erreur 500 dans l'interface | `storage/logs/laravel-YYYY-MM-DD.log` |
| Qui a modifié une fiche | Table `audits` |
| Qui est connecté en ce moment | Table `sessions` |
| Quand un utilisateur s'est connecté | Table `personal_access_tokens` (`created_at`) |
| Page blanche au chargement | Terminal Nuxt (erreur SSR) |
| Appel API qui échoue | Onglet Network du navigateur (F12) |
| Serveur qui ne démarre pas | `C:\laragon\logs\apache-error.log` |
| Job asynchrone qui n'a pas tourné | Table `failed_jobs` |
