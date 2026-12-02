<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conflict_cases', function (Blueprint $table) {
            $table->id();
            $table->string('case_number')->unique()->index(); // Númeru Kazu
            $table->string('status')->default('Ativu')->index(); // Status
            $table->string('case_resolution_info')->nullable(); // Informasaun Jeral Rezolve Kazu

            // Administrative Region
            $table->foreignId('municipio_id')->nullable()->constrained('municipios')->nullOnDelete();
            $table->foreignId('posto_id')->nullable()->constrained('postos')->nullOnDelete();
            $table->foreignId('suco_id')->nullable()->constrained('sucos')->nullOnDelete();
            $table->foreignId('aldeia_id')->nullable()->constrained('aldeias')->nullOnDelete();

            // Text representations for fast display/search & historical preservation
            $table->string('municipio_name')->nullable()->index();
            $table->string('posto_name')->nullable()->index();
            $table->string('suco_name')->nullable()->index();
            $table->string('aldeia_name')->nullable()->index();

            // Location & GPS
            $table->string('location_name')->nullable(); // Mapa Lokalizasaun
            $table->decimal('latitude', 11, 8)->nullable()->index();
            $table->decimal('longitude', 11, 8)->nullable()->index();
            $table->decimal('altitude', 8, 2)->nullable();
            $table->decimal('precision_meters', 8, 2)->nullable();

            // Dates & Time Period
            $table->date('registration_date')->nullable()->index(); // Loron Rejistu
            $table->string('annual', 10)->nullable()->index(); // Annual
            $table->string('mensal', 20)->nullable()->index(); // Mensal
            $table->string('semanal', 30)->nullable()->index(); // Semanal

            // Source
            $table->string('source_information')->nullable()->index(); // Fonte Informasaun
            $table->string('source_information_other')->nullable();

            // Human Rights & Documentation
            $table->string('human_rights_violation')->nullable(); // Violasaun Prinsípiu Direitu Umanu
            $table->string('human_rights_violation_other')->nullable();
            $table->text('agreement_from_observation')->nullable(); // Akordu Husi Observasaun
            $table->date('agreement_observation_date')->nullable();
            $table->longText('chronology')->nullable(); // Kronologia

            // File Uploads
            $table->string('report_document_path')->nullable();
            $table->string('report_document_url')->nullable();
            $table->string('evidence_photo_path')->nullable();
            $table->string('evidence_photo_url')->nullable();
            $table->string('coordinator_signature_path')->nullable();
            $table->string('coordinator_signature_url')->nullable();
            $table->string('coordinator_photo_path')->nullable();
            $table->string('coordinator_photo_url')->nullable();

            $table->string('notification_status')->nullable(); // Notifikasaun
            $table->timestamp('sent_to_dnpkk_server_at')->nullable(); // Data Manda mai Server DNPKK

            // KoboToolbox / Migration metadata
            $table->string('kobo_id')->nullable()->index();
            $table->string('kobo_uuid')->nullable()->index();
            $table->string('kobo_submission_time')->nullable();
            $table->string('kobo_validation_status')->nullable();
            $table->string('kobo_status')->nullable();
            $table->string('kobo_submitted_by')->nullable();
            $table->string('kobo_version')->nullable();
            $table->string('meta_root_uuid')->nullable();
            $table->integer('kobo_index')->nullable();

            // Ownership & Audit
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conflict_cases');
    }
};
