<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('municipios', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique(); // AILEU, AINARO, etc.
            $table->string('code')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->timestamps();
        });

        Schema::create('postos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('municipio_id')->nullable()->constrained('municipios')->nullOnDelete();
            $table->string('name')->index();
            $table->string('label')->nullable();
            $table->string('filter_provinsi')->index(); // links to MUNICIPIO
            $table->timestamps();
        });

        Schema::create('sucos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('posto_id')->nullable()->constrained('postos')->nullOnDelete();
            $table->string('name')->index();
            $table->string('label')->nullable();
            $table->string('filter_kabupatenkota')->index(); // links to Posto name
            $table->timestamps();
        });

        Schema::create('aldeias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('suco_id')->nullable()->constrained('sucos')->nullOnDelete();
            $table->string('name')->index();
            $table->string('label')->nullable();
            $table->string('filter_kecamatan')->index(); // links to Suco name
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aldeias');
        Schema::dropIfExists('sucos');
        Schema::dropIfExists('postos');
        Schema::dropIfExists('municipios');
    }
};
