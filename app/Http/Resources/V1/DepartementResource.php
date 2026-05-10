<?php
// ============================================================
//  app/Http/Resources/V1/DepartementResource.php
// ============================================================
namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DepartementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'chef_lieu' => $this->chef_lieu,
            'code' => $this->code,

            // Relations chargées à la demande
            'districts' => DistrictResource::collection($this->whenLoaded('districts')),
            'communes' => CommuneResource::collection($this->whenLoaded('communes')),
        ];
    }
}