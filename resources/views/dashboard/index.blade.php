@extends('layouts.app')

@section('title', __('menu.dashboard'))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-speedometer2 text-warning me-2"></i> {{ __('dashboard.title') }}
        </h4>
        <p class="text-muted small mb-0">
            {{ __('dashboard.subtitle') }}
        </p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('conflicts.create') }}" class="btn btn-gov btn-sm shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> {{ __('dashboard.new_conflict') }}
        </a>
        <a href="{{ route('reports.index') }}" class="btn btn-light btn-sm border shadow-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> {{ __('dashboard.reports') }}
        </a>
    </div>
</div>

<!-- ================= PAPAN INFORMASAUN DIGITAL (Section 4) ================= -->
<div class="mb-4">
    <div class="d-flex align-items-center justify-content-between mb-3">
        <div class="d-flex align-items-center gap-2">
            <h5 class="fw-bold mb-0" style="color: var(--primary-navy); letter-spacing: 0.2px;">
                <i class="bi bi-megaphone-fill text-warning me-2"></i> {{ __('dashboard.digital_notice_board') }}
            </h5>
            @if(isset($unreadNoticesCount) && $unreadNoticesCount > 0)
                <span class="badge bg-danger rounded-pill px-2 py-1" style="font-size:0.75rem;">
                    {{ $unreadNoticesCount }} {{ __('dashboard.new_badge') }}
                </span>
            @endif
        </div>
        <div class="d-flex gap-2">
            @if(auth()->user()->isSuperAdmin() || auth()->user()->isAdmin())
            <a href="{{ route('notices.create') }}" class="btn btn-outline-success btn-sm" title="{{ __('dashboard.publish') }}">
                <i class="bi bi-plus-circle me-1"></i> {{ __('dashboard.publish') }}
            </a>
            @endif
            <a href="{{ route('notices.index') }}" class="btn btn-outline-primary btn-sm px-3">
                {{ __('dashboard.view_all') }} <i class="bi bi-arrow-right ms-1"></i>
            </a>
        </div>
    </div>

    @if(!isset($digitalNotices) || $digitalNotices->isEmpty())
        <div class="card card-custom p-4 text-center text-muted small">
            <i class="bi bi-info-circle fs-3 text-secondary mb-1"></i>
            {{ __('dashboard.no_notices') }}
        </div>
    @else
        <div class="row g-3">
            @foreach($digitalNotices as $dn)
                @php
                    $pBadge = $dn->priority_badge;
                    $isRead = $dn->isReadBy(auth()->user());
                @endphp
                <div class="col-12 col-md-6 col-lg-4">
                    <div class="card card-custom h-100 d-flex flex-column {{ $pBadge['card_border'] }}" style="transition: transform 0.2s ease, box-shadow 0.2s ease;">
                        @if($dn->featured_image)
                            <img src="{{ asset('storage/' . $dn->featured_image) }}" style="height: 140px; object-fit: cover;" class="card-img-top border-bottom" alt="{{ $dn->title }}">
                        @else
                            <div class="p-2 px-3 text-white d-flex align-items-center justify-content-between" style="background: {{ $dn->category->color ?? '#0e2238' }};">
                                <span class="small fw-bold d-flex align-items-center gap-1">
                                    <i class="bi {{ $dn->category->icon ?? 'bi-info-circle' }}"></i> {{ $dn->category->name }}
                                </span>
                                <span class="small" style="font-size:0.7rem; opacity:0.9;">
                                    {{ $dn->published_at ? $dn->published_at->format('d/m/Y') : '' }}
                                </span>
                            </div>
                        @endif

                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                <div class="d-flex align-items-center gap-1">
                                    <span class="badge bg-{{ $pBadge['badge'] }}" style="font-size:0.68rem;">
                                        <i class="bi {{ $pBadge['icon'] }} me-1"></i> {{ $pBadge['label'] }}
                                    </span>
                                    @if($dn->isNew())
                                        <span class="badge bg-success" style="font-size:0.68rem;">{{ __('dashboard.new_badge') }}</span>
                                    @endif
                                    @if(!$isRead)
                                        <span class="badge bg-primary rounded-circle p-1" title="{{ __('app.unread') }}"><span class="visually-hidden">Unread</span></span>
                                    @endif
                                </div>
                                @if($dn->valid_until)
                                    <span class="text-muted" style="font-size:0.7rem;">
                                        {{ __('dashboard.valid_until') }}: {{ $dn->valid_until->format('d/m/Y') }}
                                    </span>
                                @endif
                            </div>

                            <h6 class="fw-bold mb-2 text-truncate-2" style="font-size:0.92rem; min-height: 2.4rem;">
                                <a href="{{ route('notices.show', $dn->id) }}" class="text-dark text-decoration-none hover-primary">
                                    {{ $dn->title }}
                                </a>
                            </h6>

                            <p class="text-muted small flex-grow-1 mb-3" style="line-height:1.45; font-size:0.8rem;">
                                {{ Str::limit($dn->summary ?: strip_tags($dn->content), 105) }}
                            </p>

                            <div class="pt-2 border-top d-flex align-items-center justify-content-between mt-auto">
                                <div class="min-w-0 me-2" style="font-size:0.75rem;">
                                    <span class="fw-bold text-dark text-truncate d-block">{{ $dn->author_name }}</span>
                                    <span class="text-muted text-truncate d-block" style="font-size:0.68rem;">{{ $dn->author_department ?: 'DNPCC' }}</span>
                                </div>
                                <div class="d-flex gap-1 flex-shrink-0">
                                    @if($dn->attachments->isNotEmpty())
                                        <a href="{{ route('notices.attachments.download', $dn->attachments->first()->id) }}" class="btn btn-outline-secondary btn-sm p-1" title="{{ __('dashboard.download_attachment') }}" style="width:28px; height:28px;" download>
                                            <i class="bi bi-download" style="font-size:0.75rem;"></i>
                                        </a>
                                    @endif
                                    <a href="{{ route('notices.show', $dn->id) }}" class="btn btn-gov btn-sm px-2 py-1" style="font-size:0.75rem;">
                                        {{ __('dashboard.read_notice') }} <i class="bi bi-arrow-right ms-1"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>

