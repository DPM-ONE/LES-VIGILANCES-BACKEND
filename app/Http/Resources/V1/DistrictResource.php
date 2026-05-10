<?php
// ============================================================
//  app/Http/Resources/V1/DistrictResource.php
// ============================================================
namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DistrictResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'chef_lieu' => $this->chef_lieu,
            'departement' => new DepartementResource($this->whenLoaded('departement')),
        ];
    }
}