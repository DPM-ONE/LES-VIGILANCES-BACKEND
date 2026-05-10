<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CommuneSeeder extends Seeder
{
    /**
     * Communes urbaines officielles — République du Congo
     * Source : Loi n°3-2003 portant organisation et fonctionnement des collectivités locales + révisions 2024
     */
    public function run(): void
    {
        $depts = DB::table('departements')->pluck('id', 'code');

        $communes = [

            // ── BRAZZAVILLE — capitale (9 arrondissements) ────────
            ['departement_id' => $depts['BZV'], 'nom' => 'Brazzaville'],
            ['departement_id' => $depts['BZV'], 'nom' => 'Kintélé'],          // Nouvelle commune 2024

            // ── POINTE-NOIRE — ville (6 arrondissements) ─────────
            ['departement_id' => $depts['PNR'], 'nom' => 'Pointe-Noire'],

            // ── BOUENZA ───────────────────────────────────────────
            ['departement_id' => $depts['BOU'], 'nom' => 'Madingou'],
            ['departement_id' => $depts['BOU'], 'nom' => 'Nkayi'],
            ['departement_id' => $depts['BOU'], 'nom' => 'Loudima'],
            ['departement_id' => $depts['BOU'], 'nom' => 'Mouyondzi'],

            // ── CUVETTE ───────────────────────────────────────────
            ['departement_id' => $depts['CUV'], 'nom' => 'Owando'],
            ['departement_id' => $depts['CUV'], 'nom' => 'Oyo'],
            ['departement_id' => $depts['CUV'], 'nom' => 'Makoua'],
            ['departement_id' => $depts['CUV'], 'nom' => 'Mossaka'],          // Transféré Congo-Oubangui 2024

            // ── CUVETTE-OUEST ─────────────────────────────────────
            ['departement_id' => $depts['CUO'], 'nom' => 'Ewo'],
            ['departement_id' => $depts['CUO'], 'nom' => 'Kéllé'],

            // ── KOUILOU ───────────────────────────────────────────
            ['departement_id' => $depts['KOU'], 'nom' => 'Hinda'],
            ['departement_id' => $depts['KOU'], 'nom' => 'Kakamoeka'],

            // ── LÉKOUMOU ──────────────────────────────────────────
            ['departement_id' => $depts['LEK'], 'nom' => 'Sibiti'],
            ['departement_id' => $depts['LEK'], 'nom' => 'Zanaga'],

            // ── LIKOUALA ──────────────────────────────────────────
            ['departement_id' => $depts['LIK'], 'nom' => 'Impfondo'],
            ['departement_id' => $depts['LIK'], 'nom' => 'Dongou'],
            ['departement_id' => $depts['LIK'], 'nom' => 'Épéna'],

            // ── NIARI ─────────────────────────────────────────────
            ['departement_id' => $depts['NIA'], 'nom' => 'Dolisie'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Mossendjo'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Kibangou'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Makabana'],

            // ── PLATEAUX ──────────────────────────────────────────
            ['departement_id' => $depts['PLA'], 'nom' => 'Djambala'],
            ['departement_id' => $depts['PLA'], 'nom' => 'Lékana'],
            ['departement_id' => $depts['PLA'], 'nom' => 'Ngo'],

            // ── POOL ──────────────────────────────────────────────
            ['departement_id' => $depts['POO'], 'nom' => 'Kinkala'],
            ['departement_id' => $depts['POO'], 'nom' => 'Boko'],
            ['departement_id' => $depts['POO'], 'nom' => 'Mindouli'],

            // ── SANGHA ────────────────────────────────────────────
            ['departement_id' => $depts['SAN'], 'nom' => 'Ouesso'],
            ['departement_id' => $depts['SAN'], 'nom' => 'Sembé'],
            ['departement_id' => $depts['SAN'], 'nom' => 'Souanké'],

            // ── CONGO-OUBANGUI (nouveau 2024) ─────────────────────
            ['departement_id' => $depts['COU'], 'nom' => 'Loukoléla'],
            ['departement_id' => $depts['COU'], 'nom' => 'Bokoma'],

            // ── DJOUÉ-LÉFINI (nouveau 2024) ───────────────────────
            ['departement_id' => $depts['DJO'], 'nom' => 'Ngabé'],
            ['departement_id' => $depts['DJO'], 'nom' => 'Ignié'],
            ['departement_id' => $depts['DJO'], 'nom' => 'Odziba'],

            // ── NKÉNI-ALIMA (nouveau 2024) ────────────────────────
            ['departement_id' => $depts['NKA'], 'nom' => 'Gamboma'],
            ['departement_id' => $depts['NKA'], 'nom' => 'Ollombo'],
            ['departement_id' => $depts['NKA'], 'nom' => 'Abala'],
        ];

        $now = now();
        foreach ($communes as &$c) {
            $c['created_at'] = $now;
            $c['updated_at'] = $now;
        }

        DB::table('communes')->insert($communes);

        $this->command->info('✅ ' . count($communes) . ' communes insérées.');
    }
}
