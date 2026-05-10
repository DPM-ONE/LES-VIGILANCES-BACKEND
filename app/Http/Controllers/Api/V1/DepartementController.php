<?php
// ============================================================
//  app/Http/Controllers/Api/V1/DepartementController.php
// ============================================================
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\CommuneResource;
use App\Http\Resources\V1\DepartementResource;
use App\Http\Resources\V1\DistrictResource;
use App\Models\Departement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DepartementController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $departements = Departement::query()
            ->when($request->recherche, fn($q, $v) => $q->recherche($v))
            ->orderBy('nom')
            ->get();

        return DepartementResource::collection($departements);
    }

    public function show(Departement $departement): DepartementResource
    {
        return new DepartementResource(
            $departement->load('districts', 'communes')
        );
    }

    public function districts(Departement $departement): AnonymousResourceCollection
    {
        return DistrictResource::collection(
            $departement->districts()->orderBy('nom')->get()
        );
    }

    public function communes(Departement $departement): AnonymousResourceCollection
    {
        return CommuneResource::collection(
            $departement->communes()->orderBy('nom')->get()
        );
    }
}