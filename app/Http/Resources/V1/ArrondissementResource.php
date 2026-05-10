<?php
// ============================================================
//  app/Http/Resources/V1/ArrondissementResource.php
// ============================================================
namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ArrondissementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'numero' => $this->numero,
            'commune' => new CommuneResource($this->whenLoaded('commune')),
        ];
    }
}