<?php

// ============================================================
//  app/Http/Requests/V1/StoreFicheNotificationRequest.php
//  Règles de validation reproduisant fidèlement la fiche papier
// ============================================================

namespace App\Http\Requests\V1;

use App\Enums\AgeUniteEnum;
use App\Enums\DelaiUniteEnum;
use App\Enums\ModePlanteEnum;
use App\Enums\OutcomeEnum;
use App\Enums\SexeEnum;
use App\Enums\StrategieVaccinaleEnum;
use App\Enums\TypeCentreEnum;
use App\Enums\TypePrescriptionEnum;
use App\Enums\TypeVigilanceEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreFicheNotificationRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isMapi = $this->input('type_vigilance') === TypeVigilanceEnum::MAPI->value;
        $hasGrossesse = $this->boolean('patient_grossesse');
        $hasTraitementCorrecteur = $this->boolean('conduite_traitement_correcteur');
        $hasPlante = $this->boolean('plante_impliquee');
        $hasStrategieAutre = $this->input('strategie_vaccinale') === StrategieVaccinaleEnum::Autre->value;
        $hasPlanteAutre = $this->input('plante_mode_preparation') === ModePlanteEnum::Autre->value;

        return [

            // ── IDENTIFIANT & TYPE ────────────────────────────────
            'code_fiche'        => [
                'required',
                'string',
                'max:30',
                'unique:fiches_notification,code_fiche',
                // Format : DEP/DIST/CTR/TYPE/PVyy/NUM
                'regex:/^[A-Z]{2,5}\/\d{3}\/\d{3}\/(EIM|MAPI)\/PV\d{2}\/\d{4}$/',
            ],
            'type_vigilance'    => ['required', Rule::enum(TypeVigilanceEnum::class)],
            'notificateur_id'   => ['required', 'integer', 'exists:notificateurs,id'],
            'latitude'          => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'         => ['nullable', 'numeric', 'between:-180,180'],

            // ── BLOC A — PATIENT ──────────────────────────────────
            'patient_initiale_nom'    => ['nullable', 'string', 'size:1', 'alpha'],
            'patient_initiale_prenom' => ['nullable', 'string', 'size:1', 'alpha'],
            'patient_sexe'            => ['required', Rule::enum(SexeEnum::class)],
            'patient_age'             => ['nullable', 'integer', 'min:0', 'max:120'],
            'patient_age_unite'       => ['required', Rule::enum(AgeUniteEnum::class)],
            'patient_grossesse'       => ['required', 'boolean'],

            // Règle métier : âge gestationnel requis si grossesse cochée
            'patient_age_gestationnel_sa' => [
                $hasGrossesse ? 'required' : 'nullable',
                'integer',
                'min:1',
                'max:42',
                // Ne peut être renseigné que si grossesse = true
                Rule::prohibitedIf(! $hasGrossesse),
            ],

            'patient_localite'    => ['nullable', 'string', 'max:150'],
            'patient_telephone'   => ['nullable', 'string', 'max:20'],
            'patient_antecedents' => ['nullable', 'string'],

            // ── BLOC B — ÉVÉNEMENT ────────────────────────────────
            'evenement_libelle'           => ['nullable', 'string', 'max:300'],
            'evenement_description'       => ['nullable', 'string'],
            'evenement_date_apparition'   => ['nullable', 'date', 'before_or_equal:today'],
            'evenement_delai_valeur'      => ['nullable', 'integer', 'min:1', 'max:9999'],

            // Règle métier : unité requise si valeur renseignée
            'evenement_delai_unite'       => [
                $this->filled('evenement_delai_valeur') ? 'required' : 'nullable',
                Rule::enum(DelaiUniteEnum::class),
            ],
            'diagnostics_differentiels'   => ['nullable', 'string'],

            // ── BLOC C — CONDUITE ADOPTÉE ─────────────────────────
            'conduite_arret_produit'         => ['required', 'boolean'],
            'conduite_reduction_dose'        => ['required', 'boolean'],
            'conduite_traitement_correcteur' => ['required', 'boolean'],

            // Règle métier : détail requis si traitement correcteur coché
            'conduite_traitement_detail'     => [
                $hasTraitementCorrecteur ? 'required' : 'nullable',
                'string',
            ],
            'conduite_hospitalisation'       => ['required', 'boolean'],
            'conduite_prolongation_hospit'   => ['required', 'boolean'],

            // ── BLOC D — ÉVALUATION ───────────────────────────────
            'evaluation_date'    => ['nullable', 'date', 'before_or_equal:today'],
            'evaluation_outcome' => ['nullable', Rule::enum(OutcomeEnum::class)],

            // ── BLOC E — CONTEXTE ─────────────────────────────────
            'type_prescription'  => ['nullable', Rule::enum(TypePrescriptionEnum::class)],
            'type_centre'        => ['nullable', Rule::enum(TypeCentreEnum::class)],

            // Règle métier : stratégie vaccinale requise pour MAPI
            'strategie_vaccinale' => [
                $isMapi ? 'required' : 'nullable',
                Rule::enum(StrategieVaccinaleEnum::class),
                // Stratégie uniquement pertinente pour MAPI
                Rule::prohibitedIf(! $isMapi),
            ],

            // Règle métier : détail requis si stratégie = autre
            'strategie_vaccinale_detail' => [
                $hasStrategieAutre ? 'required' : 'nullable',
                'string',
                'max:200',
            ],

            // ── BLOC F — PLANTE MÉDICINALE ────────────────────────
            'plante_impliquee'       => ['required', 'boolean'],

            // Règle métier : champs plante requis si plante_impliquee = true
            'plante_nom'             => [
                $hasPlante ? 'required' : 'nullable',
                'string',
                'max:200',
            ],
            'plante_partie_quantite' => ['nullable', 'string', 'max:200'],
            'plante_mode_preparation'=> [
                $hasPlante ? 'required' : 'nullable',
                Rule::enum(ModePlanteEnum::class),
                Rule::prohibitedIf(! $hasPlante),
            ],

            // Règle métier : détail requis si mode = autre
            'plante_preparation_detail' => [
                $hasPlanteAutre ? 'required' : 'nullable',
                'string',
                'max:200',
            ],
            'plante_description'     => ['nullable', 'string'],

            // ── BLOC G — RECHALLENGE / DECHALLENGE ───────────────
            // NULL = non renseigné (acceptable), true/false = réponse donnée
            'rechallenge_readministration' => ['nullable', 'boolean'],
            'rechallenge_reapparition_ei'  => [
                'nullable',
                'boolean',
                // Ne peut être renseigné que si readministration renseignée
                Rule::prohibitedIf(is_null($this->input('rechallenge_readministration'))),
            ],
            'dechallenge_arret_diminution' => ['nullable', 'boolean'],
            'dechallenge_disparition_ei'   => [
                'nullable',
                'boolean',
                Rule::prohibitedIf(is_null($this->input('dechallenge_arret_diminution'))),
            ],
            'description_imputabilite' => ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            // Identifiant
            'code_fiche.required'    => 'Le code de la fiche est obligatoire.',
            'code_fiche.unique'      => 'Ce code fiche existe déjà en base.',
            'code_fiche.regex'       => 'Format invalide. Attendu : DEP/000/000/EIM|MAPI/PVaa/0000 — ex: BZV/001/012/EIM/PV26/0042.',

            // Type vigilance
            'type_vigilance.required' => 'Le type de vigilance (EIM ou MAPI) est obligatoire.',
            'type_vigilance.enum'     => 'Le type doit être EIM ou MAPI.',

            // Notificateur
            'notificateur_id.required' => 'Le notificateur est obligatoire.',
            'notificateur_id.exists'   => 'Ce notificateur n\'existe pas en base.',

            // Patient
            'patient_sexe.required'             => 'Le sexe du patient est obligatoire.',
            'patient_age_unite.required'        => 'L\'unité de l\'âge est obligatoire.',
            'patient_age.max'                   => 'L\'âge ne peut pas dépasser 120 ans.',
            'patient_age_gestationnel_sa.required'  => 'L\'âge gestationnel est requis si la grossesse est cochée.',
            'patient_age_gestationnel_sa.max'       => 'L\'âge gestationnel ne peut pas dépasser 42 semaines.',
            'patient_age_gestationnel_sa.prohibited'=> 'L\'âge gestationnel ne peut être renseigné que si grossesse = oui.',
            'patient_initiale_nom.size'    => 'L\'initiale du nom doit être une seule lettre.',
            'patient_initiale_prenom.size' => 'L\'initiale du prénom doit être une seule lettre.',
            'patient_initiale_nom.alpha'   => 'L\'initiale du nom doit être une lettre.',
            'patient_initiale_prenom.alpha'=> 'L\'initiale du prénom doit être une lettre.',

            // Événement
            'evenement_date_apparition.before_or_equal' => 'La date d\'apparition ne peut pas être dans le futur.',
            'evenement_delai_unite.required' => 'L\'unité du délai est requise si une valeur est renseignée.',
            'evenement_delai_valeur.min'     => 'Le délai doit être supérieur à 0.',

            // Conduite
            'conduite_traitement_detail.required' => 'Précisez le traitement correcteur administré.',

            // Évaluation
            'evaluation_date.before_or_equal' => 'La date d\'évaluation ne peut pas être dans le futur.',

            // Stratégie vaccinale
            'strategie_vaccinale.required'   => 'La stratégie vaccinale est obligatoire pour une fiche MAPI.',
            'strategie_vaccinale.prohibited' => 'La stratégie vaccinale n\'est applicable qu\'aux fiches MAPI.',
            'strategie_vaccinale_detail.required' => 'Précisez la stratégie vaccinale.',

            // Plante médicinale
            'plante_nom.required'              => 'Le nom de la plante est requis si une plante est impliquée.',
            'plante_mode_preparation.required' => 'Le mode de préparation est requis si une plante est impliquée.',
            'plante_mode_preparation.prohibited' => 'Le mode de préparation ne peut être renseigné que si une plante est impliquée.',
            'plante_preparation_detail.required' => 'Précisez le mode de préparation de la plante.',

            // Rechallenge
            'rechallenge_reapparition_ei.prohibited'  => 'Renseignez d\'abord si le produit a été réadministré.',
            'dechallenge_disparition_ei.prohibited'   => 'Renseignez d\'abord si le produit a été diminué ou arrêté.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {

            // Règle métier : grossesse uniquement pour une femme
            if ($this->boolean('patient_grossesse')
                && $this->input('patient_sexe') === SexeEnum::Masculin->value
            ) {
                $validator->errors()->add(
                    'patient_grossesse',
                    'Un patient de sexe masculin ne peut pas être enceinte.'
                );
            }

            // Règle métier : date évaluation doit être >= date apparition
            if ($this->filled('evaluation_date')
                && $this->filled('evenement_date_apparition')
                && $this->input('evaluation_date') < $this->input('evenement_date_apparition')
            ) {
                $validator->errors()->add(
                    'evaluation_date',
                    'La date d\'évaluation ne peut pas être antérieure à la date d\'apparition de l\'événement.'
                );
            }

            // Règle métier : prolongation hospit impossible sans hospitalisation
            if ($this->boolean('conduite_prolongation_hospit')
                && ! $this->boolean('conduite_hospitalisation')
            ) {
                $validator->errors()->add(
                    'conduite_prolongation_hospit',
                    'La prolongation d\'hospitalisation nécessite que l\'hospitalisation soit cochée.'
                );
            }
        });
    }
}