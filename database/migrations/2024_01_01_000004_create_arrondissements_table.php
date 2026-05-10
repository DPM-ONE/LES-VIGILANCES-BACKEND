<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('arrondissements', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->unsignedSmallInteger('commune_id');
            $table->string('nom', 100);
            $table->unsignedTinyInteger('numero')->nullable()
                  ->comment('Numéro officiel ex: 1 pour Makélékélé');
            $table->timestamps();

            $table->foreign('commune_id')
                  ->references('id')->on('communes')
                  ->onUpdate('cascade')
                  ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arrondissements');
    }
};
