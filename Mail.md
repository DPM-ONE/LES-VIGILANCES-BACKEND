# Système d'envoi d'emails — Les Vigilances DPM

## Configuration SMTP

| Paramètre | Valeur |
|-----------|--------|
| Fournisseur | Gmail (SMTP) |
| Hôte | `smtp.gmail.com` |
| Port | `587` |
| Chiffrement | TLS |
| Expéditeur | `infodpmcongo@gmail.com` |
| Authentification | Google App Password (mot de passe d'application) |

La configuration complète se trouve dans `.env` (`MAIL_*`).

---

## Architecture

```
Action utilisateur (frontend)
        │
        ▼
API Laravel → FicheNotificationController::transitionnerStatut()
        │
        ├─ Mise à jour du statut en base de données
        │
        └─ envoyerEmail($fiche, $nouveauStatut)
                │
                ├─ Soumise  → FicheSoumiseMail   → emails/fiche_soumise.blade.php
                ├─ Validée  → FicheValideeMail   → emails/fiche_validee.blade.php
                └─ Rejetée  → FicheRejetéeMail   → emails/fiche_rejetee.blade.php
```

L'envoi est **synchrone** : il se produit pendant la requête HTTP, avant que la réponse ne soit renvoyée au frontend.

---

## Déclencheurs et destinataires

### 1. Soumission (brouillon → soumise)

- **Qui déclenche** : le notificateur, depuis la liste des fiches (bouton envoi) ou le tiroir de détail
- **Qui reçoit** : tous les utilisateurs avec le rôle `validateur` ou `super_admin` qui ont un email renseigné
- **Mode d'envoi** : un email **individuel et personnalisé** par destinataire (boucle `foreach`)
- **Sujet** : `[Les Vigilances] Nouvelle fiche soumise — {code_fiche}`
- **Contenu** : salutation avec le nom du destinataire, détails de la fiche, bouton de connexion

```php
foreach ($destinataires as $user) {
    Mail::to($user->email)->send(new FicheSoumiseMail($fiche, $user->name));
}
```

> Un email par destinataire (et non un seul email groupé) pour permettre la personnalisation du nom.

---

### 2. Validation (en_cours → validée)

- **Qui déclenche** : un validateur ou super_admin, depuis le tiroir de détail
- **Qui reçoit** : le notificateur qui a créé la fiche (`$fiche->notificateur->email`)
- **Mode d'envoi** : un seul email
- **Sujet** : `[Les Vigilances] Fiche validée — {code_fiche}`
- **Contenu** : confirmation de validation, détails de la fiche, bouton de connexion vers `/login?redirect=/fiches`

```php
Mail::to($email)->send(new FicheValideeMail($fiche));
```

---

### 3. Rejet (soumise|en_cours → rejetée)

- **Qui déclenche** : un validateur ou super_admin, depuis le tiroir de détail
- **Qui reçoit** : le notificateur qui a créé la fiche (`$fiche->notificateur->email`)
- **Mode d'envoi** : un seul email
- **Sujet** : `[Les Vigilances] Fiche rejetée — {code_fiche}`
- **Contenu** : notification de rejet avec invitation à corriger, bouton de connexion vers `/login?redirect=/fiches`

```php
Mail::to($email)->send(new FicheRejetéeMail($fiche));
```

---

### Actions sans email

Les transitions suivantes ne déclenchent **aucun email** :

| Transition | Raison |
|-----------|--------|
| brouillon → en_cours (prise en charge) | Étape interne à l'équipe DPM |
| en_cours → brouillon (renvoi) | Étape interne, le notificateur sera notifié lors du rejet |
| validée → archivée | Archivage administratif |

---

## Classes Mailable

| Classe | Fichier | Paramètres |
|--------|---------|------------|
| `FicheSoumiseMail` | `app/Mail/FicheSoumiseMail.php` | `$fiche`, `$nomDestinataire` |
| `FicheValideeMail` | `app/Mail/FicheValideeMail.php` | `$fiche` |
| `FicheRejetéeMail` | `app/Mail/FicheRejetéeMail.php` | `$fiche` |

Les propriétés `public` du constructeur sont automatiquement disponibles dans le template Blade correspondant.

---

## Templates Blade

Situés dans `resources/views/emails/` :

| Template | Email concerné |
|----------|---------------|
| `fiche_soumise.blade.php` | Notification aux validateurs |
| `fiche_validee.blade.php` | Confirmation au notificateur |
| `fiche_rejetee.blade.php` | Rejet au notificateur |

### Structure commune de chaque template

```
┌─────────────────────────────────────┐
│  En-tête vert DPM                   │  Identité visuelle
├─────────────────────────────────────┤
│  Bandeau statut coloré              │  Amber / Vert / Rouge selon l'action
├─────────────────────────────────────┤
│  Salutation + texte                 │  "Bonjour [nom],"
│  Tableau récapitulatif de la fiche  │  Code, type, événement, date
│  Bouton CTA                         │  → /login?redirect=/fiches
├─────────────────────────────────────┤
│  Pied de page                       │  Mention légale automatique
└─────────────────────────────────────┘
```

### Bouton CTA (call-to-action)

Le bouton redirige vers `/login?redirect=/fiches` et non directement vers `/fiches`. Cela garantit que l'utilisateur passe par la page de connexion s'il n'est pas authentifié, puis est automatiquement redirigé vers la liste des fiches après login.

---

## Gestion des erreurs

L'envoi d'email est encapsulé dans un `try/catch` dans le contrôleur :

```php
try {
    $this->envoyerEmail($fiche, $nouveauStatut);
} catch (\Throwable $e) {
    Log::warning('Email non envoyé après transition statut', [
        'fiche'  => $fiche->code_fiche,
        'statut' => $nouveauStatut->value,
        'error'  => $e->getMessage(),
    ]);
}
```

Un échec d'envoi email **ne bloque pas** la transition de statut de la fiche. L'erreur est simplement journalisée dans les logs Laravel.

---

## Point d'attention — Performance

L'envoi est actuellement **synchrone** : si 10 validateurs existent, 10 connexions SMTP sont ouvertes séquentiellement pendant la même requête HTTP. Pour une meilleure performance en production, il est recommandé d'activer les **queues Laravel** en faisant implémenter `ShouldQueue` aux classes Mailable. Cela déplacerait l'envoi en arrière-plan sans impacter le temps de réponse de l'API.
