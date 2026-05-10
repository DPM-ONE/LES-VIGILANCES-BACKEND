<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('centres_sante', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nom', 150);
            $table->enum('type_centre', ['public', 'prive', 'campagne_masse']);

            // Localisation exclusive — une seule FK renseignée à la fois
            // • district_id       → structure rurale
            // • commune_id        → structure urbaine sans arrondissement
            // • arrondissement_id → structure urbaine avec arrondissement (BZV, PNR)
            $table->unsignedSmallInteger('district_id')->nullable();
            $table->unsignedSmallInteger('commune_id')->nullable();
            $table->unsignedSmallInteger('arrondissement_id')->nullable();

            $table->string('ville', 100)->nullable();
            $table->string('telephone', 20)->nullable();
            $table->timestamps();

            $table->foreign('district_id')
                  ->references('id')->on('districts')
                  ->onUpdate('cascade')
                  ->onDelete('restrict');

            $table->foreign('commune_id')
                  ->references('id')->on('communes')
                  ->onUpdate('cascade')
                  ->onDelete('restrict');

            $table->foreign('arrondissement_id')
                  ->references('id')->on('arrondissements')
                  ->onUpdate('cascade')
                  ->onDelete('restrict');

            // Index de performance
            $table->index('district_id');
            $table->index('commune_id');
            $table->index('arrondissement_id');
            $table->index('type_centre');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('centres_sante');
    }
};
