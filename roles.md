# Rôles de l'application — Vigilances DPM

## Vue d'ensemble

L'application utilise un système de rôles simple basé sur un champ `enum` directement dans la table `users`. Trois rôles sont définis :

| Identifiant   | Libellé affiché      | Rôle par défaut |
| ------------- | -------------------- | --------------- |
| `super_admin` | Super Administrateur | non             |
| `validateur`  | Validateur           | non             |
| `agent`       | Agent                | **oui**         |

> Le rôle par défaut à la création d'un compte est `agent`.

---

## Définition technique

**Migration :** `database/migrations/2026_04_28_153453_add_role_to_users_table.php`

```php
$table->enum('role', ['super_admin', 'validateur', 'agent'])->default('agent');
```

Le rôle est stocké comme une chaîne dans la colonne `role` de la table `users`. Le modèle `User` l'inclut dans son tableau `$fillable`.

**Validation à la création/mise à jour d'un utilisateur :**

```php
'role' => 'required|in:super_admin,validateur,agent'
```

---

## Rôles détaillés

### `super_admin` — Super Administrateur

Rôle de direction et de configuration globale de l'application.

**Responsabilités attendues :**

- Créer, modifier et supprimer des comptes utilisateurs
- Attribuer ou changer le rôle d'un utilisateur
- Accéder à toutes les données de l'application
- Gérer les centres de santé et les notificateurs
- Superviser l'ensemble du flux des fiches de notification

**Accès :**

- La page de gestion des utilisateurs (`/utilisateurs`) est réservée au `super_admin` côté frontend
- Aucune restriction backend supplémentaire n'est actuellement appliquée (les contrôles sont effectués côté frontend)

---

### `validateur` — Validateur

Rôle intermédiaire chargé de la validation du contenu soumis par les agents.

**Responsabilités attendues :**

- Examiner les fiches de notification soumises (`Soumise`)
- Faire passer une fiche à l'état `En cours` ou `Rejetée`
- Valider ou rejeter une fiche en cours (`EnCours` → `Validee` ou `Rejetee`)
- Archiver les fiches validées (`Validee` → `Archivee`)

**Remarque :** Les transitions d'état de la fiche (`StatutFicheEnum`) sont définies dans le backend mais ne font pas encore de vérification du rôle — la distinction `validateur` / `agent` sur ces actions est prévue côté frontend.

---

### `agent` — Agent

Rôle de base, attribué par défaut à tout nouvel utilisateur.

**Responsabilités attendues :**

- Créer des fiches de notification (état `Brouillon`)
- Compléter et soumettre ses fiches (`Brouillon` → `Soumise`)
- Corriger une fiche rejetée (`Rejetee` → `Brouillon`)
- Consulter les données des notificateurs et des centres de santé associés

---

## Workflow des fiches et implication des rôles

```
[agent]        Brouillon  ──→  Soumise
[validateur]   Soumise    ──→  EnCours  ou  Rejetée
[validateur]   EnCours    ──→  Validee  ou  Rejetée
[validateur]   Validee    ──→  Archivee
[agent]        Rejetée    ──→  Brouillon  (correction)
```

> Les transitions sont définies dans `app/Enums/StatutFicheEnum.php`. Elles ne vérifient pas encore le rôle côté API — la responsabilité est actuellement côté frontend.

---

## Retour de l'API lors de la connexion

Le endpoint de login renvoie le rôle et son libellé lisible :

```json
{
    "role": "super_admin",
    "role_label": "Super Administrateur"
}
```

Mappings :

- `super_admin` → `Super Administrateur`
- `validateur` → `Validateur`
- `agent` → `Agent`

Fichier : `app/Http/Controllers/Api/V1/AuthController.php`

---

## État actuel de l'infrastructure de permissions

Le package **Spatie Laravel-Permission** est installé et ses tables de migration existent (`roles`, `permissions`, `model_has_roles`, etc.), mais le modèle `User` n'utilise pas encore les traits `HasRoles` / `HasPermissions`.

Cette infrastructure est disponible pour une implémentation future de permissions granulaires (ex : `fiches.valider`, `users.create`, etc.) si les besoins de l'application évoluent.

**Migration existante :** `database/migrations/2026_03_06_153708_create_permission_tables.php`

---

## Points d'attention

| Point                         | État actuel                                                    |
| ----------------------------- | -------------------------------------------------------------- |
| Enforcement backend des rôles | Absent — contrôles côté frontend uniquement                    |
| Spatie Permission             | Installé mais non connecté au modèle `User`                    |
| Rôle par défaut               | `agent`                                                        |
| Modification du rôle          | Possible via `PUT /api/v1/users/{id}` (aucune restriction API) |
| Statistiques par rôle         | Affichées dans la page `/utilisateurs` (frontend)              |
