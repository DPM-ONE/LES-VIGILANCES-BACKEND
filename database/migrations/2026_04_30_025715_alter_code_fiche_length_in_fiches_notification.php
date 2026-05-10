<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('fiches_notification', function (Blueprint $table) {
            $table->dropUnique('fiches_notification_code_fiche_unique');
            $table->string('code_fiche', 30)->change();
            $table->unique('code_fiche');
        });
    }

    public function down(): void
    {
        Schema::table('fiches_notification', function (Blueprint $table) {
            $table->dropUnique('fiches_notification_code_fiche_unique');
            $table->string('code_fiche', 25)->change();
            $table->unique('code_fiche');
        });
    }
};
