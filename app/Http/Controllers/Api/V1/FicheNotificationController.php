<?php

// ============================================================
//  app/Http/Controllers/Api/V1/FicheNotificationController.php
// ============================================================

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\V1\StoreFicheNotificationRequest;
use App\Http\Requests\V1\UpdateFicheNotificationRequest;
use App\Http\Resources\V1\FicheNotificationResource;
use App\Mail\FicheSoumiseMail;
use App\Mail\FicheValideeMail;
use App\Mail\FicheRejetéeMail;
use App\Models\FicheNotification;
use App\Models\User;
use App\Enums\StatutFicheEnum;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class FicheNotificationController extends Controller
{
    // ── VÉRIFICATION D'UNICITÉ DU CODE ────────────────────────
    public function checkCode(Request $request): JsonResponse
    {
        $code   = trim($request->query('code', ''));
        $exists = $code !== '' && FicheNotification::where('code_fiche', $code)->exists();
        return response()->json(['exists' => $exists, 'code' => $code]);
    }

    // ── CARTE (marqueurs GPS) ─────────────────────────────────

    public function carte(Request $request): JsonResponse
    {
        $fiches = FicheNotification::query()
            ->with(['notificateur.centreSante'])
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->when($request->type_vigilance,  fn($q, $v) => $q->where('type_vigilance', $v))
            ->when($request->statut,          fn($q, $v) => $q->where('statut', $v))
            ->when($request->centre_sante_id, fn($q, $v) => $q->whereHas(
                'notificateur', fn($q2) => $q2->where('centre_sante_id', $v)
            ))
            ->get(['id', 'code_fiche', 'type_vigilance', 'statut',
                   'latitude', 'longitude', 'evenement_libelle', 'notificateur_id']);

        return response()->json($fiches->map(fn($f) => [
            'id'                   => $f->id,
            'code_fiche'           => $f->code_fiche,
            'type_vigilance'       => $f->type_vigilance?->value,
            'type_vigilance_label' => $f->type_vigilance?->label(),
            'statut'               => $f->statut?->value,
            'statut_label'         => $f->statut?->label(),
            'latitude'             => (float) $f->latitude,
            'longitude'            => (float) $f->longitude,
            'evenement_libelle'    => $f->evenement_libelle,
            'notificateur'         => $f->notificateur ? [
                'nom_complet'      => $f->notificateur->nom_complet,
                'profession_label' => $f->notificateur->profession_label,
                'centre_sante'     => $f->notificateur->centreSante ? [
                    'id'  => $f->notificateur->centreSante->id,
                    'nom' => $f->notificateur->centreSante->nom,
                ] : null,
            ] : null,
        ]));
    }

    // ── LISTE ─────────────────────────────────────────────────

    public function index(Request $request): AnonymousResourceCollection
    {
        $fiches = FicheNotification::query()
            ->with(['notificateur.centreSante', 'produitsAdministres'])

            // Filtres métier
            ->when($request->type_vigilance,  fn($q, $v) => $q->where('type_vigilance', $v))
            ->when($request->statut,          fn($q, $v) => $q->where('statut', $v))
            ->when($request->outcome,         fn($q, $v) => $q->where('evaluation_outcome', $v))
            ->when($request->notificateur_id, fn($q, $v) => $q->where('notificateur_id', $v))
            ->when($request->recherche,       fn($q, $v) => $q->recherche($v))

            // Filtres épidémiologiques
            ->when($request->boolean('cas_graves'),       fn($q) => $q->casGraves())
            ->when($request->boolean('hospitalises'),     fn($q) => $q->hospitalises())
            ->when($request->boolean('avec_plante'),      fn($q) => $q->avecPlante())
            ->when($request->boolean('femmes_enceintes'), fn($q) => $q->femmesEnceintes())

            // Filtre par période
            ->when(
                $request->date_debut && $request->date_fin,
                fn($q) => $q->periode($request->date_debut, $request->date_fin)
            )

            ->orderByDesc('created_at')
            ->paginate($request->get('par_page', 20));

        return FicheNotificationResource::collection($fiches);
    }

    // ── CRÉATION ──────────────────────────────────────────────

    public function store(StoreFicheNotificationRequest $request): JsonResponse
    {
        $fiche = FicheNotification::create($request->validated());
        // Récupère les valeurs par défaut de la BD (ex: statut = 'brouillon')
        $fiche->refresh();

        return response()->json(
            new FicheNotificationResource(
                $fiche->load('notificateur', 'produitsAdministres')
            ),
            201
        );
    }

    // ── DÉTAIL ────────────────────────────────────────────────

    public function show(int $fiche): FicheNotificationResource
    {
        return new FicheNotificationResource(
            FicheNotification::with([
                'notificateur.centreSante',
                'produitsAdministres',
            ])->findOrFail($fiche)
        );
    }

    // ── MISE À JOUR ───────────────────────────────────────────

    public function update(UpdateFicheNotificationRequest $request, int $fiche): JsonResponse
    {
        $ficheModel = FicheNotification::findOrFail($fiche);

        $this->authorize('update', $ficheModel);

        // Une fiche validée ou archivée ne peut plus être modifiée
        if (in_array($ficheModel->statut, [StatutFicheEnum::Validee, StatutFicheEnum::Archivee])) {
            return response()->json([
                'message' => 'Cette fiche ne peut plus être modifiée (statut : ' . $ficheModel->statut->label() . ').',
            ], 422);
        }

        $ficheModel->update(Arr::except($request->validated(), ['code_fiche']));

        return response()->json(
            new FicheNotificationResource($ficheModel->load('notificateur', 'produitsAdministres'))
        );
    }

    // ── SUPPRESSION ───────────────────────────────────────────

    public function destroy(int $fiche): JsonResponse
    {
        $ficheModel = FicheNotification::findOrFail($fiche);

        $this->authorize('delete', $ficheModel);

        // Seuls les brouillons peuvent être supprimés
        if ($ficheModel->statut !== StatutFicheEnum::Brouillon) {
            return response()->json([
                'message' => 'Seules les fiches en brouillon peuvent être supprimées.',
            ], 422);
        }

        $ficheModel->delete(); // Les produits sont supprimés en cascade

        return response()->json(['message' => 'Fiche supprimée.'], 200);
    }

    // ════════════════════════════════════════════════════════
    // ACTIONS MÉTIER — TRANSITIONS DE STATUT
    // ════════════════════════════════════════════════════════

    /**
     * Soumettre une fiche (brouillon → soumise)
     */
    public function soumettre(int $fiche): JsonResponse
    {
        return $this->transitionnerStatut(FicheNotification::findOrFail($fiche), StatutFicheEnum::Soumise);
    }

    /**
     * Valider une fiche (en_cours → validee)
     */
    public function valider(int $fiche): JsonResponse
    {
        return $this->transitionnerStatut(FicheNotification::findOrFail($fiche), StatutFicheEnum::Validee);
    }

    /**
     * Rejeter une fiche (soumise|en_cours → rejetee)
     */
    public function rejeter(Request $request, int $fiche): JsonResponse
    {
        return $this->transitionnerStatut(FicheNotification::findOrFail($fiche), StatutFicheEnum::Rejetee);
    }

    /**
     * Prendre en charge une fiche (soumise → en_cours)
     */
    public function prendreEnCharge(int $fiche): JsonResponse
    {
        return $this->transitionnerStatut(FicheNotification::findOrFail($fiche), StatutFicheEnum::EnCours);
    }

    /**
     * Renvoyer en brouillon (rejetee → brouillon)
     */
    public function renvoyerBrouillon(int $fiche): JsonResponse
    {
        return $this->transitionnerStatut(FicheNotification::findOrFail($fiche), StatutFicheEnum::Brouillon);
    }

    /**
     * Archiver une fiche (validee → archivee)
     */
    public function archiver(int $fiche): JsonResponse
    {
        return $this->transitionnerStatut(FicheNotification::findOrFail($fiche), StatutFicheEnum::Archivee);
    }

    // ── MÉTHODE PRIVÉE — Transition générique ─────────────────

    private function transitionnerStatut(
        FicheNotification $fiche,
        StatutFicheEnum   $nouveauStatut
    ): JsonResponse {
        // Vérifier que la transition est autorisée
        if (! $fiche->peutTransitionnerVers($nouveauStatut)) {
            return response()->json([
                'message'           => "Transition non autorisée : {$fiche->statut->label()} → {$nouveauStatut->label()}.",
                'statut_actuel'     => $fiche->statut->value,
                'transitions_autorisees' => array_map(
                    fn($s) => $s->value,
                    $fiche->statut->transitionsAutorisees()
                ),
            ], 422);
        }

        $fiche->update(['statut' => $nouveauStatut]);

        // Envoi d'email selon le nouveau statut
        try {
            $this->envoyerEmail($fiche, $nouveauStatut);
        } catch (\Throwable $e) {
            Log::warning('Email non envoyé après transition statut', [
                'fiche'   => $fiche->code_fiche,
                'statut'  => $nouveauStatut->value,
                'error'   => $e->getMessage(),
                'trace'   => $e->getTraceAsString(),
            ]);
        }

        return response()->json([
            'message'      => "Fiche passée au statut : {$nouveauStatut->label()}.",
            'code_fiche'   => $fiche->code_fiche,
            'statut'       => $nouveauStatut->value,
            'statut_label' => $nouveauStatut->label(),
        ]);
    }

    private function envoyerEmail(FicheNotification $fiche, StatutFicheEnum $statut): void
    {
        // Charger notificateur ET son compte utilisateur en une seule requête
        $fiche->load('notificateur');

        match ($statut) {

            // Fiche soumise → email individuel à chaque validateur et super_admin
            StatutFicheEnum::Soumise => (function () use ($fiche) {
                $destinataires = User::whereIn('role', ['validateur', 'super_admin'])
                    ->whereNotNull('email')
                    ->get(['email', 'name']);
                foreach ($destinataires as $user) {
                    Mail::to($user->email)->send(new FicheSoumiseMail($fiche, $user->name));
                }
            })(),

            // Fiche validée → email au notificateur
            StatutFicheEnum::Validee => (function () use ($fiche) {
                $email = $this->resolveEmailNotificateur($fiche);
                if ($email) {
                    Mail::to($email)->send(new FicheValideeMail($fiche));
                }
            })(),

            // Fiche rejetée → email au notificateur
            StatutFicheEnum::Rejetee => (function () use ($fiche) {
                $email = $this->resolveEmailNotificateur($fiche);
                if ($email) {
                    Mail::to($email)->send(new FicheRejetéeMail($fiche));
                }
            })(),

            default => null,
        };
    }

    /**
     * Résout l'email du notificateur d'une fiche.
     * 1. Email du profil notificateur (notificateurs.email)
     * 2. Email du compte utilisateur lié (users.email via notificateur_id)
     */
    private function resolveEmailNotificateur(FicheNotification $fiche): ?string
    {
        $notificateur = $fiche->notificateur;

        Log::info('[MAIL-DEBUG] resolveEmailNotificateur', [
            'fiche_id'          => $fiche->id,
            'fiche_code'        => $fiche->code_fiche,
            'notificateur_id'   => $fiche->notificateur_id,
            'notificateur_null' => is_null($notificateur),
            'email_profil'      => $notificateur?->email,
        ]);

        if (! $notificateur) {
            Log::warning('[MAIL-DEBUG] notificateur null — email impossible');
            return null;
        }

        // 1. Email renseigné dans le profil notificateur
        if (! empty($notificateur->email)) {
            Log::info('[MAIL-DEBUG] email trouvé via profil notificateur', ['email' => $notificateur->email]);
            return $notificateur->email;
        }

        // 2. Fallback : email du compte utilisateur lié à ce notificateur
        $emailUser = User::where('notificateur_id', $notificateur->id)
            ->whereNotNull('email')
            ->value('email');

        Log::info('[MAIL-DEBUG] fallback compte utilisateur', [
            'notificateur_id' => $notificateur->id,
            'email_user'      => $emailUser,
        ]);

        return $emailUser;
    }
}