<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('departements', function (Blueprint $table) {
            $table->tinyIncrements('id');
            $table->string('nom', 100);
            $table->string('chef_lieu', 100);
            $table->string('code', 5)->unique()->comment('Code court ex: BZV, PNR, NIA');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('departements');
    }
};
