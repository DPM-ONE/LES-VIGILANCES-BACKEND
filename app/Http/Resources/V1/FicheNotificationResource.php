<?php
// ============================================================
//  app/Http/Resources/V1/FicheNotificationResource.php
// ============================================================
namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Gate;

class FicheNotificationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code_fiche' => $this->code_fiche,
            'type_vigilance' => $this->type_vigilance?->value,
            'type_vigilance_label' => $this->type_vigilance?->label(),
            'statut' => $this->statut?->value,
            'statut_label' => $this->statut?->label(),
            'transitions_autorisees' => $this->statut ? (function () use ($request) {
                // Les agents ne peuvent que soumettre leurs propres brouillons.
                // Seuls les validateurs et super_admins peuvent instruire (en_cours, validee, rejetee, etc.)
                $peutInstruire = in_array($request->user()?->role, ['validateur', 'super_admin']);
                $toutes = array_map(fn($s) => $s->value, $this->statut->transitionsAutorisees());
                return $peutInstruire
                    ? $toutes
                    : array_values(array_filter($toutes, fn($t) => $t === 'soumise'));
            })() : [],

            // ── Permissions (calculées par la Policy) ─────────
            'can_edit'   => Gate::allows('update', $this->resource),
            'can_delete' => Gate::allows('delete', $this->resource),

            // ── GPS ───────────────────────────────────────────
            'gps' => $this->latitude !== null ? [
                'latitude'       => (float) $this->latitude,
                'longitude'      => (float) $this->longitude,
                'coordonnees'    => $this->coordonnees_gps,
                'google_maps_url'=> $this->google_maps_url,
            ] : null,

            // ── BLOC A — Patient ──────────────────────────────
            'patient' => [
                'initiale_nom' => $this->patient_initiale_nom,
                'initiale_prenom' => $this->patient_initiale_prenom,
                'identite' => $this->identite_patient,
                'sexe' => $this->patient_sexe?->value,
                'sexe_label' => $this->patient_sexe?->label(),
                'age' => $this->patient_age,
                'age_unite' => $this->patient_age_unite?->value,
                'age_unite_label' => $this->patient_age_unite?->label(),
                'grossesse' => $this->patient_grossesse,
                'age_gestationnel_sa' => $this->patient_age_gestationnel_sa,
                'localite' => $this->patient_localite,
                'telephone' => $this->patient_telephone,
                'antecedents' => $this->patient_antecedents,
            ],

            // ── BLOC B — Événement ────────────────────────────
            'evenement' => [
                'libelle' => $this->evenement_libelle,
                'description' => $this->evenement_description,
                'date_apparition' => $this->evenement_date_apparition?->toDateString(),
                'delai_valeur' => $this->evenement_delai_valeur,
                'delai_unite' => $this->evenement_delai_unite?->value,
                'delai_formate' => $this->delai_formatte,
                'diagnostics_differentiels' => $this->diagnostics_differentiels,
            ],

            // ── BLOC C — Conduite adoptée ─────────────────────
            'conduite' => [
                'arret_produit' => $this->conduite_arret_produit,
                'reduction_dose' => $this->conduite_reduction_dose,
                'traitement_correcteur' => $this->conduite_traitement_correcteur,
                'traitement_detail' => $this->conduite_traitement_detail,
                'hospitalisation' => $this->conduite_hospitalisation,
                'prolongation_hospit' => $this->conduite_prolongation_hospit,
            ],

            // ── BLOC D — Évaluation ───────────────────────────
            'evaluation' => [
                'date' => $this->evaluation_date?->toDateString(),
                'outcome' => $this->evaluation_outcome?->value,
                'outcome_label' => $this->evaluation_outcome?->label(),
                'est_grave' => $this->est_grave,
            ],

            // ── BLOC E — Contexte ─────────────────────────────
            'contexte' => [
                'type_prescription' => $this->type_prescription?->value,
                'type_prescription_label' => $this->type_prescription?->label(),
                'type_centre' => $this->type_centre?->value,
                'type_centre_label' => $this->type_centre?->label(),
                'strategie_vaccinale' => $this->strategie_vaccinale?->value,
                'strategie_vaccinale_label' => $this->strategie_vaccinale?->label(),
                'strategie_vaccinale_detail' => $this->strategie_vaccinale_detail,
            ],

            // ── BLOC F — Plante médicinale ────────────────────
            'plante' => $this->plante_impliquee ? [
                'impliquee' => true,
                'nom' => $this->plante_nom,
                'partie_quantite' => $this->plante_partie_quantite,
                'mode_preparation' => $this->plante_mode_preparation?->value,
                'mode_label' => $this->plante_mode_preparation?->label(),
                'preparation_detail' => $this->plante_preparation_detail,
                'description' => $this->plante_description,
            ] : ['impliquee' => false],

            // ── BLOC G — Rechallenge / Dechallenge ───────────
            'imputabilite' => [
                'rechallenge_readministration' => $this->rechallenge_readministration,
                'rechallenge_reapparition_ei' => $this->rechallenge_reapparition_ei,
                'rechallenge_positif' => $this->rechallenge_positif,
                'dechallenge_arret_diminution' => $this->dechallenge_arret_diminution,
                'dechallenge_disparition_ei' => $this->dechallenge_disparition_ei,
                'dechallenge_positif' => $this->dechallenge_positif,
                'description_imputabilite' => $this->description_imputabilite,
            ],

            // ── Relations ─────────────────────────────────────
            'notificateur' => new NotificateurResource($this->whenLoaded('notificateur')),
            'produits_administres' => ProduitAdministreResource::collection(
                $this->whenLoaded('produitsAdministres')
            ),

            // ── Métadonnées ───────────────────────────────────
            'created_at' => $this->created_at?->toDateTimeString(),
            'updated_at' => $this->updated_at?->toDateTimeString(),
        ];
    }
}
