<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use OwenIt\Auditing\Models\Audit;

class LogMonitoringController extends Controller
{
    // ── Middleware super_admin ─────────────────────────────────
    private function requireSuperAdmin(): void
    {
        abort_unless(auth()->check() && auth()->user()->role === 'super_admin', 403);
    }

    // ══════════════════════════════════════════════════════════
    //  STATS — tableau de bord global
    // ══════════════════════════════════════════════════════════
    public function stats(): JsonResponse
    {
        $this->requireSuperAdmin();

        // Erreurs du jour dans les fichiers texte
        $todayFile = storage_path('logs/laravel-' . now()->format('Y-m-d') . '.log');
        $textErrorsToday = 0;
        $textWarningsToday = 0;
        if (file_exists($todayFile)) {
            $content = file_get_contents($todayFile);
            $textErrorsToday   = substr_count($content, '.ERROR:');
            $textWarningsToday = substr_count($content, '.WARNING:');
        }

        // Connexions actives — tokens utilisés dans les 30 dernières minutes
        $activeSessions = DB::table('personal_access_tokens')
            ->where('last_used_at', '>', now()->subMinutes(30))
            ->count();

        // Tokens actifs
        $activeTokens = DB::table('personal_access_tokens')->count();

        // Jobs échoués
        $failedJobs = DB::table('failed_jobs')->count();

        // Audits du jour
        $auditsToday = Audit::whereDate('created_at', today())->count();

        // Dernière erreur
        $lastError = null;
        $logFiles = glob(storage_path('logs/laravel-*.log'));
        if ($logFiles) {
            rsort($logFiles);
            foreach ($logFiles as $file) {
                $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
                foreach (array_reverse($lines) as $line) {
                    if (str_contains($line, '.ERROR:')) {
                        preg_match('/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]/', $line, $m);
                        $msg = preg_replace('/^\[.*?\]\s+\w+\.ERROR:\s*/', '', $line);
                        $lastError = [
                            'at'      => $m[1] ?? null,
                            'message' => mb_substr($msg, 0, 120),
                        ];
                        break 2;
                    }
                }
            }
        }

        return response()->json([
            'text_errors_today'   => $textErrorsToday,
            'text_warnings_today' => $textWarningsToday,
            'active_sessions'     => $activeSessions,
            'active_tokens'       => $activeTokens,
            'failed_jobs'         => $failedJobs,
            'audits_today'        => $auditsToday,
            'last_error'          => $lastError,
            'log_files_count'     => count($logFiles ?? []),
        ]);
    }

    // ══════════════════════════════════════════════════════════
    //  LOGS TEXTE — lecture et parsing
    // ══════════════════════════════════════════════════════════
    public function textLogs(Request $request): JsonResponse
    {
        $this->requireSuperAdmin();

        $date   = $request->get('date', now()->format('Y-m-d'));
        $level  = $request->get('level', '');   // ERROR|WARNING|INFO|DEBUG
        $limit  = min((int) $request->get('limit', 200), 500);

        $file = storage_path("logs/laravel-{$date}.log");

        $allFiles = array_map(
            fn($f) => basename($f, '.log'),
            glob(storage_path('logs/laravel-*.log')) ?: []
        );
        rsort($allFiles);

        if (!file_exists($file)) {
            return response()->json([
                'entries'         => [],
                'total'           => 0,
                'date'            => $date,
                'available_dates' => $allFiles,
            ]);
        }

        $raw     = file_get_contents($file);
        $pattern = '/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]\s+(\w+)\.(ERROR|WARNING|INFO|DEBUG|CRITICAL|ALERT|EMERGENCY|NOTICE):\s*(.*?)(?=\[\d{4}-\d{2}-\d{2}|\z)/s';
        preg_match_all($pattern, $raw, $matches, PREG_SET_ORDER);

        $entries = [];
        foreach (array_reverse($matches) as $m) {
            $lvl = $m[3];
            if ($level && $lvl !== strtoupper($level)) continue;

            $body    = trim($m[4]);
            $context = null;

            // Extraire le JSON de contexte s'il existe
            if (preg_match('/(\{.*\}|\[.*\])/s', $body, $jm)) {
                try {
                    $context = json_decode($jm[1], true);
                    $body    = trim(str_replace($jm[1], '', $body));
                } catch (\Throwable) {}
            }

            $entries[] = [
                'at'          => $m[1],
                'env'         => $m[2],
                'level'       => $lvl,
                'message'     => mb_substr($body, 0, 500),
                'context'     => $context,
                'interpreted' => $this->interpretMessage($lvl, $body, $context),
            ];

            if (count($entries) >= $limit) break;
        }

        return response()->json([
            'entries'         => $entries,
            'total'           => count($matches),
            'date'            => $date,
            'available_dates' => $allFiles,
        ]);
    }