<!-- Filter Dashboard (BAB 6.3) -->
<div class="card card-custom mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('dashboard') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">{{ __('dashboard.annual') }}</label>
                <select name="annual" class="form-select form-select-sm">
                    <option value="">-- {{ __('app.all') }} --</option>
                    @foreach($years as $yr)
                        <option value="{{ $yr }}" {{ request('annual') == $yr ? 'selected' : '' }}>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">{{ __('dashboard.mensal') }}</label>
                <select name="mensal" class="form-select form-select-sm">
                    <option value="">-- {{ __('app.all') }} --</option>
                    @foreach(['Janeiru','Fevereiru','Marsu','Abril','Maiu','Juñu','Jullu','Agostu','Setembru','Outubru','Novembru','Dezembru'] as $m)
                        <option value="{{ $m }}" {{ request('mensal') == $m ? 'selected' : '' }}>{{ __('dashboard.months.' . $m) }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">{{ __('dashboard.municipio') }}</label>
                <select name="municipio_id" class="form-select form-select-sm" id="dashboard_mun">
                    <option value="">-- {{ __('app.all') }} --</option>
                    @foreach($municipios as $mun)
                        <option value="{{ $mun->id }}" {{ request('municipio_id') == $mun->id ? 'selected' : '' }}>{{ $mun->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">{{ __('dashboard.conflict_type') }}</label>
                <select name="conflict_type" class="form-select form-select-sm">
                    <option value="">-- {{ __('app.all') }} --</option>
                    @foreach($conflictTypes as $ct)
                        <option value="{{ $ct->name }}" {{ request('conflict_type') == $ct->name ? 'selected' : '' }}>{{ $ct->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">{{ __('dashboard.conflict_level') }}</label>
                <select name="conflict_level" class="form-select form-select-sm">
                    <option value="">-- {{ __('app.all') }} --</option>
                    @foreach($conflictLevels as $cl)
                        <option value="{{ $cl->name }}" {{ request('conflict_level') == $cl->name ? 'selected' : '' }}>{{ $cl->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">{{ __('dashboard.status') }}</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- {{ __('app.all') }} --</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->name }}" {{ request('status') == $st->name ? 'selected' : '' }}>{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 d-flex justify-content-end gap-2 mt-2">
                <button type="submit" class="btn btn-gov btn-sm px-3">
                    <i class="bi bi-funnel-fill me-1"></i> {{ __('dashboard.filter_btn') }}
                </button>
                <a href="{{ route('dashboard') }}" class="btn btn-outline-secondary btn-sm px-3">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> {{ __('dashboard.reset_btn') }}
                </a>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- 6.1. Summary Cards -->
<div class="row g-3 mb-4">
    <!-- Total Konflitus Rejistadu -->
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 h-100 border-start border-4 border-primary">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small fw-semibold text-uppercase">{{ __('dashboard.total_conflicts') }}</span>
                <span class="badge bg-primary-subtle text-primary rounded-pill"><i class="bi bi-folder2"></i></span>
            </div>
            <h3 class="fw-bold mb-0 text-primary">{{ number_format($totalCases) }}</h3>
            <small class="text-muted mt-1" style="font-size:0.75rem;">{{ __('dashboard.total_conflicts_sub') }}</small>
        </div>
    </div>

    <!-- Konflitus Ativu -->
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 h-100 border-start border-4 border-danger">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small fw-semibold text-uppercase">{{ __('dashboard.active_conflicts') }}</span>
                <span class="badge bg-danger-subtle text-danger rounded-pill"><i class="bi bi-exclamation-circle"></i></span>
            </div>
            <h3 class="fw-bold mb-0 text-danger">{{ number_format($activeCases) }}</h3>
            <small class="text-muted mt-1" style="font-size:0.75rem;">{{ __('dashboard.active_conflicts_sub') }}</small>
        </div>
    </div>

    <!-- Konflitus Iha Mediasaun -->
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 h-100 border-start border-4 border-warning">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small fw-semibold text-uppercase">{{ __('dashboard.in_mediation') }}</span>
                <span class="badge bg-warning-subtle text-warning rounded-pill"><i class="bi bi-chat-dots"></i></span>
            </div>
            <h3 class="fw-bold mb-0 text-warning">{{ number_format($inMediationCases) }}</h3>
            <small class="text-muted mt-1" style="font-size:0.75rem;">{{ __('dashboard.in_mediation_sub') }}</small>
        </div>
    </div>

    <!-- Konflitus Rezolvidu -->
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 h-100 border-start border-4 border-success">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small fw-semibold text-uppercase">{{ __('dashboard.resolved') }}</span>
                <span class="badge bg-success-subtle text-success rounded-pill"><i class="bi bi-check-circle"></i></span>
            </div>
            <h3 class="fw-bold mb-0 text-success">{{ number_format($resolvedCases) }}</h3>
            <small class="text-muted mt-1" style="font-size:0.75rem;">{{ __('dashboard.resolved_sub') }}</small>
        </div>
    </div>

    <!-- Konflitus Pending -->
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 h-100 border-start border-4 border-info">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small fw-semibold text-uppercase">{{ __('dashboard.pending') }}</span>
                <span class="badge bg-info-subtle text-info rounded-pill"><i class="bi bi-hourglass-split"></i></span>
            </div>
            <h4 class="fw-bold mb-0 text-info">{{ number_format($pendingCases) }}</h4>
            <small class="text-muted mt-1" style="font-size:0.75rem;">{{ __('dashboard.pending_sub') }}</small>
        </div>
    </div>

    <!-- Konflitus Arkivadu -->
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 h-100 border-start border-4 border-secondary">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small fw-semibold text-uppercase">{{ __('dashboard.archived') }}</span>
                <span class="badge bg-secondary-subtle text-secondary rounded-pill"><i class="bi bi-archive"></i></span>
            </div>
            <h4 class="fw-bold mb-0 text-secondary">{{ number_format($archivedCases) }}</h4>
            <small class="text-muted mt-1" style="font-size:0.75rem;">{{ __('dashboard.archived_sub') }}</small>
        </div>
    </div>

    <!-- Total Disputante -->
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 h-100 border-start border-4 border-dark">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small fw-semibold text-uppercase">{{ __('dashboard.total_disputants') }}</span>
                <span class="badge bg-dark-subtle text-dark rounded-pill"><i class="bi bi-people"></i></span>
            </div>
            <h4 class="fw-bold mb-0 text-dark">{{ number_format($totalDisputants) }}</h4>
            <small class="text-muted mt-1" style="font-size:0.75rem;">{{ __('dashboard.total_disputants_sub') }}</small>
        </div>
    </div>

    <!-- Akordu Implementadu -->
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 h-100 border-start border-4 border-success">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="text-muted small fw-semibold text-uppercase">{{ __('dashboard.implemented_agreements') }}</span>
                <span class="badge bg-success-subtle text-success rounded-pill"><i class="bi bi-hand-thumbs-up"></i></span>
            </div>
            <h4 class="fw-bold mb-0 text-success">{{ number_format($implementedAgreements) }} / {{ number_format($totalAgreements) }}</h4>
            <small class="text-muted mt-1" style="font-size:0.75rem;">{{ __('dashboard.implemented_agreements_sub') }}</small>
        </div>
    </div>
</div>

<!-- 6.2. Grafik Statistik (Chart.js) -->
<div class="row g-4 mb-4">
    <!-- Konflitus kada Munisípiu (Bar Chart) -->
    <div class="col-12 col-xl-7">
        <div class="card card-custom h-100">
            <div class="card-header-custom">
                <span><i class="bi bi-bar-chart-fill me-2 text-primary"></i> {{ __('dashboard.conflicts_by_municipio') }}</span>
                <span class="badge bg-light text-muted border">{{ __('dashboard.national_statistics') }}</span>
            </div>
            <div class="card-body p-3">
                <canvas id="chartMunicipios" style="min-height: 280px; max-height: 320px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Tipu Konflitu (Doughnut Chart) -->
    <div class="col-12 col-xl-5">
        <div class="card card-custom h-100">
            <div class="card-header-custom">
                <span><i class="bi bi-pie-chart-fill me-2 text-warning"></i> {{ __('dashboard.main_conflict_types') }}</span>
            </div>
            <div class="card-body p-3">
                <canvas id="chartTipuKonflitu" style="min-height: 280px; max-height: 320px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Nivel Konflitu (Polar/Bar) -->
    <div class="col-12 col-md-4">
        <div class="card card-custom h-100">
            <div class="card-header-custom">
                <span><i class="bi bi-layers-fill me-2 text-info"></i> {{ __('dashboard.conflict_levels') }}</span>
            </div>
            <div class="card-body p-3">
                <canvas id="chartNivelKonflitu" style="min-height: 240px; max-height: 260px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Status Konflitu (Pie Chart) -->
    <div class="col-12 col-md-4">
        <div class="card card-custom h-100">
            <div class="card-header-custom">
                <span><i class="bi bi-diagram-3-fill me-2 text-success"></i> {{ __('dashboard.status_distribution') }}</span>
            </div>
            <div class="card-body p-3">
                <canvas id="chartStatusKonflitu" style="min-height: 240px; max-height: 260px;"></canvas>
            </div>
        </div>
    </div>

    <!-- Tendénsia Mensál (Line Chart) -->
    <div class="col-12 col-md-4">
        <div class="card card-custom h-100">
            <div class="card-header-custom">
                <span><i class="bi bi-graph-up me-2 text-danger"></i> {{ __('dashboard.monthly_trend') }}</span>
            </div>
            <div class="card-body p-3">
                <canvas id="chartTendensiaMensal" style="min-height: 240px; max-height: 260px;"></canvas>
            </div>
        </div>
    </div>
</div>

<!-- Recent Cases Table -->
<div class="card card-custom">
    <div class="card-header-custom">
        <span><i class="bi bi-clock-history me-2 text-primary"></i> {{ __('dashboard.recent_cases') }}</span>
        <a href="{{ route('conflicts.index') }}" class="btn btn-outline-primary btn-sm">{{ __('app.view_all') }}</a>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase">
                    <th class="ps-3">{{ __('dashboard.case_number') }}</th>
                    <th>{{ __('dashboard.registration_date') }}</th>
                    <th>{{ __('dashboard.municipio_posto') }}</th>
                    <th>{{ __('dashboard.conflict_type') }}</th>
                    <th>{{ __('dashboard.disputants_a_vs_b') }}</th>
                    <th>{{ __('dashboard.status') }}</th>
                    <th class="text-end pe-3">{{ __('dashboard.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentCases as $c)
                <tr>
                    <td class="ps-3 fw-bold text-primary">
                        <a href="{{ route('conflicts.show', $c->id) }}" class="text-decoration-none">
                            {{ $c->case_number }}
                        </a>
                    </td>
                    <td class="small">{{ $c->registration_date ? $c->registration_date->format('d/m/Y') : '-' }}</td>
                    <td>
                        <span class="fw-semibold">{{ $c->municipio_name ?? '-' }}</span>
                        <small class="text-muted d-block">{{ $c->posto_name ?? '-' }}</small>
                    </td>
                    <td><span class="badge bg-light text-dark border">{{ $c->classification?->conflict_type ?? 'Geral' }}</span></td>
                    <td class="small">
                        <div><strong>A:</strong> {{ $c->disputantA?->full_name ?? '-' }}</div>
                        <div><strong>B:</strong> {{ $c->disputantB?->full_name ?? '-' }}</div>
                    </td>
                    <td>
                        <span class="badge {{ $c->status_badge }}">
                            {{ $c->status }}
                        </span>
                    </td>
                    <td class="text-end pe-3">
                        <a href="{{ route('conflicts.show', $c->id) }}" class="btn btn-light btn-sm border" title="Haree Detallu">
                            <i class="bi bi-eye"></i>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" class="text-center py-4 text-muted">
                        La iha dadus kazu tuir filtru ne'ebé hili.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // 1. Chart Municipios
    const munData = @json($casesByMun);
    const munLabels = Object.keys(munData);
    const munValues = Object.values(munData);

    new Chart(document.getElementById('chartMunicipios'), {
        type: 'bar',
        data: {
            labels: munLabels.length ? munLabels : ['AILEU', 'BAUCAU', 'DILI'],
            datasets: [{
                label: 'Total Kazu',
                data: munValues.length ? munValues : [0, 0, 0],
                backgroundColor: '#1a365d',
                borderRadius: 6,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } }
            }
        }
    });

    // 2. Chart Tipu Konflitu
    const typeData = @json($casesByType);
    new Chart(document.getElementById('chartTipuKonflitu'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(typeData),
            datasets: [{
                data: Object.values(typeData),
                backgroundColor: ['#c69214', '#1a365d', '#0284c7', '#16a34a', '#dc2626', '#9333ea', '#ea580c'],
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'bottom', labels: { boxWidth: 12, font: { size: 10 } } }
            }
        }
    });

    // 3. Chart Nivel Konflitu
    const levelData = @json($casesByLevel);
    new Chart(document.getElementById('chartNivelKonflitu'), {
        type: 'pie',
        data: {
            labels: Object.keys(levelData),
            datasets: [{
                data: Object.values(levelData),
                backgroundColor: ['#0284c7', '#1a365d', '#eab308', '#dc2626'],
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } }
        }
    });

    // 4. Chart Status
    const statusData = @json($casesByStatus);
    new Chart(document.getElementById('chartStatusKonflitu'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(statusData),
            datasets: [{
                data: Object.values(statusData),
                backgroundColor: ['#dc2626', '#16a34a', '#ca8a04', '#64748b', '#0284c7'],
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { boxWidth: 12 } } }
        }
    });

    // 5. Chart Tendensia Mensal
    const monthData = @json($casesByMonth);
    new Chart(document.getElementById('chartTendensiaMensal'), {
        type: 'line',
        data: {
            labels: Object.keys(monthData),
            datasets: [{
                label: 'Kazu Foun',
                data: Object.values(monthData),
                borderColor: '#1a365d',
                backgroundColor: 'rgba(26, 54, 93, 0.1)',
                tension: 0.3,
                fill: true,
                pointBackgroundColor: '#c69214',
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: { legend: { display: false } },
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0 } }
            }
        }
    });
</script>
@endpush
