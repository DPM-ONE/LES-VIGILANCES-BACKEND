<?php
// ============================================================
//  app/Http/Controllers/Api/V1/CommuneController.php
// ============================================================
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ArrondissementResource;
use App\Http\Resources\V1\CommuneResource;
use App\Models\Commune;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CommuneController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $communes = Commune::query()
            ->with('departement')
            ->when($request->departement_id, fn($q, $v) => $q->duDepartement($v))
            ->when($request->recherche,      fn($q, $v) => $q->recherche($v))
            ->orderBy('nom')
            ->get();

        return CommuneResource::collection($communes);
    }

    public function show(Commune $commune): CommuneResource
    {
        return new CommuneResource($commune->load('departement', 'arrondissements'));
    }

    public function arrondissements(Commune $commune): AnonymousResourceCollection
    {
        return ArrondissementResource::collection(
            $commune->arrondissements()->ordonnes()->get()
        );
    }
}