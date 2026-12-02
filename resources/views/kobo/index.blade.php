@extends('layouts.app')

@section('title', 'KoboToolbox & Migrasaun Dadus')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-arrow-repeat text-warning me-2"></i> Integrasaun KoboToolbox & Migrasaun Dadus
        </h4>
        <p class="text-muted small mb-0">Sinkronizasaun automátiku husi server KoboToolbox ka importa manual husi Excel Statististika DNPCC-MI.</p>
    </div>
    <div>
        <form action="{{ route('kobo.sync') }}" method="POST" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-primary btn-sm shadow-sm">
                <i class="bi bi-cloud-arrow-down-fill me-1"></i> Sinkroniza husi Kobo Agora
            </button>
        </form>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Sync Info Card -->
    <div class="col-12 col-md-6">
        <div class="card card-custom h-100">
            <div class="card-header-custom">
                <span><i class="bi bi-link-45deg me-2 text-primary"></i> Informasaun Koneksaun KoboToolbox</span>
            </div>
            <div class="card-body p-4">
                <table class="table table-sm table-borderless small mb-3">
                    <tr><th style="width:38%;">Form / Asset ID:</th><td><code>{{ \App\Models\ApplicationSetting::get('kobo_asset_id', 'aNRfdFykZyFir7ewq55Fsm') }}</code></td></tr>
                    <tr><th>Username:</th><td><strong>{{ \App\Models\ApplicationSetting::get('kobo_username', 'dnpcc2026') }}</strong></td></tr>
                    <tr><th>Server API:</th><td><small class="text-muted">{{ \App\Models\ApplicationSetting::get('kobo_api_url') }}</small></td></tr>
                    <tr><th>Status Koneksaun:</th><td><span class="badge bg-success-subtle text-success">Ligadu & Ativu</span></td></tr>
                </table>
                <div class="alert alert-light border small text-muted mb-0">
                    <i class="bi bi-info-circle me-1 text-primary"></i>
                    Kuandu klik "Sinkroniza", sistema sei foti dadus submissaun foun hotu husi KoboToolbox no atualiza kedas iha baze de dadus SIKK.
                </div>
            </div>
        </div>
    </div>

    <!-- Manual Excel Import -->
    <div class="col-12 col-md-6">
        <div class="card card-custom h-100">
            <div class="card-header-custom">
                <span><i class="bi bi-file-earmark-excel me-2 text-success"></i> Importasaun Manual husi Arkivu Excel</span>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('kobo.upload') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Hili Arkivu Excel (.xlsx / .xls)</label>
                        <input type="file" name="excel_file" class="form-control form-control-sm" accept=".xlsx,.xls" required>
                        <small class="text-muted" style="font-size:0.75rem;">Sheet tenke iha naran 'Centro_Data_DNPCC' ho estrutura 123 koluna.</small>
                    </div>

                    <button type="submit" class="btn btn-success btn-sm w-100">
                        <i class="bi bi-upload me-1"></i> Hahú Importasaun Dadus Excel
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Sync Logs Table -->
<div class="card card-custom">
    <div class="card-header-custom">
        <span><i class="bi bi-clock-history me-2 text-primary"></i> Istóriku Sinkronizasaun & Importasaun</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr class="text-uppercase">
                    <th class="ps-3">Data / Oras Hahú</th>
                    <th>Data / Oras Remata</th>
                    <th>Status</th>
                    <th>Total Foti</th>
                    <th>Dadus Foun</th>
                    <th>Atualizadu</th>
                    <th>Ofisiál</th>
                    <th>Erru / Detallu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $l)
                <tr>
                    <td class="ps-3">{{ $l->sync_started_at ? $l->sync_started_at->format('d/m/Y H:i:s') : '-' }}</td>
                    <td>{{ $l->sync_ended_at ? $l->sync_ended_at->format('d/m/Y H:i:s') : '-' }}</td>
                    <td>
                        @php
                            $stBadge = match($l->status) {
                                'Susesu' => 'badge-success',
                                'Falha' => 'badge-danger',
                                default => 'badge-warning'
                            };
                        @endphp
                        <span class="badge {{ $stBadge }}">{{ $l->status }}</span>
                    </td>
                    <td><strong>{{ $l->total_fetched }}</strong></td>
                    <td class="text-success fw-bold">+{{ $l->new_records }}</td>
                    <td class="text-primary fw-bold">{{ $l->updated_records }}</td>
                    <td>{{ $l->syncer?->name ?? 'Sistema' }}</td>
                    <td><small class="text-muted">{{ $l->error_details ?? 'La iha erru' }}</small></td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">Seidauk iha rejistu sinkronizasaun.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($logs->hasPages())
    <div class="card-footer bg-white border-top py-2 px-3">
        {{ $logs->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
