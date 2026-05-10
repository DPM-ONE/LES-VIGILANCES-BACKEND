<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DepartementSeeder extends Seeder
{
    /**
     * 15 départements — République du Congo
     * 12 historiques + 3 créés par les lois 25, 26, 27 du 8 octobre 2024
     */
    public function run(): void
    {
        $departements = [
            // ── Départements historiques ──────────────────────────
            ['nom' => 'Bouenza',       'chef_lieu' => 'Madingou',     'code' => 'BOU'],
            ['nom' => 'Brazzaville',   'chef_lieu' => 'Brazzaville',  'code' => 'BZV'],
            ['nom' => 'Cuvette',       'chef_lieu' => 'Owando',       'code' => 'CUV'],
            ['nom' => 'Cuvette-Ouest', 'chef_lieu' => 'Ewo',          'code' => 'CUO'],
            ['nom' => 'Kouilou',       'chef_lieu' => 'Loango',       'code' => 'KOU'],
            ['nom' => 'Lékoumou',      'chef_lieu' => 'Sibiti',       'code' => 'LEK'],
            ['nom' => 'Likouala',      'chef_lieu' => 'Impfondo',     'code' => 'LIK'],
            ['nom' => 'Niari',         'chef_lieu' => 'Dolisie',      'code' => 'NIA'],
            ['nom' => 'Plateaux',      'chef_lieu' => 'Djambala',     'code' => 'PLA'],
            ['nom' => 'Pointe-Noire',  'chef_lieu' => 'Pointe-Noire', 'code' => 'PNR'],
            ['nom' => 'Pool',          'chef_lieu' => 'Kinkala',      'code' => 'POO'],
            ['nom' => 'Sangha',        'chef_lieu' => 'Ouesso',       'code' => 'SAN'],
            // ── Nouveaux départements (Lois octobre 2024) ─────────
            ['nom' => 'Congo-Oubangui', 'chef_lieu' => 'Mossaka',    'code' => 'COU'],
            ['nom' => 'Djoué-Léfini',   'chef_lieu' => 'Odziba',     'code' => 'DJO'],
            ['nom' => 'Nkéni-Alima',    'chef_lieu' => 'Gamboma',    'code' => 'NKA'],
        ];

        foreach ($departements as $dept) {
            DB::table('departements')->updateOrInsert(
                ['code' => $dept['code']],
                array_merge($dept, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }

        $this->command->info('✅ ' . count($departements) . ' départements insérés.');
    }
}
