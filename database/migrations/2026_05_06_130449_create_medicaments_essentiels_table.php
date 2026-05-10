<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('medicaments_essentiels')) {
            return; // Table déjà créée manuellement
        }

        Schema::create('medicaments_essentiels', function (Blueprint $table) {
            $table->id();
            $table->string('nom');
            $table->string('forme')->nullable();
            $table->string('dosage')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicaments_essentiels');
    }
};
