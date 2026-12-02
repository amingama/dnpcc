@extends('layouts.app')

@section('title', 'Jestaun Mediasaun')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-chat-quote-fill text-warning me-2"></i> Sentru Mediasaun Konflitus
        </h4>
        <p class="text-muted small mb-0">Monitorizasaun sesaun mediasaun, ekipa fasilitadór, no desizaun DNPCC.</p>
    </div>
</div>

<!-- Search & Filter -->
<div class="card card-custom mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('mediation.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-bold mb-1">Buka Kazu / Mediatór / Rezultadu</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Númeru kazu, naran mediatór..." value="{{ request('q') }}">
                </div>
            </div>

            <div class="col-6 col-md-4">
                <label class="form-label small fw-bold mb-1">Desizaun DNPCC</label>
                <select name="decision" class="form-select form-select-sm">
                    <option value="">-- Desizaun Hotu --</option>
                    <option value="Fasilita mediasaun" {{ request('decision') == 'Fasilita mediasaun' ? 'selected' : '' }}>Fasilita mediasaun</option>
                    <option value="Halo Observasaun" {{ request('decision') == 'Halo Observasaun' ? 'selected' : '' }}>Halo Observasaun</option>
                    <option value="Arkivu" {{ request('decision') == 'Arkivu' ? 'selected' : '' }}>Arkivu</option>
                </select>
            </div>

            <div class="col-6 col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-gov btn-sm w-100"><i class="bi bi-funnel-fill me-1"></i> Filtra</button>
                <a href="{{ route('mediation.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Sessions Table -->
<div class="card card-custom">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr class="text-uppercase">
                    <th class="ps-3">Kazu Konflitu</th>
                    <th>Munisípiu</th>
                    <th>Data Sesaun</th>
                    <th>Sesaun #</th>
                    <th>Mediatór Sira</th>
                    <th>Desizaun DNPCC</th>
                    <th>Rezultadu Mediasaun</th>
                    <th class="text-end pe-3">Asaun</th>
                </tr>
            </thead>
            <tbody>
                @forelse($sessions as $s)
                <tr>
                    <td class="ps-3 fw-bold text-primary">
                        @if($s->conflictCase)
                        <a href="{{ route('conflicts.show', $s->conflict_case_id) }}" class="text-decoration-none">
                            {{ $s->conflictCase->case_number }}
                        </a>
                        @else
                        -
                        @endif
                    </td>
                    <td>{{ $s->conflictCase?->municipio_name ?? '-' }}</td>
                    <td>{{ $s->session_date ? $s->session_date->format('d/m/Y') : '-' }}</td>
                    <td><span class="badge bg-light text-dark border">#{{ $s->session_number ?? 1 }}</span></td>
                    <td>{{ $s->mediator_names ?? '-' }}</td>
                    <td><span class="badge bg-light text-primary border">{{ $s->dnpcc_decision ?? 'Fasilita mediasaun' }}</span></td>
                    <td>{{ Str::limit($s->session_result, 60) }}</td>
                    <td class="text-end pe-3">
                        @if($s->conflictCase)
                        <a href="{{ route('conflicts.show', $s->conflict_case_id) }}#tab-med" class="btn btn-light btn-sm border" title="Haree Detallu">
                            <i class="bi bi-eye"></i>
                        </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">La iha sesaun mediasaun tuir filtru.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($sessions->hasPages())
    <div class="card-footer bg-white border-top py-2 px-3">
        {{ $sessions->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
