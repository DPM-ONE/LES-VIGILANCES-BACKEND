<?php
// ============================================================
//  app/Http/Requests/V1/UpdateNotificateurRequest.php
// ============================================================
namespace App\Http\Requests\V1;

use App\Enums\ProfessionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateNotificateurRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'nom'             => ['sometimes', 'string', 'max:100'],
            'prenom'          => ['sometimes', 'string', 'max:100'],
            'profession'      => ['sometimes', Rule::enum(ProfessionEnum::class)],
            'specialite'      => ['nullable', 'string', 'max:100'],
            'telephone'       => ['nullable', 'string', 'max:20'],
            'email'           => ['nullable', 'email', 'max:150'],
            'lieu_exercice'   => ['nullable', 'string', 'max:200'],
            'photo'           => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'centre_sante_id' => ['nullable', 'integer', 'exists:centres_sante,id'],
        ];
    }
}