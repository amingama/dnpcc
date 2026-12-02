@extends('layouts.app')

@section('title', 'Konfigurasaun Postu Administrativu - SIKK DNPCC')

@section('content')
<div class="container-fluid px-0">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><span class="text-muted">Konfigurasaun Dadus</span></li>
                    <li class="breadcrumb-item active" aria-current="page">Postu</li>
                </ol>
            </nav>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="bi bi-pin-map-fill text-primary me-2"></i> Konfigurasaun Postu Administrativu
            </h4>
            <p class="text-muted small mb-0">Jestaun dadus referénsia Postu Administrativu tuir Munisípiu</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary btn-sm px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#createModal">
                <i class="bi bi-plus-lg me-1"></i> Aumenta Postu Foun
            </button>
        </div>
    </div>

    <!-- Filter & Search Card -->
    <div class="card card-custom border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <form action="{{ route('configurasaun.postos') }}" method="GET" class="row g-2 align-items-center">
                <div class="col-md-3">
                    <select name="municipio_id" class="form-select form-select-sm">
                        <option value="">-- Munisípiu Hotu --</option>
                        @foreach($municipios as $m)
                            <option value="{{ $m->id }}" {{ request('municipio_id') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                        <input type="text" name="q" class="form-control" placeholder="Buka tuir naran postu..." value="{{ request('q') }}">
                    </div>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary btn-sm px-3">
                        <i class="bi bi-funnel me-1"></i> Filtru
                    </button>
                    @if(request('q') || request('municipio_id'))
                        <a href="{{ route('configurasaun.postos') }}" class="btn btn-outline-secondary btn-sm">
                            <i class="bi bi-x-circle me-1"></i> Reset
                        </a>
                    @endif
                </div>
                <div class="col-auto ms-auto text-muted small">
                    Total: <strong class="text-dark">{{ $items->total() }}</strong> Postu
                </div>
            </form>
        </div>
    </div>

    <!-- Data Table Card -->
    <div class="card card-custom border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 60px;">No.</th>
                        <th>Naran Postu</th>
                        <th>Munisípiu</th>
                        <th class="text-center">Total Suku</th>
                        <th class="text-center">Total Kazu</th>
                        <th class="text-center">Status</th>
                        <th>Data Kria</th>
                        <th class="text-end" style="width: 160px;">Asaun</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $idx => $p)
                    <tr>
                        <td class="text-center text-muted small">{{ $items->firstItem() + $idx }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $p->name }}</div>
                        </td>
                        <td>
                            <span class="badge bg-light text-primary border fw-semibold">
                                <i class="bi bi-geo-alt me-1"></i>{{ $p->municipio?->name ?? '-' }}
                            </span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-secondary-subtle text-secondary">{{ $p->sucos_count }}</span>
                        </td>
                        <td class="text-center">
                            <span class="badge bg-primary-subtle text-primary">{{ $p->conflicts_count }}</span>
                        </td>
                        <td class="text-center">
                            @if($p->is_active)
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-check-circle me-1"></i> Ativu
                                </span>
                            @else
                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                    <i class="bi bi-dash-circle me-1"></i> Inativu
                                </span>
                            @endif
                        </td>
                        <td class="small text-muted">
                            {{ $p->created_at ? $p->created_at->format('d/m/Y') : '-' }}
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <form action="{{ route('configurasaun.postos.toggle', $p->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="{{ $p->is_active ? 'Halo Inativu' : 'Halo Ativu' }}">
                                        <i class="bi {{ $p->is_active ? 'bi-toggle-on text-success' : 'bi-toggle-off text-muted' }}"></i>
                                    </button>
                                </form>
                                <button type="button" class="btn btn-outline-primary btn-sm btn-edit" 
                                    data-id="{{ $p->id }}"
                                    data-name="{{ $p->name }}"
                                    data-municipio-id="{{ $p->municipio_id }}"
                                    data-active="{{ $p->is_active ? '1' : '0' }}"
                                    data-bs-toggle="modal" data-bs-target="#editModal" title="Hadia">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <button type="button" class="btn btn-outline-danger btn-sm btn-delete"
                                    data-id="{{ $p->id }}"
                                    data-name="{{ $p->name }}"
                                    data-bs-toggle="modal" data-bs-target="#deleteModal" title="Hamoos">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-2 d-block mb-1"></i>
                            La iha dadus postu ne'ebé hetan.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($items->hasPages())
        <div class="card-footer bg-white p-3 border-top d-flex justify-content-end">
            {{ $items->links('pagination::bootstrap-5') }}
        </div>
        @endif
    </div>
