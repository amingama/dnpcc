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
        Schema::table('mediation_teams', function (Blueprint $table) {
            if (!Schema::hasColumn('mediation_teams', 'selected_entities')) {
                $table->json('selected_entities')->nullable()->after('team_summary');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mediation_teams', function (Blueprint $table) {
            if (Schema::hasColumn('mediation_teams', 'selected_entities')) {
                $table->dropColumn('selected_entities');
            }
        });
    }
};
