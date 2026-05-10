<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class UserController extends Controller
{
    // ── LISTE ─────────────────────────────────────────────────
    public function index(): JsonResponse
    {
        $users = User::with('notificateur.centreSante')
                     ->orderBy('name')
                     ->get()
                     ->map(fn($u) => $this->formatUser($u));

        return response()->json(['data' => $users]);
    }

    // ── CRÉATION ──────────────────────────────────────────────
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'required|string|max:100',
            'email'           => 'required|email|unique:users,email',
            'password'        => ['required', Password::min(8)],
            'role'            => 'required|in:super_admin,validateur,agent',
            'notificateur_id' => 'nullable|exists:notificateurs,id|unique:users,notificateur_id',
        ]);

        $user = User::create([
            'name'            => $data['name'],
            'email'           => $data['email'],
            'password'        => Hash::make($data['password']),
            'role'            => $data['role'],
            'notificateur_id' => $data['notificateur_id'] ?? null,
        ]);

        $user->load('notificateur.centreSante');

        return response()->json([
            'message' => 'Utilisateur créé avec succès.',
            'user'    => $this->formatUser($user),
        ], 201);
    }

    // ── MISE À JOUR ───────────────────────────────────────────
    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'name'            => 'sometimes|required|string|max:100',
            'email'           => 'sometimes|required|email|unique:users,email,' . $user->id,
            'role'            => 'sometimes|required|in:super_admin,validateur,agent',
            'notificateur_id' => 'nullable|exists:notificateurs,id|unique:users,notificateur_id,' . $user->id,
        ]);

        $user->update($data);
        $user->load('notificateur.centreSante');

        return response()->json([
            'message' => 'Utilisateur mis à jour.',
            'user'    => $this->formatUser($user),
        ]);
    }

    // ── CHANGEMENT DE MOT DE PASSE ───────────────────────────
    public function changerMotDePasse(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'password' => ['required', 'confirmed', Password::min(8)
                ->mixedCase()
                ->numbers()],
        ]);

        $user->update(['password' => Hash::make($request->password)]);

        return response()->json(['message' => 'Mot de passe mis à jour.']);
    }

    // ── LIER UN NOTIFICATEUR ──────────────────────────────────
    public function lierNotificateur(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'notificateur_id' => 'required|exists:notificateurs,id',
        ]);

        $autreUser = User::where('notificateur_id', $request->notificateur_id)
                         ->where('id', '!=', $user->id)
                         ->first();

        if ($autreUser) {
            return response()->json([
                'message' => 'Ce notificateur est déjà associé à un autre compte.',
            ], 422);
        }

        $user->update(['notificateur_id' => $request->notificateur_id]);
        $user->load('notificateur.centreSante');

        return response()->json([
            'message' => 'Notificateur associé.',
            'user'    => $this->formatUser($user),
        ]);
    }

    // ── DÉLIER ────────────────────────────────────────────────
    public function delierNotificateur(User $user): JsonResponse
    {
        $user->update(['notificateur_id' => null]);

        return response()->json([
            'message' => 'Notificateur dissocié.',
            'user'    => $this->formatUser($user),
        ]);
    }

    // ── SUPPRESSION ───────────────────────────────────────────
    public function destroy(User $user): JsonResponse
    {
        // Interdit de supprimer son propre compte
        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'Impossible de supprimer votre propre compte.'], 422);
        }

        $user->tokens()->delete();
        $user->delete();

        return response()->json(['message' => 'Utilisateur supprimé.']);
    }

    // ── FORMAT COMMUN ─────────────────────────────────────────
    private function formatUser(User $user): array
    {
        $n = $user->notificateur;
        return [
            'id'              => $user->id,
            'name'            => $user->name,
            'email'           => $user->email,
            'role'            => $user->role,
            'role_label'      => match ($user->role) {
                'super_admin' => 'Super Administrateur',
                'validateur'  => 'Validateur',
                default       => 'Agent',
            },
            'notificateur_id' => $user->notificateur_id,
            'notificateur'    => $n ? [
                'id'               => $n->id,
                'nom_complet'      => $n->nom_complet,
                'profession_label' => $n->profession_label,
                'centre_sante'     => $n->centreSante
                    ? ['id' => $n->centreSante->id, 'nom' => $n->centreSante->nom]
                    : null,
            ] : null,
            'created_at'      => $user->created_at?->toDateTimeString(),
        ];
    }
}
