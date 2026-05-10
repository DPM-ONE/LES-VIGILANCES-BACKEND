<?php
// ================================================================
// ArrondissementSeeder.php
// ================================================================

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ArrondissementSeeder extends Seeder
{
    /**
     * Arrondissements officiels de Brazzaville et Pointe-Noire
     */
    public function run(): void
    {
        $communes = DB::table('communes')->pluck('id', 'nom');

        $arrondissements = [

            // ── BRAZZAVILLE — 9 arrondissements ──────────────────
            ['commune_id' => $communes['Brazzaville'], 'nom' => 'Makélékélé',  'numero' => 1],
            ['commune_id' => $communes['Brazzaville'], 'nom' => 'Bacongo',      'numero' => 2],
            ['commune_id' => $communes['Brazzaville'], 'nom' => 'Poto-Poto',    'numero' => 3],
            ['commune_id' => $communes['Brazzaville'], 'nom' => 'Moungali',     'numero' => 4],
            ['commune_id' => $communes['Brazzaville'], 'nom' => 'Ouenzé',       'numero' => 5],
            ['commune_id' => $communes['Brazzaville'], 'nom' => 'Talangaï',     'numero' => 6],
            ['commune_id' => $communes['Brazzaville'], 'nom' => 'Mfilou',       'numero' => 7],
            ['commune_id' => $communes['Brazzaville'], 'nom' => 'Madibou',      'numero' => 8],
            ['commune_id' => $communes['Brazzaville'], 'nom' => 'Djiri',        'numero' => 9],

            // ── POINTE-NOIRE — 6 arrondissements ─────────────────
            ['commune_id' => $communes['Pointe-Noire'], 'nom' => 'Lumumba',      'numero' => 1],
            ['commune_id' => $communes['Pointe-Noire'], 'nom' => 'Mvoumvou',     'numero' => 2],
            ['commune_id' => $communes['Pointe-Noire'], 'nom' => 'Tié-Tié',      'numero' => 3],
            ['commune_id' => $communes['Pointe-Noire'], 'nom' => 'Loandjili',    'numero' => 4],
            ['commune_id' => $communes['Pointe-Noire'], 'nom' => 'Mongo-Poukou', 'numero' => 5],
            ['commune_id' => $communes['Pointe-Noire'], 'nom' => 'Ngoyo',        'numero' => 6],
        ];

        $now = now();
        foreach ($arrondissements as &$a) {
            $a['created_at'] = $now;
            $a['updated_at'] = $now;
        }

        DB::table('arrondissements')->insert($arrondissements);

        $this->command->info('✅ ' . count($arrondissements) . ' arrondissements insérés.');
    }
}
