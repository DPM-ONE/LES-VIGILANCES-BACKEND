<?php

// ============================================================
//  config/cors.php
//  Configuration CORS — autorise les requêtes depuis Nuxt 3
//  Remplacer http://localhost:3000 par l'URL de production
//  de votre frontend en production
// ============================================================

return [

    /*
    |--------------------------------------------------------------------------
    | Cross-Origin Resource Sharing (CORS) Configuration
    |--------------------------------------------------------------------------
    | Chemins exposés à CORS — on cible uniquement /api/*
    */

    'paths' => ['api/*', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => [
        env('FRONTEND_URL', 'http://localhost:8000'),
    ],

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 0,

    // ⚠️ Mettre à true si vous utilisez des cookies / sessions
    // avec Sanctum. Laisser false pour une auth par token.
    'supports_credentials' => true,

];
