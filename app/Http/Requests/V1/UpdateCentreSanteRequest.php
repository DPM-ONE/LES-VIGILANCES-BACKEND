<?php
// ============================================================
//  app/Http/Requests/V1/UpdateCentreSanteRequest.php
// ============================================================
namespace App\Http\Requests\V1;

use App\Enums\TypeCentreEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCentreSanteRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'nom'               => ['sometimes', 'string', 'max:150'],
            'type_centre'       => ['sometimes', Rule::enum(TypeCentreEnum::class)],
            'ville'             => ['nullable', 'string', 'max:100'],
            'telephone'         => ['nullable', 'string', 'max:20'],
            'district_id'       => ['nullable', 'integer', 'exists:districts,id'],
            'commune_id'        => ['nullable', 'integer', 'exists:communes,id'],
            'arrondissement_id' => ['nullable', 'integer', 'exists:arrondissements,id'],
        ];
    }
}
