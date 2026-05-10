<?php
// ============================================================
//  app/Http/Controllers/Api/V1/ArrondissementController.php
// ============================================================
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ArrondissementResource;
use App\Models\Arrondissement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ArrondissementController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $arrondissements = Arrondissement::query()
            ->with('commune.departement')
            ->when($request->commune_id, fn($q, $v) => $q->deLaCommune($v))
            ->ordonnes()
            ->get();

        return ArrondissementResource::collection($arrondissements);
    }

    public function show(Arrondissement $arrondissement): ArrondissementResource
    {
        return new ArrondissementResource(
            $arrondissement->load('commune.departement')
        );
    }
}