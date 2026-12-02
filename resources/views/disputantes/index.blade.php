@extends('layouts.app')

@section('title', 'Jestaun Disputante')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-people-fill text-warning me-2"></i> Baze de Dadus Disputante Sira
        </h4>
        <p class="text-muted small mb-0">Rejistu no profíl parte disputante A, B no grupu sira ne'ebé involve iha konflitu.</p>
    </div>
</div>

<!-- Search & Filter -->
<div class="card card-custom mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('disputantes.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold mb-1">Buka Naran / Grupu / Telefone</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Naran disputante, grupu..." value="{{ request('q') }}">
                </div>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">Jéneru</label>
                <select name="gender" class="form-select form-select-sm">
                    <option value="">-- Hotu --</option>
                    <option value="Mane" {{ request('gender') == 'Mane' ? 'selected' : '' }}>Mane</option>
                    <option value="Feto" {{ request('gender') == 'Feto' ? 'selected' : '' }}>Feto</option>
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold mb-1">Munisípiu</label>
                <select name="municipio_name" class="form-select form-select-sm">
                    <option value="">-- Munisípiu Hotu --</option>
                    @foreach($municipios as $m)
                        <option value="{{ $m->name }}" {{ request('municipio_name') == $m->name ? 'selected' : '' }}>{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">Vulnerabilidade</label>
                <select name="vulnerability" class="form-select form-select-sm">
                    <option value="">-- Hotu --</option>
                    @foreach($vulnerabilities as $v)
                        <option value="{{ $v->name }}" {{ request('vulnerability') == $v->name ? 'selected' : '' }}>{{ $v->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-gov btn-sm w-100"><i class="bi bi-funnel-fill"></i></button>
                <a href="{{ route('disputantes.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
            </div>
        </form>
    </div>
</div>

<!-- Disputantes List Table -->
<div class="card card-custom">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0 small">
            <thead class="table-light">
                <tr class="text-uppercase">
                    <th class="ps-3">Párte</th>
                    <th>Naran Kompletu</th>
                    <th>Jéneru</th>
                    <th>Munisípiu / Posto</th>
                    <th>Okupasaun</th>
                    <th>Tipu</th>
                    <th>Vulnerabilidade</th>
                    <th>Kazu Konflitu</th>
                    <th class="text-end pe-3">Detallu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($disputantes as $d)
                <tr>
                    <td class="ps-3">
                        <span class="badge bg-primary rounded-circle px-2 py-1">{{ $d->party_type }}</span>
                    </td>
                    <td class="fw-bold">{{ $d->full_name }}</td>
                    <td>{{ $d->gender }}</td>
                    <td>{{ $d->municipio_name ?? '-' }} <small class="text-muted d-block">{{ $d->posto_name ?? '-' }}</small></td>
                    <td>{{ $d->occupation ?? '-' }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $d->disputant_type ?? 'Individuál' }}</span></td>
                    <td>
                        <span class="badge bg-light text-secondary border">{{ $d->vulnerability_1 ?? 'La iha' }}</span>
                    </td>
                    <td>
                        @if($d->conflictCase)
                        <a href="{{ route('conflicts.show', $d->conflict_case_id) }}" class="fw-bold text-decoration-none text-primary">
                            {{ $d->conflictCase->case_number }}
                        </a>
                        @else
                        <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td class="text-end pe-3">
                        @if($d->conflictCase)
                        <a href="{{ route('conflicts.show', $d->conflict_case_id) }}" class="btn btn-light btn-sm border" title="Haree Kazu">
                            <i class="bi bi-eye"></i>
                        </a>
                        @endif
                    </td>
                </tr>
                @empty
                <tr><td colspan="9" class="text-center py-4 text-muted">La iha dadus disputante tuir filtru.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($disputantes->hasPages())
    <div class="card-footer bg-white border-top py-2 px-3">
        {{ $disputantes->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
