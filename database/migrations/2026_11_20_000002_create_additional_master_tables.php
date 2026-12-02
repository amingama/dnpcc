<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Add is_active to administrative region tables if missing
        if (Schema::hasTable('municipios') && !Schema::hasColumn('municipios', 'is_active')) {
            Schema::table('municipios', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('longitude');
            });
        }
        if (Schema::hasTable('postos') && !Schema::hasColumn('postos', 'is_active')) {
            Schema::table('postos', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('filter_provinsi');
            });
        }
        if (Schema::hasTable('sucos') && !Schema::hasColumn('sucos', 'is_active')) {
            Schema::table('sucos', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('filter_kabupatenkota');
            });
        }
        if (Schema::hasTable('aldeias') && !Schema::hasColumn('aldeias', 'is_active')) {
            Schema::table('aldeias', function (Blueprint $table) {
                $table->boolean('is_active')->default(true)->after('filter_kecamatan');
            });
        }

        // 2. Natureza Konflitus
        if (!Schema::hasTable('master_conflict_natures')) {
            Schema::create('master_conflict_natures', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            $now = now();
            DB::table('master_conflict_natures')->insert([
                ['name' => "Sivil De'it", 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => "Sivil no Krime", 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => "Krime Deit", 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        // 3. Involve Krime
        if (!Schema::hasTable('master_crime_involvements')) {
            Schema::create('master_crime_involvements', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            $now = now();
            DB::table('master_crime_involvements')->insert([
                ['name' => "Krime Públiku", 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => "Krime Semi Públiku", 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
                ['name' => "La Iha Krime", 'is_active' => true, 'created_at' => $now, 'updated_at' => $now],
            ]);
        }

        // 4. Mediasaun Uluk Ona
        if (!Schema::hasTable('master_previous_mediations')) {
            Schema::create('master_previous_mediations', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            $now = now();
            $items = [
                'Lae',
                'Xefe Suku',
                'Xefe Aldeia',
                'KPK',
                'Clínica Acesso Justiça/Defensoria Públika',
                'MSSI',
                'Tribunál',
                'Seluk',
            ];
            foreach ($items as $item) {
                DB::table('master_previous_mediations')->insert([
                    'name' => $item, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now
                ]);
            }
        }

        // 5. Desizaun DNPKK / DNPCC
        if (!Schema::hasTable('master_dnpcc_decisions')) {
            Schema::create('master_dnpcc_decisions', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            $now = now();
            $items = ['Fasilita mediasaun', 'Halo Observasaun', 'Arkivu'];
            foreach ($items as $item) {
                DB::table('master_dnpcc_decisions')->insert([
                    'name' => $item, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now
                ]);
            }
        }

        // 6. Razaun Arkivu
        if (!Schema::hasTable('master_archive_reasons')) {
            Schema::create('master_archive_reasons', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            $now = now();
            $items = [
                'Liu Prazu (Liu Tinan 2)',
                'DNPKK La Iha Kompeténsia',
                'La Iha Konsentimentu Disputante',
                'Risku Konflitu Ki’ik Liu',
                'DNPKK La Iha Tempu/Funsionáriu',
                'Seluk',
            ];
            foreach ($items as $item) {
                DB::table('master_archive_reasons')->insert([
                    'name' => $item, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now
                ]);
            }
        }

        // 7. Implementasaun Akordu
        if (!Schema::hasTable('master_agreement_implementations')) {
            Schema::create('master_agreement_implementations', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            $now = now();
            $items = ['Totál', 'Parsiál', 'La kumpre'];
            foreach ($items as $item) {
                DB::table('master_agreement_implementations')->insert([
                    'name' => $item, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now
                ]);
            }
        }

        // 8. Violasaun Prinsípiu Direitu Umanu
        if (!Schema::hasTable('master_human_rights_violations')) {
            Schema::create('master_human_rights_violations', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            $now = now();
            $items = [
                'La Iha Violasaun',
                'La Iha Imparsialidade',
                'La Ho Livre',
                'Rezolve Krime Públiku Ida',
                'La Iha Konfidensialidade',
                'Seluk',
            ];
            foreach ($items as $item) {
                DB::table('master_human_rights_violations')->insert([
                    'name' => $item, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now
                ]);
            }
        }

        // 9. Kompozisaun Ekipa Mediasaun Direitu Umanu
        if (!Schema::hasTable('master_mediation_team_entities')) {
            Schema::create('master_mediation_team_entities', function (Blueprint $table) {
                $table->id();
                $table->string('name')->unique();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
            $now = now();
            $items = [
                'DNPCC',
                'Lider Komunitáriu',
                'PNTL',
                'Terras e Propriedades',
                'Seluk',
            ];
            foreach ($items as $item) {
                DB::table('master_mediation_team_entities')->insert([
                    'name' => $item, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('master_mediation_team_entities');
        Schema::dropIfExists('master_human_rights_violations');
        Schema::dropIfExists('master_agreement_implementations');
        Schema::dropIfExists('master_archive_reasons');
        Schema::dropIfExists('master_dnpcc_decisions');
        Schema::dropIfExists('master_previous_mediations');
        Schema::dropIfExists('master_crime_involvements');
        Schema::dropIfExists('master_conflict_natures');
    }
};
