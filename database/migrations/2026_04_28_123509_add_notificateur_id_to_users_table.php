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
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedInteger('notificateur_id')
                  ->nullable()
                  ->unique()
                  ->after('email');

            $table->foreign('notificateur_id')
                  ->references('id')
                  ->on('notificateurs')
                  ->onDelete('set null');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['notificateur_id']);
            $table->dropColumn('notificateur_id');
        });
    }
};
