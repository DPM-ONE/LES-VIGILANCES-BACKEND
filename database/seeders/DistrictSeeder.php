<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DistrictSeeder extends Seeder
{
    public function run(): void
    {
        // Récupérer les IDs des départements par code
        $depts = DB::table('departements')->pluck('id', 'code');

        $districts = [

            // ── BOUENZA (BOU) ─────────────────────────────────────
            ['departement_id' => $depts['BOU'], 'nom' => 'Boko-Songho',  'chef_lieu' => 'Boko-Songho'],
            ['departement_id' => $depts['BOU'], 'nom' => 'Kayes',        'chef_lieu' => 'Kayes'],
            ['departement_id' => $depts['BOU'], 'nom' => 'Kingoué',      'chef_lieu' => 'Kingoué'],
            ['departement_id' => $depts['BOU'], 'nom' => 'Loudima',      'chef_lieu' => 'Loudima'],
            ['departement_id' => $depts['BOU'], 'nom' => 'Mabombo',      'chef_lieu' => 'Mabombo'],
            ['departement_id' => $depts['BOU'], 'nom' => 'Madingou',     'chef_lieu' => 'Madingou'],
            ['departement_id' => $depts['BOU'], 'nom' => 'Mfouati',      'chef_lieu' => 'Mfouati'],
            ['departement_id' => $depts['BOU'], 'nom' => 'Mouyondzi',    'chef_lieu' => 'Mouyondzi'],
            ['departement_id' => $depts['BOU'], 'nom' => 'Tsiaki',       'chef_lieu' => 'Tsiaki'],
            ['departement_id' => $depts['BOU'], 'nom' => 'Yamba',        'chef_lieu' => 'Yamba'],

            // ── BRAZZAVILLE (BZV) ─────────────────────────────────
            ['departement_id' => $depts['BZV'], 'nom' => 'Île M\'Bamou', 'chef_lieu' => 'Île M\'Bamou'],

            // ── CUVETTE (CUV) — redimensionnée 2024 ──────────────
            ['departement_id' => $depts['CUV'], 'nom' => 'Boundji',      'chef_lieu' => 'Boundji'],
            ['departement_id' => $depts['CUV'], 'nom' => 'Makoua',       'chef_lieu' => 'Makoua'],
            ['departement_id' => $depts['CUV'], 'nom' => 'Ngoko',        'chef_lieu' => 'Ngoko'],
            ['departement_id' => $depts['CUV'], 'nom' => 'Ntokou',       'chef_lieu' => 'Ntokou'],
            ['departement_id' => $depts['CUV'], 'nom' => 'Owando',       'chef_lieu' => 'Owando'],
            ['departement_id' => $depts['CUV'], 'nom' => 'Oyo',          'chef_lieu' => 'Oyo'],
            ['departement_id' => $depts['CUV'], 'nom' => 'Tchikapika',   'chef_lieu' => 'Tchikapika'],

            // ── CUVETTE-OUEST (CUO) ───────────────────────────────
            ['departement_id' => $depts['CUO'], 'nom' => 'Etoumbi',      'chef_lieu' => 'Etoumbi'],
            ['departement_id' => $depts['CUO'], 'nom' => 'Ewo',          'chef_lieu' => 'Ewo'],
            ['departement_id' => $depts['CUO'], 'nom' => 'Kéllé',        'chef_lieu' => 'Kéllé'],
            ['departement_id' => $depts['CUO'], 'nom' => 'Mbama',        'chef_lieu' => 'Mbama'],
            ['departement_id' => $depts['CUO'], 'nom' => 'Mbomo',        'chef_lieu' => 'Mbomo'],
            ['departement_id' => $depts['CUO'], 'nom' => 'Okoyo',        'chef_lieu' => 'Okoyo'],

            // ── KOUILOU (KOU) ─────────────────────────────────────
            ['departement_id' => $depts['KOU'], 'nom' => 'Hinda',                'chef_lieu' => 'Hinda'],
            ['departement_id' => $depts['KOU'], 'nom' => 'Kakamoeka',            'chef_lieu' => 'Kakamoeka'],
            ['departement_id' => $depts['KOU'], 'nom' => 'Madingo-Kayes',        'chef_lieu' => 'Madingo-Kayes'],
            ['departement_id' => $depts['KOU'], 'nom' => 'Mvouti',               'chef_lieu' => 'Mvouti'],
            ['departement_id' => $depts['KOU'], 'nom' => 'Nzambi',               'chef_lieu' => 'Nzambi'],
            ['departement_id' => $depts['KOU'], 'nom' => 'Tchiamba-Nzassi',      'chef_lieu' => 'Tchiamba-Nzassi'],

            // ── LÉKOUMOU (LEK) ────────────────────────────────────
            ['departement_id' => $depts['LEK'], 'nom' => 'Bambama',      'chef_lieu' => 'Bambama'],
            ['departement_id' => $depts['LEK'], 'nom' => 'Komono',       'chef_lieu' => 'Komono'],
            ['departement_id' => $depts['LEK'], 'nom' => 'Mayéyé',       'chef_lieu' => 'Mayéyé'],
            ['departement_id' => $depts['LEK'], 'nom' => 'Sibiti',       'chef_lieu' => 'Sibiti'],
            ['departement_id' => $depts['LEK'], 'nom' => 'Zanaga',       'chef_lieu' => 'Zanaga'],

            // ── LIKOUALA (LIK) — redimensionnée 2024 ─────────────
            ['departement_id' => $depts['LIK'], 'nom' => 'Bétou',        'chef_lieu' => 'Bétou'],
            ['departement_id' => $depts['LIK'], 'nom' => 'Bouanéla',     'chef_lieu' => 'Bouanéla'],
            ['departement_id' => $depts['LIK'], 'nom' => 'Dongou',       'chef_lieu' => 'Dongou'],
            ['departement_id' => $depts['LIK'], 'nom' => 'Epena',        'chef_lieu' => 'Epena'],
            ['departement_id' => $depts['LIK'], 'nom' => 'Enyellé',      'chef_lieu' => 'Enyellé'],
            ['departement_id' => $depts['LIK'], 'nom' => 'Impfondo',     'chef_lieu' => 'Impfondo'],

            // ── NIARI (NIA) ───────────────────────────────────────
            ['departement_id' => $depts['NIA'], 'nom' => 'Banda',                'chef_lieu' => 'Banda'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Divénié',              'chef_lieu' => 'Divénié'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Kibangou',             'chef_lieu' => 'Kibangou'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Kimongo',              'chef_lieu' => 'Kimongo'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Londéla-Kayes',        'chef_lieu' => 'Londéla-Kayes'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Louvakou',             'chef_lieu' => 'Louvakou'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Makabana',             'chef_lieu' => 'Makabana'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Mayoko',               'chef_lieu' => 'Mayoko'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Mbinda',               'chef_lieu' => 'Mbinda'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Moutamba',             'chef_lieu' => 'Moutamba'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Moungoundou-Nord',     'chef_lieu' => 'Moungoundou-Nord'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Moungoundou-Sud',      'chef_lieu' => 'Moungoundou-Sud'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Nyanga',               'chef_lieu' => 'Nyanga'],
            ['departement_id' => $depts['NIA'], 'nom' => 'Yaya',                 'chef_lieu' => 'Yaya'],

            // ── PLATEAUX (PLA) — redimensionnés 2024 ─────────────
            ['departement_id' => $depts['PLA'], 'nom' => 'Djambala',     'chef_lieu' => 'Djambala'],
            ['departement_id' => $depts['PLA'], 'nom' => 'Lékana',       'chef_lieu' => 'Lékana'],
            ['departement_id' => $depts['PLA'], 'nom' => 'Mbon',         'chef_lieu' => 'Mbon'],
            ['departement_id' => $depts['PLA'], 'nom' => 'Mpouya',       'chef_lieu' => 'Mpouya'],
            ['departement_id' => $depts['PLA'], 'nom' => 'Ngo',          'chef_lieu' => 'Ngo'],
            ['departement_id' => $depts['PLA'], 'nom' => 'Bouemba',      'chef_lieu' => 'Bouemba'],

            // ── POOL (POO) — redimensionné 2024 ──────────────────
            ['departement_id' => $depts['POO'], 'nom' => 'Boko',                 'chef_lieu' => 'Boko'],
            ['departement_id' => $depts['POO'], 'nom' => 'Goma-Tsé-Tsé',        'chef_lieu' => 'Goma-Tsé-Tsé'],
            ['departement_id' => $depts['POO'], 'nom' => 'Kindamba',             'chef_lieu' => 'Kindamba'],
            ['departement_id' => $depts['POO'], 'nom' => 'Kinkala',              'chef_lieu' => 'Kinkala'],
            ['departement_id' => $depts['POO'], 'nom' => 'Louingui',             'chef_lieu' => 'Louingui'],
            ['departement_id' => $depts['POO'], 'nom' => 'Loumo',                'chef_lieu' => 'Loumo'],
            ['departement_id' => $depts['POO'], 'nom' => 'Mbandza-Ndounga',      'chef_lieu' => 'Mbandza-Ndounga'],
            ['departement_id' => $depts['POO'], 'nom' => 'Mindouli',             'chef_lieu' => 'Mindouli'],

            // ── SANGHA (SAN) ──────────────────────────────────────
            ['departement_id' => $depts['SAN'], 'nom' => 'Kabo',         'chef_lieu' => 'Kabo'],
            ['departement_id' => $depts['SAN'], 'nom' => 'Mokéko',       'chef_lieu' => 'Mokéko'],
            ['departement_id' => $depts['SAN'], 'nom' => 'N\'gbala',     'chef_lieu' => 'N\'gbala'],
            ['departement_id' => $depts['SAN'], 'nom' => 'Pikounda',     'chef_lieu' => 'Pikounda'],
            ['departement_id' => $depts['SAN'], 'nom' => 'Sembé',        'chef_lieu' => 'Sembé'],
            ['departement_id' => $depts['SAN'], 'nom' => 'Souanké',      'chef_lieu' => 'Souanké'],

            // ── CONGO-OUBANGUI (COU) — nouveau 2024 ──────────────
            ['departement_id' => $depts['COU'], 'nom' => 'Bokoma',       'chef_lieu' => 'Bokoma'],
            ['departement_id' => $depts['COU'], 'nom' => 'Liranga',      'chef_lieu' => 'Liranga'],
            ['departement_id' => $depts['COU'], 'nom' => 'Loukoléla',    'chef_lieu' => 'Loukoléla'],
            ['departement_id' => $depts['COU'], 'nom' => 'Mossaka',      'chef_lieu' => 'Mossaka'],

            // ── DJOUÉ-LÉFINI (DJO) — nouveau 2024 ────────────────
            ['departement_id' => $depts['DJO'], 'nom' => 'Ignié',        'chef_lieu' => 'Ignié'],
            ['departement_id' => $depts['DJO'], 'nom' => 'Kimba',        'chef_lieu' => 'Kimba'],
            ['departement_id' => $depts['DJO'], 'nom' => 'Ngabé',        'chef_lieu' => 'Ngabé'],
            ['departement_id' => $depts['DJO'], 'nom' => 'Odziba',       'chef_lieu' => 'Odziba'],
            ['departement_id' => $depts['DJO'], 'nom' => 'Vinza',        'chef_lieu' => 'Vinza'],

            // ── NKÉNI-ALIMA (NKA) — nouveau 2024 ─────────────────
            ['departement_id' => $depts['NKA'], 'nom' => 'Abala',        'chef_lieu' => 'Abala'],
            ['departement_id' => $depts['NKA'], 'nom' => 'Allembé',      'chef_lieu' => 'Allembé'],
            ['departement_id' => $depts['NKA'], 'nom' => 'Gamboma',      'chef_lieu' => 'Gamboma'],
            ['departement_id' => $depts['NKA'], 'nom' => 'Makotimpoko',  'chef_lieu' => 'Makotimpoko'],
            ['departement_id' => $depts['NKA'], 'nom' => 'Ollombo',      'chef_lieu' => 'Ollombo'],
            ['departement_id' => $depts['NKA'], 'nom' => 'Ongoni',       'chef_lieu' => 'Ongoni'],
        ];

        $now = now();
        foreach ($districts as &$d) {
            $d['created_at'] = $now;
            $d['updated_at'] = $now;
        }

        DB::table('districts')->insert($districts);

        $this->command->info('✅ ' . count($districts) . ' districts insérés.');
    }
}
