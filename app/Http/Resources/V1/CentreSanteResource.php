<?php
// ── À REMPLACER dans app/Http/Resources/V1/CentreSanteResource.php ──

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CentreSanteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'type_centre' => $this->type_centre?->value,
            'type_centre_label' => $this->type_centre?->label(),
            'ville' => $this->ville,
            'telephone' => $this->telephone,
            'notificateurs_count' => $this->notificateurs_count ?? 0,

            // Localisation exclusive
            'district' => new DistrictResource($this->whenLoaded('district')),
            'commune' => new CommuneResource($this->whenLoaded('commune')),
            'arrondissement' => new ArrondissementResource($this->whenLoaded('arrondissement')),

            // Accesseur calculé
            'localisation' => $this->localisation_label,

            // FK brutes (pour le formulaire d'édition)
            'district_id' => $this->district_id,
            'commune_id' => $this->commune_id,
            'arrondissement_id' => $this->arrondissement_id,

            // Notificateurs (chargés à la demande)
            'notificateurs' => NotificateurResource::collection($this->whenLoaded('notificateurs')),

            'created_at' => $this->created_at?->toDateTimeString(),
        ];
    }
}