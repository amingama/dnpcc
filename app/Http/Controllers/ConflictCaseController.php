<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\ConflictCase;
use App\Models\ConflictClassification;
use App\Models\Disputante;
use App\Models\MediationSession;
use App\Models\MediationTeam;
use App\Models\Agreement;
use App\Models\AgreementImplementation;
use App\Models\ConflictDocument;
use App\Models\ConflictPhoto;
use App\Models\Municipio;
use App\Models\Posto;
use App\Models\Suco;
use App\Models\Aldeia;
use App\Models\MasterStatus;
use App\Models\MasterConflictType;
use App\Models\MasterConflictLevel;
use App\Models\MasterConflictSource;
use App\Models\MasterConflictCause;
use App\Models\MasterConflictConsequence;
use App\Models\MasterCrimeType;
use App\Models\MasterOccupation;
use App\Models\MasterVulnerability;
use App\Models\MasterReferral;
use App\Models\MasterMediationEntity;
use App\Models\MasterConflictNature;
use App\Models\MasterCrimeInvolvement;
use App\Models\MasterPreviousMediation;
use App\Models\MasterDnpccDecision;
use App\Models\MasterArchiveReason;
use App\Models\MasterAgreementImplementation;
use App\Models\MasterHumanRightsViolation;
use App\Models\MasterMediationTeamEntity;
use App\Models\Notification;
use App\Services\AuditService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Carbon\Carbon;

