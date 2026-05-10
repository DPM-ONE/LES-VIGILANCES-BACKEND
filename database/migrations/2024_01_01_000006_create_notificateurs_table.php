<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificateurs', function (Blueprint $table) {
            $table->increments('id');
            $table->string('nom', 100);
            $table->string('prenom', 100);
            $table->enum('profession', [
                'medecin',
                'dentiste',
                'pharmacien',
                'sage_femme',
                'infirmier',
                'autre',
            ]);
            $table->string('specialite', 100)->nullable()
                  ->comment('Spécialité médicale — renseignée si profession = medecin');
            $table->string('telephone', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('lieu_exercice', 200)->nullable();
            $table->unsignedInteger('centre_sante_id')->nullable();
            $table->timestamps();

            $table->foreign('centre_sante_id')
                  ->references('id')->on('centres_sante')
                  ->onUpdate('cascade')
                  ->onDelete('set null');

            $table->index('centre_sante_id');
            $table->index('profession');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificateurs');
    }
};
