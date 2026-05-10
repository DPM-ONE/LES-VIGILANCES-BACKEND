<?php
// ============================================================
//  app/Http/Resources/V1/ProduitAdministreResource.php
// ============================================================
namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProduitAdministreResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fiche_id' => $this->fiche_id,
            'ordre_suspicion' => $this->ordre_suspicion,
            'est_suspect_principal' => $this->est_suspect_principal,
            'est_diluant' => $this->est_diluant,

            // Identification
            'nom_produit' => $this->nom_produit,
            'nom_complet' => $this->nom_complet,
            'presentation' => $this->presentation,
            'fabricant' => $this->fabricant,
            'numero_lot' => $this->numero_lot,

            // Posologie
            'dose' => $this->dose,
            'modalite_prise' => $this->modalite_prise,
            'voie_administration' => $this->voie_administration?->value,
            'voie_label' => $this->voie_administration?->label(),
            'site_administration' => $this->site_administration,

            // Temporalité
            'date_debut' => $this->date_debut?->toDateString(),
            'date_arret' => $this->date_arret?->toDateString(),
            'duree_exposition' => $this->duree_exposition,

            // Indication
            'motif_administration' => $this->motif_administration,
        ];
    }
}