class ConflictCaseController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $query = ConflictCase::with(['municipio', 'posto', 'classification', 'disputantA', 'disputantB']);

        // Scoping
        if (!$user->isSuperAdmin()) {
            if ($user->municipio_id) {
                $query->where('municipio_id', $user->municipio_id);
            }
            if ($user->posto_id) {
                $query->where('posto_id', $user->posto_id);
            }
        }

        // Search
        if ($request->filled('q')) {
            $q = trim($request->q);
            $query->where(function ($sub) use ($q) {
                $sub->where('case_number', 'like', "%{$q}%")
                    ->orWhere('location_name', 'like', "%{$q}%")
                    ->orWhere('chronology', 'like', "%{$q}%")
                    ->orWhereHas('disputantes', function ($dq) use ($q) {
                        $dq->where('full_name', 'like', "%{$q}%")
                           ->orWhere('group_name', 'like', "%{$q}%");
                    });
            });
        }

        // Filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('municipio_id')) {
            $query->where('municipio_id', $request->municipio_id);
        }
        if ($request->filled('posto_id')) {
            $query->where('posto_id', $request->posto_id);
        }
        if ($request->filled('annual')) {
            $query->where('annual', $request->annual);
        }
        if ($request->filled('conflict_type')) {
            $query->whereHas('classification', fn($c) => $c->where('conflict_type', $request->conflict_type));
        }
        if ($request->filled('conflict_level')) {
            $query->whereHas('classification', fn($c) => $c->where('conflict_level', $request->conflict_level));
        }

        $conflicts = $query->latest('id')->paginate(15)->withQueryString();

        // Masters for filter
        $municipios = Municipio::orderBy('name')->get();
        $statuses = MasterStatus::where('is_active', true)->get();
        $conflictTypes = MasterConflictType::where('is_active', true)->orderBy('name')->get();
        $conflictLevels = MasterConflictLevel::where('is_active', true)->get();
        $years = ConflictCase::select('annual')->whereNotNull('annual')->distinct()->pluck('annual')->sortDesc();

        return view('conflicts.index', compact(
            'conflicts', 'municipios', 'statuses', 'conflictTypes', 'conflictLevels', 'years'
        ));
    }

    public function create()
    {
        // Auto-generate next case number: SIKK-YYYY-XXXX
        $year = date('Y');
        $lastCase = ConflictCase::where('case_number', 'like', "SIKK-{$year}-%")->latest('id')->first();
        $nextSeq = 1;
        if ($lastCase && preg_match("/SIKK-{$year}-(\d+)/", $lastCase->case_number, $matches)) {
            $nextSeq = intval($matches[1]) + 1;
        }
        $autoCaseNumber = sprintf("SIKK-%s-%04d", $year, $nextSeq);

        $data = $this->loadMasterData();
        $data['autoCaseNumber'] = $autoCaseNumber;
        $data['defaultDate'] = date('Y-m-d');
        $data['defaultYear'] = $year;
        $data['defaultMonth'] = $this->getTetumMonth(date('n'));
        $data['defaultWeek'] = $this->getTetumWeek(date('j'));

        return view('conflicts.create', $data);
    }

    public function store(Request $request)
    {
        $user = auth()->user();

        // Enforce territory boundaries on backend for non-superadmin
        if (!$user->isSuperAdmin()) {
            if ($user->municipio_id) {
                if ($request->filled('municipio_id') && $request->municipio_id != $user->municipio_id) {
                    abort(403, 'Ita-boot la bele rejista kazu ba munisípiu seluk.');
                }
                $request->merge(['municipio_id' => $user->municipio_id]);
            }
            if ($user->posto_id) {
                if ($request->filled('posto_id') && $request->posto_id != $user->posto_id) {
                    abort(403, 'Ita-boot la bele rejista kazu ba postu seluk.');
                }
                $request->merge(['posto_id' => $user->posto_id]);
            }
        }

        $validated = $request->validate([
            // TAB 1
            'case_number' => 'required|string|unique:conflict_cases,case_number',
            'status' => 'required|string',
            'registration_date' => 'required|date',
            'municipio_id' => 'required|exists:municipios,id',
            'posto_id' => 'nullable|exists:postos,id',
            'suco_id' => 'nullable|exists:sucos,id',
            'aldeia_id' => 'nullable|exists:aldeias,id',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
            // TAB 3 (Disputante A)
            'disputant_a_name' => 'required|string',
            'disputant_a_gender' => 'required|string',
            // Conditional other fields
            'source_information_other' => 'required_if:source_information,Seluk|nullable|string|max:255',
            'conflict_type_other' => 'required_if:conflict_type,Seluk|nullable|string|max:255',
            'root_cause_other' => 'required_if:root_cause,Seluk|nullable|string|max:255',
            'consequence_other' => 'required_if:consequence,Seluk|nullable|string|max:255',
        ], [
            'case_number.required' => 'Númeru Kazu tenke prenxe.',
            'case_number.unique' => 'Númeru Kazu ne\'e eziste ona iha sistema.',
            'status.required' => 'Status konflitu tenke hili.',
            'registration_date.required' => 'Loron rejistu tenke prenxe.',
            'municipio_id.required' => 'Munisípiu tenke hili.',
            'disputant_a_name.required' => 'Naran kompletu Disputante A tenke prenxe.',
            'disputant_a_gender.required' => 'Jéneru Disputante A tenke hili.',
            'source_information_other.required_if' => 'Kampu Seluk (Fonte Informasaun) tenke prenxe bainhira hili opsi Seluk.',
            'conflict_type_other.required_if' => 'Kampu Seluk (Tipu Konflitu) tenke prenxe bainhira hili opsi Seluk.',
            'root_cause_other.required_if' => 'Kampu Seluk (Tipu Abut Konflitu) tenke prenxe bainhira hili opsi Seluk.',
            'consequence_other.required_if' => 'Kampu Seluk (Tipu Konsekuénsia Konflitu) tenke prenxe bainhira hili opsi Seluk.',
        ]);

        $mun = Municipio::find($request->municipio_id);
        $posto = $request->posto_id ? Posto::find($request->posto_id) : null;
        $suco = $request->suco_id ? Suco::find($request->suco_id) : null;
        $aldeia = $request->aldeia_id ? Aldeia::find($request->aldeia_id) : null;

        // Auto date fields if empty
        $regDate = Carbon::parse($request->registration_date);
        $annual = $request->annual ?: $regDate->format('Y');
        $mensal = $request->mensal ?: $this->getTetumMonth($regDate->month);
        $semanal = $request->semanal ?: $this->getTetumWeek($regDate->day);

        // Fallback GPS to Municipio center if not provided
        $lat = $request->latitude;
        $lng = $request->longitude;
        if (empty($lat) && $mun) {
            $lat = $mun->latitude;
            $lng = $mun->longitude;
        }

        DB::beginTransaction();
        try {
            // 1. Conflict Case
            $case = new ConflictCase();
            $case->case_number = $request->case_number;
            $case->status = $request->status;
            $case->case_resolution_info = $request->case_resolution_info;
            $case->municipio_id = $mun->id;
            $case->posto_id = $posto?->id;
            $case->suco_id = $suco?->id;
            $case->aldeia_id = $aldeia?->id;
            $case->municipio_name = $mun->name;
            $case->posto_name = $posto?->name;
            $case->suco_name = $suco?->name;
            $case->aldeia_name = $aldeia?->name;
            $case->location_name = $request->location_name;
            $case->latitude = $lat;
            $case->longitude = $lng;
            $case->altitude = $request->altitude;
            $case->precision_meters = $request->precision_meters;
            $case->registration_date = $regDate->format('Y-m-d');
            $case->annual = $annual;
            $case->mensal = $mensal;
            $case->semanal = $semanal;
            $case->source_information = $request->source_information;
            $case->source_information_other = $request->source_information === 'Seluk' ? $request->source_information_other : null;
            $case->human_rights_violation = $request->human_rights_violation;
            $case->human_rights_violation_other = $request->human_rights_violation_other;
            $case->agreement_from_observation = $request->agreement_from_observation;
            $case->agreement_observation_date = $request->agreement_observation_date;
            $case->chronology = $request->chronology;
            $case->notification_status = 'Registadu';
            $case->created_by = auth()->id();

            // Handle file uploads
            if ($request->hasFile('report_document')) {
                $path = $request->file('report_document')->store('documents', 'public');
                $case->report_document_path = $path;
            }
            if ($request->hasFile('evidence_photo')) {
                $path = $request->file('evidence_photo')->store('photos', 'public');
                $case->evidence_photo_path = $path;
            }
            if ($request->hasFile('coordinator_signature')) {
                $path = $request->file('coordinator_signature')->store('signatures', 'public');
                $case->coordinator_signature_path = $path;
            }
            if ($request->hasFile('coordinator_photo')) {
                $path = $request->file('coordinator_photo')->store('photos', 'public');
                $case->coordinator_photo_path = $path;
            }

            $case->save();

            // 2. Classification
            $publicCrime = null;
            $semiPublicCrime = null;
            if (in_array($request->involve_crime, ['Krime Públiku', 'Krimi Publiku', 'Krime Publiku'])) {
                $publicCrime = $request->public_crime_type;
            } elseif (in_array($request->involve_crime, ['Krime Semi Públiku', 'Krime Semi Publiku'])) {
                $semiPublicCrime = $request->semi_public_crime_type;
            }

            ConflictClassification::create([
                'conflict_case_id' => $case->id,
                'conflict_type' => $request->conflict_type,
                'conflict_type_other' => $request->conflict_type === 'Seluk' ? $request->conflict_type_other : null,
                'conflict_level' => $request->conflict_level,
                'root_cause' => $request->root_cause,
                'root_cause_other' => $request->root_cause === 'Seluk' ? $request->root_cause_other : null,
                'consequence' => $request->consequence,
                'consequence_other' => $request->consequence === 'Seluk' ? $request->consequence_other : null,
                'conflict_nature' => $request->conflict_nature,
                'involve_crime' => $request->involve_crime,
                'public_crime_type' => $publicCrime,
                'public_crime_other' => $publicCrime ? $request->public_crime_other : null,
                'semi_public_crime_type' => $semiPublicCrime,
                'semi_public_crime_other' => $semiPublicCrime ? $request->semi_public_crime_other : null,
            ]);

            // 3. Disputante A
            $munA = $request->disputant_a_municipio_id ? Municipio::find($request->disputant_a_municipio_id) : null;
            $postoA = $request->disputant_a_posto_id ? Posto::find($request->disputant_a_posto_id) : null;
            $sucoA = $request->disputant_a_suco_id ? Suco::find($request->disputant_a_suco_id) : null;
            $aldeiaA = $request->disputant_a_aldeia_id ? Aldeia::find($request->disputant_a_aldeia_id) : null;

            $munAName = $munA ? $munA->name : $request->disputant_a_municipio;
            $postoAName = $postoA ? $postoA->name : $request->disputant_a_posto;
            $sucoAName = $sucoA ? $sucoA->name : $request->disputant_a_suco;
            $aldeiaAName = $aldeiaA ? $aldeiaA->name : $request->disputant_a_aldeia;

            Disputante::create([
                'conflict_case_id' => $case->id,
                'party_type' => 'A',
                'full_name' => $request->disputant_a_name,
                'gender' => $request->disputant_a_gender,
                'municipio_id' => $munA?->id,
                'posto_id' => $postoA?->id,
                'suco_id' => $sucoA?->id,
                'aldeia_id' => $aldeiaA?->id,
                'municipio_name' => $munAName,
                'posto_name' => $postoAName,
                'suco_name' => $sucoAName,
                'aldeia_name' => $aldeiaAName,
                'occupation' => $request->disputant_a_occupation,
                'occupation_other' => $request->disputant_a_occupation_other,
                'disputant_type' => $request->disputant_a_type ?? 'Individuál',
                'group_name' => $request->disputant_a_group_name,
                'vulnerability_1' => $request->disputant_a_vulnerability_1,
                'vulnerability_1_other' => $request->disputant_a_vulnerability_1_other,
                'vulnerability_2' => $request->disputant_a_vulnerability_2,
                'vulnerability_2_other' => $request->disputant_a_vulnerability_2_other,
                'referral_type' => $request->disputant_a_referral_type,
                'referral_type_other' => $request->disputant_a_referral_type_other,
            ]);

            // 4. Disputante B
            if ($request->filled('disputant_b_name')) {
                $munB = $request->disputant_b_municipio_id ? Municipio::find($request->disputant_b_municipio_id) : null;
                $postoB = $request->disputant_b_posto_id ? Posto::find($request->disputant_b_posto_id) : null;
                $sucoB = $request->disputant_b_suco_id ? Suco::find($request->disputant_b_suco_id) : null;
                $aldeiaB = $request->disputant_b_aldeia_id ? Aldeia::find($request->disputant_b_aldeia_id) : null;

                $munBName = $munB ? $munB->name : $request->disputant_b_municipio;
                $postoBName = $postoB ? $postoB->name : $request->disputant_b_posto;
                $sucoBName = $sucoB ? $sucoB->name : $request->disputant_b_suco;
                $aldeiaBName = $aldeiaB ? $aldeiaB->name : $request->disputant_b_aldeia;

                Disputante::create([
                    'conflict_case_id' => $case->id,
                    'party_type' => 'B',
                    'full_name' => $request->disputant_b_name,
                    'gender' => $request->disputant_b_gender ?? 'Feto',
                    'municipio_id' => $munB?->id,
                    'posto_id' => $postoB?->id,
                    'suco_id' => $sucoB?->id,
                    'aldeia_id' => $aldeiaB?->id,
                    'municipio_name' => $munBName,
                    'posto_name' => $postoBName,
                    'suco_name' => $sucoBName,
                    'aldeia_name' => $aldeiaBName,
                    'occupation' => $request->disputant_b_occupation,
                    'occupation_other' => $request->disputant_b_occupation_other,
                    'disputant_type' => $request->disputant_b_type ?? 'Individuál',
                    'group_name' => $request->disputant_b_group_name,
                    'vulnerability_1' => $request->disputant_b_vulnerability_1,
                    'vulnerability_1_other' => $request->disputant_b_vulnerability_1_other,
                    'vulnerability_2' => $request->disputant_b_vulnerability_2,
                    'vulnerability_2_other' => $request->disputant_b_vulnerability_2_other,
                    'referral_type' => $request->disputant_b_referral_type,
                    'referral_type_other' => $request->disputant_b_referral_type_other,
                ]);
            }

            // Additional Extra Disputants (C, D, etc.)
            if ($request->has('extra_disputants') && is_array($request->extra_disputants)) {
                foreach ($request->extra_disputants as $idx => $extra) {
                    if (!empty($extra['full_name'])) {
                        $char = chr(67 + $idx); // C, D, E...
                        Disputante::create([
                            'conflict_case_id' => $case->id,
                            'party_type' => $char,
                            'full_name' => $extra['full_name'],
                            'gender' => $extra['gender'] ?? 'Mane',
                            'municipio_name' => $extra['municipio_name'] ?? null,
                            'occupation' => $extra['occupation'] ?? null,
                            'disputant_type' => $extra['disputant_type'] ?? 'Individuál',
                            'group_name' => $extra['group_name'] ?? null,
                            'vulnerability_1' => $extra['vulnerability_1'] ?? null,
                        ]);
                    }
                }
            }

            // 5. Mediation
            MediationSession::create([
                'conflict_case_id' => $case->id,
                'session_number' => 1,
                'session_date' => $request->session_date ?: $regDate->format('Y-m-d'),
                'had_previous_mediation' => $request->had_previous_mediation ?? 'Lae',
                'previous_mediation_other' => $request->previous_mediation_other,
                'profile_submission_date' => $request->profile_submission_date,
                'dnpcc_decision' => $request->dnpcc_decision ?? 'Fasilita mediasaun',
                'decision_date' => $request->decision_date,
                'archive_reason' => $request->archive_reason,
                'archive_reason_other' => $request->archive_reason_other,
                'final_archive_date' => $request->final_archive_date,
                'crime_participation' => $request->crime_participation ?? 'Lae',
                'crime_participation_date' => $request->crime_participation_date,
                'total_sessions_count' => $request->total_sessions_count ?? 1,
                'mediator_names' => $request->mediator_names,
                'session_result' => $request->session_result,
            ]);

            // 6. Agreement & Implementation
            $agreement = Agreement::create([
                'conflict_case_id' => $case->id,
                'has_agreement' => $request->has_agreement ?? 'Iha',
                'agreement_sign_date' => $request->agreement_sign_date,
                'evaluation_monitoring_reason' => $request->evaluation_monitoring_reason,
                'mediation_entity' => $request->mediation_entity,
                'mediation_entity_other' => $request->mediation_entity_other,
                'agreement_content' => $request->agreement_content,
            ]);

            if ($request->hasFile('agreement_document')) {
                $path = $request->file('agreement_document')->store('agreements', 'public');
                $agreement->update(['document_path' => $path]);
            }

            AgreementImplementation::create([
                'conflict_case_id' => $case->id,
                'agreement_id' => $agreement->id,
                'implementation_status' => $request->implementation_status ?? 'Totál',
                'monitoring_date' => $request->agreement_sign_date ?: now(),
                'monitoring_notes' => $request->monitoring_notes,
                'verified_by' => auth()->user()->name,
            ]);

            // 7. Mediation Team
            $teamEntities = (array) $request->input('team_entities', []);
            if ($request->boolean('involves_dnpcc') && !in_array('DNPCC', $teamEntities)) $teamEntities[] = 'DNPCC';
            if ($request->boolean('involves_community_leader') && !in_array('Lider Komunitáriu', $teamEntities)) $teamEntities[] = 'Lider Komunitáriu';
            if ($request->boolean('involves_pntl') && !in_array('PNTL', $teamEntities)) $teamEntities[] = 'PNTL';
            if ($request->boolean('involves_land_property') && !in_array('Terras e Propriedades', $teamEntities)) $teamEntities[] = 'Terras e Propriedades';
            if ($request->boolean('involves_other') && !in_array('Seluk', $teamEntities)) $teamEntities[] = 'Seluk';

            $involvesDnpcc = in_array('DNPCC', $teamEntities) || $request->boolean('involves_dnpcc');
            $involvesLeader = in_array('Lider Komunitáriu', $teamEntities) || in_array('Lider Komunitariu', $teamEntities) || $request->boolean('involves_community_leader');
            $involvesPntl = in_array('PNTL', $teamEntities) || $request->boolean('involves_pntl');
            $involvesTp = in_array('Terras e Propriedades', $teamEntities) || in_array('Teras e Propriedade', $teamEntities) || $request->boolean('involves_land_property');
            $involvesOther = in_array('Seluk', $teamEntities) || $request->boolean('involves_other') || !empty(array_diff($teamEntities, ['DNPCC', 'Lider Komunitáriu', 'PNTL', 'Terras e Propriedades']));

            MediationTeam::create([
                'conflict_case_id' => $case->id,
                'team_summary' => implode(', ', $teamEntities),
                'selected_entities' => $teamEntities,
                'involves_dnpcc' => $involvesDnpcc,
                'involves_community_leader' => $involvesLeader,
                'involves_pntl' => $involvesPntl,
                'involves_land_property' => $involvesTp,
                'involves_other' => $involvesOther,
                'other_team_details' => $request->other_team_details,
                'member_names' => $request->team_member_names,
            ]);

            // Save extra documents & photos
            if ($request->hasFile('extra_documents')) {
                foreach ($request->file('extra_documents') as $doc) {
                    $docPath = $doc->store('documents', 'public');
                    ConflictDocument::create([
                        'conflict_case_id' => $case->id,
                        'title' => $doc->getClientOriginalName(),
                        'file_path' => $docPath,
                        'file_type' => $doc->getClientOriginalExtension(),
                        'file_size' => $doc->getSize(),
                        'uploaded_by' => auth()->id(),
                    ]);
                }
            }

            if ($request->hasFile('extra_photos')) {
                foreach ($request->file('extra_photos') as $photo) {
                    $photoPath = $photo->store('photos', 'public');
                    ConflictPhoto::create([
                        'conflict_case_id' => $case->id,
                        'title' => $photo->getClientOriginalName(),
                        'file_path' => $photoPath,
                        'uploaded_by' => auth()->id(),
                    ]);
                }
            }

            // Notification
            Notification::create([
                'title' => 'Kazu Konflitu Foun Rejistadu',
                'message' => "Kazu foun ho númeru {$case->case_number} iha Munisípiu {$case->municipio_name} rejistadu ona husi " . auth()->user()->name,
                'url' => route('conflicts.show', $case->id),
                'type' => 'success',
            ]);

            AuditService::log('Kria Konflitu', 'ConflictCase', $case->id, null, $case->toArray(), "Kria kazu foun {$case->case_number}");

            DB::commit();

            return redirect()->route('conflicts.show', $case->id)
                ->with('success', "Kazu {$case->case_number} rejistadu ho susesu!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Erro durante salvamentu kazu: ' . $e->getMessage());
        }
    }

    public function show($id)
    {
        $case = ConflictCase::with([
            'municipio', 'posto', 'suco', 'aldeia',
            'classification', 'disputantes.municipio', 'disputantes.posto', 'disputantes.suco', 'disputantes.aldeia',
            'mediationSessions', 'mediationTeam',
            'agreement.implementations',
            'monitoringRecords.officer',
            'documents.uploader', 'photos.uploader', 'creator', 'updater'
        ])->findOrFail($id);

        $this->authorizeAccess($case);

        return view('conflicts.show', compact('case'));
    }

    public function edit($id)
    {
        $case = ConflictCase::with([
            'municipio', 'posto', 'suco', 'aldeia',
            'classification', 'disputantes', 'mediationSessions', 'mediationTeam', 'agreement.implementations', 'creator', 'updater'
        ])->findOrFail($id);

        $this->authorizeAccess($case);

        $data = $this->loadMasterData();
        $data['case'] = $case;
        $data['classification'] = $case->classification;
        $data['disputantA'] = $case->disputantes->firstWhere('party_type', 'A');
        $data['disputantB'] = $case->disputantes->firstWhere('party_type', 'B');
        $data['extraDisputantes'] = $case->disputantes->whereNotIn('party_type', ['A', 'B']);
        $data['mediationSession'] = $case->mediationSessions->first();
        $data['mediationTeam'] = $case->mediationTeam;
        $data['agreement'] = $case->agreement;
        $data['implementation'] = $case->agreement?->implementations?->last();

        return view('conflicts.edit', $data);
    }

    public function update(Request $request, $id)
    {
        $case = ConflictCase::findOrFail($id);
        $this->authorizeAccess($case);

        $user = auth()->user();

        // Enforce territory boundaries on backend for non-superadmin
        if (!$user->isSuperAdmin()) {
            if ($user->municipio_id) {
                if ($request->filled('municipio_id') && $request->municipio_id != $user->municipio_id) {
                    abort(403, 'Ita-boot la bele muda kazu ba munisípiu seluk.');
                }
                $request->merge(['municipio_id' => $user->municipio_id]);
            }
            if ($user->posto_id) {
                if ($request->filled('posto_id') && $request->posto_id != $user->posto_id) {
                    abort(403, 'Ita-boot la bele muda kazu ba postu seluk.');
                }
                $request->merge(['posto_id' => $user->posto_id]);
            }
        }

        $validated = $request->validate([
            'status' => 'required|string',
            'registration_date' => 'required|date',
            'municipio_id' => 'required|exists:municipios,id',
            'disputant_a_name' => 'required|string',
            'source_information_other' => 'required_if:source_information,Seluk|nullable|string|max:255',
            'conflict_type_other' => 'required_if:conflict_type,Seluk|nullable|string|max:255',
            'root_cause_other' => 'required_if:root_cause,Seluk|nullable|string|max:255',
            'consequence_other' => 'required_if:consequence,Seluk|nullable|string|max:255',
        ], [
            'status.required' => 'Status konflitu tenke hili.',
            'registration_date.required' => 'Loron rejistu tenke prenxe.',
            'municipio_id.required' => 'Munisípiu tenke hili.',
            'disputant_a_name.required' => 'Naran kompletu Disputante A tenke prenxe.',
            'source_information_other.required_if' => 'Kampu Seluk (Fonte Informasaun) tenke prenxe bainhira hili opsi Seluk.',
            'conflict_type_other.required_if' => 'Kampu Seluk (Tipu Konflitu) tenke prenxe bainhira hili opsi Seluk.',
            'root_cause_other.required_if' => 'Kampu Seluk (Tipu Abut Konflitu) tenke prenxe bainhira hili opsi Seluk.',
            'consequence_other.required_if' => 'Kampu Seluk (Tipu Konsekuénsia Konflitu) tenke prenxe bainhira hili opsi Seluk.',
        ]);

        $old = $case->toArray();

        DB::beginTransaction();
        try {
            $mun = Municipio::find($request->municipio_id);
            $posto = $request->posto_id ? Posto::find($request->posto_id) : null;
            $suco = $request->suco_id ? Suco::find($request->suco_id) : null;
            $aldeia = $request->aldeia_id ? Aldeia::find($request->aldeia_id) : null;

            $regDate = Carbon::parse($request->registration_date);

            $case->update([
                'status' => $request->status,
                'case_resolution_info' => $request->case_resolution_info,
                'municipio_id' => $mun->id,
                'posto_id' => $posto?->id,
                'suco_id' => $suco?->id,
                'aldeia_id' => $aldeia?->id,
                'municipio_name' => $mun->name,
                'posto_name' => $posto?->name,
                'suco_name' => $suco?->name,
                'aldeia_name' => $aldeia?->name,
                'location_name' => $request->location_name,
                'latitude' => $request->latitude ?: $case->latitude,
                'longitude' => $request->longitude ?: $case->longitude,
                'altitude' => $request->altitude,
                'precision_meters' => $request->precision_meters,
                'registration_date' => $regDate->format('Y-m-d'),
                'annual' => $request->annual ?: $regDate->format('Y'),
                'mensal' => $request->mensal ?: $this->getTetumMonth($regDate->month),
                'semanal' => $request->semanal ?: $this->getTetumWeek($regDate->day),
                'source_information' => $request->source_information,
                'source_information_other' => $request->source_information === 'Seluk' ? $request->source_information_other : null,
                'human_rights_violation' => $request->human_rights_violation,
                'human_rights_violation_other' => $request->human_rights_violation_other,
                'agreement_from_observation' => $request->agreement_from_observation,
                'agreement_observation_date' => $request->agreement_observation_date,
                'chronology' => $request->chronology,
                'updated_by' => auth()->id(),
            ]);

            // Update classification
            $publicCrime = null;
            $semiPublicCrime = null;
            if (in_array($request->involve_crime, ['Krime Públiku', 'Krimi Publiku', 'Krime Publiku'])) {
                $publicCrime = $request->public_crime_type;
            } elseif (in_array($request->involve_crime, ['Krime Semi Públiku', 'Krime Semi Publiku'])) {
                $semiPublicCrime = $request->semi_public_crime_type;
            }

            ConflictClassification::updateOrCreate(
                ['conflict_case_id' => $case->id],
                [
                    'conflict_type' => $request->conflict_type,
                    'conflict_type_other' => $request->conflict_type === 'Seluk' ? $request->conflict_type_other : null,
                    'conflict_level' => $request->conflict_level,
                    'root_cause' => $request->root_cause,
                    'root_cause_other' => $request->root_cause === 'Seluk' ? $request->root_cause_other : null,
                    'consequence' => $request->consequence,
                    'consequence_other' => $request->consequence === 'Seluk' ? $request->consequence_other : null,
                    'conflict_nature' => $request->conflict_nature,
                    'involve_crime' => $request->involve_crime,
                    'public_crime_type' => $publicCrime,
                    'public_crime_other' => $publicCrime ? $request->public_crime_other : null,
                    'semi_public_crime_type' => $semiPublicCrime,
                    'semi_public_crime_other' => $semiPublicCrime ? $request->semi_public_crime_other : null,
                ]
            );

            // Update Disputante A
            $munA = $request->disputant_a_municipio_id ? Municipio::find($request->disputant_a_municipio_id) : null;
            $postoA = $request->disputant_a_posto_id ? Posto::find($request->disputant_a_posto_id) : null;
            $sucoA = $request->disputant_a_suco_id ? Suco::find($request->disputant_a_suco_id) : null;
            $aldeiaA = $request->disputant_a_aldeia_id ? Aldeia::find($request->disputant_a_aldeia_id) : null;

            $munAName = $munA ? $munA->name : $request->disputant_a_municipio;
            $postoAName = $postoA ? $postoA->name : $request->disputant_a_posto;
            $sucoAName = $sucoA ? $sucoA->name : $request->disputant_a_suco;
            $aldeiaAName = $aldeiaA ? $aldeiaA->name : $request->disputant_a_aldeia;

            Disputante::updateOrCreate(
                ['conflict_case_id' => $case->id, 'party_type' => 'A'],
                [
                    'full_name' => $request->disputant_a_name,
                    'gender' => $request->disputant_a_gender,
                    'municipio_id' => $munA?->id,
                    'posto_id' => $postoA?->id,
                    'suco_id' => $sucoA?->id,
                    'aldeia_id' => $aldeiaA?->id,
                    'municipio_name' => $munAName,
                    'posto_name' => $postoAName,
                    'suco_name' => $sucoAName,
                    'aldeia_name' => $aldeiaAName,
                    'occupation' => $request->disputant_a_occupation,
                    'occupation_other' => $request->disputant_a_occupation_other,
                    'disputant_type' => $request->disputant_a_type ?? 'Individuál',
                    'group_name' => $request->disputant_a_group_name,
                    'vulnerability_1' => $request->disputant_a_vulnerability_1,
                    'vulnerability_1_other' => $request->disputant_a_vulnerability_1_other,
                    'vulnerability_2' => $request->disputant_a_vulnerability_2,
                    'vulnerability_2_other' => $request->disputant_a_vulnerability_2_other,
                    'referral_type' => $request->disputant_a_referral_type,
                    'referral_type_other' => $request->disputant_a_referral_type_other,
                ]
            );

            // Update Disputante B
            if ($request->filled('disputant_b_name')) {
                $munB = $request->disputant_b_municipio_id ? Municipio::find($request->disputant_b_municipio_id) : null;
                $postoB = $request->disputant_b_posto_id ? Posto::find($request->disputant_b_posto_id) : null;
                $sucoB = $request->disputant_b_suco_id ? Suco::find($request->disputant_b_suco_id) : null;
                $aldeiaB = $request->disputant_b_aldeia_id ? Aldeia::find($request->disputant_b_aldeia_id) : null;

                $munBName = $munB ? $munB->name : $request->disputant_b_municipio;
                $postoBName = $postoB ? $postoB->name : $request->disputant_b_posto;
                $sucoBName = $sucoB ? $sucoB->name : $request->disputant_b_suco;
                $aldeiaBName = $aldeiaB ? $aldeiaB->name : $request->disputant_b_aldeia;

                Disputante::updateOrCreate(
                    ['conflict_case_id' => $case->id, 'party_type' => 'B'],
                    [
                        'full_name' => $request->disputant_b_name,
                        'gender' => $request->disputant_b_gender,
                        'municipio_id' => $munB?->id,
                        'posto_id' => $postoB?->id,
                        'suco_id' => $sucoB?->id,
                        'aldeia_id' => $aldeiaB?->id,
                        'municipio_name' => $munBName,
                        'posto_name' => $postoBName,
                        'suco_name' => $sucoBName,
                        'aldeia_name' => $aldeiaBName,
                        'occupation' => $request->disputant_b_occupation,
                        'occupation_other' => $request->disputant_b_occupation_other,
                        'disputant_type' => $request->disputant_b_type ?? 'Individuál',
                        'group_name' => $request->disputant_b_group_name,
                        'vulnerability_1' => $request->disputant_b_vulnerability_1,
                        'vulnerability_1_other' => $request->disputant_b_vulnerability_1_other,
                        'vulnerability_2' => $request->disputant_b_vulnerability_2,
                        'vulnerability_2_other' => $request->disputant_b_vulnerability_2_other,
                        'referral_type' => $request->disputant_b_referral_type,
                        'referral_type_other' => $request->disputant_b_referral_type_other,
                    ]
                );
            }

            // Update Mediation
            MediationSession::updateOrCreate(
                ['conflict_case_id' => $case->id, 'session_number' => 1],
                [
                    'had_previous_mediation' => $request->had_previous_mediation ?? 'Lae',
                    'previous_mediation_other' => $request->previous_mediation_other,
                    'profile_submission_date' => $request->profile_submission_date,
                    'dnpcc_decision' => $request->dnpcc_decision,
                    'decision_date' => $request->decision_date,
                    'archive_reason' => $request->archive_reason,
                    'archive_reason_other' => $request->archive_reason_other,
                    'final_archive_date' => $request->final_archive_date,
                    'crime_participation' => $request->crime_participation,
                    'crime_participation_date' => $request->crime_participation_date,
                    'total_sessions_count' => $request->total_sessions_count ?? 1,
                    'mediator_names' => $request->mediator_names,
                    'session_result' => $request->session_result,
                ]
            );

            // Update Agreement
            Agreement::updateOrCreate(
                ['conflict_case_id' => $case->id],
                [
                    'has_agreement' => $request->has_agreement,
                    'agreement_sign_date' => $request->agreement_sign_date,
                    'evaluation_monitoring_reason' => $request->evaluation_monitoring_reason,
                    'mediation_entity' => $request->mediation_entity,
                    'mediation_entity_other' => $request->mediation_entity_other,
                    'agreement_content' => $request->agreement_content,
                ]
            );

            // Update Agreement Implementation
            $agreement = Agreement::where('conflict_case_id', $case->id)->first();
            if ($agreement && $request->filled('implementation_status')) {
                AgreementImplementation::updateOrCreate(
                    ['conflict_case_id' => $case->id],
                    [
                        'agreement_id' => $agreement->id,
                        'implementation_status' => $request->implementation_status,
                        'monitoring_date' => $request->agreement_sign_date ?: now(),
                        'verified_by' => auth()->user()->name,
                    ]
                );
            }

            // Update Mediation Team
            $teamEntities = (array) $request->input('team_entities', []);
            if ($request->boolean('involves_dnpcc') && !in_array('DNPCC', $teamEntities)) $teamEntities[] = 'DNPCC';
            if ($request->boolean('involves_community_leader') && !in_array('Lider Komunitáriu', $teamEntities)) $teamEntities[] = 'Lider Komunitáriu';
            if ($request->boolean('involves_pntl') && !in_array('PNTL', $teamEntities)) $teamEntities[] = 'PNTL';
            if ($request->boolean('involves_land_property') && !in_array('Terras e Propriedades', $teamEntities)) $teamEntities[] = 'Terras e Propriedades';
            if ($request->boolean('involves_other') && !in_array('Seluk', $teamEntities)) $teamEntities[] = 'Seluk';

            $involvesDnpcc = in_array('DNPCC', $teamEntities) || $request->boolean('involves_dnpcc');
            $involvesLeader = in_array('Lider Komunitáriu', $teamEntities) || in_array('Lider Komunitariu', $teamEntities) || $request->boolean('involves_community_leader');
            $involvesPntl = in_array('PNTL', $teamEntities) || $request->boolean('involves_pntl');
            $involvesTp = in_array('Terras e Propriedades', $teamEntities) || in_array('Teras e Propriedade', $teamEntities) || $request->boolean('involves_land_property');
            $involvesOther = in_array('Seluk', $teamEntities) || $request->boolean('involves_other') || !empty(array_diff($teamEntities, ['DNPCC', 'Lider Komunitáriu', 'PNTL', 'Terras e Propriedades']));

            MediationTeam::updateOrCreate(
                ['conflict_case_id' => $case->id],
                [
                    'team_summary' => implode(', ', $teamEntities),
                    'selected_entities' => $teamEntities,
                    'involves_dnpcc' => $involvesDnpcc,
                    'involves_community_leader' => $involvesLeader,
                    'involves_pntl' => $involvesPntl,
                    'involves_land_property' => $involvesTp,
                    'involves_other' => $involvesOther,
                    'other_team_details' => $request->other_team_details,
                    'team_member_names' => $request->team_member_names,
                ]
            );

            // Handle file updates (keep existing if no new file is uploaded)
            if ($request->hasFile('agreement_document')) {
                $path = $request->file('agreement_document')->store('agreements', 'public');
                $agreement?->update(['document_path' => $path]);
            }
            if ($request->hasFile('report_document')) {
                $path = $request->file('report_document')->store('documents', 'public');
                $case->update(['report_document_path' => $path]);
            }
            if ($request->hasFile('evidence_photo')) {
                $path = $request->file('evidence_photo')->store('photos', 'public');
                $case->update(['evidence_photo_path' => $path]);
            }
            if ($request->hasFile('coordinator_signature')) {
                $path = $request->file('coordinator_signature')->store('signatures', 'public');
                $case->update(['coordinator_signature_path' => $path]);
            }
            if ($request->hasFile('coordinator_photo')) {
                $path = $request->file('coordinator_photo')->store('photos', 'public');
                $case->update(['coordinator_photo_path' => $path]);
            }

            AuditService::log('Hadia Konflitu', 'ConflictCase', $case->id, $old, $case->toArray(), "Atualiza dadus kazu {$case->case_number}");

            DB::commit();

            return redirect()->route('conflicts.show', $case->id)
                ->with('success', "Dadus kazu {$case->case_number} atualizadu ho susesu!");
        } catch (\Throwable $e) {
            DB::rollBack();
            return back()->withInput()->with('error', 'Erro durante atualizasaun kazu: ' . $e->getMessage());
        }
    }

    public function destroy($id)
    {
        $user = auth()->user();
        if (!$user->isSuperAdmin()) {
            abort(403, 'Só Superadministradór mak bele hamos kazu husi sistema.');
        }

        $case = ConflictCase::findOrFail($id);
        $caseNumber = $case->case_number;

        AuditService::log('Hamos Konflitu', 'ConflictCase', $case->id, $case->toArray(), null, "Hamos kazu {$caseNumber}");

        $case->delete();

        return redirect()->route('conflicts.index')
            ->with('success', "Kazu {$caseNumber} hamos ona ho susesu!");
    }

    private function authorizeAccess(ConflictCase $case): void
    {
        $user = auth()->user();
        if ($user->isSuperAdmin()) return;

        if ($user->municipio_id) {
            if ($case->municipio_id && $case->municipio_id != $user->municipio_id) {
                abort(403, 'Ita-boot la iha autorizasaun atu asesu kazu husi munisípiu seluk.');
            }
        }

        if ($user->posto_id) {
            if ($case->posto_id && $case->posto_id != $user->posto_id) {
                abort(403, 'Ita-boot la iha autorizasaun atu asesu kazu husi postu seluk.');
            }
        }
    }

    private function loadMasterData(): array
    {
        return [
            'municipios' => Municipio::where('is_active', true)->orderBy('name')->get(),
            'statuses' => MasterStatus::where('is_active', true)->get(),
            'conflictTypes' => MasterConflictType::where('is_active', true)->orderBy('name')->get(),
            'conflictLevels' => MasterConflictLevel::where('is_active', true)->get(),
            'conflictSources' => MasterConflictSource::where('is_active', true)->orderBy('name')->get(),
            'conflictCauses' => MasterConflictCause::where('is_active', true)->orderBy('name')->get(),
            'conflictConsequences' => MasterConflictConsequence::where('is_active', true)->orderBy('name')->get(),
            'conflictNatures' => MasterConflictNature::where('is_active', true)->orderBy('name')->get(),
            'crimeInvolvements' => MasterCrimeInvolvement::where('is_active', true)->orderBy('name')->get(),
            'publicCrimes' => MasterCrimeType::where('category', 'Publiku')->where('is_active', true)->orderBy('name')->get(),
            'semiPublicCrimes' => MasterCrimeType::where('category', 'Semi Publiku')->where('is_active', true)->orderBy('name')->get(),
            'occupations' => MasterOccupation::where('is_active', true)->orderBy('name')->get(),
            'vulnerabilities' => MasterVulnerability::where('is_active', true)->orderBy('name')->get(),
            'referrals' => MasterReferral::where('is_active', true)->orderBy('name')->get(),
            'previousMediations' => MasterPreviousMediation::where('is_active', true)->orderBy('name')->get(),
            'dnpccDecisions' => MasterDnpccDecision::where('is_active', true)->orderBy('name')->get(),
            'archiveReasons' => MasterArchiveReason::where('is_active', true)->orderBy('name')->get(),
            'agreementImplementations' => MasterAgreementImplementation::where('is_active', true)->orderBy('name')->get(),
            'mediationEntities' => MasterMediationEntity::where('is_active', true)->orderBy('name')->get(),
            'humanRightsViolations' => MasterHumanRightsViolation::where('is_active', true)->orderBy('name')->get(),
            'mediationTeamEntities' => MasterMediationTeamEntity::where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function getTetumMonth(int $month): string
    {
        $months = [
            1 => 'Janeiru', 2 => 'Fevereiru', 3 => 'Marsu', 4 => 'Abril',
            5 => 'Maiu', 6 => 'Juñu', 7 => 'Jullu', 8 => 'Agostu',
            9 => 'Setembru', 10 => 'Outubru', 11 => 'Novembru', 12 => 'Dezembru'
        ];
        return $months[$month] ?? '';
    }

    private function getTetumWeek(int $day): string
    {
        $week = ceil($day / 7);
        return "{$week}° Semana";
    }
}
