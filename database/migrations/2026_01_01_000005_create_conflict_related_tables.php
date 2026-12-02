<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Conflict Classifications (TAB 2)
        Schema::create('conflict_classifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conflict_case_id')->constrained('conflict_cases')->cascadeOnDelete();
            $table->string('conflict_type')->nullable()->index(); // Tipu Konflitu
            $table->string('conflict_type_other')->nullable();
            $table->string('conflict_level')->nullable()->index(); // Nivel Konflitu
            $table->string('root_cause')->nullable(); // Abut Konflitu
            $table->string('root_cause_other')->nullable();
            $table->string('consequence')->nullable(); // Konsekuensia Konflitu
            $table->string('consequence_other')->nullable();
            $table->string('conflict_nature')->nullable(); // Natureza Konflitus
            $table->string('involve_crime')->nullable(); // Involve Krime
            $table->string('public_crime_type')->nullable(); // Tipu Krime Publiku
            $table->string('public_crime_other')->nullable();
            $table->string('semi_public_crime_type')->nullable(); // Tipu Krime Semi Publiku
            $table->string('semi_public_crime_other')->nullable();
            $table->timestamps();
        });

        // 2. Disputantes (TAB 3 & TAB 4 + Multiple Disputants)
        Schema::create('disputantes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conflict_case_id')->constrained('conflict_cases')->cascadeOnDelete();
            $table->string('party_type', 10)->default('A'); // 'A', 'B', 'C', 'Grupu'...
            $table->string('full_name')->index(); // Nome Kompletu Disputante
            $table->string('gender')->nullable(); // Jeneru
            $table->foreignId('municipio_id')->nullable()->constrained('municipios')->nullOnDelete();
            $table->foreignId('posto_id')->nullable()->constrained('postos')->nullOnDelete();
            $table->foreignId('suco_id')->nullable()->constrained('sucos')->nullOnDelete();
            $table->foreignId('aldeia_id')->nullable()->constrained('aldeias')->nullOnDelete();
            $table->string('municipio_name')->nullable();
            $table->string('posto_name')->nullable();
            $table->string('suco_name')->nullable();
            $table->string('aldeia_name')->nullable();
            $table->string('occupation')->nullable(); // Okupasaun
            $table->string('occupation_other')->nullable();
            $table->string('disputant_type')->nullable(); // Tipu Disputante: Individuál / Grupu
            $table->string('group_name')->nullable(); // Lista naran Grupo
            $table->string('vulnerability_1')->nullable(); // Vulnerabilidade 1
            $table->string('vulnerability_1_other')->nullable();
            $table->string('vulnerability_2')->nullable(); // Vulnerabilidade 2
            $table->string('vulnerability_2_other')->nullable();
            $table->string('referral_type')->nullable(); // Tipu Referal
            $table->string('referral_type_other')->nullable();
            $table->string('phone')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // 3. Mediation Sessions (TAB 5)
        Schema::create('mediation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conflict_case_id')->constrained('conflict_cases')->cascadeOnDelete();
            $table->string('had_previous_mediation')->nullable(); // Mediasaun Uluk Ona
            $table->string('previous_mediation_other')->nullable();
            $table->date('profile_submission_date')->nullable(); // Data Submisaun Perfil Konfilitu
            $table->string('dnpcc_decision')->nullable(); // Desizaun DNPKK
            $table->date('decision_date')->nullable(); // Data Desizaun
            $table->string('archive_reason')->nullable(); // Razaun Arkivu
            $table->string('archive_reason_other')->nullable();
            $table->date('final_archive_date')->nullable(); // Data Arkivu Finál
            $table->string('crime_participation')->nullable(); // Partisipasaun Krime
            $table->date('crime_participation_date')->nullable(); // Data Partisipasaun Krime
            $table->integer('total_sessions_count')->default(1); // Númeru Total Sesaun
            $table->integer('session_number')->nullable();
            $table->date('session_date')->nullable();
            $table->string('mediator_names')->nullable();
            $table->text('session_result')->nullable();
            $table->text('chronology')->nullable();
            $table->timestamps();
        });

        // 4. Mediation Teams (TAB 7)
        Schema::create('mediation_teams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conflict_case_id')->constrained('conflict_cases')->cascadeOnDelete();
            $table->string('team_summary')->nullable(); // Ekipa Halo Mediasaun
            $table->boolean('involves_dnpcc')->default(false);
            $table->boolean('involves_community_leader')->default(false);
            $table->boolean('involves_pntl')->default(false);
            $table->boolean('involves_land_property')->default(false);
            $table->boolean('involves_other')->default(false);
            $table->string('other_team_details')->nullable();
            $table->text('member_names')->nullable();
            $table->timestamps();
        });

        // 5. Agreements (TAB 6)
        Schema::create('agreements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conflict_case_id')->constrained('conflict_cases')->cascadeOnDelete();
            $table->string('has_agreement')->nullable(); // Akordu: Iha / la Iha
            $table->date('agreement_sign_date')->nullable(); // Data Asinatura Akordu
            $table->text('evaluation_monitoring_reason')->nullable(); // Razaun Avaliasaun no Monitorizasaun
            $table->longText('agreement_content')->nullable();
            $table->string('document_path')->nullable();
            $table->string('mediation_entity')->nullable(); // Entidade Halo Mediasaun
            $table->string('mediation_entity_other')->nullable();
            $table->timestamps();
        });

        // 6. Agreement Implementations
        Schema::create('agreement_implementations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conflict_case_id')->constrained('conflict_cases')->cascadeOnDelete();
            $table->foreignId('agreement_id')->nullable()->constrained('agreements')->nullOnDelete();
            $table->string('implementation_status')->nullable(); // Totál, Parsiál, La kumpre
            $table->date('monitoring_date')->nullable();
            $table->text('monitoring_notes')->nullable();
            $table->string('verified_by')->nullable();
            $table->timestamps();
        });

        // 7. Monitoring Records (BAB VIII)
        Schema::create('monitoring_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conflict_case_id')->constrained('conflict_cases')->cascadeOnDelete();
            $table->date('visit_date');
            $table->string('monitoring_status'); // Ativu, Iha Prosesu, Rezolvidu, Arkivadu
            $table->text('field_findings')->nullable(); // Rezultadu vizita kampu
            $table->string('agreement_compliance')->nullable(); // Cumprimento akordu
            $table->text('violation_notes')->nullable(); // Violasaun akordu
            $table->text('unresolved_reasons')->nullable(); // Razaun kazu seidauk rezolve
            $table->string('documentation_file')->nullable();
            $table->foreignId('monitored_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // 8. Documents & Photos (TAB 8)
        Schema::create('conflict_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conflict_case_id')->constrained('conflict_cases')->cascadeOnDelete();
            $table->string('title');
            $table->string('file_path');
            $table->string('file_type', 50)->nullable(); // pdf, docx, xlsx, etc.
            $table->unsignedBigInteger('file_size')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('conflict_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('conflict_case_id')->constrained('conflict_cases')->cascadeOnDelete();
            $table->string('title')->nullable();
            $table->string('file_path');
            $table->string('caption')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conflict_photos');
        Schema::dropIfExists('conflict_documents');
        Schema::dropIfExists('monitoring_records');
        Schema::dropIfExists('agreement_implementations');
        Schema::dropIfExists('agreements');
        Schema::dropIfExists('mediation_teams');
        Schema::dropIfExists('mediation_sessions');
        Schema::dropIfExists('disputantes');
        Schema::dropIfExists('conflict_classifications');
    }
};
