@extends('layouts.app')

@section('title', __('conflicts.title'))

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-folder2-open-fill text-warning me-2"></i> {{ __('conflicts.title') }}
        </h4>
        <p class="text-muted small mb-0">{{ __('conflicts.subtitle') }}</p>
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('conflicts.create') }}" class="btn btn-gov btn-sm shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> {{ __('conflicts.new_case') }}
        </a>
        <a href="{{ route('reports.export.excel', request()->all()) }}" class="btn btn-outline-success btn-sm">
            <i class="bi bi-file-earmark-excel me-1"></i> Excel
        </a>
        <a href="{{ route('reports.export.pdf', request()->all()) }}" class="btn btn-outline-danger btn-sm">
            <i class="bi bi-file-earmark-pdf me-1"></i> PDF
        </a>
    </div>
</div>

<!-- Filter Bar -->
<div class="card card-custom mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('conflicts.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-3">
                <label class="form-label small fw-bold mb-1">{{ __('conflicts.search_placeholder') }}</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="{{ __('conflicts.search_placeholder') }}" value="{{ request('q') }}">
                </div>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">{{ __('conflicts.municipio') }}</label>
                <select name="municipio_id" class="form-select form-select-sm">
                    <option value="">-- {{ __('app.all') }} --</option>
                    @foreach($municipios as $m)
                        <option value="{{ $m->id }}" {{ request('municipio_id') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>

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
                <label class="form-label small fw-bold mb-1">{{ __('conflicts.conflict_type') }}</label>
                <select name="conflict_type" class="form-select form-select-sm">
                    <option value="">-- {{ __('app.all') }} --</option>
                    @foreach($conflictTypes as $ct)
                        <option value="{{ $ct->name }}" {{ request('conflict_type') == $ct->name ? 'selected' : '' }}>{{ $ct->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">{{ __('conflicts.status') }}</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- {{ __('app.all') }} --</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->name }}" {{ request('status') == $st->name ? 'selected' : '' }}>{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-gov btn-sm w-100" title="{{ __('app.filter') }}">
                    <i class="bi bi-funnel-fill"></i>
                </button>
                <a href="{{ route('conflicts.index') }}" class="btn btn-outline-secondary btn-sm" title="{{ __('app.reset') }}">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Conflict Cases Table -->
<div class="card card-custom">
    <div class="card-header-custom">
        <span><i class="bi bi-list-check me-2 text-primary"></i> {{ __('conflicts.list') }} ({{ $conflicts->total() }})</span>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr class="small text-uppercase">
                    <th class="ps-3" style="width: 140px;">{{ __('conflicts.case_number') }}</th>
                    <th>{{ __('conflicts.registration_date') }}</th>
                    <th>{{ __('conflicts.municipio') }} / {{ __('conflicts.posto') }}</th>
                    <th>{{ __('conflicts.conflict_type') }}</th>
                    <th>{{ __('conflicts.conflict_level') }}</th>
                    <th>{{ __('conflicts.parties') }}</th>
                    <th>{{ __('conflicts.status') }}</th>
                    <th class="text-end pe-3" style="width: 130px;">{{ __('conflicts.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($conflicts as $c)
                <tr>
                    <td class="ps-3">
                        <a href="{{ route('conflicts.show', $c->id) }}" class="fw-bold text-decoration-none text-primary">
                            {{ $c->case_number }}
                        </a>
                        @if($c->kobo_id)
                            <small class="badge bg-light text-muted border d-block mt-1" style="font-size:0.65rem;">Kobo #{{ $c->kobo_id }}</small>
                        @endif
                    </td>
                    <td class="small">{{ $c->registration_date ? $c->registration_date->format('d/m/Y') : '-' }}</td>
                    <td>
                        <span class="fw-semibold">{{ $c->municipio_name ?? '-' }}</span>
                        <small class="text-muted d-block">{{ $c->posto_name ?? '-' }}</small>
                    </td>
                    <td>
                        <span class="badge bg-light text-dark border">{{ $c->classification?->conflict_type ?? 'Geral' }}</span>
                    </td>
                    <td>
                        @php
                            $lvlBadge = match(strtolower($c->classification?->conflict_level ?? '')) {
                                "ki'ik", 'kiik' => 'badge-info',
                                'naton' => 'badge-primary',
                                "bo'ot", 'boot' => 'badge-warning',
                                'grave' => 'badge-danger',
                                default => 'badge-secondary'
                            };
                        @endphp
                        <span class="badge {{ $lvlBadge }}">
                            {{ $c->classification?->conflict_level ?? 'Naton' }}
                        </span>
                    </td>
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
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('conflicts.show', $c->id) }}" class="btn btn-light border" title="Haree Detallu">
                                <i class="bi bi-eye"></i>
                            </a>
                            <a href="{{ route('conflicts.edit', $c->id) }}" class="btn btn-light border text-primary" title="Hadia">
                                <i class="bi bi-pencil"></i>
                            </a>
                            @if(auth()->user()->isSuperAdmin())
                            <form action="{{ route('conflicts.destroy', $c->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Tebes Ita hakarak hamos kazu {{ $c->case_number }}?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-light border text-danger" title="Hamos">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                        La iha dadus konflitus tuir kritéria ne'ebé Ita buka.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($conflicts->hasPages())
    <div class="card-footer bg-white border-top py-2 px-3">
        {{ $conflicts->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
