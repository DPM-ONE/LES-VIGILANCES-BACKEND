<?php
// ============================================================
//  app/Http/Requests/V1/UpdateFicheNotificationRequest.php
//  Mise à jour partielle — same rules mais tout en 'sometimes'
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

class UpdateFicheNotificationRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        $isMapi = $this->input('type_vigilance') === TypeVigilanceEnum::MAPI->value;
        $hasGrossesse = $this->boolean('patient_grossesse');
        $hasPlante = $this->boolean('plante_impliquee');

        return [
            // code_fiche : verrouillé après création — ignoré en mise à jour
            'type_vigilance'  => ['sometimes', Rule::enum(TypeVigilanceEnum::class)],
            'notificateur_id' => ['sometimes', 'integer', 'exists:notificateurs,id'],
            'latitude'        => ['nullable', 'numeric', 'between:-90,90'],
            'longitude'       => ['nullable', 'numeric', 'between:-180,180'],

            // Bloc A
            'patient_initiale_nom'        => ['nullable', 'string', 'size:1', 'alpha'],
            'patient_initiale_prenom'     => ['nullable', 'string', 'size:1', 'alpha'],
            'patient_sexe'                => ['sometimes', Rule::enum(SexeEnum::class)],
            'patient_age'                 => ['nullable', 'integer', 'min:0', 'max:120'],
            'patient_age_unite'           => ['sometimes', Rule::enum(AgeUniteEnum::class)],
            'patient_grossesse'           => ['sometimes', 'boolean'],
            'patient_age_gestationnel_sa' => [
                'nullable', 'integer', 'min:1', 'max:42',
                Rule::prohibitedIf(! $hasGrossesse),
            ],
            'patient_localite'    => ['nullable', 'string', 'max:150'],
            'patient_telephone'   => ['nullable', 'string', 'max:20'],
            'patient_antecedents' => ['nullable', 'string'],

            // Bloc B
            'evenement_libelle'         => ['nullable', 'string', 'max:300'],
            'evenement_description'     => ['nullable', 'string'],
            'evenement_date_apparition' => ['nullable', 'date', 'before_or_equal:today'],
            'evenement_delai_valeur'    => ['nullable', 'integer', 'min:1'],
            'evenement_delai_unite'     => ['nullable', Rule::enum(DelaiUniteEnum::class)],
            'diagnostics_differentiels' => ['nullable', 'string'],

            // Bloc C
            'conduite_arret_produit'         => ['sometimes', 'boolean'],
            'conduite_reduction_dose'        => ['sometimes', 'boolean'],
            'conduite_traitement_correcteur' => ['sometimes', 'boolean'],
            'conduite_traitement_detail'     => ['nullable', 'string'],
            'conduite_hospitalisation'       => ['sometimes', 'boolean'],
            'conduite_prolongation_hospit'   => ['sometimes', 'boolean'],

            // Bloc D
            'evaluation_date'    => ['nullable', 'date', 'before_or_equal:today'],
            'evaluation_outcome' => ['nullable', Rule::enum(OutcomeEnum::class)],

            // Bloc E
            'type_prescription'          => ['nullable', Rule::enum(TypePrescriptionEnum::class)],
            'type_centre'                => ['nullable', Rule::enum(TypeCentreEnum::class)],
            'strategie_vaccinale'        => [
                'nullable',
                Rule::enum(StrategieVaccinaleEnum::class),
                Rule::prohibitedIf(! $isMapi),
            ],
            'strategie_vaccinale_detail' => ['nullable', 'string', 'max:200'],

            // Bloc F
            'plante_impliquee'           => ['sometimes', 'boolean'],
            'plante_nom'                 => ['nullable', 'string', 'max:200'],
            'plante_partie_quantite'     => ['nullable', 'string', 'max:200'],
            'plante_mode_preparation'    => [
                'nullable',
                Rule::enum(ModePlanteEnum::class),
                Rule::prohibitedIf(! $hasPlante),
            ],
            'plante_preparation_detail'  => ['nullable', 'string', 'max:200'],
            'plante_description'         => ['nullable', 'string'],

            // Bloc G
            'rechallenge_readministration' => ['nullable', 'boolean'],
            'rechallenge_reapparition_ei'  => ['nullable', 'boolean'],
            'dechallenge_arret_diminution' => ['nullable', 'boolean'],
            'dechallenge_disparition_ei'   => ['nullable', 'boolean'],
            'description_imputabilite'     => ['nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {

            if ($this->boolean('patient_grossesse')
                && $this->input('patient_sexe') === SexeEnum::Masculin->value
            ) {
                $validator->errors()->add(
                    'patient_grossesse',
                    'Un patient de sexe masculin ne peut pas être enceinte.'
                );
            }

            if ($this->filled('evaluation_date')
                && $this->filled('evenement_date_apparition')
                && $this->input('evaluation_date') < $this->input('evenement_date_apparition')
            ) {
                $validator->errors()->add(
                    'evaluation_date',
                    'La date d\'évaluation ne peut pas être antérieure à la date d\'apparition.'
                );
            }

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