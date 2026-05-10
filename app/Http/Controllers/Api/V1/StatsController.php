<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\FicheNotification;
use App\Models\Notificateur;
use App\Models\CentreSante;
use App\Models\ProduitAdministre;
use App\Models\Departement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StatsController extends Controller
{
    /**
     * GET /api/v1/stats/dashboard
     * Retourne tous les KPI en un seul appel
     * Paramètre optionnel : ?periode=week|month|year|all (défaut: all)
     */
    public function dashboard(Request $request): JsonResponse
    {
        $periode = $request->get('periode', 'all');
        $dateFrom = $this->dateFrom($periode);

        // ── Clause période réutilisable ───────────────────────
        $scope = function ($q) use ($dateFrom) {
            if ($dateFrom) {
                $q->where('created_at', '>=', $dateFrom);
            }
        };

        // ════════════════════════════════════════════════════
        // 1. VUE D'ENSEMBLE
        // ════════════════════════════════════════════════════

        $vueEnsemble = FicheNotification::query()
            ->when($dateFrom, fn($q) => $q->where('created_at', '>=', $dateFrom))
            ->selectRaw("
                COUNT(*) as total,
                SUM(type_vigilance = 'EIM')  as eim,
                SUM(type_vigilance = 'MAPI') as mapi,
                SUM(evaluation_outcome IN ('decede','gueri_avec_sequelles','aggravation')) as cas_graves,
                SUM(evaluation_outcome = 'decede')              as deces,
                SUM(evaluation_outcome = 'gueri_avec_sequelles') as sequelles,
                SUM(evaluation_outcome = 'aggravation')          as aggravations,
                SUM(evaluation_outcome = 'gueri')                as gueris,
                SUM(conduite_hospitalisation = 1)                as hospitalisations,
                SUM(conduite_prolongation_hospit = 1)            as prolongations_hospit,
                SUM(patient_grossesse = 1)                       as femmes_enceintes,
                SUM(plante_impliquee = 1)                        as avec_plante,
                SUM(type_prescription = 'automedication')         as automedicaton,
                SUM(type_prescription = 'erreur_medicamenteuse')  as erreurs_med,
                SUM(type_prescription = 'produit_defectueux')     as produits_defectueux
            ")
            ->first();

        // ════════════════════════════════════════════════════
        // 2. PIPELINE — répartition par statut
        // ════════════════════════════════════════════════════

        $pipeline = FicheNotification::query()
            ->when($dateFrom, fn($q) => $q->where('created_at', '>=', $dateFrom))
            ->select('statut', DB::raw('COUNT(*) as count'))
            ->groupBy('statut')
            ->pluck('count', 'statut')
            ->toArray();

        $statutsOrdres = ['brouillon', 'soumise', 'en_cours', 'validee', 'rejetee', 'archivee'];
        $pipelineFormate = [];
        foreach ($statutsOrdres as $s) {
            $pipelineFormate[$s] = (int) ($pipeline[$s] ?? 0);
        }

        $totalSoumises = ($pipelineFormate['soumise'] ?? 0)
            + ($pipelineFormate['en_cours'] ?? 0)
            + ($pipelineFormate['validee'] ?? 0)
            + ($pipelineFormate['rejetee'] ?? 0);

        $tauxValidation = $totalSoumises > 0
            ? round($pipelineFormate['validee'] / $totalSoumises * 100, 1)
            : 0;

        $tauxRejet = $totalSoumises > 0
            ? round($pipelineFormate['rejetee'] / $totalSoumises * 100, 1)
            : 0;

        // ════════════════════════════════════════════════════
        // 3. PRODUITS SUSPECTS
        // ════════════════════════════════════════════════════

        // Nombre de produits distincts impliqués
        $produitsDistincts = ProduitAdministre::query()
            ->whereHas('fiche', function ($q) use ($dateFrom) {
                if ($dateFrom)
                    $q->where('created_at', '>=', $dateFrom);
            })
            ->where('est_diluant', false)
            ->distinct('nom_produit')
            ->count('nom_produit');

        // Lots suspects (numéro de lot présent dans ≥ 2 fiches distinctes)
        $lotsSuspects = ProduitAdministre::query()
            ->whereNotNull('numero_lot')
            ->whereHas('fiche', function ($q) use ($dateFrom) {
                if ($dateFrom)
                    $q->where('created_at', '>=', $dateFrom);
            })
            ->select('numero_lot', DB::raw('COUNT(DISTINCT fiche_id) as nb_fiches'))
            ->groupBy('numero_lot')
            ->having('nb_fiches', '>=', 2)
            ->count();

        // Top voies d'administration
        // DB::table évite le cast VoieAdministrationEnum d'Eloquent sur le groupBy
        $ficheIdsScope = \App\Models\FicheNotification::query();
        if ($dateFrom)
            $ficheIdsScope->where('created_at', '>=', $dateFrom);
        $ficheIds = $ficheIdsScope->pluck('id');

        $voies = DB::table('produits_administres')
            ->whereIn('fiche_id', $ficheIds)
            ->whereNotNull('voie_administration')
            ->select('voie_administration', DB::raw('COUNT(*) as count'))
            ->groupBy('voie_administration')
            ->orderByDesc('count')
            ->limit(6)
            ->get();

        $totalVoies = $voies->sum('count');
        $voiesFormatees = $voies->map(fn($v) => [
            'nom' => \App\Enums\VoieAdministrationEnum::tryFrom($v->voie_administration)?->label()
                ?? ucfirst(str_replace('_', ' ', $v->voie_administration)),
            'count' => (int) $v->count,
            'pct' => $totalVoies > 0 ? round($v->count / $totalVoies * 100) : 0,
        ])->values()->toArray();

        // Top produits suspects
        $topProduits = ProduitAdministre::query()
            ->whereHas('fiche', function ($q) use ($dateFrom) {
                if ($dateFrom)
                    $q->where('created_at', '>=', $dateFrom);
            })
            ->where('est_diluant', false)
            ->select('nom_produit', DB::raw('COUNT(*) as count'))
            ->groupBy('nom_produit')
            ->orderByDesc('count')
            ->limit(5)
            ->get()
            ->map(fn($p) => [
                'nom' => $p->nom_produit,
                'count' => (int) $p->count,
            ])->values()->toArray();

        // ════════════════════════════════════════════════════
        // 4. GÉOGRAPHIE
        // ════════════════════════════════════════════════════

        // Fiches par département (via notificateur → centre_sante → district/commune → departement)
        $fichesByDept = DB::table('fiches_notification as f')
            ->join('notificateurs as n', 'f.notificateur_id', '=', 'n.id')
            ->join('centres_sante as cs', 'n.centre_sante_id', '=', 'cs.id')
            ->leftJoin('districts as d', 'cs.district_id', '=', 'd.id')
            ->leftJoin('communes as c', 'cs.commune_id', '=', 'c.id')
            ->leftJoin('arrondissements as a', 'cs.arrondissement_id', '=', 'a.id')
            ->leftJoin('communes as ca', 'a.commune_id', '=', 'ca.id')
            ->leftJoin('departements as dd', 'd.departement_id', '=', 'dd.id')
            ->leftJoin('departements as dc', 'c.departement_id', '=', 'dc.id')
            ->leftJoin('departements as da', 'ca.departement_id', '=', 'da.id')
            ->when($dateFrom, fn($q) => $q->where('f.created_at', '>=', $dateFrom))
            ->select(
                DB::raw('COALESCE(dd.nom, dc.nom, da.nom) as dept_nom'),
                DB::raw('COUNT(f.id) as count')
            )
            ->whereNotNull(DB::raw('COALESCE(dd.nom, dc.nom, da.nom)'))
            ->groupBy(DB::raw('COALESCE(dd.nom, dc.nom, da.nom)'))
            ->orderByDesc('count')
            ->limit(5)
            ->get();

        $maxDept = $fichesByDept->max('count') ?: 1;
        $topDepts = $fichesByDept->map(fn($d) => [
            'nom' => $d->dept_nom,
            'count' => (int) $d->count,
            'pct' => round($d->count / $maxDept * 100),
        ])->values()->toArray();

        // Départements actifs (ayant au moins 1 fiche)
        $deptsActifs = count(array_unique(array_column($topDepts, 'nom')));

        // Centres de santé actifs (ayant soumis au moins 1 fiche)
        $centresActifs = DB::table('fiches_notification as f')
            ->join('notificateurs as n', 'f.notificateur_id', '=', 'n.id')
            ->whereNotNull('n.centre_sante_id')
            ->when($dateFrom, fn($q) => $q->where('f.created_at', '>=', $dateFrom))
            ->distinct('n.centre_sante_id')
            ->count('n.centre_sante_id');

        // ════════════════════════════════════════════════════
        // 5. NOTIFICATEURS
        // ════════════════════════════════════════════════════

        $notifActifs = Notificateur::whereHas('fichesNotification', function ($q) use ($dateFrom) {
            if ($dateFrom)
                $q->where('created_at', '>=', $dateFrom);
        })->count();

        $totalNotif = Notificateur::count();

        $moyFichesParNotif = $notifActifs > 0
            ? round((int) $vueEnsemble->total / $notifActifs, 1)
            : 0;

        // Notificateurs inactifs depuis 90 jours
        $inactifs = Notificateur::whereDoesntHave('fichesNotification', function ($q) {
            $q->where('created_at', '>=', now()->subDays(90));
        })->count();

        // Répartition par profession
        // Utiliser toBase() pour récupérer les strings brutes et éviter
        // le cast automatique ProfessionEnum par Eloquent
        $professions = \Illuminate\Support\Facades\DB::table('notificateurs')
            ->select('profession', DB::raw('COUNT(*) as count'))
            ->groupBy('profession')
            ->orderByDesc('count')
            ->get();

        $totalProf = $professions->sum('count') ?: 1;
        $professionsFormatees = $professions->map(fn($p) => [
            'nom' => \App\Enums\ProfessionEnum::tryFrom($p->profession)?->label()
                ?? ucfirst(str_replace('_', ' ', $p->profession)),
            'count' => (int) $p->count,
            'pct' => round($p->count / $totalProf * 100),
        ])->values()->toArray();

        // ════════════════════════════════════════════════════
        // 6. TEMPORALITÉ
        // ════════════════════════════════════════════════════

        $fichesCeMois = FicheNotification::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        $fiches7Jours = FicheNotification::where('created_at', '>=', now()->subDays(7))
            ->count();

        // Délai moyen d'apparition (en heures, converti selon l'unité)
        $delaiMoyen = FicheNotification::whereNotNull('evenement_delai_valeur')
            ->when($dateFrom, fn($q) => $q->where('created_at', '>=', $dateFrom))
            ->selectRaw("
                AVG(CASE
                    WHEN evenement_delai_unite = 'heures' THEN evenement_delai_valeur
                    WHEN evenement_delai_unite = 'jours'  THEN evenement_delai_valeur * 24
                    WHEN evenement_delai_unite = 'mois'   THEN evenement_delai_valeur * 720
                    ELSE evenement_delai_valeur
                END) as moy_heures
            ")
            ->value('moy_heures');

        // Délai moyen soumission (brouillon → soumise en jours)
        $delaiSoumission = DB::table('fiches_notification')
            ->whereNotNull('updated_at')
            ->where('statut', '!=', 'brouillon')
            ->when($dateFrom, fn($q) => $q->where('created_at', '>=', $dateFrom))
            ->selectRaw('AVG(DATEDIFF(updated_at, created_at)) as moy_jours')
            ->value('moy_jours');

        // ════════════════════════════════════════════════════
        // RÉPONSE COMPLÈTE
        // ════════════════════════════════════════════════════

        return response()->json([
            'periode' => $periode,

            'vue_ensemble' => [
                'total' => (int) $vueEnsemble->total,
                'eim' => (int) $vueEnsemble->eim,
                'mapi' => (int) $vueEnsemble->mapi,
                'cas_graves' => (int) $vueEnsemble->cas_graves,
                'deces' => (int) $vueEnsemble->deces,
                'sequelles' => (int) $vueEnsemble->sequelles,
                'aggravations' => (int) $vueEnsemble->aggravations,
                'gueris' => (int) $vueEnsemble->gueris,
                'hospitalisations' => (int) $vueEnsemble->hospitalisations,
                'prolongations_hospit' => (int) $vueEnsemble->prolongations_hospit,
                'femmes_enceintes' => (int) $vueEnsemble->femmes_enceintes,
                'avec_plante' => (int) $vueEnsemble->avec_plante,
                'automedication' => (int) $vueEnsemble->automedicaton,
                'erreurs_med' => (int) $vueEnsemble->erreurs_med,
                'produits_defectueux' => (int) $vueEnsemble->produits_defectueux,
            ],

            'pipeline' => array_merge($pipelineFormate, [
                'taux_validation' => $tauxValidation,
                'taux_rejet' => $tauxRejet,
            ]),

            'produits' => [
                'distincts' => (int) $produitsDistincts,
                'lots_suspects' => (int) $lotsSuspects,
                'voies' => $voiesFormatees,
                'top_produits' => $topProduits,
            ],

            'geographie' => [
                'depts_actifs' => (int) $deptsActifs,
                'centres_actifs' => (int) $centresActifs,
                'top_depts' => $topDepts,
            ],

            'notificateurs' => [
                'total' => (int) $totalNotif,
                'actifs' => (int) $notifActifs,
                'inactifs_90j' => (int) $inactifs,
                'moy_fiches' => (float) $moyFichesParNotif,
                'professions' => $professionsFormatees,
            ],

            'temporalite' => [
                'fiches_ce_mois' => (int) $fichesCeMois,
                'fiches_7_jours' => (int) $fiches7Jours,
                'delai_moy_heures' => $delaiMoyen ? round((float) $delaiMoyen, 1) : 0,
                'delai_soumission_j' => $delaiSoumission ? round((float) $delaiSoumission, 1) : 0,
            ],

            'generated_at' => now()->toIso8601String(),
        ]);
    }

    // ── Helper — date de début selon période ─────────────────
    private function dateFrom(string $periode): ?string
    {
        return match ($periode) {
            'week' => now()->subDays(7)->startOfDay()->toDateTimeString(),
            'month' => now()->startOfMonth()->toDateTimeString(),
            'year' => now()->startOfYear()->toDateTimeString(),
            default => null,
        };
    }
}