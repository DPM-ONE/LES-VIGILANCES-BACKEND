<?php
// ============================================================
//  app/Http/Requests/V1/StoreNotificateurRequest.php
// ============================================================
namespace App\Http\Requests\V1;

use App\Enums\ProfessionEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreNotificateurRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'nom'             => ['required', 'string', 'max:100'],
            'prenom'          => ['required', 'string', 'max:100'],
            'profession'      => ['required', Rule::enum(ProfessionEnum::class)],
            'specialite'      => [
                'nullable',
                'string',
                'max:100',
                // Spécialité autorisée uniquement si médecin
                Rule::prohibitedIf($this->input('profession') !== ProfessionEnum::Medecin->value),
            ],
            'telephone'       => ['nullable', 'string', 'max:20'],
            'email'           => ['nullable', 'email', 'max:150'],
            'lieu_exercice'   => ['nullable', 'string', 'max:200'],
            'photo'           => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'centre_sante_id' => ['nullable', 'integer', 'exists:centres_sante,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'nom.required'        => 'Le nom du notificateur est obligatoire.',
            'prenom.required'     => 'Le prénom du notificateur est obligatoire.',
            'profession.required' => 'La profession est obligatoire.',
            'profession.enum'     => 'Profession invalide.',
            'email.email'         => 'L\'adresse email n\'est pas valide.',
            'centre_sante_id.exists' => 'Ce centre de santé n\'existe pas.',
            'specialite.prohibited'  => 'La spécialité ne peut être renseignée que pour un médecin.',
        ];
    }
}