    private function interpretMessage(string $level, string $message, ?array $context): string
    {
        $msg = strtolower($message);

        if (str_contains($msg, 'call to undefined method'))
            return 'Méthode inexistante appelée dans le code — vérifier la classe concernée.';
        if (str_contains($msg, 'column not found') || str_contains($msg, 'unknown column'))
            return 'Colonne introuvable en base de données — migration manquante ou nom incorrect.';
        if (str_contains($msg, 'no such table') || str_contains($msg, "table doesn't exist"))
            return 'Table introuvable — exécuter les migrations manquantes.';
        if (str_contains($msg, 'unauthenticated') || str_contains($msg, '401'))
            return 'Accès non authentifié — token expiré ou absent.';
        if (str_contains($msg, 'unauthorized') || str_contains($msg, '403'))
            return 'Accès refusé — rôle insuffisant pour cette action.';
        if (str_contains($msg, 'validation') || str_contains($msg, '422'))
            return 'Données du formulaire invalides — champs requis manquants ou format incorrect.';
        if (str_contains($msg, 'connection refused') || str_contains($msg, 'could not connect'))
            return 'Connexion à la base de données refusée — vérifier MySQL et les variables .env.';
        if (str_contains($msg, 'out of memory') || str_contains($msg, 'memory exhausted'))
            return 'Mémoire PHP insuffisante — augmenter memory_limit dans php.ini.';
        if (str_contains($msg, 'timeout'))
            return 'Délai d\'attente dépassé — requête trop lente ou serveur externe inaccessible.';
        if (str_contains($msg, 'csrf') || str_contains($msg, 'token mismatch'))
            return 'Token CSRF invalide — la session a expiré, rechargement de page nécessaire.';
        if (str_contains($msg, 'class') && str_contains($msg, 'not found'))
            return 'Classe PHP introuvable — vérifier les imports ou exécuter composer dump-autoload.';
        if (str_contains($msg, 'duplicate entry'))
            return 'Entrée en double en base de données — valeur unique déjà existante.';
        if (str_contains($msg, 'disk full') || str_contains($msg, 'no space left'))
            return 'Disque plein — libérer de l\'espace sur le serveur.';
        if ($level === 'INFO')
            return 'Événement informationnel — aucune action requise.';
        if ($level === 'WARNING')
            return 'Avertissement — comportement anormal non bloquant à surveiller.';
        if ($level === 'DEBUG')
            return 'Message de débogage — informations techniques de développement.';

        return 'Erreur applicative — consulter le stack trace pour identifier la source exacte.';
    }

