@extends('layouts.app')

@section('title', 'Detallu Kazu ' . $case->case_number)

@section('content')
@php
    $dispA = $case->disputantes->firstWhere('party_type', 'A') ?? $case->disputantA;
    $dispB = $case->disputantes->firstWhere('party_type', 'B') ?? $case->disputantB;
    $cls = $case->classification;
    $med = $case->mediationSessions->first();
    $team = $case->mediationTeam;
    $agr = $case->agreement;
    $impl = $agr?->implementations?->first();
@endphp

<!-- Header Title & Action Buttons -->
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <h4 class="fw-bold mb-0" style="color: var(--primary-navy);">
                Kazu: {{ $case->case_number }}
            </h4>
            <span class="badge {{ $case->status_badge }} px-3 py-2 fs-6">
                {{ $case->status }}
            </span>
            @if($case->case_resolution_info)
                <span class="badge bg-secondary px-2 py-1 small">
                    {{ $case->case_resolution_info }}
                </span>
            @endif
        </div>
        <p class="text-muted small mb-0">
            Munisípiu {{ $case->municipio?->name ?? $case->municipio_name ?? '-' }} | Postu {{ $case->posto?->name ?? $case->posto_name ?? '-' }} | Utilizador: {{ $case->creator?->name ?? $case->kobo_submitted_by ?? ($case->creator?->username ?? '-') }} | Rejistadu iha: {{ $case->registration_date ? $case->registration_date->format('d/m/Y') : '-' }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('conflicts.edit', $case->id) }}" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-pencil me-1"></i> Hadia Dadus
        </a>
        <a href="{{ route('monitoring.create', ['case_id' => $case->id]) }}" class="btn btn-outline-warning btn-sm">
            <i class="bi bi-eye me-1"></i> Rejistu Monitorizasaun
        </a>
        <button onclick="window.print();" class="btn btn-light btn-sm border">
            <i class="bi bi-printer me-1"></i> Imprime
        </button>
        <a href="{{ route('conflicts.index') }}" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Fila ba Lista
        </a>
    </div>
</div>

<!-- Key Info Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 h-100">
            <small class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Lokalizasaun</small>
            <div class="fw-bold mt-1 text-truncate">{{ $case->municipio?->name ?? $case->municipio_name ?? '-' }} / {{ $case->posto?->name ?? $case->posto_name ?? '-' }}</div>
            <small class="text-muted">{{ $case->suco?->name ?? $case->suco_name ?? '-' }} - {{ $case->aldeia?->name ?? $case->aldeia_name ?? '-' }}</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 h-100">
            <small class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Tipu & Nivel Konflitu</small>
            <div class="fw-bold mt-1 text-truncate">{{ $cls?->conflict_type ?? 'Geral' }}</div>
            <small class="badge bg-light text-dark border">{{ $cls?->conflict_level ?? 'Naton' }}</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 h-100">
            <small class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Disputante (A vs B)</small>
            <div class="fw-bold mt-1 text-truncate">{{ $dispA?->full_name ?? '-' }}</div>
            <small class="text-muted text-truncate d-block">vs {{ $dispB?->full_name ?? '-' }}</small>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 h-100">
            <small class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Implementasaun Akordu</small>
            <div class="fw-bold mt-1 text-truncate">{{ $impl?->implementation_status ?? ($agr?->has_agreement ? 'Iha Akordu' : 'Seidauk') }}</div>
            <small class="text-muted">{{ $med?->dnpcc_decision ?? 'Mediasaun' }}</small>
        </div>
    </div>
</div>

@include('conflicts.partials.audit_trail', ['case' => $case])

