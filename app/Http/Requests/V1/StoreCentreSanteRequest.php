<?php
// ============================================================
//  app/Http/Requests/V1/StoreCentreSanteRequest.php
// ============================================================
namespace App\Http\Requests\V1;

use App\Enums\TypeCentreEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCentreSanteRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'nom'               => ['required', 'string', 'max:150'],
            'type_centre'       => ['required', Rule::enum(TypeCentreEnum::class)],
            'ville'             => ['nullable', 'string', 'max:100'],
            'telephone'         => ['nullable', 'string', 'max:20'],

            // Une seule localisation à la fois
            'district_id'       => [
                'nullable',
                'integer',
                'exists:districts,id',
                Rule::prohibitedIf(
                    $this->filled('commune_id') || $this->filled('arrondissement_id')
                ),
            ],
            'commune_id'        => [
                'nullable',
                'integer',
                'exists:communes,id',
                Rule::prohibitedIf(
                    $this->filled('district_id') || $this->filled('arrondissement_id')
                ),
            ],
            'arrondissement_id' => [
                'nullable',
                'integer',
                'exists:arrondissements,id',
                Rule::prohibitedIf(
                    $this->filled('district_id') || $this->filled('commune_id')
                ),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required'         => 'Le nom du centre de santé est obligatoire.',
            'type_centre.required' => 'Le type de centre est obligatoire.',
            'type_centre.enum'     => 'Le type doit être : public, privé ou campagne de masse.',
            'district_id.exists'   => 'Ce district n\'existe pas.',
            'commune_id.exists'    => 'Cette commune n\'existe pas.',
            'arrondissement_id.exists' => 'Cet arrondissement n\'existe pas.',
            'district_id.prohibited'   => 'Vous ne pouvez pas combiner district avec commune ou arrondissement.',
            'commune_id.prohibited'    => 'Vous ne pouvez pas combiner commune avec district ou arrondissement.',
            'arrondissement_id.prohibited' => 'Vous ne pouvez pas combiner arrondissement avec district ou commune.',
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Au moins une localisation doit être renseignée
            if (! $this->filled('district_id')
                && ! $this->filled('commune_id')
                && ! $this->filled('arrondissement_id')
            ) {
                $validator->errors()->add(
                    'localisation',
                    'Le centre doit être rattaché à un district, une commune ou un arrondissement.'
                );
            }
        });
    }
}
