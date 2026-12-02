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
        Schema::table('disputantes', function (Blueprint $table) {
            $table->dropIndex('disputantes_full_name_index');
        });

        Schema::table('disputantes', function (Blueprint $table) {
            $table->text('full_name')->change();
        });

        Schema::table('mediation_sessions', function (Blueprint $table) {
            $table->text('mediator_names')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('disputantes', function (Blueprint $table) {
            $table->string('full_name', 255)->change();
            $table->index('full_name', 'disputantes_full_name_index');
        });

        Schema::table('mediation_sessions', function (Blueprint $table) {
            $table->string('mediator_names', 255)->nullable()->change();
        });
    }
};
