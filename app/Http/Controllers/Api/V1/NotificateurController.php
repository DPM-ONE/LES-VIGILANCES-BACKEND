<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\NotificateurResource;
use App\Http\Requests\V1\StoreNotificateurRequest;
use App\Http\Requests\V1\UpdateNotificateurRequest;
use App\Models\CentreSante;
use App\Models\Notificateur;
use App\Enums\ProfessionEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;

class NotificateurController extends Controller
{
    // ── LISTE paginée + filtres ───────────────────────────────
    public function index(Request $request): AnonymousResourceCollection
    {
        $notificateurs = Notificateur::query()
            ->withCount('fichesNotification')
            ->with(
                'centreSante.district.departement',
                'centreSante.commune.departement',
                'centreSante.arrondissement.commune.departement'
            )
            ->when($request->recherche, fn($q, $v) => $q->recherche($v))
            ->when($request->profession, fn($q, $v) => $q->where('profession', $v))
            ->when($request->centre_id, fn($q, $v) => $q->duCentre($v))
            ->orderBy('nom')
            ->paginate($request->get('par_page', 15));

        return NotificateurResource::collection($notificateurs);
    }

    // ── CRÉER ─────────────────────────────────────────────────
    public function store(StoreNotificateurRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('notificateurs', 'public');
        }

        $notificateur = Notificateur::create($data);

        return response()->json(
            new NotificateurResource($notificateur->load('centreSante')),
            201
        );
    }

    // ── DÉTAIL ────────────────────────────────────────────────
    public function show(Notificateur $notificateur): NotificateurResource
    {
        return new NotificateurResource(
            $notificateur->load(
                'centreSante.district.departement',
                'centreSante.commune.departement',
                'fichesNotification'
            )
        );
    }

    // ── MODIFIER ──────────────────────────────────────────────
    public function update(UpdateNotificateurRequest $request, Notificateur $notificateur): NotificateurResource
    {
        $data = $request->validated();

        if ($request->hasFile('photo')) {
            if ($notificateur->photo) {
                Storage::disk('public')->delete($notificateur->photo);
            }
            $data['photo'] = $request->file('photo')->store('notificateurs', 'public');
        }

        $notificateur->update($data);

        return new NotificateurResource($notificateur->load('centreSante'));
    }

    // ── SUPPRIMER ─────────────────────────────────────────────
    public function destroy(Notificateur $notificateur): JsonResponse
    {
        if ($notificateur->fichesNotification()->exists()) {
            return response()->json([
                'message' => 'Impossible de supprimer ce notificateur : des fiches lui sont rattachées.',
                'nb_fiches' => $notificateur->fichesNotification()->count(),
            ], 422);
        }

        if ($notificateur->photo) {
            Storage::disk('public')->delete($notificateur->photo);
        }

        $notificateur->delete();

        return response()->json(['message' => 'Notificateur supprimé.']);
    }

    // ── FICHES DU NOTIFICATEUR ────────────────────────────────
    public function fiches(Request $request, Notificateur $notificateur): AnonymousResourceCollection
    {
        $fiches = $notificateur->fichesNotification()
            ->with('produitsAdministres')
            ->when($request->statut, fn($q, $v) => $q->where('statut', $v))
            ->orderByDesc('created_at')
            ->paginate($request->get('par_page', 10));

        return \App\Http\Resources\V1\FicheNotificationResource::collection($fiches);
    }

    // ── ENUMS depuis la DB (introspection) ────────────────────
    /**
     * GET /api/v1/notificateurs/enums
     * Retourne les valeurs autorisées pour les champs enum
     * directement depuis la définition PHP (source unique de vérité)
     */
    public function enums(): JsonResponse
    {
        $professions = collect(ProfessionEnum::cases())->map(fn($case) => [
            'value' => $case->value,
            'label' => $case->label(),
            'necessite_specialite' => $case->necessiteSpecialite(),
        ]);

        // Centres de santé pour le select
        $centres = CentreSante::query()
            ->with(['district.departement', 'commune.departement', 'arrondissement.commune.departement'])
            ->orderBy('nom')
            ->get()
            ->map(fn($c) => [
                'id' => $c->id,
                'nom' => $c->nom,
                'type_centre' => $c->type_centre->value,
                'localisation' => $c->localisation_label,
            ]);

        return response()->json([
            'professions' => $professions,
            'centres' => $centres,
        ]);
    }
}