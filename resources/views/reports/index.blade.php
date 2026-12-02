@extends('layouts.app')

@section('title', __('reports.title'))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-file-earmark-bar-graph-fill text-warning me-2"></i> {{ __('reports.center_title') }}
        </h4>
        <p class="text-muted small mb-0">{{ __('reports.center_subtitle') }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('reports.export.pdf', request()->all()) }}" class="btn btn-danger btn-sm shadow-sm">
            <i class="bi bi-file-earmark-pdf-fill me-1"></i> {{ __('reports.export_pdf_official') }}
        </a>
        <a href="{{ route('reports.export.excel', request()->all()) }}" class="btn btn-success btn-sm shadow-sm">
            <i class="bi bi-file-earmark-excel-fill me-1"></i> {{ __('reports.export_excel') }}
        </a>
        <button onclick="window.print();" class="btn btn-light btn-sm border">
            <i class="bi bi-printer me-1"></i> {{ __('reports.print') }}
        </button>
    </div>
</div>

<!-- Report Filter Builder -->
<div class="card card-custom mb-4">
    <div class="card-header-custom">
        <span><i class="bi bi-funnel me-1"></i> {{ __('reports.filter_complete') }}</span>
    </div>
    <div class="card-body p-3">
        <form method="GET" action="{{ route('reports.index') }}" class="row g-2 align-items-end">
            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold mb-1">Data Hahú</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold mb-1">Data Remata</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">Tinan (Annual)</label>
                <select name="annual" class="form-select form-select-sm">
                    <option value="">-- Hotu --</option>
                    @foreach($years as $yr)
                        <option value="{{ $yr }}" {{ request('annual') == $yr ? 'selected' : '' }}>{{ $yr }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">Munisípiu</label>
                <select name="municipio_id" class="form-select form-select-sm">
                    <option value="">-- Munisípiu Hotu --</option>
                    @foreach($municipios as $m)
                        <option value="{{ $m->id }}" {{ request('municipio_id') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- Status Hotu --</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->name }}" {{ request('status') == $st->name ? 'selected' : '' }}>{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-4">
                <label class="form-label small fw-bold mb-1">Tipu Konflitu</label>
                <select name="conflict_type" class="form-select form-select-sm">
                    <option value="">-- Tipu Konflitu Hotu --</option>
                    @foreach($conflictTypes as $ct)
                        <option value="{{ $ct->name }}" {{ request('conflict_type') == $ct->name ? 'selected' : '' }}>{{ $ct->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold mb-1">Nivel Konflitu</label>
                <select name="conflict_level" class="form-select form-select-sm">
                    <option value="">-- Nivel Hotu --</option>
                    @foreach($conflictLevels as $cl)
                        <option value="{{ $cl->name }}" {{ request('conflict_level') == $cl->name ? 'selected' : '' }}>{{ $cl->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-5 d-flex justify-content-end gap-2">
                <button type="submit" class="btn btn-gov btn-sm px-4">
                    <i class="bi bi-funnel-fill me-1"></i> Aplika Filtru
                </button>
                <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary btn-sm px-3">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Reset
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Summary Box -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-2">
        <div class="card card-custom p-3 text-center border-top border-3 border-primary">
            <small class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Total Kazu</small>
            <h4 class="fw-bold mb-0 text-primary">{{ $totalCases }}</h4>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card card-custom p-3 text-center border-top border-3 border-danger">
            <small class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Kazu Ativu</small>
            <h4 class="fw-bold mb-0 text-danger">{{ $activeCases }}</h4>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card card-custom p-3 text-center border-top border-3 border-warning">
            <small class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Iha Mediasaun</small>
            <h4 class="fw-bold mb-0 text-warning">{{ $inMediationCases }}</h4>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 text-center border-top border-3 border-success">
            <small class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Kazu Rezolvidu</small>
            <h4 class="fw-bold mb-0 text-success">{{ $resolvedCases }}</h4>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card card-custom p-3 text-center border-top border-3 border-secondary">
            <small class="text-muted text-uppercase fw-bold" style="font-size:0.7rem;">Kazu Arkivadu</small>
            <h4 class="fw-bold mb-0 text-secondary">{{ $archivedCases }}</h4>
        </div>
    </div>
</div>

<!-- Preview Table -->
<div class="card card-custom">
    <div class="card-header-custom">
        <span><i class="bi bi-table me-2 text-primary"></i> Previzualizasaun Dadus Relatóriu</span>
    </div>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr class="text-uppercase">
                    <th class="ps-3">No</th>
                    <th>Númeru Kazu</th>
                    <th>Loron Rejistu</th>
                    <th>Munisípiu / Posto</th>
                    <th>Tipu Konflitu</th>
                    <th>Nivel</th>
                    <th>Disputante A</th>
                    <th>Disputante B</th>
                    <th>Status</th>
                    <th>Akordu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($cases as $idx => $c)
                <tr>
                    <td class="ps-3">{{ $cases->firstItem() + $idx }}</td>
                    <td class="fw-bold text-primary">
                        <a href="{{ route('conflicts.show', $c->id) }}" class="text-decoration-none">
                            {{ $c->case_number }}
                        </a>
                    </td>
                    <td>{{ $c->registration_date ? $c->registration_date->format('d/m/Y') : '-' }}</td>
                    <td>{{ $c->municipio_name ?? '-' }} / {{ $c->posto_name ?? '-' }}</td>
                    <td>{{ $c->classification?->conflict_type ?? 'Geral' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $c->classification?->conflict_level ?? '-' }}</span></td>
                    <td>{{ $c->disputantA?->full_name ?? '-' }}</td>
                    <td>{{ $c->disputantB?->full_name ?? '-' }}</td>
                    <td><span class="badge {{ $c->status_badge }}">{{ $c->status }}</span></td>
                    <td>{{ $c->agreement?->has_agreement ?? '-' }}</td>
                </tr>
                @empty
                <tr><td colspan="10" class="text-center py-4 text-muted">La iha dadus relatóriu tuir filtru.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($cases->hasPages())
    <div class="card-footer bg-white border-top py-2 px-3">
        {{ $cases->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