    // ══════════════════════════════════════════════════════════
    //  AUDIT TRAIL
    // ══════════════════════════════════════════════════════════
    public function audits(Request $request): JsonResponse
    {
        $this->requireSuperAdmin();

        $audits = Audit::query()
            ->when($request->event,   fn($q, $v) => $q->where('event', $v))
            ->when($request->user_id, fn($q, $v) => $q->where('user_id', $v))
            ->when($request->model,   fn($q, $v) => $q->where('auditable_type', 'like', "%{$v}%"))
            ->when($request->date,    fn($q, $v) => $q->whereDate('created_at', $v))
            ->orderByDesc('created_at')
            ->paginate($request->get('par_page', 50));

        // Résolution directe des acteurs via DB (contourne le morphTo qui échoue sur les suppressions)
        $userIds  = $audits->pluck('user_id')->filter()->unique()->values();
        $usersMap = DB::table('users')
            ->whereIn('id', $userIds)
            ->select('id', 'name', 'email', 'role')
            ->get()
            ->keyBy('id');

        $items = $audits->map(function ($a) use ($usersMap) {
            $type    = class_basename($a->auditable_type);
            $userRow = $a->user_id ? ($usersMap[$a->user_id] ?? null) : null;
            $userArr = $userRow
                ? ['id' => $userRow->id, 'name' => $userRow->name, 'email' => $userRow->email, 'role' => $userRow->role]
                : null;
            return [
                'id'             => $a->id,
                'event'          => $a->event,
                'event_label'    => $this->eventLabel($a->event),
                'model'          => $type,
                'model_label'    => $this->modelLabel($type),
                'model_id'       => $a->auditable_id,
                'user'           => $userArr,
                'old_values'     => $a->old_values,
                'new_values'     => $a->new_values,
                'ip_address'     => $a->ip_address,
                'user_agent'     => $a->user_agent,
                'at'             => $a->created_at?->toDateTimeString(),
                'interpreted'    => $this->interpretAudit($a->event, $type, $userRow, $a->old_values, $a->new_values),
            ];
        });

        return response()->json([
            'data'        => $items,
            'total'       => $audits->total(),
            'last_page'   => $audits->lastPage(),
            'current_page'=> $audits->currentPage(),
        ]);
    }

    private function eventLabel(string $event): string
    {
        return match($event) {
            'created' => 'Création',
            'updated' => 'Modification',
            'deleted' => 'Suppression',
            'restored'=> 'Restauration',
            default   => ucfirst($event),
        };
    }

    private function modelLabel(string $class): string
    {
        return match($class) {
            'FicheNotification' => 'Fiche de notification',
            'Notificateur'      => 'Notificateur',
            'CentreSante'       => 'Centre de santé',
            'User'              => 'Utilisateur',
            default             => $class,
        };
    }

    private function interpretAudit(string $event, string $model, $user, $old, $new): string
    {
        $who   = $user ? "\"{$user->name}\"" : 'Un utilisateur inconnu';
        $what  = $this->modelLabel($model);

        if ($event === 'created')
            return "{$who} a créé un(e) {$what}.";

        if ($event === 'deleted')
            return "{$who} a supprimé un(e) {$what}.";

        if ($event === 'updated') {
            $fields = array_keys($new ?? []);
            if (in_array('statut', $fields)) {
                $from = $old['statut'] ?? '?';
                $to   = $new['statut'] ?? '?';
                return "{$who} a changé le statut de la fiche : {$from} → {$to}.";
            }
            if (in_array('password', $fields))
                return "{$who} a modifié son mot de passe.";
            if (in_array('role', $fields))
                return "{$who} a changé de rôle : {$old['role']} → {$new['role']}.";
            $count = count($fields);
            $list  = implode(', ', array_slice($fields, 0, 3));
            return "{$who} a modifié {$what} ({$count} champ(s) : {$list}).";
        }

        return "{$who} a effectué l'action « {$event} » sur {$what}.";
    }

    // ══════════════════════════════════════════════════════════
    //  SESSIONS (basé sur personal_access_tokens.last_used_at)
    //  L'app utilise des Bearer tokens Sanctum (routes API stateless)
    //  → la table sessions Laravel n'est jamais écrite.
    //  On considère qu'un token utilisé dans les 2 dernières heures
    //  représente une session active.
    // ══════════════════════════════════════════════════════════
    public function sessions(): JsonResponse
    {
        $this->requireSuperAdmin();

        $sessions = DB::table('personal_access_tokens')
            ->join('users', 'users.id', '=', 'personal_access_tokens.tokenable_id')
            ->select('personal_access_tokens.*', 'users.name', 'users.email', 'users.role')
            ->whereNotNull('personal_access_tokens.last_used_at')
            ->orderByDesc('personal_access_tokens.last_used_at')
            ->get()
            ->map(fn($s) => [
                'id'            => $s->id,
                'user_id'       => $s->tokenable_id,
                'user_name'     => $s->name,
                'user_email'    => $s->email,
                'user_role'     => $s->role,
                'ip_address'    => null,
                'user_agent'    => null,
                'last_activity' => $s->last_used_at,
                'is_active'     => $s->last_used_at && strtotime($s->last_used_at) > now()->subMinutes(30)->timestamp,
                'duration_min'  => $s->last_used_at
                    ? round((time() - strtotime($s->last_used_at)) / 60)
                    : null,
            ]);

        return response()->json(['data' => $sessions, 'total' => $sessions->count()]);
    }

