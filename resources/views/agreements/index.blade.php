@extends('layouts.app')

@section('title', 'Akordu no Implementasaun')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-file-earmark-check-fill text-warning me-2"></i> Akordu no Implementasaun Pás
        </h4>
        <p class="text-muted small mb-0">Akompanhamentu ba akta akordu pás komunitária no nivel implementasaun iha terenu.</p>
    </div>
</div>

<!-- Search & Filter -->
<div class="card card-custom mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('agreements.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-bold mb-1">Buka Kazu / Entidade / Konteúdu</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Númeru kazu, entidade..." value="{{ request('q') }}">
                </div>
            </div>

            <div class="col-6 col-md-4">
                <label class="form-label small fw-bold mb-1">Akordu</label>
                <select name="has_agreement" class="form-select form-select-sm">
                    <option value="">-- Hotu --</option>
                    <option value="Iha" {{ request('has_agreement') == 'Iha' ? 'selected' : '' }}>Iha Akordu</option>
                    <option value="la Iha" {{ request('has_agreement') == 'la Iha' ? 'selected' : '' }}>La Iha Akordu</option>
                </select>
            </div>

            <div class="col-6 col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-gov btn-sm w-100"><i class="bi bi-funnel-fill me-1"></i> Filtra</button>
                <a href="{{ route('agreements.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card card-custom">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr class="text-uppercase">
                    <th class="ps-3">Kazu Konflitu</th>
                    <th>Munisípiu</th>
                    <th>Data Asinatura</th>
                    <th>Akordu</th>
                    <th>Entidade Mediasaun</th>
                    <th>Implementasaun Atual</th>
                    <th>Dokumentu</th>
                    <th class="text-end pe-3">Asaun</th>
                </tr>
            </thead>
            <tbody>
                @forelse($agreements as $ag)
                @php
                    $latestImp = $ag->implementations->sortByDesc('id')->first();
                    $impBadge = match(strtolower($latestImp?->implementation_status ?? '')) {
                        'totál', 'total' => 'badge-success',
                        'parsiál', 'parsial' => 'badge-warning',
                        'la kumpre' => 'badge-danger',
                        default => 'badge-secondary'
                    };
                @endphp
                <tr>
                    <td class="ps-3 fw-bold text-primary">
                        @if($ag->conflictCase)
                        <a href="{{ route('conflicts.show', $ag->conflict_case_id) }}" class="text-decoration-none">
                            {{ $ag->conflictCase->case_number }}
                        </a>
                        @else - @endif
                    </td>
                    <td>{{ $ag->conflictCase?->municipio_name ?? '-' }}</td>
                    <td>{{ $ag->agreement_sign_date ? $ag->agreement_sign_date->format('d/m/Y') : '-' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $ag->has_agreement }}</span></td>
                    <td>{{ $ag->mediation_entity ?? '-' }}</td>
                    <td>
                        <span class="badge {{ $impBadge }}">
                            {{ $latestImp?->implementation_status ?? 'Pendente' }}
                        </span>
                    </td>
                    <td>
                        @if($ag->document_path)
                        <a href="{{ asset('storage/' . $ag->document_path) }}" target="_blank" class="btn btn-outline-primary btn-sm p-1" style="font-size:11px;">
                            <i class="bi bi-file-earmark-pdf"></i> Dokumen
                        </a>
                        @else
                        <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td class="text-end pe-3">
                        @if($ag->conflictCase)
                        <a href="{{ route('conflicts.show', $ag->conflict_case_id) }}#tab-agree" class="btn btn-light btn-sm border" title="Haree Detallu">
                            <i class="bi bi-eye"></i>
                        </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">La iha dadus akordu tuir filtru.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($agreements->hasPages())
    <div class="card-footer bg-white border-top py-2 px-3">
        {{ $agreements->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
