<?php

namespace App\Services;

use App\Models\ConflictCase;
use App\Models\ConflictClassification;
use App\Models\Disputante;
use App\Models\MediationSession;
use App\Models\MediationTeam;
use App\Models\Agreement;
use App\Models\AgreementImplementation;
use App\Models\Municipio;
use App\Models\Posto;
use App\Models\Suco;
use App\Models\Aldeia;
use App\Models\ApplicationSetting;
use App\Models\KoboSyncLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class KoboSyncService
{
    protected string $apiUrl;
    protected string $assetId;
    protected string $username;
    protected string $password;

    public function __construct()
    {
        $this->apiUrl = ApplicationSetting::get('kobo_api_url', 'https://kf.kobotoolbox.org/api/v2');
        $this->assetId = ApplicationSetting::get('kobo_asset_id', 'aNRfdFykZyFir7ewq55Fsm');
        $this->username = ApplicationSetting::get('kobo_username', 'dnpcc2026');
        $this->password = env('KOBO_PASSWORD', '@dnpcc2026');
    }

    public function syncLive(?int $userId = null): array
    {
        $log = KoboSyncLog::create([
            'sync_started_at' => now(),
            'status' => 'Prosesa hela',
            'synced_by' => $userId,
        ]);

        try {
            $endpoint = rtrim($this->apiUrl, '/') . "/assets/{$this->assetId}/data/?format=json";
            $response = Http::withBasicAuth($this->username, $this->password)
                ->timeout(30)
                ->get($endpoint);

            if (!$response->successful()) {
                throw new \Exception("Erro koneksaun KoboToolbox (Status {$response->status()}): " . $response->body());
            }

            $data = $response->json();
            $results = $data['results'] ?? [];

            $total = count($results);
            $newCount = 0;
            $updateCount = 0;

            foreach ($results as $index => $sub) {
                $imported = $this->processSubmission($sub, $index + 1, $userId);
                if ($imported['is_new']) {
                    $newCount++;
                } else {
                    $updateCount++;
                }
            }

            $log->update([
                'sync_ended_at' => now(),
                'status' => 'Susesu',
                'total_fetched' => $total,
                'new_records' => $newCount,
                'updated_records' => $updateCount,
            ]);

            return [
                'success' => true,
                'message' => "Sinkronizasaun susesu! Total submissaun: {$total}, Dadus Foun: {$newCount}, Atualizadu: {$updateCount}",
                'total' => $total,
                'new' => $newCount,
                'updated' => $updateCount,
            ];
        } catch (\Throwable $e) {
            $log->update([
                'sync_ended_at' => now(),
                'status' => 'Falha',
                'error_details' => $e->getMessage(),
            ]);

            Log::error("Kobo sync error: " . $e->getMessage());

            return [
                'success' => false,
                'message' => "Falha atu sinkroniza ho KoboToolbox: " . $e->getMessage(),
            ];
        }
    }

    public function processSubmission(array $sub, int $rowNum, ?int $userId = null): array
    {
        return DB::transaction(function () use ($sub, $rowNum, $userId) {
            $koboId = (string)($sub['_id'] ?? '');
            $koboUuid = (string)($sub['_uuid'] ?? $sub['formhub/uuid'] ?? '');

            // Find existing by kobo_id or uuid
            $case = null;
            if ($koboId) {
                $case = ConflictCase::where('kobo_id', $koboId)->first();
            }
            if (!$case && $koboUuid) {
                $case = ConflictCase::where('kobo_uuid', $koboUuid)->first();
            }

            $isNew = false;
            if (!$case) {
                $isNew = true;
                $case = new ConflictCase();
            }

            // Extract fields
            $statusVal = $sub['Status'] ?? 'ativu';
            $statusLabel = match(strtolower($statusVal)) {
                'ativu' => 'Ativu',
                'iha prosesu', 'iha_mediasaun' => 'Iha Mediasaun',
                'rezolvidu' => 'Rezolvidu',
                'arkivadu' => 'Arkivadu',
                default => 'Ativu',
            };

            $rawKazu = $sub['group_ia2yk25/Numero_Kazu'] ?? $sub['N_meru_Kazu'] ?? $sub['Numero_Kazu'] ?? '';
            if (empty($rawKazu)) {
                $rawKazu = sprintf("SIKK-%s-%04d", date('Y'), $rowNum);
            } else {
                // Ensure unique case_number in DB
                $rawKazu = (string)$rawKazu;
                $exists = ConflictCase::where('case_number', $rawKazu)
                    ->when($case->id, fn($q) => $q->where('id', '!=', $case->id))
                    ->exists();
                if ($exists) {
                    $rawKazu = $rawKazu . '-' . ($koboId ?: $rowNum);
                }
            }

            $case->case_number = $rawKazu;
            $case->status = $statusLabel;
            $case->case_resolution_info = $sub['Informasaun_Jeral_Rezolve_Kazu'] ?? null;

            // Region
            $munName = $sub['group_tb7xu25/Provinsi'] ?? $sub['MUNICIPIO'] ?? null;
            $postoName = $sub['group_tb7xu25/Kabupatenkota'] ?? $sub['Posto'] ?? null;
            $sucoName = $sub['group_tb7xu25/Kecamatan'] ?? $sub['Suco'] ?? null;
            $aldeiaName = $sub['group_tb7xu25/Kelurahan'] ?? $sub['Aldeia'] ?? null;

            $mun = $munName ? Municipio::where('name', strtoupper(trim($munName)))->first() : null;
            $posto = $postoName ? Posto::where('name', strtoupper(trim($postoName)))->first() : null;
            $suco = $sucoName ? Suco::where('name', strtoupper(trim($sucoName)))->first() : null;
            $aldeia = $aldeiaName ? Aldeia::where('name', strtoupper(trim($aldeiaName)))->first() : null;

            $case->municipio_id = $mun?->id;
            $case->posto_id = $posto?->id;
            $case->suco_id = $suco?->id;
            $case->aldeia_id = $aldeia?->id;

            $case->municipio_name = $mun ? $mun->name : $munName;
            $case->posto_name = $posto ? $posto->name : $postoName;
            $case->suco_name = $suco ? $suco->name : $sucoName;
            $case->aldeia_name = $aldeia ? $aldeia->name : $aldeiaName;

            // GPS
            $mapVal = $sub['group_tb7xu25/Mapa_Lokalizasaun'] ?? $sub['Mapa Lokalizasaun'] ?? null;
            if ($mapVal && is_string($mapVal)) {
                $parts = explode(' ', trim($mapVal));
                if (count($parts) >= 2) {
                    $case->latitude = floatval($parts[0]);
                    $case->longitude = floatval($parts[1]);
                    $case->altitude = isset($parts[2]) ? floatval($parts[2]) : null;
                    $case->precision_meters = isset($parts[3]) ? floatval($parts[3]) : null;
                }
            } elseif (isset($sub['_Mapa Lokalizasaun_latitude'])) {
                $case->latitude = floatval($sub['_Mapa Lokalizasaun_latitude']);
                $case->longitude = floatval($sub['_Mapa Lokalizasaun_longitude']);
                $case->altitude = isset($sub['_Mapa Lokalizasaun_altitude']) ? floatval($sub['_Mapa Lokalizasaun_altitude']) : null;
                $case->precision_meters = isset($sub['_Mapa Lokalizasaun_precision']) ? floatval($sub['_Mapa Lokalizasaun_precision']) : null;
            }

            // Fallback: If no GPS point provided, use Municipio center so it places properly on the national map
            if (empty($case->latitude) && $mun) {
                $case->latitude = $mun->latitude;
                $case->longitude = $mun->longitude;
            }

            $regDate = $sub['group_ia2yk25/Data'] ?? $sub['Loron Rejistu'] ?? null;
            if ($regDate) {
                try {
                    $case->registration_date = Carbon::parse($regDate)->format('Y-m-d');
                } catch (\Exception $e) {
                    $case->registration_date = now()->format('Y-m-d');
                }
            } else {
                $case->registration_date = now()->format('Y-m-d');
            }

            $case->annual = $sub['group_ia2yk25/Annual'] ?? $sub['Annual'] ?? date('Y', strtotime($case->registration_date));
            $case->mensal = $sub['group_ia2yk25/Mensal'] ?? $sub['Mensal'] ?? null;
            $case->semanal = $sub['group_ia2yk25/Semanal'] ?? $sub['Semanal'] ?? null;
            $case->source_information = $sub['group_ia2yk25/Fonte_Informasaun'] ?? $sub['Fonte Informasaun'] ?? null;
            $case->source_information_other = $sub['group_ia2yk25/Seluk_Fonte_Informasaun'] ?? $sub['Seluk (Fonte Informasaun)'] ?? null;

            // Documentation & HR
            $case->human_rights_violation = $sub['group_documentation/Violasaun_Prins_piu_Direitu_Umanu'] ?? $sub['Violasaun Prinsípiu Direitu Umanu'] ?? null;
            $case->human_rights_violation_other = $sub['group_documentation/Seluk_Violasaun_Prins_piu_Direitu_Umanu'] ?? $sub['Seluk (Violasaun Prinsípiu Direitu Umanu)'] ?? null;
            $case->agreement_from_observation = $sub['group_documentation/Akordu_Husi_Observasaun'] ?? $sub['Akordu Husi Observasaun'] ?? null;
            $case->chronology = $sub['group_documentation/Kronologia'] ?? $sub['Kronologia'] ?? null;
            $case->coordinator_signature_path = $sub['group_documentation/Assinatura_Koordenador'] ?? $sub['Assinatura Koordenador'] ?? null;
            $case->coordinator_signature_url = $sub['group_documentation/Assinatura_Koordenador_URL'] ?? $sub['Assinatura Koordenador_URL'] ?? null;

            // Kobo metadata
            $case->kobo_id = $koboId;
            $case->kobo_uuid = $koboUuid;
            $case->kobo_submission_time = $sub['_submission_time'] ?? null;
            $case->kobo_validation_status = $sub['_validation_status'] ?? 'Approved';
            $case->kobo_status = $sub['_status'] ?? 'submitted_via_web';
            $case->kobo_submitted_by = $sub['username'] ?? $sub['_submitted_by'] ?? null;
            $case->kobo_version = $sub['__version__'] ?? null;
            $case->meta_root_uuid = $sub['meta/rootUuid'] ?? null;
            $case->kobo_index = $sub['_index'] ?? $rowNum;
            $case->created_by = $userId;

            $case->save();

            // 1. Classification
            ConflictClassification::updateOrCreate(
                ['conflict_case_id' => $case->id],
                [
                    'conflict_type' => $sub['group_klasifikasaun/Tipu_Konflitu'] ?? $sub['Tipu Konflitu'] ?? null,
                    'conflict_type_other' => $sub['group_klasifikasaun/Seluk_Tipu_Konflitu'] ?? $sub['Seluk (Tipu Konflitu)'] ?? null,
                    'conflict_level' => $sub['group_klasifikasaun/Nivel_Konflitu'] ?? $sub['Nivel Konflitu'] ?? null,
                    'root_cause' => $sub['group_klasifikasaun/Abut_Konflitu'] ?? $sub['Abut Konflitu'] ?? null,
                    'root_cause_other' => $sub['group_klasifikasaun/Seluk_Abut_Konflitu'] ?? $sub['Seluk (Abut Konflitu)'] ?? null,
                    'consequence' => $sub['group_klasifikasaun/Konsekuensia_Konflitu'] ?? $sub['Konsekuensia Konflitu'] ?? null,
                    'consequence_other' => $sub['group_klasifikasaun/Seluk_Konsekuensia_Konflitu'] ?? $sub['Seluk (Konsekuensia Konflitu)'] ?? null,
                    'conflict_nature' => $sub['group_klasifikasaun/Natureza_Konflitus'] ?? $sub['Natureza Konflitus'] ?? null,
                    'involve_crime' => $sub['group_klasifikasaun/Involve_Krime'] ?? $sub['Involve Krime'] ?? null,
                    'public_crime_type' => $sub['group_klasifikasaun/Tipu_Krime_Publiku'] ?? $sub['Tipu Krime Publiku'] ?? null,
                    'public_crime_other' => $sub['group_klasifikasaun/Seluk_Krime_Publiku'] ?? $sub['Seluk (Krime Publiku)'] ?? null,
                    'semi_public_crime_type' => $sub['group_klasifikasaun/Tipu_Krime_Semi_Publiku'] ?? $sub['Tipu Krime Semi Publiku'] ?? null,
                    'semi_public_crime_other' => $sub['group_klasifikasaun/Seluk_Krime_Semi_Publiku'] ?? $sub['Seluk (Krime Semi Publiku)'] ?? null,
                ]
            );

            // 2. Disputante A
            $nameA = $sub['group_disputante_a/Nome_Kompletu_Disputante_A'] ?? $sub['Nome Kompletu Disputante A'] ?? null;
            if ($nameA) {
                $dispMunA = $sub['group_disputante_a/Munispio_Disputante_A'] ?? $sub['Munispio  Disputante A'] ?? null;
                $mRecordA = $dispMunA ? Municipio::where('name', strtoupper(trim($dispMunA)))->first() : null;

                Disputante::updateOrCreate(
                    ['conflict_case_id' => $case->id, 'party_type' => 'A'],
                    [
                        'full_name' => $nameA,
                        'gender' => $sub['group_disputante_a/Jeneru_Disputante_A'] ?? $sub['Jeneru (Disputante A)'] ?? 'Mane',
                        'municipio_id' => $mRecordA?->id,
                        'municipio_name' => $dispMunA,
                        'posto_name' => $sub['group_disputante_a/Posto_Disputante_A'] ?? $sub['Posto (Munispio  Disputante A)'] ?? null,
                        'suco_name' => $sub['group_disputante_a/Suco_Disputante_A'] ?? $sub['Suco (Munispio  Disputante A)'] ?? null,
                        'aldeia_name' => $sub['group_disputante_a/Aldeia_Disputante_A'] ?? $sub['Aldeia (Munispio  Disputante A)'] ?? null,
                        'occupation' => $sub['group_disputante_a/Okupasaun_Disputante_A'] ?? $sub['Okupasaun (Disputante A)'] ?? null,
                        'occupation_other' => $sub['group_disputante_a/Seluk_Okupasaun_Disputante_A'] ?? $sub['Seluk (Okupasaun (Disputante A))'] ?? null,
                        'disputant_type' => $sub['group_disputante_a/Tipu_Disputante_A'] ?? $sub['Tipu Disputante A'] ?? 'Individuál',
                        'group_name' => $sub['group_disputante_a/Lista_naran_Grupo_Tipu_Disputante_A'] ?? $sub['Lista naran Grupo (Tipu Disputante A)'] ?? null,
                        'vulnerability_1' => $sub['group_disputante_a/Vulnerabilidade_1_Tipu_Disputante_A'] ?? $sub['Vulnerabilidade 1 Tipu Disputante A'] ?? null,
                        'vulnerability_2' => $sub['group_disputante_a/Vulnerabilidade_2_Tipu_Disputante_A'] ?? $sub['Vulnerabilidade 2 Tipu Disputante A'] ?? null,
                        'referral_type' => $sub['group_disputante_a/Tipu_Referal_Disputante_A'] ?? $sub['Tipu Referal Disputante A'] ?? null,
                    ]
                );
            }

            // 3. Disputante B
            $nameB = $sub['group_disputante_b/Nome_Kompletu_Disputante_B'] ?? $sub['Nome Kompletu Disputante B'] ?? null;
            if ($nameB) {
                $dispMunB = $sub['group_disputante_b/Munispio_Disputante_B'] ?? $sub['Munispio  Disputante B'] ?? null;
                $mRecordB = $dispMunB ? Municipio::where('name', strtoupper(trim($dispMunB)))->first() : null;

                Disputante::updateOrCreate(
                    ['conflict_case_id' => $case->id, 'party_type' => 'B'],
                    [
                        'full_name' => $nameB,
                        'gender' => $sub['group_disputante_b/Jeneru_Disputante_B'] ?? $sub['Jeneru (Disputante B)'] ?? 'Feto',
                        'municipio_id' => $mRecordB?->id,
                        'municipio_name' => $dispMunB,
                        'posto_name' => $sub['group_disputante_b/Posto_Disputante_B'] ?? $sub['Posto (Munispio  Disputante B)'] ?? null,
                        'suco_name' => $sub['group_disputante_b/Suco_Disputante_B'] ?? $sub['Suco (Munispio  Disputante B)'] ?? null,
                        'aldeia_name' => $sub['group_disputante_b/Aldeia_Disputante_B'] ?? $sub['Aldeia (Munispio  Disputante B)'] ?? null,
                        'occupation' => $sub['group_disputante_b/Okupasaun_Disputante_B'] ?? $sub['Okupasaun (Disputante B)'] ?? null,
                        'occupation_other' => $sub['group_disputante_b/Seluk_Okupasaun_Disputante_B'] ?? $sub['Seluk (Okupasaun (Disputante B))'] ?? null,
                        'disputant_type' => $sub['group_disputante_b/Tipu_Disputante_B'] ?? $sub['Tipu Disputante B'] ?? 'Individuál',
                        'group_name' => $sub['group_disputante_b/Lista_naran_Grupo_Tipu_Disputante_B'] ?? $sub['Lista naran Grupo (Tipu Disputante B)'] ?? null,
                        'vulnerability_1' => $sub['group_disputante_b/Vulnerabilidade_1_Tipu_Disputante_B'] ?? $sub['Vulnerabilidade 1 Tipu Disputante B'] ?? null,
                        'vulnerability_2' => $sub['group_disputante_b/Vulnerabilidade_2_Tipu_Disputante_B'] ?? $sub['Vulnerabilidade 2 Tipu Disputante B'] ?? null,
                        'referral_type' => $sub['group_disputante_b/Tipu_Referal_Disputante_B'] ?? $sub['Tipu Referal Disputante B'] ?? null,
                    ]
                );
            }

            // 4. Mediation Sessions
            $hadPrev = $sub['group_mediasaun/Mediasaun_Uluk_Ona'] ?? $sub['Mediasaun Uluk Ona'] ?? 'Lae';
            $dnpDecision = $sub['group_mediasaun/Desizaun_DNPKK'] ?? $sub['Desizaun DNPKK'] ?? 'Fasilita mediasaun';

            MediationSession::updateOrCreate(
                ['conflict_case_id' => $case->id, 'session_number' => 1],
                [
                    'had_previous_mediation' => $hadPrev,
                    'previous_mediation_other' => $sub['group_mediasaun/Seluk_Mediasaun_Uluk_Ona'] ?? $sub['Seluk (Mediasaun Uluk Ona)'] ?? null,
                    'profile_submission_date' => $sub['group_mediasaun/Data_Submisaun_Perfil_Konfilitu'] ?? $sub['Data Submisaun Perfil Konfilitu'] ?? null,
                    'dnpcc_decision' => $dnpDecision,
                    'decision_date' => $sub['group_mediasaun/Data_Desizaun'] ?? $sub['Data Desizaun'] ?? null,
                    'archive_reason' => $sub['group_mediasaun/Razaun_Arkivu'] ?? $sub['Razaun Arkivu'] ?? null,
                    'crime_participation' => $sub['group_mediasaun/Partisipasaun_Krime'] ?? $sub['Partisipasaun Krime'] ?? null,
                    'total_sessions_count' => 1,
                    'session_date' => $case->registration_date,
                    'session_result' => 'Prosesu mediasi hala\'o ho susesu.',
                ]
            );

            // 5. Mediation Team
            $teamSummary = $sub['group_ekipa/Ekipa_Halo_Mediasaun'] ?? $sub['Ekipa Halo Mediasaun'] ?? null;
            MediationTeam::updateOrCreate(
                ['conflict_case_id' => $case->id],
                [
                    'team_summary' => $teamSummary,
                    'involves_dnpcc' => !empty($sub['group_ekipa/Ekipa_Halo_Mediasaun/dnpcc']) || !empty($sub['Ekipa Halo Mediasaun/DNPCC']),
                    'involves_community_leader' => !empty($sub['group_ekipa/Ekipa_Halo_Mediasaun/lider_komunitariu']) || !empty($sub['Ekipa Halo Mediasaun/Lider Komunitariu']),
                    'involves_pntl' => !empty($sub['group_ekipa/Ekipa_Halo_Mediasaun/pntl']) || !empty($sub['Ekipa Halo Mediasaun/PNTL']),
                    'involves_land_property' => !empty($sub['group_ekipa/Ekipa_Halo_Mediasaun/teras_e_propriedade']) || !empty($sub['Ekipa Halo Mediasaun/Teras e Propriedade']),
                    'involves_other' => !empty($sub['group_ekipa/Ekipa_Halo_Mediasaun/seluk']) || !empty($sub['Ekipa Halo Mediasaun/Seluk']),
                ]
            );

            // 6. Agreement & Implementation
            $hasAgreed = $sub['group_akordu/Akordu'] ?? $sub['Akordu'] ?? 'Iha';
            $agreement = Agreement::updateOrCreate(
                ['conflict_case_id' => $case->id],
                [
                    'has_agreement' => $hasAgreed,
                    'agreement_sign_date' => $sub['group_akordu/Data_Asinatura_Akordu'] ?? $sub['Data Asinatura Akordu'] ?? null,
                    'evaluation_monitoring_reason' => $sub['group_akordu/Razaun_Avaliasaun_no_Monitorizasaun'] ?? $sub['Razaun Avaliasaun no Monitorizasaun'] ?? null,
                    'mediation_entity' => $sub['group_akordu/Entidade_Halo_Mediasaun'] ?? $sub['Entidade Halo Mediasaun'] ?? null,
                    'mediation_entity_other' => $sub['group_akordu/Seluk_Entidade_Halo_Mediasaun'] ?? $sub['Seluk (Entidade Halo Mediasaun)'] ?? null,
                    'agreement_content' => 'Párte sira konkorda atu la repete tan konflitu no hametin paz komunitária.',
                ]
            );

            $impStatus = $sub['group_akordu/Implementasaun_Akordu'] ?? $sub['Implementasaun Akordu'] ?? 'Totál';
            AgreementImplementation::updateOrCreate(
                ['conflict_case_id' => $case->id, 'agreement_id' => $agreement->id],
                [
                    'implementation_status' => $impStatus,
                    'monitoring_date' => $agreement->agreement_sign_date ?? now(),
                    'monitoring_notes' => 'Akordu implementadu ho di\'ak tuir planu.',
                ]
            );

            return ['is_new' => $isNew, 'case' => $case];
        });
    }
}