    // ══════════════════════════════════════════════════════════
    //  TOKENS SANCTUM
    // ══════════════════════════════════════════════════════════
    public function tokens(): JsonResponse
    {
        $this->requireSuperAdmin();

        $tokens = DB::table('personal_access_tokens')
            ->join('users', 'users.id', '=', 'personal_access_tokens.tokenable_id')
            ->select('personal_access_tokens.*', 'users.name', 'users.email', 'users.role')
            ->orderByDesc('personal_access_tokens.last_used_at')
            ->get()
            ->map(fn($t) => [
                'id'           => $t->id,
                'user_name'    => $t->name,
                'user_email'   => $t->email,
                'user_role'    => $t->role,
                'token_name'   => $t->name,
                'created_at'   => $t->created_at,
                'last_used_at' => $t->last_used_at,
                'expires_at'   => $t->expires_at
                    ?? ($t->created_at
                        ? \Carbon\Carbon::parse($t->created_at)
                            ->addMinutes(config('sanctum.expiration', 1440))
                            ->toDateTimeString()
                        : null),
                'is_active'    => $t->last_used_at && strtotime($t->last_used_at) > now()->subHours(2)->timestamp,
            ]);

        return response()->json(['data' => $tokens, 'total' => $tokens->count()]);
    }

    // ══════════════════════════════════════════════════════════
    //  FAILED JOBS
    // ══════════════════════════════════════════════════════════
    public function failedJobs(): JsonResponse
    {
        $this->requireSuperAdmin();

        $jobs = DB::table('failed_jobs')
            ->orderByDesc('failed_at')
            ->get()
            ->map(fn($j) => [
                'id'         => $j->id,
                'uuid'       => $j->uuid,
                'queue'      => $j->queue,
                'failed_at'  => $j->failed_at,
                'exception'  => mb_substr($j->exception ?? '', 0, 300),
                'connection' => $j->connection,
            ]);

        return response()->json(['data' => $jobs, 'total' => $jobs->count()]);
    }

    // ══════════════════════════════════════════════════════════
    //  DELETE — vider les logs
    // ══════════════════════════════════════════════════════════
    public function clearTextLogs(): JsonResponse
    {
        $this->requireSuperAdmin();

        $files = glob(storage_path('logs/laravel-*.log')) ?: [];
        foreach ($files as $file) {
            file_put_contents($file, '');
        }

        return response()->json(['message' => count($files) . ' fichier(s) de log vidé(s).']);
    }

    public function clearAudits(): JsonResponse
    {
        $this->requireSuperAdmin();
        $count = Audit::count();
        Audit::truncate();
        return response()->json(['message' => "{$count} entrée(s) d'audit supprimée(s)."]);
    }

    public function clearSessions(): JsonResponse
    {
        $this->requireSuperAdmin();
        $count = DB::table('sessions')->where('user_id', '!=', auth()->id())->delete();
        return response()->json(['message' => "{$count} session(s) supprimée(s). Votre session a été conservée."]);
    }

    public function clearFailedJobs(): JsonResponse
    {
        $this->requireSuperAdmin();
        $count = DB::table('failed_jobs')->count();
        DB::table('failed_jobs')->truncate();
        return response()->json(['message' => "{$count} job(s) échoué(s) supprimé(s)."]);
    }

    public function retryFailedJobs(): JsonResponse
    {
        $this->requireSuperAdmin();
        \Artisan::call('queue:retry all');
        return response()->json(['message' => 'Jobs relancés avec succès.']);
    }
}
