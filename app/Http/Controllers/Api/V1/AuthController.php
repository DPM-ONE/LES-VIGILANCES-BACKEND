<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function login(Request $request)
    {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
        ]);

        $user = User::with([
                        'notificateur.centreSante.district.departement',
                        'notificateur.centreSante.commune.departement',
                        'notificateur.centreSante.arrondissement.commune.departement',
                    ])
                    ->where('email', $request->email)
                    ->first();

        if (! $user || ! Hash::check($request->password, $user->password)) {
            Log::warning('Connexion échouée', [
                'email' => $request->email,
                'ip'    => $request->ip(),
            ]);
            throw ValidationException::withMessages([
                'email' => ['Identifiants incorrects.'],
            ]);
        }

        // Un compte doit être lié à un notificateur pour accéder à l'application
        if (! $user->notificateur_id || ! $user->notificateur) {
            throw ValidationException::withMessages([
                'email' => ['Ce compte n\'est pas encore associé à un notificateur. Contactez l\'administrateur.'],
            ]);
        }

        Log::info('Connexion réussie', [
            'user_id' => $user->id,
            'email'   => $user->email,
            'ip'      => $request->ip(),
        ]);

        $token = $user->createToken(
            'dpm-app',
            ['*'],
            now()->addMinutes(config('sanctum.expiration', 1440))
        )->plainTextToken;

        return response()->json([
            'token' => $token,
            'user'  => $this->formatUser($user),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Déconnecté.']);
    }

    public function me(Request $request)
    {
        $user = $request->user()->load([
            'notificateur.centreSante.district.departement',
            'notificateur.centreSante.commune.departement',
            'notificateur.centreSante.arrondissement.commune.departement',
        ]);
        return response()->json($this->formatUser($user));
    }

    private function formatUser(User $user): array
    {
        $n  = $user->notificateur;
        $cs = $n?->centreSante;

        return [
            'id'         => $user->id,
            'name'       => $user->name,
            'email'      => $user->email,
            'role'       => $user->role ?? 'agent',
            'role_label' => match ($user->role) {
                'super_admin' => 'Super Administrateur',
                'validateur'  => 'Validateur',
                default       => 'Agent',
            },
            'notificateur' => $n ? [
                'id'               => $n->id,
                'nom_complet'      => $n->nom_complet,
                'profession'       => $n->profession?->value,
                'profession_label' => $n->profession_label,
                'photo_url'        => $n->photo_url,
                'telephone'        => $n->telephone,
                'email'            => $n->email,
                'lieu_exercice'    => $n->lieu_exercice,
                // Champs nécessaires pour la génération du code fiche
                // Fallback : district > commune > arrondissement (miroir de loadNotificateursForForm)
                'departement_code' => $cs?->district?->departement?->code
                    ?? $cs?->commune?->departement?->code
                    ?? $cs?->arrondissement?->commune?->departement?->code,
                'district_id'      => $cs?->district_id ?? $cs?->commune_id ?? $cs?->arrondissement_id,
                'centre_id'        => $n->centre_sante_id,
                'centre_sante'     => $cs ? [
                    'id'           => $cs->id,
                    'nom'          => $cs->nom,
                    'localisation' => $cs->localisation_label,
                ] : null,
            ] : null,
        ];
    }
}