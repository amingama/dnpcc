@extends('layouts.app')

@section('title', 'Audit Log Sistema')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-shield-check text-warning me-2"></i> Audit Log & Seguransa Sistema
        </h4>
        <p class="text-muted small mb-0">Rastreiu operasionál ba login, modifikasaun dadus, esportasaun no atividade administrasaun.</p>
    </div>
</div>

<!-- Filter Bar -->
<div class="card card-custom mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('audit.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold mb-1">Buka Atividade</label>
                <input type="text" name="activity" class="form-control form-control-sm" placeholder="Login, Kria, Hadia..." value="{{ request('activity') }}">
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold mb-1">Utilizador</label>
                <select name="user_id" class="form-select form-select-sm">
                    <option value="">-- Utilizador Hotu --</option>
                    @foreach($users as $u)
                        <option value="{{ $u->id }}" {{ request('user_id') == $u->id ? 'selected' : '' }}>{{ $u->name }} ({{ $u->username }})</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">Data Hahú</label>
                <input type="date" name="start_date" class="form-control form-control-sm" value="{{ request('start_date') }}">
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">Data Remata</label>
                <input type="date" name="end_date" class="form-control form-control-sm" value="{{ request('end_date') }}">
            </div>

            <div class="col-6 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-gov btn-sm w-100"><i class="bi bi-funnel-fill"></i></button>
                <a href="{{ route('audit.index') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-counterclockwise"></i></a>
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
                    <th class="ps-3">Data / Oras</th>
                    <th>Utilizador</th>
                    <th>Papél</th>
                    <th>Atividade</th>
                    <th>Entidade / Alvu</th>
                    <th>Enderesu IP</th>
                    <th>Detallu</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $l)
                <tr>
                    <td class="ps-3 text-muted">{{ $l->created_at ? $l->created_at->format('d/m/Y H:i:s') : '-' }}</td>
                    <td class="fw-bold">{{ $l->username }}</td>
                    <td><span class="badge bg-light text-dark border">{{ $l->role }}</span></td>
                    <td>
                        @php
                            $actBadge = match(true) {
                                str_contains(strtolower($l->activity), 'login') => 'text-primary',
                                str_contains(strtolower($l->activity), 'kria') => 'text-success',
                                str_contains(strtolower($l->activity), 'hadia') => 'text-warning',
                                str_contains(strtolower($l->activity), 'hamos') => 'text-danger',
                                default => 'text-dark'
                            };
                        @endphp
                        <span class="fw-bold {{ $actBadge }}">{{ $l->activity }}</span>
                    </td>
                    <td><code>{{ $l->target_entity }} #{{ $l->target_id }}</code></td>
                    <td><small class="text-muted">{{ $l->ip_address }}</small></td>
                    <td><small class="text-muted">{{ $l->details }}</small></td>
                </tr>
                @empty
                <tr><td colspan="7" class="text-center py-4 text-muted">La iha rejistu audit log tuir filtru.</td></tr>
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