<!-- Detailed Nav Tabs (Synchronized 8 Standard Tabs + Monitoring) -->
<div class="card card-custom">
    <div class="card-header bg-white border-bottom p-2">
        <ul class="nav nav-tabs nav-tabs-gov border-0" id="caseDetailTab" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" id="tab1-show-tab" data-bs-toggle="tab" data-bs-target="#tab1-show" type="button" role="tab">
                    <i class="bi bi-info-circle me-1"></i> {{ __('conflicts.tab_general') }}
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="tab2-show-tab" data-bs-toggle="tab" data-bs-target="#tab2-show" type="button" role="tab">
                    <i class="bi bi-tag me-1"></i> {{ __('conflicts.tab_classification') }}
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="tab3-show-tab" data-bs-toggle="tab" data-bs-target="#tab3-show" type="button" role="tab">
                    <i class="bi bi-person me-1"></i> {{ __('conflicts.tab_disputant_a') }}
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="tab4-show-tab" data-bs-toggle="tab" data-bs-target="#tab4-show" type="button" role="tab">
                    <i class="bi bi-people me-1"></i> {{ __('conflicts.tab_disputant_b') }}
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="tab5-show-tab" data-bs-toggle="tab" data-bs-target="#tab5-show" type="button" role="tab">
                    <i class="bi bi-chat-quote me-1"></i> {{ __('conflicts.tab_mediation') }}
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="tab6-show-tab" data-bs-toggle="tab" data-bs-target="#tab6-show" type="button" role="tab">
                    <i class="bi bi-file-earmark-check me-1"></i> {{ __('conflicts.tab_agreement') }}
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="tab7-show-tab" data-bs-toggle="tab" data-bs-target="#tab7-show" type="button" role="tab">
                    <i class="bi bi-person-badge me-1"></i> {{ __('conflicts.tab_team') }}
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="tab8-show-tab" data-bs-toggle="tab" data-bs-target="#tab8-show" type="button" role="tab">
                    <i class="bi bi-shield-shaded me-1"></i> {!! __('conflicts.tab_human_rights') !!}
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="tab9-show-tab" data-bs-toggle="tab" data-bs-target="#tab9-show" type="button" role="tab">
                    <i class="bi bi-calendar-check me-1"></i> 9. {{ __('menu.monitoring') }} ({{ $case->monitoringRecords->count() }})
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-4">
        <div class="tab-content" id="caseDetailTabContent">

            <!-- TAB 1 – INFORMASAUN JERAL -->
            <div class="tab-pane fade show active" id="tab1-show" role="tabpanel">
                <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                    <i class="bi bi-geo-alt me-1"></i> Informasaun Jerál & Lokalizasaun Konflitu
                </h6>

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Númeru Kazu</label>
                        <div class="p-2 rounded bg-light border fw-bold text-primary small">
                            {{ $case->case_number }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Status Konflitu</label>
                        <div class="p-2 rounded bg-light border small">
                            <span class="badge {{ $case->status_badge }}">{{ $case->status }}</span>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Informasaun Rezolve Kazu</label>
                        <div class="p-2 rounded bg-light border text-dark fw-medium small">
                            {{ $case->case_resolution_info ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Loron Rejistu</label>
                        <div class="p-2 rounded bg-light border text-dark fw-medium small">
                            {{ $case->registration_date ? $case->registration_date->format('d/m/Y') : '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Tinan (Annual)</label>
                        <div class="p-2 rounded bg-light border text-dark fw-medium small">
                            {{ $case->annual ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Fulan (Mensal)</label>
                        <div class="p-2 rounded bg-light border text-dark fw-medium small">
                            {{ $case->mensal ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Semana (Semanal)</label>
                        <div class="p-2 rounded bg-light border text-dark fw-medium small">
                            {{ $case->semanal ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Fonte Informasaun</label>
                        <div class="p-2 rounded bg-light border text-dark fw-medium small">
                            {{ $case->source_information ?? $case->information_source ?? '-' }}
                        </div>
                    </div>

                    @if($case->source_information === 'Seluk' || $case->source_information_other)
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Seluk (Fonte Informasaun)</label>
                        <div class="p-2 rounded bg-light border text-dark fw-medium small">
                            {{ $case->source_information_other ?? '-' }}
                        </div>
                    </div>
                    @endif

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Munisípiu</label>
                        <div class="p-2 rounded bg-light border text-dark fw-bold small">
                            {{ $case->municipio?->name ?? $case->municipio_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Postu Administrativu</label>
                        <div class="p-2 rounded bg-light border text-dark fw-medium small">
                            {{ $case->posto?->name ?? $case->posto_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Suku</label>
                        <div class="p-2 rounded bg-light border text-dark fw-medium small">
                            {{ $case->suco?->name ?? $case->suco_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Aldeia</label>
                        <div class="p-2 rounded bg-light border text-dark fw-medium small">
                            {{ $case->aldeia?->name ?? $case->aldeia_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Latitude</label>
                        <div class="p-2 rounded bg-light border text-dark fw-medium small">
                            {{ $case->latitude ? number_format($case->latitude, 6) : '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Longitude</label>
                        <div class="p-2 rounded bg-light border text-dark fw-medium small">
                            {{ $case->longitude ? number_format($case->longitude, 6) : '-' }}
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1">Deskrisaun Fatin / Ponto Referénsia</label>
                        <div class="p-2 rounded bg-light border text-dark small" style="min-height: 38px;">
                            {{ $case->location_description ?? '-' }}
                        </div>
                    </div>

                    <div class="col-12 mt-3">
                        <label class="form-label small fw-bold">Mapa Lokalizasaun Konflitu</label>
                        @if($case->latitude && $case->longitude)
                            <div id="caseDetailMap" style="height: 300px; border-radius: 8px;" class="border"></div>
                        @else
                            <div class="alert alert-light border small text-muted mb-0">
                                <i class="bi bi-info-circle me-1"></i> Seidauk iha dadus koordenada GPS (Latitude / Longitude) ba kazu ida ne'e.
                            </div>
                        @endif
                    </div>
                </div>
            </div>

            <!-- TAB 2 – KLASIFIKASAUN -->
            <div class="tab-pane fade" id="tab2-show" role="tabpanel">
                <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                    <i class="bi bi-tag me-1"></i> Klasifikasaun Konflitu
                </h6>

                <div class="row g-3">
                    <div class="col-md-{{ ($cls?->conflict_type === 'Seluk' || $cls?->conflict_type_other) ? '4' : '6' }}">
                        <label class="form-label small text-muted mb-1">Tipu Konflitu</label>
                        <div class="p-2 rounded bg-light border text-dark fw-bold small">
                            {{ $cls?->conflict_type ?? '-' }}
                        </div>
                    </div>

                    @if($cls?->conflict_type === 'Seluk' || $cls?->conflict_type_other)
                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Seluk (Tipu Konflitu)</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $cls?->conflict_type_other ?? '-' }}
                        </div>
                    </div>
                    @endif

                    <div class="col-md-{{ ($cls?->conflict_type === 'Seluk' || $cls?->conflict_type_other) ? '4' : '6' }}">
                        <label class="form-label small text-muted mb-1">Nivel Gravidade Konflitu</label>
                        <div class="p-2 rounded bg-light border small">
                            <span class="badge bg-warning text-dark">{{ $cls?->conflict_level ?? '-' }}</span>
                        </div>
                    </div>

                    <div class="col-md-{{ ($cls?->root_cause === 'Seluk' || $cls?->root_cause_other) ? '6' : '12' }}">
                        <label class="form-label small text-muted mb-1">Abut Konflitu (Causa Raiz)</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $cls?->root_cause ?? '-' }}
                        </div>
                    </div>

                    @if($cls?->root_cause === 'Seluk' || $cls?->root_cause_other)
                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1">Seluk (Tipu Abut Konflitu)</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $cls?->root_cause_other ?? '-' }}
                        </div>
                    </div>
                    @endif

                    <div class="col-md-{{ ($cls?->consequence === 'Seluk' || $cls?->consequence_other) ? '6' : '12' }}">
                        <label class="form-label small text-muted mb-1">Konsekuénsia Konflitu</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $cls?->consequence ?? '-' }}
                        </div>
                    </div>

                    @if($cls?->consequence === 'Seluk' || $cls?->consequence_other)
                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1">Seluk (Tipu Konsekuénsia Konflitu)</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $cls?->consequence_other ?? '-' }}
                        </div>
                    </div>
                    @endif

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Natureza Konflitu</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $cls?->conflict_nature ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Involve Krime</label>
                        <div class="p-2 rounded bg-light border small">
                            <span class="badge {{ $cls?->involve_crime == 'La Iha Krime' ? 'bg-success' : 'bg-danger' }}">
                                {{ $cls?->involve_crime ?? '-' }}
                            </span>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Tipu Krime Públiku</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $cls?->public_crime_type ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Tipu Krime Semi-Públiku</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $cls?->semi_public_crime_type ?? '-' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 3 – DISPUTANTE A -->
            <div class="tab-pane fade" id="tab3-show" role="tabpanel">
                <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                    <i class="bi bi-person me-1"></i> Dadus Disputante A (Parte Primeiru)
                </h6>

                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small text-muted mb-1">Naran Kompletu Disputante A</label>
                        <div class="p-2 rounded bg-light border text-dark fw-bold small">
                            {{ $dispA?->full_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Jéneru Disputante A</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispA?->gender ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Tipu Disputante A</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispA?->disputant_type ?? '-' }}
                        </div>
                    </div>

                    @if(($dispA?->disputant_type === 'Grupu') || (!empty($dispA?->group_name) && $dispA?->disputant_type !== 'Individuál'))
                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Naran Grupu / Instituisaun</label>
                        <div class="p-2 rounded bg-light border text-dark small" style="white-space: pre-wrap; min-height: 40px;">
                            {{ $dispA?->group_name ?? '-' }}
                        </div>
                    </div>
                    @endif

                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1">Profisaun Disputante A</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispA?->occupation ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1">Telefone Disputante A</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispA?->phone ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Munisípiu Disputante A</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispA?->municipio?->name ?? $dispA?->municipio_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Postu Administrativu Disputante A</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispA?->posto?->name ?? $dispA?->posto_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Suku Disputante A</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispA?->suco?->name ?? $dispA?->suco_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Aldeia Disputante A</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispA?->aldeia?->name ?? $dispA?->aldeia_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Kondisaun Vulneravel 1 Disputante A</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispA?->vulnerability_1 ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Kondisaun Vulneravel 2 Disputante A</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispA?->vulnerability_2 ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Tipu Referénsia Disputante A</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispA?->referral_type ?? '-' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 4 – DISPUTANTE B -->
            <div class="tab-pane fade" id="tab4-show" role="tabpanel">
                <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                    <i class="bi bi-people me-1"></i> Dadus Disputante B (Parte Segundu)
                </h6>

                <div class="row g-3">
                    <div class="col-md-5">
                        <label class="form-label small text-muted mb-1">Naran Kompletu Disputante B</label>
                        <div class="p-2 rounded bg-light border text-dark fw-bold small">
                            {{ $dispB?->full_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Jéneru Disputante B</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispB?->gender ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Tipu Disputante B</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispB?->disputant_type ?? '-' }}
                        </div>
                    </div>

                    @if(($dispB?->disputant_type === 'Grupu') || (!empty($dispB?->group_name) && $dispB?->disputant_type !== 'Individuál'))
                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Naran Grupu / Instituisaun</label>
                        <div class="p-2 rounded bg-light border text-dark small" style="white-space: pre-wrap; min-height: 40px;">
                            {{ $dispB?->group_name ?? '-' }}
                        </div>
                    </div>
                    @endif

                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1">Profisaun Disputante B</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispB?->occupation ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small text-muted mb-1">Telefone Disputante B</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispB?->phone ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Munisípiu Disputante B</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispB?->municipio?->name ?? $dispB?->municipio_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Postu Administrativu Disputante B</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispB?->posto?->name ?? $dispB?->posto_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Suku Disputante B</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispB?->suco?->name ?? $dispB?->suco_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Aldeia Disputante B</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispB?->aldeia?->name ?? $dispB?->aldeia_name ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Kondisaun Vulneravel 1 Disputante B</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispB?->vulnerability_1 ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Kondisaun Vulneravel 2 Disputante B</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispB?->vulnerability_2 ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Tipu Referénsia Disputante B</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $dispB?->referral_type ?? '-' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 5 – MEDIASAUN -->
            <div class="tab-pane fade" id="tab5-show" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h6 class="fw-bold text-primary mb-0">
                        <i class="bi bi-chat-quote me-1"></i> Prosesu & Istóriku Mediasaun
                    </h6>
                    <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#newSessionModal">
                        <i class="bi bi-plus-circle me-1"></i> Rejistu Sesaun Foun
                    </button>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Kazu Ne'e Hetan Ona Mediasaun Molok Ne'e?</label>
                        <div class="p-2 rounded bg-light border small">
                            <span class="badge {{ $case->has_prior_mediation ? 'bg-info' : 'bg-secondary' }}">
                                {{ $case->has_prior_mediation ? 'Sim' : 'Lae' }}
                            </span>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Loron Submete Perfil ba DNPCC</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $med?->profile_submission_date ? $med->profile_submission_date->format('d/m/Y') : '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Desizaun DNPCC</label>
                        <div class="p-2 rounded bg-light border text-dark fw-bold small">
                            {{ $med?->dnpcc_decision ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Loron Desizaun DNPCC</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $med?->decision_date ? $med->decision_date->format('d/m/Y') : '-' }}
                        </div>
                    </div>

                    @php
                        $isArkivuShow = stripos($med?->dnpcc_decision ?? '', 'arkiv') !== false || stripos($med?->dnpcc_decision ?? '', 'arquiv') !== false;
                        $hasCrime = $case->has_crime_participation || ($med?->crime_participation === 'Los') || ($med?->crime_participation === 'Sim');
                    @endphp

                    @if($isArkivuShow)
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Razaun Arquivamentu</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $med?->archive_reason ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Loron Arquivamentu Final</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $med?->final_archive_date ? $med->final_archive_date->format('d/m/Y') : '-' }}
                        </div>
                    </div>
                    @endif

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Kazu Ne'e Iha Partisipasaun Krime?</label>
                        <div class="p-2 rounded bg-light border small">
                            <span class="badge {{ $hasCrime ? 'bg-danger' : 'bg-secondary' }}">
                                {{ $hasCrime ? 'Sim' : 'Lae' }}
                            </span>
                        </div>
                    </div>

                    @if($hasCrime)
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Loron Partisipasaun Krime</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ ($case->crime_participation_date ?? $med?->crime_participation_date) ? \Carbon\Carbon::parse($case->crime_participation_date ?? $med?->crime_participation_date)->format('d/m/Y') : '-' }}
                        </div>
                    </div>
                    @endif

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Total Sesaun Mediasaun</label>
                        <div class="p-2 rounded bg-light border text-dark fw-bold small">
                            {{ $case->total_sessions_count ?? $case->mediationSessions->count() }}
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Naran Mediador Sira</label>
                        <div class="p-2 rounded bg-light border text-dark small" style="white-space: pre-wrap; min-height: 38px;">
                            {{ $med?->mediator_names ?? '-' }}
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Rezultadu Sesaun Mediasaun</label>
                        <div class="p-3 rounded bg-light border text-dark small" style="white-space: pre-wrap; min-height: 60px;">
                            {{ $med?->session_result ?? '-' }}
                        </div>
                    </div>
                </div>

                <!-- Tabela Sesaun Mediasaun Sira -->
                <div class="mt-4">
                    <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-list-check me-1"></i> Istóriku Sesaun Mediasaun Sira ({{ $case->mediationSessions->count() }})</h6>
                    <div class="table-responsive">
                        <table class="table table-bordered table-sm small">
                            <thead class="table-light">
                                <tr>
                                    <th style="width: 50px;">Sesaun</th>
                                    <th>Loron</th>
                                    <th>Naran Mediatór</th>
                                    <th>Desizaun</th>
                                    <th>Rezultadu Sesaun</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($case->mediationSessions as $s)
                                <tr>
                                    <td class="text-center fw-bold">{{ $s->session_number ?? $loop->iteration }}</td>
                                    <td>{{ $s->session_date ? $s->session_date->format('d/m/Y') : '-' }}</td>
                                    <td>{{ $s->mediator_names ?? '-' }}</td>
                                    <td><span class="badge bg-light text-dark border">{{ $s->dnpcc_decision ?? '-' }}</span></td>
                                    <td>{{ Str::limit($s->session_result, 120) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-3 text-muted">Seidauk iha sesaun mediasaun ne'ebé rejistadu.</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- TAB 6 – AKORDU -->
            <div class="tab-pane fade" id="tab6-show" role="tabpanel">
                <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                    <i class="bi bi-file-earmark-check me-1"></i> Akordu Dame & Status Implementasaun
                </h6>

                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Iha Akordu Dame?</label>
                        <div class="p-2 rounded bg-light border small">
                            <span class="badge {{ $agr?->has_agreement ? 'bg-success' : 'bg-secondary' }}">
                                {{ $agr?->has_agreement ? 'Sim' : 'Lae' }}
                            </span>
                        </div>
                    </div>

                    @if($agr?->has_agreement == 'Iha' || $agr?->has_agreement === true)
                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Loron Asina Akordu</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            @if($agr?->agreement_sign_date)
                                {{ $agr->agreement_sign_date->format('d/m/Y') }}
                            @elseif($agr?->agreement_date)
                                {{ \Carbon\Carbon::parse($agr->agreement_date)->format('d/m/Y') }}
                            @else
                                -
                            @endif
                        </div>
                    </div>
                    @endif

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Status Implementasaun Akordu</label>
                        <div class="p-2 rounded bg-light border small">
                            <span class="badge bg-primary">
                                {{ $impl?->implementation_status ?? ($agr?->has_agreement ? 'Iha Akordu' : 'Seidauk Iha') }}
                            </span>
                        </div>
                    </div>

                    <div class="col-md-3">
                        <label class="form-label small text-muted mb-1">Entidade Ne'ebé Fasilitá Mediasaun</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $agr?->mediation_entity ?? '-' }}
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Konteúdu / Pontu Importante husi Akordu</label>
                        <div class="p-3 rounded bg-light border text-dark small" style="white-space: pre-wrap; min-height: 80px;">
                            {{ $agr?->agreement_content ?? '-' }}
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Razaun Avaliasaun / Observasaun</label>
                        <div class="p-3 rounded bg-light border text-dark small" style="white-space: pre-wrap; min-height: 60px;">
                            {{ $case->evaluation_reason ?? $agr?->evaluation_monitoring_reason ?? '-' }}
                        </div>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label class="form-label small text-muted mb-1">Dokumentu Akordu Dame</label>
                        <div class="p-3 rounded bg-light border">
                            @php
                                $agrDocUrl = $case->agreement_document_url ?: ($case->agreement_document_path ? asset('storage/' . $case->agreement_document_path) : ($agr?->document_path ? asset('storage/' . $agr->document_path) : null));
                            @endphp
                            @if($agrDocUrl)
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-file-earmark-pdf fs-2 text-danger me-2"></i>
                                        <div>
                                            <div class="fw-bold small">Dokumentu Akordu Dame</div>
                                            <small class="text-muted">Klik atu haree ka download dokumentu</small>
                                        </div>
                                    </div>
                                    <a href="{{ $agrDocUrl }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-download me-1"></i> Haree / Download
                                    </a>
                                </div>
                            @else
                                <span class="text-muted small"><i class="bi bi-x-circle me-1"></i> Seidauk iha dokumentu akordu dame ne'ebé upload.</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 7 – EKIPA -->
            <div class="tab-pane fade" id="tab7-show" role="tabpanel">
                <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                    <i class="bi bi-person-badge me-1"></i> Kompozisaun Ekipa Mediasaun
                </h6>

                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label small text-muted mb-2">Entidade / Membru ne'ebé Envolve iha Mediasaun:</label>
                        @php
                            $selectedList = $team?->selected_entities_list ?? [];
                            $allEntities = \App\Models\MasterMediationTeamEntity::where('is_active', true)->orderBy('name')->get();
                        @endphp
                        <div class="d-flex flex-wrap gap-2">
                            @if($allEntities->isNotEmpty())
                                @foreach($allEntities as $ent)
                                    @php $isSelected = in_array($ent->name, $selectedList); @endphp
                                    <span class="badge {{ $isSelected ? 'bg-success' : 'bg-light text-muted border' }} p-2">
                                        <i class="bi {{ $isSelected ? 'bi-check-circle-fill' : 'bi-dash-circle' }} me-1"></i> {{ $ent->name }}
                                    </span>
                                @endforeach
                                @foreach(array_diff($selectedList, $allEntities->pluck('name')->toArray()) as $extra)
                                    <span class="badge bg-success p-2">
                                        <i class="bi bi-check-circle-fill me-1"></i> {{ $extra }}
                                    </span>
                                @endforeach
                            @else
                                @foreach($selectedList as $item)
                                    <span class="badge bg-success p-2">
                                        <i class="bi bi-check-circle-fill me-1"></i> {{ $item }}
                                    </span>
                                @endforeach
                            @endif
                        </div>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label class="form-label small text-muted mb-1">Detallu Ekipa Seluk</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $team?->other_team_details ?? '-' }}
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Naran Membru Ekipa Mediasaun</label>
                        <div class="p-3 rounded bg-light border text-dark small" style="white-space: pre-wrap; min-height: 80px;">
                            {{ $team?->member_names ?? '-' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- TAB 8 – DIREITU UMANU & DOK -->
            <div class="tab-pane fade" id="tab8-show" role="tabpanel">
                <h6 class="fw-bold text-primary mb-3 pb-2 border-bottom">
                    <i class="bi bi-shield-shaded me-1"></i> Direitu Umanu & Dokumentasaun Kazu
                </h6>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Iha Violasaun Direitu Umanu?</label>
                        <div class="p-2 rounded bg-light border small">
                            <span class="badge {{ $case->has_human_rights_violation ? 'bg-danger' : 'bg-secondary' }}">
                                {{ $case->has_human_rights_violation ? 'Sim' : 'Lae' }}
                            </span>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Akordu husi Observasaun</label>
                        <div class="p-2 rounded bg-light border small">
                            <span class="badge {{ $case->has_agreement_from_observation ? 'bg-info' : 'bg-secondary' }}">
                                {{ $case->has_agreement_from_observation ? 'Sim' : 'Lae' }}
                            </span>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label small text-muted mb-1">Loron Observasaun Akordu</label>
                        <div class="p-2 rounded bg-light border text-dark small">
                            {{ $case->agreement_observation_date ? $case->agreement_observation_date->format('d/m/Y') : '-' }}
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label small text-muted mb-1">Kronolojia Kompletu Kazu</label>
                        <div class="p-3 rounded bg-light border text-dark small" style="white-space: pre-wrap; min-height: 100px;">
                            {{ $case->case_chronology ?? '-' }}
                        </div>
                    </div>

                    <!-- Dokumentu & Foto Sira -->
                    <div class="col-md-6 mt-3">
                        <label class="form-label small text-muted mb-1">Relatóriu Kazu</label>
                        <div class="p-3 rounded bg-light border">
                            @php
                                $repDocUrl = $case->report_document_url ?: ($case->report_document_path ? asset('storage/' . $case->report_document_path) : null);
                            @endphp
                            @if($repDocUrl)
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center">
                                        <i class="bi bi-file-earmark-text fs-2 text-primary me-2"></i>
                                        <div>
                                            <div class="fw-bold small">Relatóriu Kazu</div>
                                            <small class="text-muted">Klik atu haree ka download relatóriu</small>
                                        </div>
                                    </div>
                                    <a href="{{ $repDocUrl }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-download me-1"></i> Haree / Download
                                    </a>
                                </div>
                            @else
                                <span class="text-muted small"><i class="bi bi-x-circle me-1"></i> Seidauk iha relatóriu kazu ne'ebé upload.</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label class="form-label small text-muted mb-1">Foto Evidénsia Kazu</label>
                        <div class="p-3 rounded bg-light border">
                            @php
                                $photoUrl = $case->evidence_photo_url ?: ($case->evidence_photo_path ? asset('storage/' . $case->evidence_photo_path) : null);
                            @endphp
                            @if($photoUrl)
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center">
                                        <img src="{{ $photoUrl }}" class="img-thumbnail me-3" style="max-height: 60px; max-width: 60px; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold small">Foto Evidénsia</div>
                                            <small class="text-muted">Klik atu haree imajen kompletu</small>
                                        </div>
                                    </div>
                                    <a href="{{ $photoUrl }}" target="_blank" class="btn btn-outline-primary btn-sm">
                                        <i class="bi bi-eye me-1"></i> Haree Foto
                                    </a>
                                </div>
                            @else
                                <span class="text-muted small"><i class="bi bi-x-circle me-1"></i> Seidauk iha foto evidénsia.</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label class="form-label small text-muted mb-1">Asinatura Koordenadór</label>
                        <div class="p-3 rounded bg-light border">
                            @php
                                $sigUrl = $case->coordinator_signature_url ?: ($case->coordinator_signature_path ? asset('storage/' . $case->coordinator_signature_path) : null);
                            @endphp
                            @if($sigUrl)
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center">
                                        <img src="{{ $sigUrl }}" class="img-thumbnail me-3" style="max-height: 60px; max-width: 60px; object-fit: contain;">
                                        <div>
                                            <div class="fw-bold small">Asinatura Koordenadór</div>
                                            <small class="text-muted">Asinatura ofisiál</small>
                                        </div>
                                    </div>
                                    <a href="{{ $sigUrl }}" target="_blank" class="btn btn-outline-warning btn-sm">
                                        <i class="bi bi-eye me-1"></i> Haree Asinatura
                                    </a>
                                </div>
                            @else
                                <span class="text-muted small"><i class="bi bi-x-circle me-1"></i> Seidauk iha asinatura koordenadór.</span>
                            @endif
                        </div>
                    </div>

                    <div class="col-md-6 mt-3">
                        <label class="form-label small text-muted mb-1">Foto Koordenadór</label>
                        <div class="p-3 rounded bg-light border">
                            @php
                                $coordPhotoUrl = $case->coordinator_photo_url ?: ($case->coordinator_photo_path ? asset('storage/' . $case->coordinator_photo_path) : null);
                            @endphp
                            @if($coordPhotoUrl)
                                <div class="d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center">
                                        <img src="{{ $coordPhotoUrl }}" class="img-thumbnail me-3" style="max-height: 60px; max-width: 60px; object-fit: cover;">
                                        <div>
                                            <div class="fw-bold small">Foto Koordenadór</div>
                                            <small class="text-muted">Foto ofisiál koordenadór</small>
                                        </div>
                                    </div>
                                    <a href="{{ $coordPhotoUrl }}" target="_blank" class="btn btn-outline-secondary btn-sm">
                                        <i class="bi bi-eye me-1"></i> Haree Foto
                                    </a>
                                </div>
                            @else
                                <span class="text-muted small"><i class="bi bi-x-circle me-1"></i> Seidauk iha foto koordenadór.</span>
                            @endif
                        </div>
                    </div>

                    <!-- Extra Documents & Photos if any -->
                    @if($case->documents->count() > 0 || $case->photos->count() > 0)
                    <div class="col-12 mt-4">
                        <h6 class="fw-bold text-dark small mb-2"><i class="bi bi-paperclip me-1"></i> Dokumentu & Foto Adisionál Sira</h6>
                        <div class="row g-2">
                            @foreach($case->documents as $doc)
                            <div class="col-md-4">
                                <div class="p-2 rounded bg-light border d-flex justify-content-between align-items-center">
                                    <div class="text-truncate me-2 small">
                                        <i class="bi bi-file-earmark me-1 text-primary"></i> {{ $doc->title }}
                                    </div>
                                    <a href="{{ asset('storage/' . $doc->file_path) }}" target="_blank" class="btn btn-sm btn-outline-primary py-0 px-2" style="font-size:0.75rem;">Haree</a>
                                </div>
                            </div>
                            @endforeach
                            @foreach($case->photos as $ph)
                            <div class="col-md-4">
                                <div class="p-2 rounded bg-light border d-flex justify-content-between align-items-center">
                                    <div class="text-truncate me-2 small">
                                        <i class="bi bi-image me-1 text-success"></i> {{ $ph->title }}
                                    </div>
                                    <a href="{{ asset('storage/' . $ph->file_path) }}" target="_blank" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size:0.75rem;">Haree</a>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- TAB 9 – MONITORIZASAUN -->
            <div class="tab-pane fade" id="tab9-show" role="tabpanel">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <h6 class="fw-bold text-primary mb-0">
                        <i class="bi bi-calendar-check me-1"></i> Akompanhamentu & Vizita Kampu ({{ $case->monitoringRecords->count() }})
                    </h6>
                    <a href="{{ route('monitoring.create', ['case_id' => $case->id]) }}" class="btn btn-warning btn-sm">
                        <i class="bi bi-plus-circle me-1"></i> Hatama Rezultadu Vizita
                    </a>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered table-sm small">
                        <thead class="table-light">
                            <tr>
                                <th>Data Vizita</th>
                                <th>Status Avaliasaun</th>
                                <th>Rezultadu Vizita Kampu</th>
                                <th>Cumprimentu Akordu</th>
                                <th>Ofisiál</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($case->monitoringRecords as $mr)
                            <tr>
                                <td>{{ $mr->visit_date ? $mr->visit_date->format('d/m/Y') : '-' }}</td>
                                <td><span class="badge bg-light text-dark border">{{ $mr->monitoring_status }}</span></td>
                                <td>{{ Str::limit($mr->field_findings, 80) }}</td>
                                <td>{{ $mr->agreement_compliance ?? '-' }}</td>
                                <td>{{ $mr->officer?->name ?? '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="5" class="text-center py-3 text-muted">Seidauk iha rejistu monitorizasaun ba kazu ida ne'e.</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Modal Rejistu Sesaun Mediasaun Foun -->
<div class="modal fade" id="newSessionModal" tabindex="-1" aria-labelledby="newSessionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('mediation.session.store', $case->id) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold" id="newSessionModalLabel">
                        <i class="bi bi-chat-quote-fill text-warning me-2"></i> Rejistu Sesaun Mediasaun Foun
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Data Sesaun <span class="text-danger">*</span></label>
                        <input type="date" name="session_date" class="form-control form-control-sm" value="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Naran Mediatór Sira <span class="text-danger">*</span></label>
                        <textarea name="mediator_names" class="form-control" rows="3" placeholder="Ez: João Silva (DNPCC), Xefe Suku..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Desizaun DNPCC</label>
                        <select name="dnpcc_decision" class="form-select form-select-sm">
                            <option value="Fasilita mediasaun">Fasilita mediasaun</option>
                            <option value="Halo Observasaun">Halo Observasaun</option>
                            <option value="Arkivu">Arkivu</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Rezultadu Sesaun <span class="text-danger">*</span></label>
                        <textarea name="session_result" rows="3" class="form-control form-control-sm" placeholder="Hakerek rezumu rezultadu sesaun..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Kansela</button>
                    <button type="submit" class="btn btn-gov btn-sm">Salva Sesaun</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
@if($case->latitude && $case->longitude)
<script>
    document.addEventListener("DOMContentLoaded", function () {
        const lat = {{ $case->latitude }};
        const lng = {{ $case->longitude }};
        const caseMap = L.map('caseDetailMap').setView([lat, lng], 13);
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap'
        }).addTo(caseMap);

        L.marker([lat, lng]).addTo(caseMap)
            .bindPopup("<b>{{ $case->case_number }}</b><br>{{ $case->municipio?->name ?? $case->municipio_name ?? '' }} - {{ $case->suco?->name ?? $case->suco_name ?? '' }}")
            .openPopup();
    });
</script>
@endif
@endpush
