<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\MedicamentEssentiel;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MedicamentEssentielController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = $request->query('q', '');

        $medicaments = MedicamentEssentiel::query()
            ->when($q !== '', fn($query) => $query->where('nom', 'like', '%' . $q . '%'))
            ->orderBy('nom')
            ->limit(30)
            ->get(['id', 'nom', 'forme', 'dosage']);

        return response()->json($medicaments);
    }
}
