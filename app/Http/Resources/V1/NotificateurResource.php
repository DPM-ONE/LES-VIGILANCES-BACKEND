<?php
// ============================================================
//  app/Http/Resources/V1/NotificateurResource.php
// ============================================================
namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class NotificateurResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'prenom' => $this->prenom,
            'nom_complet' => $this->nom_complet,
            'fiches_count' => $this->fiches_notification_count ?? 0,
            'profession' => $this->profession?->value,
            'profession_label' => $this->profession?->label(),
            'specialite' => $this->specialite,
            'profession_label_complet' => $this->profession_label,
            'telephone' => $this->telephone,
            'email' => $this->email,
            'lieu_exercice' => $this->lieu_exercice,
            'photo_url'     => $this->photo_url,

            'centre_sante' => new CentreSanteResource($this->whenLoaded('centreSante')),

            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}