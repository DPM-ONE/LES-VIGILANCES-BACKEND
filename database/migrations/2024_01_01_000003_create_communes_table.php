<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('communes', function (Blueprint $table) {
            $table->smallIncrements('id');
            $table->unsignedTinyInteger('departement_id');
            $table->string('nom', 100);
            $table->timestamps();

            $table->foreign('departement_id')
                  ->references('id')->on('departements')
                  ->onUpdate('cascade')
                  ->onDelete('restrict');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('communes');
    }
};
