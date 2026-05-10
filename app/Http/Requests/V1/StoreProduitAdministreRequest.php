<?php
// ============================================================
//  app/Http/Requests/V1/StoreProduitAdministreRequest.php
// ============================================================
namespace App\Http\Requests\V1;

use App\Enums\VoieAdministrationEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreProduitAdministreRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'ordre_suspicion'     => ['required', 'integer', 'min:1', 'max:10'],
            'nom_produit'         => ['required', 'string', 'max:200'],
            'presentation'        => ['nullable', 'string', 'max:200'],
            'est_diluant'         => ['required', 'boolean'],
            'fabricant'           => ['nullable', 'string', 'max:200'],
            'numero_lot'          => ['nullable', 'string', 'max:100'],
            'dose'                => ['nullable', 'string', 'max:100'],
            'modalite_prise'      => ['nullable', 'string', 'max:150'],
            'voie_administration' => ['nullable', Rule::enum(VoieAdministrationEnum::class)],
            'site_administration' => ['nullable', 'string', 'max:100'],
            'date_debut'          => ['nullable', 'date', 'before_or_equal:today'],
            'date_arret'          => [
                'nullable',
                'date',
                'before_or_equal:today',
                // date_arret doit être >= date_debut
                'after_or_equal:date_debut',
            ],
            'motif_administration'=> ['nullable', 'string'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom_produit.required'       => 'Le nom du produit est obligatoire.',
            'ordre_suspicion.required'   => 'L\'ordre de suspicion est obligatoire.',
            'ordre_suspicion.min'        => 'L\'ordre de suspicion doit être au moins 1.',
            'est_diluant.required'       => 'Précisez si ce produit est un diluant.',
            'voie_administration.enum'   => 'Voie d\'administration invalide.',
            'date_debut.before_or_equal' => 'La date de début ne peut pas être dans le futur.',
            'date_arret.before_or_equal' => 'La date d\'arrêt ne peut pas être dans le futur.',
            'date_arret.after_or_equal'  => 'La date d\'arrêt doit être postérieure ou égale à la date de début.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Un diluant ne peut pas être le suspect principal (ordre 1)
            if ($this->boolean('est_diluant') && $this->input('ordre_suspicion') == 1) {
                $validator->errors()->add(
                    'est_diluant',
                    'Un diluant ne peut pas être le suspect principal (ordre de suspicion 1).'
                );
            }
        });
    }
}