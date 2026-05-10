<?php
// ============================================================
//  app/Http/Resources/V1/CommuneResource.php
// ============================================================
namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CommuneResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'departement' => new DepartementResource($this->whenLoaded('departement')),
            'arrondissements' => ArrondissementResource::collection($this->whenLoaded('arrondissements')),
        ];
    }
}