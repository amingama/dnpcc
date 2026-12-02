<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Status Master
        Schema::create('master_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('badge_class')->default('bg-secondary');
            $table->string('marker_color')->default('#6c757d');
            $table->boolean('is_active')->default(true);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Tipu Konflitu Master
        Schema::create('master_conflict_types', function (Blueprint $table) {
            $table->id();
            $table->string('code')->nullable();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Nivel Konflitu Master
        Schema::create('master_conflict_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('badge_class')->default('bg-secondary');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Fonte Informasaun Master
        Schema::create('master_conflict_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Abut Konflitu Master
        Schema::create('master_conflict_causes', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Konsekuensia Konflitu Master
        Schema::create('master_conflict_consequences', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Tipu Krime Master (Public & Semi-Public)
        Schema::create('master_crime_types', function (Blueprint $table) {
            $table->id();
            $table->string('category'); // 'Publiku' or 'Semi Publiku'
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['category', 'name']);
        });

        // Okupasaun Master
        Schema::create('master_occupations', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Vulnerabilidade Master
        Schema::create('master_vulnerabilities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Tipu Referal Master
        Schema::create('master_referrals', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Entidade Halo Mediasaun Master
        Schema::create('master_mediation_entities', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('master_mediation_entities');
        Schema::dropIfExists('master_referrals');
        Schema::dropIfExists('master_vulnerabilities');
        Schema::dropIfExists('master_occupations');
        Schema::dropIfExists('master_crime_types');
        Schema::dropIfExists('master_conflict_consequences');
        Schema::dropIfExists('master_conflict_causes');
        Schema::dropIfExists('master_conflict_sources');
        Schema::dropIfExists('master_conflict_levels');
        Schema::dropIfExists('master_conflict_types');
        Schema::dropIfExists('master_statuses');
    }
};
