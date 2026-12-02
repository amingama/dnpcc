@extends('layouts.app')

@section('title', __('users.title'))

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-people-gear text-warning me-2"></i> {{ __('users.title') }}
        </h4>
        <p class="text-muted small mb-0">{{ __('users.subtitle') }}</p>
    </div>
    <a href="{{ route('users.create') }}" class="btn btn-gov btn-sm shadow-sm">
        <i class="bi bi-person-plus-fill me-1"></i> {{ __('users.create') }}
    </a>
</div>

<!-- Filter Bar -->
<div class="card card-custom mb-4">
    <div class="card-body p-3">
        <form method="GET" action="{{ route('users.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold mb-1">Buka Naran / Username / Email</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
                    <input type="text" name="q" class="form-control" placeholder="Naran, username..." value="{{ request('q') }}">
                </div>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">Papél (Role)</label>
                <select name="role_id" class="form-select form-select-sm">
                    <option value="">-- Hotu --</option>
                    @foreach($roles as $r)
                        <option value="{{ $r->id }}" {{ request('role_id') == $r->id ? 'selected' : '' }}>{{ $r->display_name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">Munisípiu</label>
                <select name="municipio_id" id="filter_municipio_id" class="form-select form-select-sm">
                    <option value="">-- Hotu (Nasionál) --</option>
                    @foreach($municipios as $m)
                        <option value="{{ $m->id }}" {{ request('municipio_id') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold mb-1">Postu</label>
                <select name="posto_id" id="filter_posto_id" class="form-select form-select-sm">
                    <option value="">-- Hotu --</option>
                    @foreach($filterPostos as $p)
                        <option value="{{ $p->id }}" {{ request('posto_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-1 d-flex gap-1">
                <button type="submit" class="btn btn-gov btn-sm w-100" title="Filtra"><i class="bi bi-funnel-fill"></i></button>
                <a href="{{ route('users.index') }}" class="btn btn-outline-secondary btn-sm" title="Reset"><i class="bi bi-arrow-counterclockwise"></i></a>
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
                    <th class="ps-3">Utilizador</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Papél (Role)</th>
                    <th>Munisípiu & Postu</th>
                    <th>Estadu Konta</th>
                    <th>Login Ikus</th>
                    <th class="text-end pe-3">Asaun</th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $u)
                <tr>
                    <td class="ps-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle bg-primary-subtle text-primary fw-bold d-flex align-items-center justify-content-center" style="width:32px; height:32px; font-size:12px;">
                                {{ strtoupper(substr($u->name, 0, 1)) }}
                            </div>
                            <span class="fw-bold">{{ $u->name }}</span>
                        </div>
                    </td>
                    <td><code>{{ $u->username }}</code></td>
                    <td>{{ $u->email }}</td>
                    <td>
                        @php
                            $rBadge = match($u->role?->name) {
                                'superadmin' => 'bg-danger text-white',
                                'admin' => 'bg-warning text-dark',
                                default => 'bg-info text-white'
                            };
                        @endphp
                        <span class="badge {{ $rBadge }}">{{ $u->role?->display_name ?? 'Utilizador' }}</span>
                    </td>
                    <td>
                        <div class="fw-bold">{{ $u->municipio?->name ?? 'Nasionál (Hotu)' }}</div>
                        @if($u->posto)
                            <small class="text-muted"><i class="bi bi-geo-alt"></i> {{ $u->posto->name }}</small>
                        @endif
                    </td>
                    <td>
                        @if($u->is_active)
                            <span class="badge bg-success-subtle text-success border border-success-subtle">Ativu</span>
                        @else
                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle">Dezativadu</span>
                        @endif
                    </td>
                    <td>
                        {{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Seidauk login' }}
                    </td>
                    <td class="text-end pe-3">
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('users.edit', $u->id) }}" class="btn btn-light border text-primary" title="Hadia">
                                <i class="bi bi-pencil"></i>
                            </a>
                            <form action="{{ route('users.toggle-status', $u->id) }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-light border {{ $u->is_active ? 'text-warning' : 'text-success' }}" title="{{ $u->is_active ? 'Dezativa' : 'Ativa' }}">
                                    <i class="bi {{ $u->is_active ? 'bi-lock' : 'bi-unlock' }}"></i>
                                </button>
                            </form>
                            @if($u->id !== auth()->id())
                            <form action="{{ route('users.destroy', $u->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Tebes hakarak hamos utilizador {{ $u->name }}?');">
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
                <tr><td colspan="8" class="text-center py-4 text-muted">La iha dadus utilizador.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($users->hasPages())
    <div class="card-footer bg-white border-top py-2 px-3">
        {{ $users->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        const routes = { postos: "{{ route('api.postos') }}" };
        const munSelect = $('#filter_municipio_id');
        const postoSelect = $('#filter_posto_id');

        munSelect.on('change', function() {
            const munId = $(this).val();
            if (!munId) {
                postoSelect.html('<option value="">-- Hotu --</option>');
                return;
            }

            postoSelect.html('<option value="">-- Karregando... --</option>');
            $.getJSON(routes.postos, { municipio_id: munId })
                .done(function(data) {
                    let html = '<option value="">-- Hotu --</option>';
                    if (Array.isArray(data)) {
                        data.forEach(function(p) {
                            html += `<option value="${p.id}">${p.label || p.name}</option>`;
                        });
                    }
                    postoSelect.html(html);
                });
        });
    });
</script>
@endpush
