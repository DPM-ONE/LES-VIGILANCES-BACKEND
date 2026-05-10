<?php

// ============================================================
//  app/Http/Controllers/Api/V1/ProduitAdministreController.php
// ============================================================

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreProduitAdministreRequest;
use App\Http\Requests\V1\UpdateProduitAdministreRequest;
use App\Http\Resources\V1\ProduitAdministreResource;
use App\Models\FicheNotification;
use App\Models\ProduitAdministre;
use App\Enums\StatutFicheEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProduitAdministreController extends Controller
{
    // ── LISTE des produits d'une fiche ────────────────────────

    public function index(int $fiche): AnonymousResourceCollection
    {
        $ficheModel = FicheNotification::findOrFail($fiche);
        return ProduitAdministreResource::collection(
            $ficheModel->produitsAdministres()->get()
        );
    }

    // ── AJOUT d'un produit à une fiche ────────────────────────

    public function store(
        StoreProduitAdministreRequest $request,
        int $fiche
    ): JsonResponse {
        $ficheModel = FicheNotification::findOrFail($fiche);
        $this->verifierFicheModifiable($ficheModel);

        $data = array_merge($request->validated(), ['fiche_id' => $ficheModel->id]);
        $produit = ProduitAdministre::create($data);

        return response()->json(
            new ProduitAdministreResource($produit),
            201
        );
    }

    // ── DÉTAIL d'un produit ───────────────────────────────────

    public function show(int $fiche, int $produit): JsonResponse
    {
        $ficheModel  = FicheNotification::findOrFail($fiche);
        $produitModel = ProduitAdministre::findOrFail($produit);
        $this->verifierAppartenance($ficheModel, $produitModel);

        return response()->json(new ProduitAdministreResource($produitModel));
    }

    // ── MISE À JOUR ───────────────────────────────────────────

    public function update(
        UpdateProduitAdministreRequest $request,
        int $fiche,
        int $produit
    ): JsonResponse {
        $ficheModel   = FicheNotification::findOrFail($fiche);
        $produitModel = ProduitAdministre::findOrFail($produit);
        $this->verifierFicheModifiable($ficheModel);
        $this->verifierAppartenance($ficheModel, $produitModel);

        $produitModel->update($request->validated());

        return response()->json(new ProduitAdministreResource($produitModel));
    }

    // ── SUPPRESSION ───────────────────────────────────────────

    public function destroy(int $fiche, int $produit): JsonResponse
    {
        $ficheModel   = FicheNotification::findOrFail($fiche);
        $produitModel = ProduitAdministre::findOrFail($produit);
        $this->verifierFicheModifiable($ficheModel);
        $this->verifierAppartenance($ficheModel, $produitModel);

        // Conserver au moins un produit par fiche
        if ($ficheModel->produitsAdministres()->count() <= 1) {
            return response()->json([
                'message' => 'Une fiche doit comporter au moins un produit.',
            ], 422);
        }

        $produitModel->delete();

        return response()->json(['message' => 'Produit supprimé.'], 200);
    }

    // ── GARDES MÉTIER PRIVÉES ─────────────────────────────────

    /** Vérifie que la fiche est encore modifiable */
    private function verifierFicheModifiable(FicheNotification $fiche): void
    {
        if (in_array($fiche->statut, [StatutFicheEnum::Validee, StatutFicheEnum::Archivee])) {
            abort(422, 'Cette fiche ne peut plus être modifiée (statut : ' . $fiche->statut->label() . ').');
        }
    }

    /** Vérifie que le produit appartient bien à la fiche */
    private function verifierAppartenance(FicheNotification $fiche, ProduitAdministre $produit): void
    {
        if ($produit->fiche_id !== $fiche->id) {
            abort(404, 'Ce produit n\'appartient pas à cette fiche.');
        }
    }
}