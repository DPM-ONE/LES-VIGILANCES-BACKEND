<?php
// ============================================================
//  app/Http/Controllers/Api/V1/DistrictController.php
// ============================================================
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\DistrictResource;
use App\Models\District;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DistrictController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $districts = District::query()
            ->with('departement')
            ->when($request->departement_id, fn($q, $v) => $q->duDepartement($v))
            ->when($request->recherche,      fn($q, $v) => $q->recherche($v))
            ->orderBy('nom')
            ->get();

        return DistrictResource::collection($districts);
    }

    public function show(District $district): DistrictResource
    {
        return new DistrictResource($district->load('departement'));
    }
}