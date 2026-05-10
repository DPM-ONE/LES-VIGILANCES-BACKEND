<?php

namespace App\Policies;

use App\Models\FicheNotification;
use App\Models\User;

class FicheNotificationPolicy
{
    /** super_admin et validateur peuvent tout faire.
     *  Un agent ne peut modifier/supprimer que ses propres fiches. */
    private function isOwner(User $user, FicheNotification $fiche): bool
    {
        return $user->notificateur_id !== null
            && $user->notificateur_id === $fiche->notificateur_id;
    }

    public function update(User $user, FicheNotification $fiche): bool
    {
        if (in_array($user->role, ['super_admin', 'validateur'])) return true;
        return $this->isOwner($user, $fiche);
    }

    public function delete(User $user, FicheNotification $fiche): bool
    {
        if (in_array($user->role, ['super_admin', 'validateur'])) return true;
        return $this->isOwner($user, $fiche);
    }
}