</div>

<!-- Modal Create -->
<div class="modal fade" id="createModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="{{ route('configurasaun.postos.store') }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fs-6 fw-bold">
                    <i class="bi bi-plus-circle me-1"></i> Aumenta Postu Foun
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Hili Munisípiu <span class="text-danger">*</span></label>
                    <select name="municipio_id" class="form-select" required>
                        <option value="">-- Hili Munisípiu --</option>
                        @foreach($municipios as $m)
                            <option value="{{ $m->id }}">{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Naran Postu Administrativu <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required placeholder="Ex: Vera Cruz, Dom Aleixo, Baucau...">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="create_active" checked>
                    <label class="form-check-label small fw-bold" for="create_active">Status Ativu</label>
                </div>
            </div>
            <div class="modal-footer bg-light p-3">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Kansela</button>
                <button type="submit" class="btn btn-primary btn-sm px-3">
                    <i class="bi bi-save me-1"></i> Salva Postu
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div class="modal fade" id="editModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="editForm" method="POST" class="modal-content border-0 shadow">
            @csrf
            @method('PUT')
            <div class="modal-header bg-warning-subtle text-dark border-bottom">
                <h5 class="modal-title fs-6 fw-bold">
                    <i class="bi bi-pencil-square me-1 text-warning"></i> Hadia Postu Administrativu
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Hili Munisípiu <span class="text-danger">*</span></label>
                    <select name="municipio_id" id="edit_municipio_id" class="form-select" required>
                        <option value="">-- Hili Munisípiu --</option>
                        @foreach($municipios as $m)
                            <option value="{{ $m->id }}">{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold">Naran Postu Administrativu <span class="text-danger">*</span></label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="edit_active">
                    <label class="form-check-label small fw-bold" for="edit_active">Status Ativu</label>
                </div>
            </div>
            <div class="modal-footer bg-light p-3">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Kansela</button>
                <button type="submit" class="btn btn-primary btn-sm px-3">
                    <i class="bi bi-check-lg me-1"></i> Atualiza Postu
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Delete -->
<div class="modal fade" id="deleteModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="deleteForm" method="POST" class="modal-content border-0 shadow">
            @csrf
            @method('DELETE')
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title fs-6 fw-bold">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Konfirmasaun Hamoos
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <i class="bi bi-trash text-danger display-4 d-block mb-3"></i>
                <p class="fs-6 fw-medium text-dark mb-1">Desizaun atu hamoos dadus ne'e? Dadus ne'e sei lakon husi konfigurasaun.</p>
                <small class="text-muted d-block mt-2">Postu: <strong id="deleteTargetName"></strong></small>
            </div>
            <div class="modal-footer bg-light p-3 justify-content-center">
                <button type="button" class="btn btn-outline-secondary btn-sm px-3" data-bs-dismiss="modal">Kansela</button>
                <button type="submit" class="btn btn-danger btn-sm px-4">
                    <i class="bi bi-trash me-1"></i> Hamoos Agora
                </button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('.btn-edit').on('click', function() {
            const id = $(this).data('id');
            const name = $(this).data('name');
            const munId = $(this).data('municipio-id');
            const active = $(this).data('active') == '1';

            $('#editForm').attr('action', `/konfigurasaun-dadus/postos/${id}`);
            $('#edit_name').val(name);
            $('#edit_municipio_id').val(munId);
            $('#edit_active').prop('checked', active);
        });

        $('.btn-delete').on('click', function() {
            const id = $(this).data('id');
            const name = $(this).data('name');

            $('#deleteForm').attr('action', `/konfigurasaun-dadus/postos/${id}`);
            $('#deleteTargetName').text(name);
        });
    });
</script>
@endpush
