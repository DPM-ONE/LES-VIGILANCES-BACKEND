<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fiches_notification', function (Blueprint $table) {
            $table->increments('id');

            // ── IDENTIFIANT MÉTIER ────────────────────────────────
            $table->string('code_fiche', 30)->unique()
                  ->comment('Format: DEP/DIST/CTR/TYPE/PVyy/NUM — ex: BZV/001/012/EIM/PV26/0042');

            // ── TYPE DE VIGILANCE ─────────────────────────────────
            $table->enum('type_vigilance', ['EIM', 'MAPI']);

            // ── STATUT / CYCLE DE VIE ─────────────────────────────
            $table->enum('statut', [
                'brouillon',
                'soumise',
                'en_cours',
                'validee',
                'rejetee',
                'archivee',
            ])->default('brouillon');

            // ── NOTIFICATEUR ──────────────────────────────────────
            $table->unsignedInteger('notificateur_id');

            // ════════════════════════════════════════════════════
            // BLOC A — PATIENT TRAITÉ
            // ════════════════════════════════════════════════════
            $table->char('patient_initiale_nom', 1)->nullable()
                  ->comment('Première lettre du nom de famille');
            $table->char('patient_initiale_prenom', 1)->nullable()
                  ->comment('Première lettre du prénom');
            $table->enum('patient_sexe', ['M', 'F', 'indetermine']);
            $table->unsignedTinyInteger('patient_age')->nullable();
            $table->enum('patient_age_unite', ['jours', 'mois', 'ans'])
                  ->default('ans');
            $table->boolean('patient_grossesse')->default(false)
                  ->comment('true = patiente enceinte');
            $table->unsignedTinyInteger('patient_age_gestationnel_sa')->nullable()
                  ->comment('Semaines d\'aménorrhée — requis si grossesse = true');
            $table->string('patient_localite', 150)->nullable();
            $table->string('patient_telephone', 20)->nullable();
            $table->text('patient_antecedents')->nullable()
                  ->comment('Antécédents médicaux et facteurs associés');

            // ════════════════════════════════════════════════════
            // BLOC B — ÉVÉNEMENT(S) INDÉSIRABLE(S)
            // ════════════════════════════════════════════════════
            $table->string('evenement_libelle', 300)->nullable()
                  ->comment('Intitulé court de l\'événement');
            $table->text('evenement_description')->nullable()
                  ->comment('Description clinique et paraclinique complète');
            $table->date('evenement_date_apparition')->nullable();
            $table->unsignedSmallInteger('evenement_delai_valeur')->nullable()
                  ->comment('Valeur numérique du délai d\'apparition');
            $table->enum('evenement_delai_unite', ['heures', 'jours', 'mois'])->nullable();
            $table->text('diagnostics_differentiels')->nullable()
                  ->comment('Diagnostics différentiels exclus avec arguments');

            // ════════════════════════════════════════════════════
            // BLOC C — CONDUITE ADOPTÉE
            // ════════════════════════════════════════════════════
            $table->boolean('conduite_arret_produit')->default(false);
            $table->boolean('conduite_reduction_dose')->default(false);
            $table->boolean('conduite_traitement_correcteur')->default(false);
            $table->text('conduite_traitement_detail')->nullable()
                  ->comment('Précisions sur le traitement correcteur');
            $table->boolean('conduite_hospitalisation')->default(false);
            $table->boolean('conduite_prolongation_hospit')->default(false);

            // ════════════════════════════════════════════════════
            // BLOC D — ÉVALUATION DE L'ÉVÉNEMENT (OUTCOME)
            // ════════════════════════════════════════════════════
            $table->date('evaluation_date')->nullable();
            $table->enum('evaluation_outcome', [
                'gueri',
                'gueri_avec_sequelles',
                'guerison_en_cours',
                'aggravation',
                'decede',
                'inconnu',
            ])->nullable();

            // ════════════════════════════════════════════════════
            // BLOC E — CONTEXTE DE PRESCRIPTION ET ADMINISTRATION
            // ════════════════════════════════════════════════════
            $table->enum('type_prescription', [
                'prescription_medicale',
                'automedication',
                'erreur_medicamenteuse',
                'produit_defectueux',
            ])->nullable();

            $table->enum('type_centre', [
                'public',
                'prive',
                'campagne_masse',
            ])->nullable();

            $table->enum('strategie_vaccinale', [
                'avancee',
                'mobile',
                'fixe',
                'autre',
            ])->nullable()->comment('Spécifique MAPI');

            $table->string('strategie_vaccinale_detail', 200)->nullable()
                  ->comment('Précision si strategie_vaccinale = autre');

            // ════════════════════════════════════════════════════
            // BLOC F — PLANTE MÉDICINALE
            // ════════════════════════════════════════════════════
            $table->boolean('plante_impliquee')->default(false)
                  ->comment('true = une plante médicinale est impliquée');
            $table->string('plante_nom', 200)->nullable();
            $table->string('plante_partie_quantite', 200)->nullable()
                  ->comment('Partie utilisée et quantité');
            $table->enum('plante_mode_preparation', [
                'infusion',
                'decoction',
                'maceration',
                'autre',
            ])->nullable();
            $table->string('plante_preparation_detail', 200)->nullable()
                  ->comment('Précision si mode = autre');
            $table->text('plante_description')->nullable()
                  ->comment('Description libre de la préparation');

            // ════════════════════════════════════════════════════
            // BLOC G — RECHALLENGE / DECHALLENGE (critères OMS)
            // NULL = non renseigné | true = Oui | false = Non
            // ════════════════════════════════════════════════════
            $table->boolean('rechallenge_readministration')->nullable()
                  ->comment('Médicament/produit réadministré ?');
            $table->boolean('rechallenge_reapparition_ei')->nullable()
                  ->comment('Réapparition de l\'EI après réadministration ?');
            $table->boolean('dechallenge_arret_diminution')->nullable()
                  ->comment('Médicament/produit diminué ou arrêté ?');
            $table->boolean('dechallenge_disparition_ei')->nullable()
                  ->comment('Diminution ou disparition de l\'EI après arrêt ?');

            // ── MÉTADONNÉES ───────────────────────────────────────
            $table->timestamps();

            // ── CLÉS ÉTRANGÈRES ───────────────────────────────────
            $table->foreign('notificateur_id')
                  ->references('id')->on('notificateurs')
                  ->onUpdate('cascade')
                  ->onDelete('restrict');

            // ── INDEX DE PERFORMANCE ──────────────────────────────
            $table->index('code_fiche');
            $table->index('type_vigilance');
            $table->index('statut');
            $table->index('notificateur_id');
            $table->index('evenement_date_apparition');
            $table->index('evaluation_outcome');
            $table->index('type_prescription');
            $table->index('patient_sexe');
            $table->index('patient_grossesse');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fiches_notification');
    }
};
