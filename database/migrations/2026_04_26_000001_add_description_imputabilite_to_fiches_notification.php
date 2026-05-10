<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fiches_notification', function (Blueprint $table) {
            $table->text('description_imputabilite')
                  ->nullable()
                  ->after('dechallenge_disparition_ei');
        });
    }

    public function down(): void
    {
        Schema::table('fiches_notification', function (Blueprint $table) {
            $table->dropColumn('description_imputabilite');
        });
    }
};
