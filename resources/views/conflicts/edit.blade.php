@extends('layouts.app')

@section('title', 'Hadia Dadus Kazu: ' . $case->case_number)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-pencil-square text-warning me-2"></i> Hadia Dadus Kazu: {{ $case->case_number }}
        </h4>
        <p class="text-muted small mb-0">
            Munisípiu {{ $case->municipio?->name ?? $case->municipio_name ?? '-' }} | Postu {{ $case->posto?->name ?? $case->posto_name ?? '-' }} | Utilizador: {{ $case->creator?->name ?? $case->kobo_submitted_by ?? ($case->creator?->username ?? '-') }} | Rejistadu iha: {{ $case->registration_date ? $case->registration_date->format('d/m/Y') : '-' }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('conflicts.show', $case->id) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-eye me-1"></i> Haree Detailu Kazu
        </a>
        <a href="{{ route('conflicts.index') }}" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Fila ba Lista
        </a>
    </div>
</div>

<form action="{{ route('conflicts.update', $case->id) }}" method="POST" enctype="multipart/form-data" id="conflictEditForm">
    @csrf
    @method('PUT')

    @include('conflicts.partials.audit_trail', ['case' => $case])

    <div class="card card-custom">
        <div class="card-header bg-white border-bottom p-2">
            <!-- 8 Tabs Header Identiku ho Formuláriu Rejistu -->
            <ul class="nav nav-tabs nav-tabs-gov border-0" id="conflictEditTab" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active" id="tab1-edit-tab" data-bs-toggle="tab" data-bs-target="#tab1-edit" type="button" role="tab">
                        <i class="bi bi-info-circle me-1"></i> {{ __('conflicts.tab_general') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="tab2-edit-tab" data-bs-toggle="tab" data-bs-target="#tab2-edit" type="button" role="tab">
                        <i class="bi bi-tag me-1"></i> {{ __('conflicts.tab_classification') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="tab3-edit-tab" data-bs-toggle="tab" data-bs-target="#tab3-edit" type="button" role="tab">
                        <i class="bi bi-person me-1"></i> {{ __('conflicts.tab_disputant_a') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="tab4-edit-tab" data-bs-toggle="tab" data-bs-target="#tab4-edit" type="button" role="tab">
                        <i class="bi bi-people me-1"></i> {{ __('conflicts.tab_disputant_b') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="tab5-edit-tab" data-bs-toggle="tab" data-bs-target="#tab5-edit" type="button" role="tab">
                        <i class="bi bi-chat-quote me-1"></i> {{ __('conflicts.tab_mediation') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="tab6-edit-tab" data-bs-toggle="tab" data-bs-target="#tab6-edit" type="button" role="tab">
                        <i class="bi bi-file-earmark-check me-1"></i> {{ __('conflicts.tab_agreement') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="tab7-edit-tab" data-bs-toggle="tab" data-bs-target="#tab7-edit" type="button" role="tab">
                        <i class="bi bi-person-badge me-1"></i> {{ __('conflicts.tab_team') }}
                    </button>
                </li>
                <li class="nav-item">
                    <button class="nav-link" id="tab8-edit-tab" data-bs-toggle="tab" data-bs-target="#tab8-edit" type="button" role="tab">
                        <i class="bi bi-shield-shaded me-1"></i> {!! __('conflicts.tab_human_rights') !!}
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body p-4">
            <div class="tab-content" id="conflictEditTabContent">
                
                <!-- TAB 1 – INFORMASAUN JERAL -->
                <div class="tab-pane fade show active" id="tab1-edit" role="tabpanel">
                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                        <i class="bi bi-geo-alt me-1"></i> Informasaun Jerál & Lokalizasaun Konflitu
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Númeru Kazu <span class="text-danger">*</span></label>
                            <input type="text" name="case_number" class="form-control form-control-sm fw-bold text-primary" value="{{ old('case_number', $case->case_number) }}" required readonly>
                            <small class="text-muted" style="font-size:0.75rem;">Kódigu úniku kazu nian</small>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Status Konflitu <span class="text-danger">*</span></label>
                            <select name="status" class="form-select form-select-sm" required>
                                @foreach($statuses as $st)
                                    <option value="{{ $st->name }}" {{ old('status', $case->status) == $st->name ? 'selected' : '' }}>{{ $st->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Informasaun Rezolve Kazu</label>
                            <select name="case_resolution_info" class="form-select form-select-sm">
                                <option value="Kazu Foun" {{ old('case_resolution_info', $case->case_resolution_info) == 'Kazu Foun' ? 'selected' : '' }}>Kazu Foun</option>
                                <option value="Kazu Prosesa Hela" {{ old('case_resolution_info', $case->case_resolution_info) == 'Kazu Prosesa Hela' ? 'selected' : '' }}>Kazu Prosesa Hela</option>
                                <option value="Kazu Arquiva/Resolve" {{ old('case_resolution_info', $case->case_resolution_info) == 'Kazu Arquiva/Resolve' ? 'selected' : '' }}>Kazu Arquiva/Resolve</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Loron Rejistu <span class="text-danger">*</span></label>
                            <input type="date" name="registration_date" id="registration_date" class="form-control form-control-sm" value="{{ old('registration_date', $case->registration_date ? $case->registration_date->format('Y-m-d') : '') }}" required>
                        </div>

                        @php
                            $selectedAnnual = old('annual', $case->annual);
                            $selectedMensal = old('mensal', $case->mensal);
                            $selectedSemanal = old('semanal', $case->semanal);

                            $monthsList = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
                            $monthAliases = [
                                'Janeiro' => ['Janeiro', 'Janeiru'],
                                'Fevereiro' => ['Fevereiro', 'Fevereiru'],
                                'Março' => ['Março', 'Marco', 'Marsu'],
                                'Abril' => ['Abril'],
                                'Maio' => ['Maio', 'Maiu'],
                                'Junho' => ['Junho', 'Juñu', 'Junhu'],
                                'Julho' => ['Julho', 'Jullu', 'Julhu'],
                                'Agosto' => ['Agosto', 'Agostu'],
                                'Setembro' => ['Setembro', 'Setembru'],
                                'Outubro' => ['Outubro', 'Outubru'],
                                'Novembro' => ['Novembro', 'Novembru'],
                                'Dezembro' => ['Dezembro', 'Dezembru'],
                            ];
                        @endphp

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Tinan (Annual)</label>
                            <select name="annual" id="annual" class="form-select form-select-sm">
                                <option value="">Hili Tinan</option>
                                @foreach(range(2018, 2030) as $yr)
                                    <option value="{{ $yr }}" {{ (string)$selectedAnnual === (string)$yr ? 'selected' : '' }}>{{ $yr }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Fulan (Mensal)</label>
                            <select name="mensal" id="mensal" class="form-select form-select-sm">
                                <option value="">Hili Fulan</option>
                                @foreach($monthsList as $m)
                                    @php
                                        $isSel = false;
                                        if ($selectedMensal === $m) {
                                            $isSel = true;
                                        } elseif (isset($monthAliases[$m]) && in_array($selectedMensal, $monthAliases[$m])) {
                                            $isSel = true;
                                        }
                                    @endphp
                                    <option value="{{ $m }}" {{ $isSel ? 'selected' : '' }}>{{ $m }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Semana (Semanal)</label>
                            <select name="semanal" id="semanal" class="form-select form-select-sm">
                                <option value="">Hili Semana</option>
                                @foreach(['1° Semana', '2° Semana', '3° Semana', '4° Semana', '5° Semana'] as $sem)
                                    <option value="{{ $sem }}" {{ $selectedSemanal === $sem ? 'selected' : '' }}>{{ $sem }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Dependent Dropdowns: Munisipio -> Posto -> Suco -> Aldeia -->
                        <div class="col-12"><hr class="my-2"></div>
                        @php
                            $userAuth = auth()->user();
                            $isUserLockedMun = ($userAuth && !$userAuth->isSuperAdmin() && $userAuth->municipio_id);
                            $isUserLockedPosto = ($userAuth && !$userAuth->isSuperAdmin() && $userAuth->posto_id);
                            $lockedMunId = $isUserLockedMun ? $userAuth->municipio_id : null;
                            $lockedPostoId = $isUserLockedPosto ? $userAuth->posto_id : null;
                        @endphp
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">
                                Munisípiu <span class="text-danger">*</span>
                                @if($isUserLockedMun)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" title="Munisípiu determina tuir perfil utilizador"><i class="bi bi-lock-fill"></i> Trava</span>
                                @endif
                            </label>
                            <select name="municipio_id" id="municipio_id" class="form-select form-select-sm {{ $isUserLockedMun ? 'bg-light' : '' }}" {{ $isUserLockedMun ? 'style=pointer-events:none;tabindex=-1 aria-readonly=true' : '' }} required>
                                @if(!$isUserLockedMun)
                                    <option value="">-- Hili Munisípiu --</option>
                                @endif
                                @foreach($municipios as $m)
                                    @if(!$isUserLockedMun || $m->id == $lockedMunId)
                                        <option value="{{ $m->id }}" data-lat="{{ $m->latitude }}" data-lng="{{ $m->longitude }}" {{ old('municipio_id', $case->municipio_id) == $m->id ? 'selected' : '' }}>
                                            {{ $m->name }}
                                        </option>
                                    @endif
                                @endforeach
                            </select>
                            @if($isUserLockedMun)
                                <small class="text-muted" style="font-size:0.7rem;"><i class="bi bi-shield-lock"></i> Wilayah limita ba perfil Ita-boot nian</small>
                            @endif
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">
                                Posto Administrativu
                                @if($isUserLockedPosto)
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle ms-1" title="Postu determina tuir perfil utilizador"><i class="bi bi-lock-fill"></i> Trava</span>
                                @endif
                            </label>
                            <select name="posto_id" id="posto_id" class="form-select form-select-sm {{ $isUserLockedPosto ? 'bg-light' : '' }}" {{ $isUserLockedPosto ? 'style=pointer-events:none;tabindex=-1 aria-readonly=true' : '' }}>
                                <option value="{{ $case->posto_id }}">{{ $case->posto_name ?? '-- Hili Posto --' }}</option>
                            </select>
                            @if($isUserLockedPosto)
                                <small class="text-muted" style="font-size:0.7rem;"><i class="bi bi-shield-lock"></i> Postu limita ba perfil Ita-boot nian</small>
                            @endif
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Suku (Suco)</label>
                            <select name="suco_id" id="suco_id" class="form-select form-select-sm">
                                <option value="{{ $case->suco_id }}">{{ $case->suco_name ?? '-- Hili Suku --' }}</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Aldeia</label>
                            <select name="aldeia_id" id="aldeia_id" class="form-select form-select-sm">
                                <option value="{{ $case->aldeia_id }}">{{ $case->aldeia_name ?? '-- Hili Aldeia --' }}</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Fonte Informasaun</label>
                            <select name="source_information" id="source_information" class="form-select form-select-sm">
                                <option value="">-- Hili Fonte --</option>
                                @foreach($conflictSources as $src)
                                    <option value="{{ $src->name }}" {{ old('source_information', $case->source_information) == $src->name ? 'selected' : '' }}>{{ $src->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 {{ old('source_information', $case->source_information) == 'Seluk' ? '' : 'd-none' }}" id="source_other_wrapper">
                            <label class="form-label small fw-bold">Seluk (Fonte Informasaun) <span class="text-danger">*</span></label>
                            <input type="text" name="source_information_other" id="source_information_other" class="form-control form-control-sm" value="{{ old('source_information_other', $case->source_information_other) }}" placeholder="Esplika fonte seluk">
                        </div>

                        <!-- GPS & Mapa Lokalizasaun -->
                        <div class="col-12"><hr class="my-2"></div>
                        <div class="col-12 d-flex justify-content-between align-items-center">
                            <label class="form-label small fw-bold mb-0">
                                <i class="bi bi-geo-fill text-danger me-1"></i> Koordenada GPS Fatin Konflitu
                            </label>
                            <button type="button" class="btn btn-outline-primary btn-sm" id="btnDetectGPS">
                                <i class="bi bi-crosshair me-1"></i> Deteta Ha'u-nia GPS Agora
                            </button>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small">Latitude</label>
                            <input type="number" step="any" name="latitude" id="latitude" class="form-control form-control-sm" value="{{ old('latitude', $case->latitude) }}" placeholder="-8.5569">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Lonjitude</label>
                            <input type="number" step="any" name="longitude" id="longitude" class="form-control form-control-sm" value="{{ old('longitude', $case->longitude) }}" placeholder="125.5789">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Altitude (m)</label>
                            <input type="number" step="any" name="altitude" id="altitude" class="form-control form-control-sm" value="{{ old('altitude', $case->altitude) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small">Precision (m)</label>
                            <input type="number" step="any" name="precision_meters" id="precision_meters" class="form-control form-control-sm" value="{{ old('precision_meters', $case->precision_meters) }}">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold">Kona-ba Lokalizasaun / Deskrisaun Fatin</label>
                            <input type="text" name="location_name" class="form-control form-control-sm" value="{{ old('location_name', $case->location_name) }}" placeholder="Ezemplu: Estrada boot entre Aldeia A no B...">
                        </div>

                        <div class="col-12">
                            <div class="border rounded p-2 bg-light">
                                <small class="text-muted d-block mb-1">Ita-boot bele mós hili pontu GPS liuhusi klik iha mapa okos ne'e:</small>
                                <div id="miniMapPicker" style="height: 220px; width: 100%; border-radius: 8px;"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 2 – KLASIFIKASAUN KONFLITU -->
                <div class="tab-pane fade" id="tab2-edit" role="tabpanel">
                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                        <i class="bi bi-tag-fill me-1"></i> Klasifikasaun, Abut & Natureza Konflitu
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Tipu Konflitu</label>
                            <select name="conflict_type" id="conflict_type" class="form-select form-select-sm">
                                <option value="">-- Hili Tipu Konflitu --</option>
                                @foreach($conflictTypes as $ct)
                                    <option value="{{ $ct->name }}" {{ old('conflict_type', $case->classification?->conflict_type) == $ct->name ? 'selected' : '' }}>{{ $ct->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 {{ old('conflict_type', $case->classification?->conflict_type) == 'Seluk' ? '' : 'd-none' }}" id="conflict_type_other_wrapper">
                            <label class="form-label small fw-bold">Seluk (Tipu Konflitu) <span class="text-danger">*</span></label>
                            <input type="text" name="conflict_type_other" id="conflict_type_other" class="form-control form-control-sm" value="{{ old('conflict_type_other', $case->classification?->conflict_type_other) }}" placeholder="Esplika tipu konflitu seluk">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Nivel Konflitu</label>
                            <select name="conflict_level" class="form-select form-select-sm">
                                <option value="">-- Hili Nivel --</option>
                                @foreach($conflictLevels as $cl)
                                    <option value="{{ $cl->name }}" {{ old('conflict_level', $case->classification?->conflict_level) == $cl->name ? 'selected' : '' }}>{{ $cl->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Abut Konflitu (Causa Raiz)</label>
                            <select name="root_cause" id="root_cause" class="form-select form-select-sm">
                                <option value="">-- Hili Abut Konflitu --</option>
                                @foreach($conflictCauses as $cc)
                                    <option value="{{ $cc->name }}" {{ old('root_cause', $case->classification?->root_cause) == $cc->name ? 'selected' : '' }}>{{ $cc->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 {{ old('root_cause', $case->classification?->root_cause) == 'Seluk' ? '' : 'd-none' }}" id="root_cause_other_wrapper">
                            <label class="form-label small fw-bold">Seluk (Tipu Abut Konflitu) <span class="text-danger">*</span></label>
                            <input type="text" name="root_cause_other" id="root_cause_other" class="form-control form-control-sm" value="{{ old('root_cause_other', $case->classification?->root_cause_other) }}" placeholder="Esplika abut konflitu seluk">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Konsekuénsia Konflitu</label>
                            <select name="consequence" id="consequence" class="form-select form-select-sm">
                                <option value="">-- Hili Konsekuénsia --</option>
                                @foreach($conflictConsequences as $cq)
                                    <option value="{{ $cq->name }}" {{ old('consequence', $case->classification?->consequence) == $cq->name ? 'selected' : '' }}>{{ $cq->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 {{ old('consequence', $case->classification?->consequence) == 'Seluk' ? '' : 'd-none' }}" id="consequence_other_wrapper">
                            <label class="form-label small fw-bold">Seluk (Tipu Konsekuénsia Konflitu) <span class="text-danger">*</span></label>
                            <input type="text" name="consequence_other" id="consequence_other" class="form-control form-control-sm" value="{{ old('consequence_other', $case->classification?->consequence_other) }}" placeholder="Esplika konsekuénsia seluk">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Natureza Konflitus</label>
                            <select name="conflict_nature" class="form-select form-select-sm">
                                <option value="">-- Hili Natureza --</option>
                                @foreach($conflictNatures as $cn)
                                    <option value="{{ $cn->name }}" {{ old('conflict_nature', $case->classification?->conflict_nature) == $cn->name ? 'selected' : '' }}>{{ $cn->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Involve Krime</label>
                            <select name="involve_crime" id="involve_crime" class="form-select form-select-sm">
                                <option value="">-- Hili Involve Krime --</option>
                                @foreach($crimeInvolvements as $ci)
                                    <option value="{{ $ci->name }}" {{ old('involve_crime', $case->classification?->involve_crime) == $ci->name ? 'selected' : '' }}>{{ $ci->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 d-none" id="public_crime_wrapper">
                            <label class="form-label small fw-bold">Tipu Krime Públiku</label>
                            <select name="public_crime_type" id="public_crime_type" class="form-select form-select-sm">
                                <option value="">-- Hili Krime Públiku --</option>
                                @foreach($publicCrimes as $pcr)
                                    <option value="{{ $pcr->name }}" {{ old('public_crime_type', $case->classification?->public_crime_type) == $pcr->name ? 'selected' : '' }}>{{ $pcr->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 d-none" id="semi_public_crime_wrapper">
                            <label class="form-label small fw-bold">Tipu Krime Semi-Públiku</label>
                            <select name="semi_public_crime_type" id="semi_public_crime_type" class="form-select form-select-sm">
                                <option value="">-- Hili Krime Semi-Públiku --</option>
                                @foreach($semiPublicCrimes as $spcr)
                                    <option value="{{ $spcr->name }}" {{ old('semi_public_crime_type', $case->classification?->semi_public_crime_type) == $spcr->name ? 'selected' : '' }}>{{ $spcr->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- TAB 3 – DISPUTANTE A -->
                <div class="tab-pane fade" id="tab3-edit" role="tabpanel">
                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                        <i class="bi bi-person-circle me-1"></i> Identidade Párte Primeiru (Disputante A)
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Naran Kompletu Disputante A <span class="text-danger">*</span></label>
                            <input type="text" name="disputant_a_name" class="form-control form-control-sm" value="{{ old('disputant_a_name', $disputantA?->full_name) }}" placeholder="Hatama naran kompletu" required>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Jéneru <span class="text-danger">*</span></label>
                            <select name="disputant_a_gender" class="form-select form-select-sm" required>
                                <option value="Mane" {{ old('disputant_a_gender', $disputantA?->gender) == 'Mane' ? 'selected' : '' }}>Mane</option>
                                <option value="Feto" {{ old('disputant_a_gender', $disputantA?->gender) == 'Feto' ? 'selected' : '' }}>Feto</option>
                                <option value="Transjéneru" {{ old('disputant_a_gender', $disputantA?->gender) == 'Transjéneru' ? 'selected' : '' }}>Transjéneru</option>
                                <option value="Lakoi fó sai" {{ old('disputant_a_gender', $disputantA?->gender) == 'Lakoi fó sai' ? 'selected' : '' }}>Lakoi fó sai</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Tipu Disputante</label>
                            <select name="disputant_a_type" id="disputant_a_type" class="form-select form-select-sm">
                                <option value="Individuál" {{ old('disputant_a_type', $disputantA?->disputant_type) == 'Individuál' ? 'selected' : '' }}>Individuál</option>
                                <option value="Grupu" {{ old('disputant_a_type', $disputantA?->disputant_type) == 'Grupu' ? 'selected' : '' }}>Grupu</option>
                            </select>
                        </div>

                        <div class="col-12 {{ old('disputant_a_type', $disputantA?->disputant_type) == 'Grupu' ? '' : 'd-none' }}" id="wrapper_disputant_a_group_name">
                            <label class="form-label small fw-bold">Naran Grupu (Karik Grupu)</label>
                            <textarea name="disputant_a_group_name" id="disputant_a_group_name" rows="3" class="form-control" placeholder="Hatama naran grupu, membru sira, ka nota kona-ba grupu Disputante A...">{{ old('disputant_a_group_name', $disputantA?->group_name) }}</textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Okupasaun</label>
                            <select name="disputant_a_occupation" class="form-select form-select-sm">
                                <option value="">-- Hili Okupasaun --</option>
                                @foreach($occupations as $occ)
                                    <option value="{{ $occ->name }}" {{ old('disputant_a_occupation', $disputantA?->occupation) == $occ->name ? 'selected' : '' }}>{{ $occ->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Seluk (Okupasaun) Hidden --}}
                        <div class="d-none">
                            <input type="hidden" name="disputant_a_occupation_other" value="{{ old('disputant_a_occupation_other', $disputantA?->occupation_other) }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Munisípiu Disputante A</label>
                            <select name="disputant_a_municipio_id" id="disputant_a_municipio_id" class="form-select form-select-sm">
                                <option value="">-- Hili Munisípiu --</option>
                                @foreach($municipios as $m)
                                    <option value="{{ $m->id }}" {{ old('disputant_a_municipio_id', $disputantA?->municipio_id) == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Posto Disputante A</label>
                            <select name="disputant_a_posto_id" id="disputant_a_posto_id" class="form-select form-select-sm">
                                <option value="{{ $disputantA?->posto_id }}">{{ $disputantA?->posto_name ?? '-- Hili Posto --' }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Suku Disputante A</label>
                            <select name="disputant_a_suco_id" id="disputant_a_suco_id" class="form-select form-select-sm">
                                <option value="{{ $disputantA?->suco_id }}">{{ $disputantA?->suco_name ?? '-- Hili Suku --' }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Aldeia Disputante A</label>
                            <select name="disputant_a_aldeia_id" id="disputant_a_aldeia_id" class="form-select form-select-sm">
                                <option value="{{ $disputantA?->aldeia_id }}">{{ $disputantA?->aldeia_name ?? '-- Hili Aldeia --' }}</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Vulnerabilidade 1</label>
                            <select name="disputant_a_vulnerability_1" class="form-select form-select-sm">
                                @foreach($vulnerabilities as $v)
                                    <option value="{{ $v->name }}" {{ old('disputant_a_vulnerability_1', $disputantA?->vulnerability_1) == $v->name ? 'selected' : '' }}>{{ $v->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Vulnerabilidade 2</label>
                            <select name="disputant_a_vulnerability_2" class="form-select form-select-sm">
                                @foreach($vulnerabilities as $v)
                                    <option value="{{ $v->name }}" {{ old('disputant_a_vulnerability_2', $disputantA?->vulnerability_2) == $v->name ? 'selected' : '' }}>{{ $v->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Tipu Referál</label>
                            <select name="disputant_a_referral_type" class="form-select form-select-sm">
                                @foreach($referrals as $ref)
                                    <option value="{{ $ref->name }}" {{ old('disputant_a_referral_type', $disputantA?->referral_type) == $ref->name ? 'selected' : '' }}>{{ $ref->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- TAB 4 – DISPUTANTE B -->
                <div class="tab-pane fade" id="tab4-edit" role="tabpanel">
                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                        <i class="bi bi-person-circle me-1"></i> Identidade Párte Segundu (Disputante B)
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Naran Kompletu Disputante B</label>
                            <input type="text" name="disputant_b_name" class="form-control form-control-sm" value="{{ old('disputant_b_name', $disputantB?->full_name) }}" placeholder="Hatama naran kompletu">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Jéneru</label>
                            <select name="disputant_b_gender" class="form-select form-select-sm">
                                <option value="Feto" {{ old('disputant_b_gender', $disputantB?->gender) == 'Feto' ? 'selected' : '' }}>Feto</option>
                                <option value="Mane" {{ old('disputant_b_gender', $disputantB?->gender) == 'Mane' ? 'selected' : '' }}>Mane</option>
                                <option value="Transjéneru" {{ old('disputant_b_gender', $disputantB?->gender) == 'Transjéneru' ? 'selected' : '' }}>Transjéneru</option>
                                <option value="Lakoi fó sai" {{ old('disputant_b_gender', $disputantB?->gender) == 'Lakoi fó sai' ? 'selected' : '' }}>Lakoi fó sai</option>
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Tipu Disputante</label>
                            <select name="disputant_b_type" id="disputant_b_type" class="form-select form-select-sm">
                                <option value="Individuál" {{ old('disputant_b_type', $disputantB?->disputant_type) == 'Individuál' ? 'selected' : '' }}>Individuál</option>
                                <option value="Grupu" {{ old('disputant_b_type', $disputantB?->disputant_type) == 'Grupu' ? 'selected' : '' }}>Grupu</option>
                            </select>
                        </div>

                        <div class="col-12 {{ old('disputant_b_type', $disputantB?->disputant_type) == 'Grupu' ? '' : 'd-none' }}" id="wrapper_disputant_b_group_name">
                            <label class="form-label small fw-bold">Naran Grupu (Karik Grupu)</label>
                            <textarea name="disputant_b_group_name" id="disputant_b_group_name" rows="3" class="form-control" placeholder="Hatama naran grupu, membru sira, ka nota kona-ba grupu Disputante B...">{{ old('disputant_b_group_name', $disputantB?->group_name) }}</textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Okupasaun</label>
                            <select name="disputant_b_occupation" class="form-select form-select-sm">
                                <option value="">-- Hili Okupasaun --</option>
                                @foreach($occupations as $occ)
                                    <option value="{{ $occ->name }}" {{ old('disputant_b_occupation', $disputantB?->occupation) == $occ->name ? 'selected' : '' }}>{{ $occ->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Seluk (Okupasaun) Hidden --}}
                        <div class="d-none">
                            <input type="hidden" name="disputant_b_occupation_other" value="{{ old('disputant_b_occupation_other', $disputantB?->occupation_other) }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Munisípiu Disputante B</label>
                            <select name="disputant_b_municipio_id" id="disputant_b_municipio_id" class="form-select form-select-sm">
                                <option value="">-- Hili Munisípiu --</option>
                                @foreach($municipios as $m)
                                    <option value="{{ $m->id }}" {{ old('disputant_b_municipio_id', $disputantB?->municipio_id) == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Posto Disputante B</label>
                            <select name="disputant_b_posto_id" id="disputant_b_posto_id" class="form-select form-select-sm">
                                <option value="{{ $disputantB?->posto_id }}">{{ $disputantB?->posto_name ?? '-- Hili Posto --' }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Suku Disputante B</label>
                            <select name="disputant_b_suco_id" id="disputant_b_suco_id" class="form-select form-select-sm">
                                <option value="{{ $disputantB?->suco_id }}">{{ $disputantB?->suco_name ?? '-- Hili Suku --' }}</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Aldeia Disputante B</label>
                            <select name="disputant_b_aldeia_id" id="disputant_b_aldeia_id" class="form-select form-select-sm">
                                <option value="{{ $disputantB?->aldeia_id }}">{{ $disputantB?->aldeia_name ?? '-- Hili Aldeia --' }}</option>
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Vulnerabilidade 1</label>
                            <select name="disputant_b_vulnerability_1" class="form-select form-select-sm">
                                @foreach($vulnerabilities as $v)
                                    <option value="{{ $v->name }}" {{ old('disputant_b_vulnerability_1', $disputantB?->vulnerability_1) == $v->name ? 'selected' : '' }}>{{ $v->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Vulnerabilidade 2</label>
                            <select name="disputant_b_vulnerability_2" class="form-select form-select-sm">
                                @foreach($vulnerabilities as $v)
                                    <option value="{{ $v->name }}" {{ old('disputant_b_vulnerability_2', $disputantB?->vulnerability_2) == $v->name ? 'selected' : '' }}>{{ $v->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Tipu Referál</label>
                            <select name="disputant_b_referral_type" class="form-select form-select-sm">
                                @foreach($referrals as $ref)
                                    <option value="{{ $ref->name }}" {{ old('disputant_b_referral_type', $disputantB?->referral_type) == $ref->name ? 'selected' : '' }}>{{ $ref->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>

                <!-- TAB 5 – MEDIASAUN -->
                <div class="tab-pane fade" id="tab5-edit" role="tabpanel">
                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                        <i class="bi bi-chat-quote-fill me-1"></i> Istóriku & Prosesu Mediasaun
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Mediasaun Uluk Ona</label>
                            <select name="had_previous_mediation" class="form-select form-select-sm">
                                <option value="">-- Hili Mediasaun Uluk --</option>
                                @php $prevMed = old('had_previous_mediation', $mediationSession?->had_previous_mediation); @endphp
                                @foreach($previousMediations as $pm)
                                    <option value="{{ $pm->name }}" {{ $prevMed == $pm->name ? 'selected' : '' }}>{{ $pm->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Data Submisaun Perfil Konflitu</label>
                            <input type="date" name="profile_submission_date" class="form-control form-control-sm" value="{{ old('profile_submission_date', $mediationSession?->profile_submission_date ? \Carbon\Carbon::parse($mediationSession->profile_submission_date)->format('Y-m-d') : '') }}">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Desizaun DNPKK / DNPCC</label>
                            <select name="dnpcc_decision" id="dnpcc_decision" class="form-select form-select-sm">
                                <option value="">-- Hili Desizaun --</option>
                                @php $dec = old('dnpcc_decision', $mediationSession?->dnpcc_decision); @endphp
                                @foreach($dnpccDecisions as $dd)
                                    <option value="{{ $dd->name }}" {{ $dec == $dd->name ? 'selected' : '' }}>{{ $dd->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Data Desizaun</label>
                            <input type="date" name="decision_date" class="form-control form-control-sm" value="{{ old('decision_date', $mediationSession?->decision_date ? \Carbon\Carbon::parse($mediationSession->decision_date)->format('Y-m-d') : '') }}">
                        </div>

                        @php
                            $isArkivuEdit = in_array(strtolower(trim($dec ?? '')), ['arkivu', 'arquivo']);
                        @endphp
                        <div class="col-md-4 {{ $isArkivuEdit ? '' : 'd-none' }}" id="archive_reason_wrapper">
                            <label class="form-label small fw-bold">Razaun Arkivu (Karik Arkivu)</label>
                            <select name="archive_reason" id="archive_reason" class="form-select form-select-sm">
                                @php $arc = old('archive_reason', $mediationSession?->archive_reason); @endphp
                                <option value="">-- Hili karik kazu arkivadu --</option>
                                @foreach($archiveReasons as $ar)
                                    <option value="{{ $ar->name }}" {{ $arc == $ar->name ? 'selected' : '' }}>{{ $ar->name }}</option>
                                @endforeach
                                @if($arc && !$archiveReasons->pluck('name')->contains($arc))
                                    <option value="{{ $arc }}" selected>{{ $arc }}</option>
                                @endif
                            </select>
                        </div>

                        <div class="col-md-4 {{ $isArkivuEdit ? '' : 'd-none' }}" id="final_archive_date_wrapper">
                            <label class="form-label small fw-bold">Data Arkivu Finál</label>
                            <input type="date" name="final_archive_date" id="final_archive_date" class="form-control form-control-sm" value="{{ old('final_archive_date', $mediationSession?->final_archive_date ? \Carbon\Carbon::parse($mediationSession->final_archive_date)->format('Y-m-d') : '') }}">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Partisipasaun Krime</label>
                            <select name="crime_participation" id="crime_participation" class="form-select form-select-sm">
                                @php $cp = old('crime_participation', $mediationSession?->crime_participation); @endphp
                                <option value="Lae" {{ $cp == 'Lae' ? 'selected' : '' }}>Lae</option>
                                <option value="Los" {{ $cp == 'Los' ? 'selected' : '' }}>Los</option>
                            </select>
                        </div>

                        <div class="col-md-4 {{ ($cp ?? 'Lae') == 'Los' ? '' : 'd-none' }}" id="crime_participation_date_wrapper">
                            <label class="form-label small fw-bold">Data Partisipasaun Krime</label>
                            <input type="date" name="crime_participation_date" id="crime_participation_date" class="form-control form-control-sm" value="{{ old('crime_participation_date', $mediationSession?->crime_participation_date ? \Carbon\Carbon::parse($mediationSession->crime_participation_date)->format('Y-m-d') : '') }}">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label small fw-bold">Númeru Total Sesaun</label>
                            <input type="number" name="total_sessions_count" class="form-control form-control-sm" value="{{ old('total_sessions_count', $mediationSession?->total_sessions_count ?? 1) }}" min="1">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold">Naran Mediatór Sira</label>
                            <textarea name="mediator_names" rows="3" class="form-control" placeholder="Naran mediatór sira ne'ebé lidera no fasilita sesaun mediasaun...">{{ old('mediator_names', $mediationSession?->mediator_names) }}</textarea>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold">Rezultadu / Kronolojia Sesaun Mediasaun</label>
                            <textarea name="session_result" rows="3" class="form-control form-control-sm" placeholder="Hakerek rezultadu no progresu mediasaun...">{{ old('session_result', $mediationSession?->session_result) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- TAB 6 – AKORDU NO IMPLEMENTASAUN -->
                <div class="tab-pane fade" id="tab6-edit" role="tabpanel">
                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                        <i class="bi bi-file-earmark-check-fill me-1"></i> Akordu Pás & Akompanhamentu Implementasaun
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Akordu</label>
                            <select name="has_agreement" id="has_agreement" class="form-select form-select-sm">
                                @php $ha = old('has_agreement', $agreement?->has_agreement); @endphp
                                <option value="Iha" {{ $ha == 'Iha' ? 'selected' : '' }}>Iha</option>
                                <option value="la Iha" {{ $ha == 'la Iha' ? 'selected' : '' }}>la Iha</option>
                            </select>
                        </div>

                        @php $isAgreementIhaEdit = ($ha == 'Iha' || $ha === null || $ha === ''); @endphp
                        <div class="col-md-3 {{ $isAgreementIhaEdit ? '' : 'd-none' }}" id="agreement_sign_date_wrapper">
                            <label class="form-label small fw-bold">Data Asinatura Akordu</label>
                            <input type="date" name="agreement_sign_date" id="agreement_sign_date" class="form-control form-control-sm" value="{{ old('agreement_sign_date', $agreement?->agreement_sign_date ? \Carbon\Carbon::parse($agreement->agreement_sign_date)->format('Y-m-d') : '') }}">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Implementasaun Akordu</label>
                            <select name="implementation_status" class="form-select form-select-sm">
                                <option value="">-- Hili Implementasaun --</option>
                                @php $impStatus = old('implementation_status', $implementation?->implementation_status ?? $case->latestImplementation?->implementation_status); @endphp
                                @foreach($agreementImplementations as $ai)
                                    <option value="{{ $ai->name }}" {{ $impStatus == $ai->name ? 'selected' : '' }}>{{ $ai->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-bold">Entidade Halo Mediasaun</label>
                            <select name="mediation_entity" class="form-select form-select-sm">
                                <option value="">-- Hili --</option>
                                @foreach($mediationEntities as $me)
                                    <option value="{{ $me->name }}" {{ old('mediation_entity', $agreement?->mediation_entity) == $me->name ? 'selected' : '' }}>{{ $me->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold">Konteúdu Prinsipál Akordu</label>
                            <textarea name="agreement_content" rows="3" class="form-control form-control-sm" placeholder="Hakerek pontu importánte sira ne'ebé párte rua konkorda...">{{ old('agreement_content', $agreement?->agreement_content) }}</textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Razaun Avaliasaun no Monitorizasaun</label>
                            <input type="text" name="evaluation_monitoring_reason" class="form-control form-control-sm" value="{{ old('evaluation_monitoring_reason', $agreement?->evaluation_monitoring_reason) }}">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Upload Dokumen Akordu (PDF/Imajen)</label>
                            <input type="file" name="agreement_document" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.jpg,.png">
                            @if($agreement?->document_path)
                                <div class="mt-1 small">
                                    <span class="text-success"><i class="bi bi-file-earmark-check me-1"></i> Dokumentu eziste ona:</span>
                                    <a href="{{ asset('storage/' . $agreement->document_path) }}" target="_blank" class="text-primary text-decoration-none fw-bold ms-1">
                                        Haree Dokumentu Akordu
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- TAB 7 – EKIPA MEDIASAUN -->
                <div class="tab-pane fade" id="tab7-edit" role="tabpanel">
                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                        <i class="bi bi-people-fill me-1"></i> Kompozisaun Ekipa Mediasaun
                    </h6>

                    <p class="text-muted small">Hili entidade sira ne'ebé hola parte iha ekipa mediasaun:</p>

                    @php
                        $savedEntities = $mediationTeam?->selected_entities_list ?? [];
                    @endphp

                    <div class="row g-3 mb-3">
                        @if(isset($mediationTeamEntities) && $mediationTeamEntities->isNotEmpty())
                            @foreach($mediationTeamEntities as $entity)
                                @php
                                    $checked = in_array($entity->name, old('team_entities', $savedEntities));
                                @endphp
                                <div class="col-md-4">
                                    <div class="form-check p-2 border rounded h-100 d-flex align-items-center">
                                        <input class="form-check-input ms-1 me-2" type="checkbox" name="team_entities[]" value="{{ $entity->name }}" id="team_entity_edit_{{ $entity->id }}" {{ $checked ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold text-dark mb-0" for="team_entity_edit_{{ $entity->id }}">
                                            @if(strtoupper(trim($entity->name)) === 'DNPCC')
                                                <i class="bi bi-shield me-1 text-primary"></i>
                                            @elseif(stripos($entity->name, 'Lider') !== false)
                                                <i class="bi bi-person-badge me-1 text-success"></i>
                                            @elseif(strtoupper(trim($entity->name)) === 'PNTL')
                                                <i class="bi bi-shield-shaded me-1 text-danger"></i>
                                            @elseif(stripos($entity->name, 'Terra') !== false || stripos($entity->name, 'Propriedade') !== false)
                                                <i class="bi bi-geo-alt me-1 text-warning"></i>
                                            @elseif(strtolower(trim($entity->name)) === 'seluk')
                                                <i class="bi bi-three-dots me-1 text-secondary"></i>
                                            @else
                                                <i class="bi bi-people me-1 text-info"></i>
                                            @endif
                                            {{ $entity->name }}
                                        </label>
                                    </div>
                                </div>
                            @endforeach
                        @else
                            <div class="col-md-4">
                                <div class="form-check p-2 border rounded">
                                    <input class="form-check-input ms-1 me-2" type="checkbox" name="team_entities[]" value="DNPCC" id="team_dnpcc" {{ in_array('DNPCC', old('team_entities', $savedEntities)) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold" for="team_dnpcc">
                                        <i class="bi bi-shield me-1 text-primary"></i> DNPCC
                                    </label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-check p-2 border rounded">
                                    <input class="form-check-input ms-1 me-2" type="checkbox" name="team_entities[]" value="Lider Komunitáriu" id="team_leader" {{ in_array('Lider Komunitáriu', old('team_entities', $savedEntities)) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold" for="team_leader">
                                        <i class="bi bi-person-badge me-1 text-success"></i> Lider Komunitáriu
                                    </label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-check p-2 border rounded">
                                    <input class="form-check-input ms-1 me-2" type="checkbox" name="team_entities[]" value="PNTL" id="team_pntl" {{ in_array('PNTL', old('team_entities', $savedEntities)) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold" for="team_pntl">
                                        <i class="bi bi-shield-shaded me-1 text-danger"></i> PNTL
                                    </label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-check p-2 border rounded">
                                    <input class="form-check-input ms-1 me-2" type="checkbox" name="team_entities[]" value="Terras e Propriedades" id="team_tp" {{ in_array('Terras e Propriedades', old('team_entities', $savedEntities)) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold" for="team_tp">
                                        <i class="bi bi-geo-alt me-1 text-warning"></i> Terras e Propriedades
                                    </label>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-check p-2 border rounded">
                                    <input class="form-check-input ms-1 me-2" type="checkbox" name="team_entities[]" value="Seluk" id="team_other" {{ in_array('Seluk', old('team_entities', $savedEntities)) ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold" for="team_other">
                                        <i class="bi bi-three-dots me-1 text-secondary"></i> Seluk
                                    </label>
                                </div>
                            </div>
                        @endif

                        <div class="col-md-12">
                            <label class="form-label small fw-bold">Naran Membru Ekipa Hotu</label>
                            <textarea name="team_member_names" rows="3" class="form-control" placeholder="Membru DNPCC, Xefe Suku, Ofisiál PNTL, etc...">{{ old('team_member_names', $mediationTeam?->member_names ?? $mediationTeam?->team_member_names) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- TAB 8 – DIREITU UMANU DAN DOKUMENTASAUN -->
                <div class="tab-pane fade" id="tab8-edit" role="tabpanel">
                    <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                        <i class="bi bi-shield-check me-1"></i> Direitu Umanu, Kronolojia & Dokumentasaun Evidénsia
                    </h6>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Violasaun Prinsípiu Direitu Umanu</label>
                            <select name="human_rights_violation" class="form-select form-select-sm">
                                <option value="">-- Hili Violasaun --</option>
                                @php $hrv = old('human_rights_violation', $case->human_rights_violation); @endphp
                                @foreach($humanRightsViolations as $hrvItem)
                                    <option value="{{ $hrvItem->name }}" {{ $hrv == $hrvItem->name ? 'selected' : '' }}>{{ $hrvItem->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Akordu Husi Observasaun</label>
                            <input type="text" name="agreement_from_observation" class="form-control form-control-sm" value="{{ old('agreement_from_observation', $case->agreement_from_observation) }}">
                        </div>

                        <div class="col-12">
                            <label class="form-label small fw-bold">Kronolojia Kompletu Kazu</label>
                            <textarea name="chronology" rows="4" class="form-control form-control-sm" placeholder="Hakerek kronolojia husi hahú to'o situasaun atual...">{{ old('chronology', $case->chronology) }}</textarea>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Eskolha / Upload File Relatóriu</label>
                            <input type="file" name="report_document" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.xls,.xlsx">
                            <small class="text-muted" style="font-size:0.72rem;">Formatu: PDF, Word, Excel (Max 10MB)</small>
                            @if($case->report_document_path)
                                <div class="mt-1 small">
                                    <span class="text-success"><i class="bi bi-file-earmark-check me-1"></i> Relatóriu eziste ona:</span>
                                    <a href="{{ asset('storage/' . $case->report_document_path) }}" target="_blank" class="text-primary text-decoration-none fw-bold ms-1">
                                        Download Relatóriu
                                    </a>
                                </div>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Fotografia Evidénsia</label>
                            <input type="file" name="evidence_photo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png">
                            <small class="text-muted" style="font-size:0.72rem;">Formatu: JPG, PNG</small>
                            @if($case->evidence_photo_path)
                                <div class="mt-1 small">
                                    <span class="text-success"><i class="bi bi-image me-1"></i> Foto eziste ona:</span>
                                    <a href="{{ asset('storage/' . $case->evidence_photo_path) }}" target="_blank" class="text-primary text-decoration-none fw-bold ms-1">
                                        Haree Foto Evidénsia
                                    </a>
                                </div>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Assinatura Koordenadór</label>
                            <input type="file" name="coordinator_signature" class="form-control form-control-sm" accept=".png,.jpg,.jpeg">
                            @if($case->coordinator_signature_path)
                                <div class="mt-1 small">
                                    <span class="text-success"><i class="bi bi-check-circle me-1"></i> Asinatura eziste:</span>
                                    <a href="{{ asset('storage/' . $case->coordinator_signature_path) }}" target="_blank" class="text-primary text-decoration-none fw-bold ms-1">
                                        Haree Asinatura
                                    </a>
                                </div>
                            @endif
                        </div>

                        <div class="col-md-6">
                            <label class="form-label small fw-bold">Fotografia Koordenadór</label>
                            <input type="file" name="coordinator_photo" class="form-control form-control-sm" accept=".jpg,.jpeg,.png">
                            @if($case->coordinator_photo_path)
                                <div class="mt-1 small">
                                    <span class="text-success"><i class="bi bi-person-bounding-box me-1"></i> Foto Koordenadór eziste:</span>
                                    <a href="{{ asset('storage/' . $case->coordinator_photo_path) }}" target="_blank" class="text-primary text-decoration-none fw-bold ms-1">
                                        Haree Foto Koordenadór
                                    </a>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

            </div>
        </div>

        <div class="card-footer bg-light p-3 d-flex justify-content-between align-items-center">
            <button type="button" class="btn btn-outline-secondary btn-sm" id="btnPrevTab" style="display:none;">
                <i class="bi bi-chevron-left me-1"></i> Fila
            </button>
            <div class="d-flex gap-2 ms-auto">
                <button type="button" class="btn btn-primary btn-sm" id="btnNextTab">
                    Oin <i class="bi bi-chevron-right ms-1"></i>
                </button>
                <button type="submit" class="btn btn-gov btn-sm px-4">
                    <i class="bi bi-check-lg me-1"></i> Atualiza Dadus Kazu
                </button>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    // Generic Reusable Cascading Dropdowns Logic for Edit Mode
    const routes = window.SIKK ? window.SIKK.routes : {
        postos: "{{ route('api.postos') }}",
        sucos: "{{ route('api.sucos') }}",
        aldeias: "{{ route('api.aldeias') }}"
    };

    function matchesVal(target, id, name) {
        if (!target && target !== 0) return false;
        const t = String(target).trim().toLowerCase();
        if (t === '') return false;
        if (t === String(id).trim().toLowerCase()) return true;
        if (name && t === String(name).trim().toLowerCase()) return true;
        return false;
    }

    function setupCascade(prefix, currentVals) {
        const munSelect = prefix ? $(`#${prefix}_municipio_id`) : $('#municipio_id');
        const postoSelect = prefix ? $(`#${prefix}_posto_id`) : $('#posto_id');
        const sucoSelect = prefix ? $(`#${prefix}_suco_id`) : $('#suco_id');
        const aldeiaSelect = prefix ? $(`#${prefix}_aldeia_id`) : $('#aldeia_id');

        function fetchPostos(munId, selPosto, cb) {
            postoSelect.html('<option value="">-- Karregando Posto... --</option>').prop('disabled', true);
            sucoSelect.html('<option value="">-- Hili Suku --</option>');
            aldeiaSelect.html('<option value="">-- Hili Aldeia --</option>');

            if (!munId) {
                postoSelect.html('<option value="">-- Hili Posto --</option>').prop('disabled', false);
                sucoSelect.prop('disabled', false);
                aldeiaSelect.prop('disabled', false);
                if (cb) cb();
                return;
            }

            $.getJSON(routes.postos, { municipio_id: munId })
                .done(function(data) {
                    let html = '<option value="">-- Hili Posto --</option>';
                    if (Array.isArray(data)) {
                        data.forEach(function(p) {
                            const isSel = matchesVal(selPosto, p.id, p.name) ? 'selected' : '';
                            html += `<option value="${p.id}" ${isSel}>${p.label || p.name}</option>`;
                        });
                    }
                    postoSelect.html(html).prop('disabled', false);
                    if (cb) cb();
                })
                .fail(function() {
                    postoSelect.html('<option value="">-- Falla karrega Posto --</option>').prop('disabled', false);
                    sucoSelect.prop('disabled', false);
                    aldeiaSelect.prop('disabled', false);
                });
        }

        function fetchSucos(postoId, selSuco, cb) {
            sucoSelect.html('<option value="">-- Karregando Suku... --</option>').prop('disabled', true);
            aldeiaSelect.html('<option value="">-- Hili Aldeia --</option>');

            if (!postoId) {
                sucoSelect.html('<option value="">-- Hili Suku --</option>').prop('disabled', false);
                aldeiaSelect.prop('disabled', false);
                if (cb) cb();
                return;
            }

            $.getJSON(routes.sucos, { posto_id: postoId })
                .done(function(data) {
                    let html = '<option value="">-- Hili Suku --</option>';
                    if (Array.isArray(data)) {
                        data.forEach(function(s) {
                            const isSel = matchesVal(selSuco, s.id, s.name) ? 'selected' : '';
                            html += `<option value="${s.id}" ${isSel}>${s.label || s.name}</option>`;
                        });
                    }
                    sucoSelect.html(html).prop('disabled', false);
                    if (cb) cb();
                })
                .fail(function() {
                    sucoSelect.html('<option value="">-- Falla karrega Suku --</option>').prop('disabled', false);
                    aldeiaSelect.prop('disabled', false);
                });
        }

        function fetchAldeias(sucoId, selAldeia, cb) {
            aldeiaSelect.html('<option value="">-- Karregando Aldeia... --</option>').prop('disabled', true);

            if (!sucoId) {
                aldeiaSelect.html('<option value="">-- Hili Aldeia --</option>').prop('disabled', false);
                if (cb) cb();
                return;
            }

            $.getJSON(routes.aldeias, { suco_id: sucoId })
                .done(function(data) {
                    let html = '<option value="">-- Hili Aldeia --</option>';
                    if (Array.isArray(data)) {
                        data.forEach(function(a) {
                            const isSel = matchesVal(selAldeia, a.id, a.name) ? 'selected' : '';
                            html += `<option value="${a.id}" ${isSel}>${a.label || a.name}</option>`;
                        });
                    }
                    aldeiaSelect.html(html).prop('disabled', false);
                    if (cb) cb();
                })
                .fail(function() {
                    aldeiaSelect.html('<option value="">-- Falla karrega Aldeia --</option>').prop('disabled', false);
                });
        }

        munSelect.on('change', function() {
            const munId = $(this).val();

            if (!prefix) {
                const opt = $(this).find(':selected');
                const lat = opt.data('lat');
                const lng = opt.data('lng');
                if (lat && lng && typeof miniMap !== 'undefined' && miniMap) {
                    miniMap.setView([lat, lng], 11);
                }
            }

            fetchPostos(munId, null);
        });

        postoSelect.on('change', function() {
            const pVal = $(this).val();
            fetchSucos(pVal, null, function() {
                aldeiaSelect.html('<option value="">-- Hili Aldeia --</option>').prop('disabled', false);
            });
        });

        sucoSelect.on('change', function() {
            const sVal = $(this).val();
            fetchAldeias(sVal, null);
        });

        // Initialize pre-selected options if already existing
        const initialMun = (currentVals && currentVals.municipio) ? currentVals.municipio : munSelect.val();
        if (initialMun) {
            fetchPostos(initialMun, currentVals ? currentVals.posto : null, function() {
                const resolvedPosto = postoSelect.val() || (currentVals ? currentVals.posto : null);
                if (resolvedPosto) {
                    fetchSucos(resolvedPosto, currentVals ? currentVals.suco : null, function() {
                        const resolvedSuco = sucoSelect.val() || (currentVals ? currentVals.suco : null);
                        if (resolvedSuco) {
                            fetchAldeias(resolvedSuco, currentVals ? currentVals.aldeia : null);
                        } else {
                            aldeiaSelect.prop('disabled', false);
                        }
                    });
                } else {
                    sucoSelect.prop('disabled', false);
                    aldeiaSelect.prop('disabled', false);
                }
            });
        } else {
            postoSelect.prop('disabled', false);
            sucoSelect.prop('disabled', false);
            aldeiaSelect.prop('disabled', false);
        }
    }

    $(document).ready(function() {
        initMiniMap();

        // 1. Main Conflict Cascading
        setupCascade('', {
            municipio: "{{ old('municipio_id', $case->municipio_id) }}",
            posto: "{{ old('posto_id', $case->posto_id ?? $case->posto_name) }}",
            suco: "{{ old('suco_id', $case->suco_id ?? $case->suco_name) }}",
            aldeia: "{{ old('aldeia_id', $case->aldeia_id ?? $case->aldeia_name) }}"
        });

        // 2. Disputante A Cascading
        setupCascade('disputant_a', {
            municipio: "{{ old('disputant_a_municipio_id', $disputantA?->municipio_id ?? $disputantA?->municipio_name) }}",
            posto: "{{ old('disputant_a_posto_id', $disputantA?->posto_id ?? $disputantA?->posto_name) }}",
            suco: "{{ old('disputant_a_suco_id', $disputantA?->suco_id ?? $disputantA?->suco_name) }}",
            aldeia: "{{ old('disputant_a_aldeia_id', $disputantA?->aldeia_id ?? $disputantA?->aldeia_name) }}"
        });

        // 3. Disputante B Cascading
        setupCascade('disputant_b', {
            municipio: "{{ old('disputant_b_municipio_id', $disputantB?->municipio_id ?? $disputantB?->municipio_name) }}",
            posto: "{{ old('disputant_b_posto_id', $disputantB?->posto_id ?? $disputantB?->posto_name) }}",
            suco: "{{ old('disputant_b_suco_id', $disputantB?->suco_id ?? $disputantB?->suco_name) }}",
            aldeia: "{{ old('disputant_b_aldeia_id', $disputantB?->aldeia_id ?? $disputantB?->aldeia_name) }}"
        });

        // Auto Month and Week from Date if modified
        $('#registration_date').on('change', function() {
            const d = new Date($(this).val());
            if (isNaN(d.getTime())) return;

            $('#annual').val(d.getFullYear());

            const months = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
            $('#mensal').val(months[d.getMonth()]);

            const week = Math.min(5, Math.ceil(d.getDate() / 7));
            $('#semanal').val(`${week}° Semana`);
        });

        // Conditional Display (Show/Hide) for Involve Krime
        function updateCrimeFields(isUserChange = false) {
            const val = $('#involve_crime').val();
            const publicWrapper = $('#public_crime_wrapper');
            const semiPublicWrapper = $('#semi_public_crime_wrapper');
            const publicSelect = $('#public_crime_type');
            const semiPublicSelect = $('#semi_public_crime_type');

            if (val === 'Krime Públiku' || val === 'Krimi Publiku' || val === 'Krime Publiku') {
                publicWrapper.removeClass('d-none');
                semiPublicWrapper.addClass('d-none');
                if (isUserChange) semiPublicSelect.val('');
            } else if (val === 'Krime Semi Públiku' || val === 'Krime Semi Publiku') {
                publicWrapper.addClass('d-none');
                semiPublicWrapper.removeClass('d-none');
                if (isUserChange) publicSelect.val('');
            } else {
                publicWrapper.addClass('d-none');
                semiPublicWrapper.addClass('d-none');
                if (isUserChange) {
                    publicSelect.val('');
                    semiPublicSelect.val('');
                }
            }
        }

        $('#involve_crime').on('change', function() { updateCrimeFields(true); });
        updateCrimeFields(false);

        // Dynamic Conditional Display (Show/Hide/Required/Clear) for 'Seluk' fields
        function setupConditionalOther(selectId, wrapperId, inputId) {
            const selectEl = $('#' + selectId);
            const wrapperEl = $('#' + wrapperId);
            const inputEl = $('#' + inputId);

            function toggleOther(isUserChange) {
                if (selectEl.val() === 'Seluk') {
                    wrapperEl.removeClass('d-none');
                    inputEl.prop('required', true);
                } else {
                    wrapperEl.addClass('d-none');
                    inputEl.prop('required', false);
                    if (isUserChange) {
                        inputEl.val('');
                    }
                }
            }

            selectEl.on('change', function() {
                toggleOther(true);
            });

            toggleOther(false);
        }

        setupConditionalOther('source_information', 'source_other_wrapper', 'source_information_other');
        setupConditionalOther('conflict_type', 'conflict_type_other_wrapper', 'conflict_type_other');
        setupConditionalOther('root_cause', 'root_cause_other_wrapper', 'root_cause_other');
        setupConditionalOther('consequence', 'consequence_other_wrapper', 'consequence_other');

        // Dynamic Conditional Display for Tipu Disputante Grupu vs Individuál
        function setupConditionalDisputantGroup(selectId, wrapperId, inputId) {
            const selectEl = $('#' + selectId);
            const wrapperEl = $('#' + wrapperId);
            const inputEl = $('#' + inputId);

            function toggleGroup(isUserChange) {
                if (selectEl.val() === 'Grupu') {
                    wrapperEl.removeClass('d-none');
                } else {
                    wrapperEl.addClass('d-none');
                    if (isUserChange) {
                        inputEl.val('');
                    }
                }
            }

            selectEl.on('change', function() {
                toggleGroup(true);
            });

            toggleGroup(false);
        }

        setupConditionalDisputantGroup('disputant_a_type', 'wrapper_disputant_a_group_name', 'disputant_a_group_name');
        setupConditionalDisputantGroup('disputant_b_type', 'wrapper_disputant_b_group_name', 'disputant_b_group_name');

        // Dynamic Conditional Display for Desizaun DNPCC -> Razaun Arkivu
        function setupConditionalDnpccDecision() {
            const decisionSelect = $('#dnpcc_decision');
            const archiveWrapper = $('#archive_reason_wrapper');
            const finalArchiveWrapper = $('#final_archive_date_wrapper');
            const archiveSelect = $('#archive_reason');
            const finalArchiveInput = $('#final_archive_date');

            function toggleArchive(isUserChange) {
                const val = (decisionSelect.val() || '').toLowerCase();
                const isArkivu = val.includes('arkiv') || val.includes('arquiv');
                if (isArkivu) {
                    archiveWrapper.removeClass('d-none');
                    finalArchiveWrapper.removeClass('d-none');
                } else {
                    archiveWrapper.addClass('d-none');
                    finalArchiveWrapper.addClass('d-none');
                    if (isUserChange) {
                        archiveSelect.val('');
                        finalArchiveInput.val('');
                    }
                }
            }

            decisionSelect.on('change', function() {
                toggleArchive(true);
            });

            toggleArchive(false);
        }

        // Dynamic Conditional Display for Partisipasaun Krime -> Data Partisipasaun Krime
        function setupConditionalCrimeParticipation() {
            const crimeSelect = $('#crime_participation');
            const dateWrapper = $('#crime_participation_date_wrapper');
            const dateInput = $('#crime_participation_date');

            function toggleCrimeDate(isUserChange) {
                const val = crimeSelect.val();
                if (val === 'Los' || val === 'Sim') {
                    dateWrapper.removeClass('d-none');
                } else {
                    dateWrapper.addClass('d-none');
                    if (isUserChange) {
                        dateInput.val('');
                    }
                }
            }

            crimeSelect.on('change', function() {
                toggleCrimeDate(true);
            });

            toggleCrimeDate(false);
        }

        setupConditionalDnpccDecision();
        setupConditionalCrimeParticipation();
        setupConditionalAgreement();

        // Dynamic Conditional Display for Akordu -> Data Asinatura Akordu
        function setupConditionalAgreement() {
            const agreementSelect = $('#has_agreement');
            const signDateWrapper = $('#agreement_sign_date_wrapper');
            const signDateInput = $('#agreement_sign_date');

            function toggleSignDate(isUserChange) {
                const val = agreementSelect.val();
                if (val === 'Iha') {
                    signDateWrapper.removeClass('d-none');
                } else {
                    signDateWrapper.addClass('d-none');
                    if (isUserChange) {
                        signDateInput.val('');
                    }
                }
            }

            agreementSelect.on('change', function() {
                toggleSignDate(true);
            });

            toggleSignDate(false);
        }
    });

    // Mini Map Picker
    let miniMap, marker;
    function initMiniMap() {
        if (miniMap) return;
        const currentLat = parseFloat($('#latitude').val()) || -8.8742;
        const currentLng = parseFloat($('#longitude').val()) || 125.7275;
        const currentZoom = $('#latitude').val() ? 13 : 8;

        miniMap = L.map('miniMapPicker').setView([currentLat, currentLng], currentZoom);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 18,
            attribution: '© OpenStreetMap'
        }).addTo(miniMap);

        if ($('#latitude').val() && $('#longitude').val()) {
            marker = L.marker([currentLat, currentLng]).addTo(miniMap);
        }

        miniMap.on('click', function(e) {
            const lat = e.latlng.lat.toFixed(7);
            const lng = e.latlng.lng.toFixed(7);
            $('#latitude').val(lat);
            $('#longitude').val(lng);

            if (marker) {
                marker.setLatLng(e.latlng);
            } else {
                marker = L.marker(e.latlng).addTo(miniMap);
            }
        });
    }

    $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function(e) {
        if (e.target.id === 'tab1-edit-tab' && miniMap) {
            miniMap.invalidateSize();
        }
    });

    // Device GPS Geolocation
    $('#btnDetectGPS').on('click', function() {
        if (!navigator.geolocation) {
            alert('Navegadór ida ne\'e la suporta GPS.');
            return;
        }

        const btn = $(this);
        btn.html('<i class="bi bi-arrow-repeat spin"></i> Buka hela GPS...').prop('disabled', true);

        navigator.geolocation.getCurrentPosition(
            function(position) {
                const lat = position.coords.latitude.toFixed(7);
                const lng = position.coords.longitude.toFixed(7);
                const alt = position.coords.altitude ? position.coords.altitude.toFixed(1) : '';
                const acc = position.coords.accuracy ? position.coords.accuracy.toFixed(1) : '';

                $('#latitude').val(lat);
                $('#longitude').val(lng);
                $('#altitude').val(alt);
                $('#precision_meters').val(acc);

                if (miniMap) {
                    miniMap.setView([lat, lng], 14);
                    if (marker) marker.setLatLng([lat, lng]);
                    else marker = L.marker([lat, lng]).addTo(miniMap);
                }

                btn.html('<i class="bi bi-check-circle"></i> GPS Hetan Ona!').removeClass('btn-outline-primary').addClass('btn-success');
                setTimeout(() => {
                    btn.html('<i class="bi bi-crosshair me-1"></i> Deteta Ha\'u-nia GPS Agora').removeClass('btn-success').addClass('btn-outline-primary').prop('disabled', false);
                }, 3000);
            },
            function(err) {
                alert('La bele deteta GPS: ' + err.message);
                btn.html('<i class="bi bi-crosshair me-1"></i> Deteta Ha\'u-nia GPS Agora').prop('disabled', false);
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
        );
    });

    // Tab Next/Prev Buttons
    const tabs = ['#tab1-edit-tab', '#tab2-edit-tab', '#tab3-edit-tab', '#tab4-edit-tab', '#tab5-edit-tab', '#tab6-edit-tab', '#tab7-edit-tab', '#tab8-edit-tab'];
    let currentIdx = 0;

    $('#btnNextTab').on('click', function() {
        if (currentIdx < tabs.length - 1) {
            currentIdx++;
            bootstrap.Tab.getOrCreateInstance(document.querySelector(tabs[currentIdx])).show();
            updateTabButtons();
        }
    });

    $('#btnPrevTab').on('click', function() {
        if (currentIdx > 0) {
            currentIdx--;
            bootstrap.Tab.getOrCreateInstance(document.querySelector(tabs[currentIdx])).show();
            updateTabButtons();
        }
    });

    function updateTabButtons() {
        if (currentIdx === 0) $('#btnPrevTab').hide();
        else $('#btnPrevTab').show();

        if (currentIdx === tabs.length - 1) $('#btnNextTab').hide();
        else $('#btnNextTab').show();
    }

    $('button[data-bs-toggle="tab"]').on('shown.bs.tab', function (e) {
        const id = '#' + e.target.id;
        currentIdx = tabs.indexOf(id);
        updateTabButtons();
    });
</script>
@endpush
