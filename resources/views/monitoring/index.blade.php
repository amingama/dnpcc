@extends('layouts.app')

@section('title', 'Monitorizasaun')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-eye-fill text-warning me-2"></i> Monitorizasaun & Akompanhamentu Terenu
        </h4>
        <p class="text-muted small mb-0">Rejistu vizita kampu, avaliasaun pás, no verifikasaun violasaun akordu.</p>
    </div>
    <a href="{{ route('monitoring.create') }}" class="btn btn-gov btn-sm shadow-sm">
        <i class="bi bi-plus-circle me-1"></i> Rejistu Vizita Kampu
    </a>
</div>

<!-- Search & Filter -->
<div class="card card-custom mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('monitoring.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-5">
                <label class="form-label small fw-bold mb-1">Buka Kazu / Rezultadu / Violasaun</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Númeru kazu, nota vizita..." value="{{ request('q') }}">
                </div>
            </div>

            <div class="col-6 col-md-4">
                <label class="form-label small fw-bold mb-1">Status Avaliasaun</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">-- Status Hotu --</option>
                    <option value="Ativu" {{ request('status') == 'Ativu' ? 'selected' : '' }}>Ativu</option>
                    <option value="Iha Prosesu" {{ request('status') == 'Iha Prosesu' ? 'selected' : '' }}>Iha Prosesu</option>
                    <option value="Rezolvidu" {{ request('status') == 'Rezolvidu' ? 'selected' : '' }}>Rezolvidu</option>
                    <option value="Arkivadu" {{ request('status') == 'Arkivadu' ? 'selected' : '' }}>Arkivadu</option>
                </select>
            </div>

            <div class="col-6 col-md-3 d-flex gap-1">
                <button type="submit" class="btn btn-gov btn-sm w-100"><i class="bi bi-funnel-fill me-1"></i> Filtra</button>
                <a href="{{ route('monitoring.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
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
                    <th class="ps-3">Data Vizita</th>
                    <th>Númeru Kazu</th>
                    <th>Munisípiu</th>
                    <th>Status Avaliasaun</th>
                    <th>Rezultadu Vizita Kampu</th>
                    <th>Cumprimentu Akordu</th>
                    <th>Ofisiál Responsavel</th>
                    <th class="text-end pe-3">Dokumentu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $mr)
                <tr>
                    <td class="ps-3">{{ $mr->visit_date ? $mr->visit_date->format('d/m/Y') : '-' }}</td>
                    <td class="fw-bold text-primary">
                        @if($mr->conflictCase)
                        <a href="{{ route('conflicts.show', $mr->conflict_case_id) }}" class="text-decoration-none">
                            {{ $mr->conflictCase->case_number }}
                        </a>
                        @else - @endif
                    </td>
                    <td>{{ $mr->conflictCase?->municipio_name ?? '-' }}</td>
                    <td>
                        @php
                            $badge = match(strtolower($mr->monitoring_status)) {
                                'ativu' => 'badge-danger',
                                'iha prosesu' => 'badge-warning',
                                'rezolvidu' => 'badge-success',
                                'arkivadu' => 'badge-secondary',
                                default => 'badge-info'
                            };
                        @endphp
                        <span class="badge {{ $badge }}">{{ $mr->monitoring_status }}</span>
                    </td>
                    <td>{{ Str::limit($mr->field_findings, 60) }}</td>
                    <td>{{ $mr->agreement_compliance ?? '-' }}</td>
                    <td>{{ $mr->officer?->name ?? '-' }}</td>
                    <td class="text-end pe-3">
                        @if($mr->documentation_file)
                        <a href="{{ asset('storage/' . $mr->documentation_file) }}" target="_blank" class="btn btn-outline-primary btn-sm p-1" style="font-size:11px;">
                            <i class="bi bi-file-earmark-arrow-down"></i> Dok
                        </a>
                        @else - @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="8" class="text-center py-4 text-muted">La iha rejistu monitorizasaun.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($records->hasPages())
    <div class="card-footer bg-white border-top py-2 px-3">
        {{ $records->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
