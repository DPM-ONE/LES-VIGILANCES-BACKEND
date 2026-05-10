<?php
// ============================================================
//  app/Http/Requests/V1/UpdateProduitAdministreRequest.php
// ============================================================
namespace App\Http\Requests\V1;

use App\Enums\VoieAdministrationEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProduitAdministreRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'ordre_suspicion'     => ['sometimes', 'integer', 'min:1', 'max:10'],
            'nom_produit'         => ['sometimes', 'string', 'max:200'],
            'presentation'        => ['nullable', 'string', 'max:200'],
            'est_diluant'         => ['sometimes', 'boolean'],
            'fabricant'           => ['nullable', 'string', 'max:200'],
            'numero_lot'          => ['nullable', 'string', 'max:100'],
            'dose'                => ['nullable', 'string', 'max:100'],
            'modalite_prise'      => ['nullable', 'string', 'max:150'],
            'voie_administration' => ['nullable', Rule::enum(VoieAdministrationEnum::class)],
            'site_administration' => ['nullable', 'string', 'max:100'],
            'date_debut'          => ['nullable', 'date', 'before_or_equal:today'],
            'date_arret'          => ['nullable', 'date', 'before_or_equal:today', 'after_or_equal:date_debut'],
            'motif_administration'=> ['nullable', 'string'],
        ];
    }
}