<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\CentreSanteResource;
use App\Http\Requests\V1\StoreCentreSanteRequest;
use App\Http\Requests\V1\UpdateCentreSanteRequest;
use App\Models\Arrondissement;
use App\Models\CentreSante;
use App\Models\Commune;
use App\Models\Departement;
use App\Models\District;
use App\Enums\TypeCentreEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CentreSanteController extends Controller
{
    // ── LISTE ─────────────────────────────────────────────────
    public function index(Request $request): AnonymousResourceCollection
    {
        $centres = CentreSante::query()
            ->withCount('notificateurs')
            ->with([
                'district.departement',
                'commune.departement',
                'arrondissement.commune.departement',
            ])
            ->when($request->recherche, fn($q, $v) => $q->recherche($v))
            ->when($request->type_centre, fn($q, $v) => $q->where('type_centre', $v))
            ->when(
                $request->departement_id,
                fn($q, $v) => $q->whereHas('district', fn($d) => $d->where('departement_id', $v))
                    ->orWhereHas('commune', fn($c) => $c->where('departement_id', $v))
                    ->orWhereHas('arrondissement.commune', fn($c) => $c->where('departement_id', $v))
            )
            ->orderBy('nom')
            ->paginate($request->get('par_page', 15));

        return CentreSanteResource::collection($centres);
    }

    // ── CRÉER ─────────────────────────────────────────────────
    public function store(StoreCentreSanteRequest $request): JsonResponse
    {
        $centre = CentreSante::create($request->validated());

        return response()->json(
            new CentreSanteResource($centre->load('district.departement', 'commune.departement', 'arrondissement.commune.departement')),
            201
        );
    }

    // ── DÉTAIL ────────────────────────────────────────────────
    public function show(CentreSante $centreSante): CentreSanteResource
    {
        return new CentreSanteResource(
            $centreSante->loadCount('notificateurs')
                ->load(
                    'district.departement',
                    'commune.departement',
                    'arrondissement.commune.departement',
                    'notificateurs'
                )
        );
    }

    // ── MODIFIER ──────────────────────────────────────────────
    public function update(UpdateCentreSanteRequest $request, CentreSante $centreSante): CentreSanteResource
    {
        $centreSante->update($request->validated());

        return new CentreSanteResource(
            $centreSante->load(
                'district.departement',
                'commune.departement',
                'arrondissement.commune.departement'
            )
        );
    }

    // ── SUPPRIMER ─────────────────────────────────────────────
    public function destroy(CentreSante $centreSante): JsonResponse
    {
        if ($centreSante->notificateurs()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer ce centre : des notificateurs y sont rattachés.',
                'nb_notificateurs' => $centreSante->notificateurs()->count(),
            ], 422);
        }

        $centreSante->delete();

        return response()->json(['message' => 'Centre de santé supprimé.']);
    }

    // ── ENUMS + GÉOGRAPHIE ────────────────────────────────────
    /**
     * GET /api/v1/centres-sante/enums
     * Retourne TypeCentreEnum + arborescence géographique complète
     */
    public function enums(): JsonResponse
    {
        $typesCentre = collect(TypeCentreEnum::cases())->map(fn($c) => [
            'value' => $c->value,
            'label' => $c->label(),
        ]);

        $departements = Departement::orderBy('nom')->get()->map(fn($d) => [
            'id' => $d->id,
            'nom' => $d->nom,
            'code' => $d->code,
            'chef_lieu' => $d->chef_lieu,
        ]);

        $districts = District::orderBy('nom')->get()->map(fn($d) => [
            'id' => $d->id,
            'nom' => $d->nom,
            'departement_id' => $d->departement_id,
        ]);

        $communes = Commune::orderBy('nom')->get()->map(fn($c) => [
            'id' => $c->id,
            'nom' => $c->nom,
            'departement_id' => $c->departement_id,
        ]);

        $arrondissements = Arrondissement::orderBy('numero')->orderBy('nom')->get()->map(fn($a) => [
            'id' => $a->id,
            'nom' => $a->nom,
            'numero' => $a->numero,
            'commune_id' => $a->commune_id,
        ]);

        return response()->json([
            'types_centre' => $typesCentre,
            'departements' => $departements,
            'districts' => $districts,
            'communes' => $communes,
            'arrondissements' => $arrondissements,
        ]);
    }
}