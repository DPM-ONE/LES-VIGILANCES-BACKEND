<?php

// ============================================================
//  routes/api.php  — VERSION CORRIGÉE
//  Fix : centres-sante avec tiret → binding manuel explicite
// ============================================================

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\ArrondissementController;
use App\Http\Controllers\Api\V1\CentreSanteController;
use App\Http\Controllers\Api\V1\CommuneController;
use App\Http\Controllers\Api\V1\DepartementController;
use App\Http\Controllers\Api\V1\DistrictController;
use App\Http\Controllers\Api\V1\FicheNotificationController;
use App\Http\Controllers\Api\V1\NotificateurController;
use App\Http\Controllers\Api\V1\ProduitAdministreController;
use App\Http\Controllers\Api\V1\MedicamentEssentielController;
use App\Http\Controllers\Api\V1\StatsController;
use App\Http\Controllers\Api\V1\LogMonitoringController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // ── RÉFÉRENTIEL GÉOGRAPHIQUE ──────────────────────────────
    Route::prefix('geo')->group(function () {
        Route::get('departements',                         [DepartementController::class, 'index']);
        Route::get('departements/{departement}',           [DepartementController::class, 'show']);
        Route::get('departements/{departement}/districts', [DepartementController::class, 'districts']);
        Route::get('departements/{departement}/communes',  [DepartementController::class, 'communes']);
        Route::get('districts',                            [DistrictController::class, 'index']);
        Route::get('districts/{district}',                 [DistrictController::class, 'show']);
        Route::get('communes',                             [CommuneController::class, 'index']);
        Route::get('communes/{commune}',                   [CommuneController::class, 'show']);
        Route::get('communes/{commune}/arrondissements',   [CommuneController::class, 'arrondissements']);
        Route::get('arrondissements',                      [ArrondissementController::class, 'index']);
        Route::get('arrondissements/{arrondissement}',     [ArrondissementController::class, 'show']);
    });

    // ── AUTHENTIFICATION ──────────────────────────────────────
    Route::prefix('auth')->group(function () {
        Route::post('login',  [AuthController::class, 'login']);
        Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
        Route::get('me',      [AuthController::class, 'me'])->middleware('auth:sanctum');
    });

    // ── NOTIFICATEURS ─────────────────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {
        // Enums et fiches AVANT apiResource pour éviter les conflits
        Route::get('notificateurs/enums',                     [NotificateurController::class, 'enums']);
        Route::get('notificateurs/{notificateur}/fiches',      [NotificateurController::class, 'fiches']);
        Route::apiResource('notificateurs', NotificateurController::class);
    });

    // ── CENTRES DE SANTÉ ─────────────────────────────────────
    // Route::apiResource() avec un nom contenant un tiret génère
    // {centres_sante} comme paramètre — incompatible avec le controller.
    // On déclare les routes manuellement avec le bon nom de paramètre.
    Route::middleware('auth:sanctum')->group(function () {

        Route::get('centres-sante/enums',
            [CentreSanteController::class, 'enums']);

        Route::get('centres-sante',
            [CentreSanteController::class, 'index']);

        Route::post('centres-sante',
            [CentreSanteController::class, 'store']);

        Route::get('centres-sante/{centreSante}',
            [CentreSanteController::class, 'show'])
            ->whereNumber('centreSante');

        Route::put('centres-sante/{centreSante}',
            [CentreSanteController::class, 'update'])
            ->whereNumber('centreSante');

        Route::patch('centres-sante/{centreSante}',
            [CentreSanteController::class, 'update'])
            ->whereNumber('centreSante');

        Route::delete('centres-sante/{centreSante}',
            [CentreSanteController::class, 'destroy'])
            ->whereNumber('centreSante');
    });

    // ── FICHES DE NOTIFICATION ───────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {
        // Routes nommées AVANT apiResource pour éviter le conflit avec {fiche}
        Route::get('fiches/check-code', [FicheNotificationController::class, 'checkCode']);
        Route::get('fiches/carte',      [FicheNotificationController::class, 'carte']);
        Route::apiResource('fiches', FicheNotificationController::class);

        Route::prefix('fiches/{fiche}')->group(function () {
            Route::patch('soumettre',  [FicheNotificationController::class, 'soumettre']);
            Route::patch('en-cours',   [FicheNotificationController::class, 'prendreEnCharge']);
            Route::patch('valider',    [FicheNotificationController::class, 'valider']);
            Route::patch('rejeter',    [FicheNotificationController::class, 'rejeter']);
            Route::patch('brouillon',  [FicheNotificationController::class, 'renvoyerBrouillon']);
            Route::patch('archiver',   [FicheNotificationController::class, 'archiver']);
        });

        // ── PRODUITS ADMINISTRÉS ──────────────────────────────────
        Route::prefix('fiches/{fiche}/produits')->group(function () {
            Route::get('/',             [ProduitAdministreController::class, 'index']);
            Route::post('/',            [ProduitAdministreController::class, 'store']);
            Route::get('/{produit}',    [ProduitAdministreController::class, 'show']);
            Route::put('/{produit}',    [ProduitAdministreController::class, 'update']);
            Route::delete('/{produit}', [ProduitAdministreController::class, 'destroy']);
        });
    });

    // ── UTILISATEURS (super_admin uniquement côté front) ─────
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('users',                                    [UserController::class, 'index']);
        Route::post('users',                                   [UserController::class, 'store']);
        Route::put('users/{user}',                             [UserController::class, 'update']);
        Route::delete('users/{user}',                          [UserController::class, 'destroy']);
        Route::put('users/{user}/password',                    [UserController::class, 'changerMotDePasse']);
        Route::put('users/{user}/notificateur',                [UserController::class, 'lierNotificateur']);
        Route::delete('users/{user}/notificateur',             [UserController::class, 'delierNotificateur']);
    });

    // ── MÉDICAMENTS ESSENTIELS ────────────────────────────────
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('medicaments-essentiels', [MedicamentEssentielController::class, 'index']);
    });

    // ── STATISTIQUES ──────────────────────────────────────────
    Route::get('stats/dashboard', [StatsController::class, 'dashboard'])
        ->middleware('auth:sanctum');

    // ── MONITORING LOGS (super_admin) ─────────────────────────
    Route::middleware('auth:sanctum')->prefix('admin/logs')->group(function () {
        Route::get('stats',       [LogMonitoringController::class, 'stats']);
        Route::get('text',        [LogMonitoringController::class, 'textLogs']);
        Route::get('audits',      [LogMonitoringController::class, 'audits']);
        Route::get('sessions',    [LogMonitoringController::class, 'sessions']);
        Route::get('tokens',      [LogMonitoringController::class, 'tokens']);
        Route::get('failed-jobs', [LogMonitoringController::class, 'failedJobs']);

        Route::delete('text',        [LogMonitoringController::class, 'clearTextLogs']);
        Route::delete('audits',      [LogMonitoringController::class, 'clearAudits']);
        Route::delete('sessions',    [LogMonitoringController::class, 'clearSessions']);
        Route::delete('failed-jobs', [LogMonitoringController::class, 'clearFailedJobs']);
        Route::post('retry-jobs',    [LogMonitoringController::class, 'retryFailedJobs']);
    });
});