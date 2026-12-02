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
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class DataImportService
{
    public function importExcel(string $filePath, ?int $userId = null): array
    {
        if (!file_exists($filePath)) {
            return ['success' => false, 'message' => "Arkivu la eziste: {$filePath}"];
        }

        try {
            $spreadsheet = IOFactory::load($filePath);
            $sheet = $spreadsheet->getSheetByName('Centro_Data_DNPCC') ?? $spreadsheet->getActiveSheet();
            $rows = $sheet->toArray(null, true, false, false);

            if (empty($rows) || count($rows) < 2) {
                return ['success' => false, 'message' => 'Arkivu Excel mamuk ka la iha dadus!'];
            }

            $headers = array_map(fn($h) => trim((string)$h), $rows[0]);
            $headerMap = array_flip($headers);

            $successCount = 0;
            $failCount = 0;
            $errors = [];

            // Cache administrative regions
            $municipios = Municipio::all()->keyBy(fn($m) => strtoupper(trim($m->name)));
            $postos = Posto::all()->keyBy(fn($p) => strtoupper(trim($p->name)));
            $sucos = Suco::all()->keyBy(fn($s) => strtoupper(trim($s->name)));
            $aldeias = Aldeia::all()->keyBy(fn($a) => strtoupper(trim($a->name)));

            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];

                // If empty row, skip
                $nonEmpty = array_filter($row, fn($val) => !is_null($val) && trim((string)$val) !== '');
                if (empty($nonEmpty)) {
                    continue;
                }

                $get = function($key) use ($row, $headerMap) {
                    if (isset($headerMap[$key]) && isset($row[$headerMap[$key]])) {
                        $val = $row[$headerMap[$key]];
                        return is_string($val) ? trim($val) : $val;
                    }
                    return null;
                };

                try {
                    DB::transaction(function () use ($get, $i, $municipios, $postos, $sucos, $aldeias, $userId) {
                        $koboId = (string)($get('_id') ?? '');
                        $koboUuid = (string)($get('_uuid') ?? '');
                        $rawKazu = $get('Númeru Kazu');

                        if (empty($rawKazu)) {
                            $rawKazu = sprintf("SIKK-%s-%04d", date('Y'), $i);
                        } else {
                            $rawKazu = (string)$rawKazu;
                            $exists = ConflictCase::where('case_number', $rawKazu)->exists();
                            if ($exists) {
                                $rawKazu = $rawKazu . '-' . ($koboId ?: $i);
                            }
                        }

                        $munName = $get('MUNICIPIO');
                        $postoName = $get('Posto');
                        $sucoName = $get('Suco');
                        $aldeiaName = $get('Aldeia');

                        $mun = $munName ? ($municipios->get(strtoupper($munName)) ?? null) : null;
                        $posto = $postoName ? ($postos->get(strtoupper($postoName)) ?? null) : null;
                        $suco = $sucoName ? ($sucos->get(strtoupper($sucoName)) ?? null) : null;
                        $aldeia = $aldeiaName ? ($aldeias->get(strtoupper($aldeiaName)) ?? null) : null;

                        $regDateVal = $get('Loron Rejistu');
                        $regDate = $this->parseExcelDate($regDateVal) ?? now()->format('Y-m-d');

                        $rawLoc = $get('Mapa Lokalizasaun');
                        $lat = null;
                        $lng = null;
                        $alt = null;
                        $prec = null;

                        if (!empty($rawLoc) && is_string($rawLoc) && str_contains($rawLoc, ' ')) {
                            $parts = explode(' ', trim($rawLoc));
                            if (count($parts) >= 2) {
                                $lat = floatval($parts[0]);
                                $lng = floatval($parts[1]);
                                $alt = isset($parts[2]) ? floatval($parts[2]) : null;
                                $prec = isset($parts[3]) ? floatval($parts[3]) : null;
                            }
                        }

                        if ($lat === null) {
                            $lat = $get('_Mapa Lokalizasaun_latitude');
                            $lng = $get('_Mapa Lokalizasaun_longitude');
                            $alt = $get('_Mapa Lokalizasaun_altitude');
                            $prec = $get('_Mapa Lokalizasaun_precision');
                        }

                        // Sanitize lat / lng if scaled up (e.g. -85545655 instead of -8.5545655)
                        if (is_numeric($lat)) {
                            $lat = (float)$lat;
                            while (abs($lat) > 90) {
                                $lat /= 10;
                            }
                        } else {
                            $lat = null;
                        }

                        if (is_numeric($lng)) {
                            $lng = (float)$lng;
                            while (abs($lng) > 180) {
                                $lng /= 10;
                            }
                        } else {
                            $lng = null;
                        }

                        // If no GPS coords in row or out of bounds, fall back to Municipio center coordinates
                        if (($lat === null || $lng === null) && $mun) {
                            $lat = $mun->latitude;
                            $lng = $mun->longitude;
                        }

                        $status = $get('Status') ?? 'Ativu';
                        if (strtolower($status) === 'ativu') $status = 'Ativu';

                        $case = ConflictCase::updateOrCreate(
                            ['kobo_id' => $koboId ?: null, 'case_number' => $rawKazu],
                            [
                                'case_number' => $rawKazu,
                                'status' => $status,
                                'case_resolution_info' => $get('Informasaun Jeral Rezolve Kazu'),
                                'municipio_id' => $mun?->id,
                                'posto_id' => $posto?->id,
                                'suco_id' => $suco?->id,
                                'aldeia_id' => $aldeia?->id,
                                'municipio_name' => $munName,
                                'posto_name' => $postoName,
                                'suco_name' => $sucoName,
                                'aldeia_name' => $aldeiaName,
                                'location_name' => $get('Mapa Lokalizasaun'),
                                'latitude' => is_numeric($lat) ? (float)$lat : null,
                                'longitude' => is_numeric($lng) ? (float)$lng : null,
                                'altitude' => is_numeric($alt) ? (float)$alt : null,
                                'precision_meters' => is_numeric($prec) ? (float)$prec : null,
                                'registration_date' => $regDate,
                                'annual' => $get('Annual') ?? date('Y', strtotime($regDate)),
                                'mensal' => $get('Mensal'),
                                'semanal' => $get('Semanal'),
                                'source_information' => $get('Fonte Informasaun'),
                                'source_information_other' => $get('Seluk (Fonte Informasaun)'),
                                'human_rights_violation' => $get('Violasaun Prinsípiu Direitu Umanu'),
                                'human_rights_violation_other' => $get('Seluk (Violasaun Prinsípiu Direitu Umanu)'),
                                'agreement_from_observation' => $get('Akordu Husi Observasaun'),
                                'agreement_observation_date' => $this->parseExcelDate($get('Data Akordu Observasaun')),
                                'chronology' => $get('Kronologia'),
                                'report_document_path' => $get('Eskolha / Upload File Relatorio'),
                                'report_document_url' => $get('Eskolha / Upload File Relatorio_URL'),
                                'evidence_photo_path' => $get('Fotografia Evidensia'),
                                'evidence_photo_url' => $get('Fotografia Evidensia_URL'),
                                'coordinator_signature_path' => $get('Assinatura Koordenador'),
                                'coordinator_signature_url' => $get('Assinatura Koordenador_URL'),
                                'coordinator_photo_path' => $get('Fotografia Koordenador'),
                                'coordinator_photo_url' => $get('Fotografia Koordenador_URL'),
                                'notification_status' => $get('Notifikasaun'),
                                'sent_to_dnpkk_server_at' => $this->parseExcelDate($get('Data Manda mai Server DNPKK')),
                                'kobo_id' => $koboId,
                                'kobo_uuid' => $koboUuid,
                                'kobo_submission_time' => (string)$get('_submission_time'),
                                'kobo_validation_status' => $get('_validation_status') ?? 'Approved',
                                'kobo_status' => $get('_status') ?? 'submitted_via_web',
                                'kobo_submitted_by' => $get('_submitted_by') ?? $get('username'),
                                'kobo_version' => $get('__version__'),
                                'meta_root_uuid' => $get('meta/rootUuid'),
                                'kobo_index' => $get('_index') ?? $i,
                                'created_by' => $userId,
                            ]
                        );

                        // 1. Classification (TAB 2)
                        ConflictClassification::updateOrCreate(
                            ['conflict_case_id' => $case->id],
                            [
                                'conflict_type' => $get('Tipu Konflitu'),
                                'conflict_type_other' => $get('Seluk (Tipu Konflitu)'),
                                'conflict_level' => $get('Nivel Konflitu'),
                                'root_cause' => $get('Abut Konflitu'),
                                'root_cause_other' => $get('Seluk (Abut Konflitu)'),
                                'consequence' => $get('Konsekuensia Konflitu'),
                                'consequence_other' => $get('Seluk (Konsekuensia Konflitu)'),
                                'conflict_nature' => $get('Natureza Konflitus'),
                                'involve_crime' => $get('Involve Krime'),
                                'public_crime_type' => $get('Tipu Krime Publiku'),
                                'public_crime_other' => $get('Seluk (Krime Publiku)'),
                                'semi_public_crime_type' => $get('Tipu Krime Semi Publiku'),
                                'semi_public_crime_other' => $get('Seluk (Krime Semi Publiku)'),
                            ]
                        );

                        // 2. Disputante A (TAB 3)
                        $nameA = $get('Nome Kompletu Disputante A');
                        if ($nameA) {
                            $munA = $get('Munispio  Disputante A');
                            Disputante::updateOrCreate(
                                ['conflict_case_id' => $case->id, 'party_type' => 'A'],
                                [
                                    'full_name' => $nameA,
                                    'gender' => $get('Jeneru (Disputante A)') ?? 'Mane',
                                    'municipio_id' => $munA ? ($municipios->get(strtoupper($munA))?->id) : null,
                                    'municipio_name' => $munA,
                                    'posto_name' => $get('Posto (Munispio  Disputante A)'),
                                    'suco_name' => $get('Suco (Munispio  Disputante A)'),
                                    'aldeia_name' => $get('Aldeia (Munispio  Disputante A)'),
                                    'occupation' => $get('Okupasaun (Disputante A)'),
                                    'occupation_other' => $get('Seluk (Okupasaun (Disputante A))'),
                                    'disputant_type' => $get('Tipu Disputante A') ?? 'Individuál',
                                    'group_name' => $get('Lista naran Grupo (Tipu Disputante A)'),
                                    'vulnerability_1' => $get('Vulnerabilidade 1 Tipu Disputante A'),
                                    'vulnerability_1_other' => $get('Seluk (Vulnerabilidade 1 Tipu Disputante A)'),
                                    'vulnerability_2' => $get('Vulnerabilidade 2 Tipu Disputante A'),
                                    'vulnerability_2_other' => $get('Seluk (Vulnerabilidade 2 Tipu Disputante A)'),
                                    'referral_type' => $get('Tipu Referal Disputante A'),
                                    'referral_type_other' => $get('Seluk (Tipu Referal Disputante A)'),
                                ]
                            );
                        }

                        // 3. Disputante B (TAB 4)
                        $nameB = $get('Nome Kompletu Disputante B');
                        if ($nameB) {
                            $munB = $get('Munispio  Disputante B');
                            Disputante::updateOrCreate(
                                ['conflict_case_id' => $case->id, 'party_type' => 'B'],
                                [
                                    'full_name' => $nameB,
                                    'gender' => $get('Jeneru (Disputante B)') ?? 'Feto',
                                    'municipio_id' => $munB ? ($municipios->get(strtoupper($munB))?->id) : null,
                                    'municipio_name' => $munB,
                                    'posto_name' => $get('Posto (Munispio  Disputante B)'),
                                    'suco_name' => $get('Suco (Munispio  Disputante B)'),
                                    'aldeia_name' => $get('Aldeia (Munispio  Disputante B)'),
                                    'occupation' => $get('Okupasaun (Disputante B)'),
                                    'occupation_other' => $get('Seluk (Okupasaun (Disputante B))'),
                                    'disputant_type' => $get('Tipu Disputante B') ?? 'Individuál',
                                    'group_name' => $get('Lista naran Grupo (Tipu Disputante B)'),
                                    'vulnerability_1' => $get('Vulnerabilidade 1 Tipu Disputante B'),
                                    'vulnerability_1_other' => $get('Seluk (Vulnerabilidade 1 Tipu Disputante B)'),
                                    'vulnerability_2' => $get('Vulnerabilidade 2 Tipu Disputante B'),
                                    'vulnerability_2_other' => $get('Seluk (Vulnerabilidade 2 Tipu Disputante B)'),
                                    'referral_type' => $get('Tipu Referal Disputante B'),
                                    'referral_type_other' => $get('Seluk (Tipu Referal Disputante B)'),
                                ]
                            );
                        }

                        // 4. Mediasaun (TAB 5)
                        MediationSession::updateOrCreate(
                            ['conflict_case_id' => $case->id, 'session_number' => 1],
                            [
                                'had_previous_mediation' => $get('Mediasaun Uluk Ona') ?? 'Lae',
                                'previous_mediation_other' => $get('Seluk (Mediasaun Uluk Ona)'),
                                'profile_submission_date' => $this->parseExcelDate($get('Data Submisaun Perfil Konfilitu')),
                                'dnpcc_decision' => $get('Desizaun DNPKK') ?? 'Fasilita mediasaun',
                                'decision_date' => $this->parseExcelDate($get('Data Desizaun')),
                                'archive_reason' => $get('Razaun Arkivu'),
                                'archive_reason_other' => $get('Seluk (Razaun Arkivu)'),
                                'final_archive_date' => $this->parseExcelDate($get('Data Arkivu Finál')),
                                'crime_participation' => $get('Partisipasaun Krime'),
                                'crime_participation_date' => $this->parseExcelDate($get('Data Partisipasaun Krime')),
                                'total_sessions_count' => 1,
                                'session_date' => $regDate,
                                'session_result' => 'Mediasaun hala\'o tuir prosedimentu DNPCC.',
                            ]
                        );

                        // 5. Akordu (TAB 6)
                        $ag = Agreement::updateOrCreate(
                            ['conflict_case_id' => $case->id],
                            [
                                'has_agreement' => $get('Akordu') ?? 'Iha',
                                'agreement_sign_date' => $this->parseExcelDate($get('Data Asinatura Akordu')),
                                'evaluation_monitoring_reason' => $get('Razaun Avaliasaun no Monitorizasaun'),
                                'mediation_entity' => $get('Entidade Halo Mediasaun'),
                                'mediation_entity_other' => $get('Seluk (Entidade Halo Mediasaun)'),
                                'agreement_content' => 'Akordu pás komunitária estabelese ona entre parte envolvida sira.',
                            ]
                        );

                        // Implementation
                        AgreementImplementation::updateOrCreate(
                            ['conflict_case_id' => $case->id, 'agreement_id' => $ag->id],
                            [
                                'implementation_status' => $get('Implementasaun Akordu') ?? 'Totál',
                                'monitoring_date' => $ag->agreement_sign_date ?? now(),
                                'monitoring_notes' => 'Akompanhamentu ba akordu implementadu.',
                            ]
                        );

                        // 6. Ekipa Mediasaun (TAB 7)
                        MediationTeam::updateOrCreate(
                            ['conflict_case_id' => $case->id],
                            [
                                'team_summary' => $get('Ekipa Halo Mediasaun'),
                                'involves_dnpcc' => (bool)$get('Ekipa Halo Mediasaun/DNPCC'),
                                'involves_community_leader' => (bool)$get('Ekipa Halo Mediasaun/Lider Komunitariu'),
                                'involves_pntl' => (bool)$get('Ekipa Halo Mediasaun/PNTL'),
                                'involves_land_property' => (bool)$get('Ekipa Halo Mediasaun/Teras e Propriedade'),
                                'involves_other' => (bool)$get('Ekipa Halo Mediasaun/Seluk'),
                                'other_team_details' => $get('Seluk(Ekipa Halo Mediasaun)'),
                            ]
                        );
                    });

                    $successCount++;
                } catch (\Throwable $e) {
                    $failCount++;
                    $errors[] = "Liña {$i}: " . $e->getMessage();
                    Log::error("Import error line {$i}: " . $e->getMessage());
                }
            }

            return [
                'success' => true,
                'message' => "Importasaun remata! Susesu: {$successCount}, Falha: {$failCount}",
                'success_count' => $successCount,
                'fail_count' => $failCount,
                'errors' => $errors,
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => 'Erro lee arkivu Excel: ' . $e->getMessage(),
            ];
        }
    }

    private function parseExcelDate($value): ?string
    {
        if (empty($value)) return null;

        if (is_numeric($value)) {
            if ($value > 20000 && $value < 60000) {
                try {
                    return Carbon::instance(ExcelDate::excelToDateTimeObject($value))->format('Y-m-d');
                } catch (\Exception $e) {}
            }
        }

        try {
            return Carbon::parse($value)->format('Y-m-d');
        } catch (\Exception $e) {
            return null;
        }
    }
}
