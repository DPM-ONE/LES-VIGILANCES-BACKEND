<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('produits_administres', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('fiche_id');

            // Ordre de suspicion décroissant (1 = suspect principal)
            $table->unsignedTinyInteger('ordre_suspicion')->default(1)
                  ->comment('1 = suspect principal, 2 = 2e suspect, etc.');

            // ── IDENTIFICATION DU PRODUIT ─────────────────────────
            $table->string('nom_produit', 200);
            $table->string('presentation', 200)->nullable()
                  ->comment('Forme galénique et dosage — ex: comprimé 500mg');
            $table->boolean('est_diluant')->default(false)
                  ->comment('true = cette ligne correspond au diluant du vaccin');
            $table->string('fabricant', 200)->nullable();
            $table->string('numero_lot', 100)->nullable()
                  ->comment('Numéro de lot — clé pour les alertes de rappel de marché');

            // ── POSOLOGIE ET ADMINISTRATION ───────────────────────
            $table->string('dose', 100)->nullable();
            $table->string('modalite_prise', 150)->nullable()
                  ->comment('Ex: 1 comprimé matin et soir, dose unique');
            $table->enum('voie_administration', [
                'orale',
                'intraveineuse',
                'intramusculaire',
                'sous_cutanee',
                'intradermique',
                'topique',
                'inhalee',
                'rectale',
                'sublinguale',
                'nasale',
                'oculaire',
                'auriculaire',
                'autre',
            ])->nullable();
            $table->string('site_administration', 100)->nullable()
                  ->comment('Ex: bras gauche, fesse droite, deltoïde');

            // ── TEMPORALITÉ D'EXPOSITION ──────────────────────────
            $table->date('date_debut')->nullable();
            $table->date('date_arret')->nullable();

            // ── INDICATION THÉRAPEUTIQUE ──────────────────────────
            $table->text('motif_administration')->nullable()
                  ->comment('Raison pour laquelle le produit a été administré');

            $table->timestamps();

            // ── CLÉ ÉTRANGÈRE (cascade) ───────────────────────────
            // Si la fiche est supprimée, ses produits le sont aussi
            $table->foreign('fiche_id')
                  ->references('id')->on('fiches_notification')
                  ->onUpdate('cascade')
                  ->onDelete('cascade');

            // ── INDEX ─────────────────────────────────────────────
            $table->index('fiche_id');
            $table->index('numero_lot');
            $table->index('nom_produit');
            $table->index('ordre_suspicion');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produits_administres');
    }
};
