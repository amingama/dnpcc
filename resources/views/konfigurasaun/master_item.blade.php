@extends('layouts.app')

@section('title', 'Konfigurasaun ' . $cfg['title'] . ' - SIKK DNPCC')

@section('content')
<div class="container-fluid px-0">
    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}" class="text-decoration-none">Dashboard</a></li>
                    <li class="breadcrumb-item"><span class="text-muted">Konfigurasaun Dadus</span></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ $cfg['title'] }}</li>
                </ol>
            </nav>
            <h4 class="fw-bold mb-0 text-dark">
                <i class="bi {{ $cfg['icon'] ?? 'bi-gear' }} text-primary me-2"></i> Konfigurasaun {{ $cfg['title'] }}
            </h4>
            <p class="text-muted small mb-0">{{ $cfg['description'] }}</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-primary btn-sm px-3 shadow-sm" data-bs-toggle="modal" data-bs-target="#createModal">
                <i class="bi bi-plus-lg me-1"></i> Aumenta Dadus Foun
            </button>
        </div>
    </div>

    <!-- Quick Switcher Dropdown & Search Card -->
    <div class="card card-custom border-0 shadow-sm mb-4">
        <div class="card-body p-3">
            <div class="row g-2 align-items-center">
                <div class="col-md-4">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light text-muted small"><i class="bi bi-list-ul me-1"></i> Kategoria</span>
                        <select class="form-select form-select-sm" onchange="if(this.value) window.location.href=this.value;">
                            @foreach($allMasterTypes as $k => $info)
                                <option value="{{ route('configurasaun.master.index', $k) }}" {{ $k === $key ? 'selected' : '' }}>
                                    {{ $info['title'] }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-5">
                    <form action="{{ route('configurasaun.master.index', $key) }}" method="GET" class="d-flex gap-2">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                            <input type="text" name="q" class="form-control" placeholder="Buka tuir naran dadus..." value="{{ request('q') }}">
                        </div>
                        <button type="submit" class="btn btn-primary btn-sm px-3">
                            <i class="bi bi-funnel"></i>
                        </button>
                        @if(request('q'))
                            <a href="{{ route('configurasaun.master.index', $key) }}" class="btn btn-outline-secondary btn-sm">
                                <i class="bi bi-x-circle"></i>
                            </a>
                        @endif
                    </form>
                </div>

                <div class="col-auto ms-auto text-muted small">
                    Total: <strong class="text-dark">{{ $items->total() }}</strong> Dadus
                </div>
            </div>
        </div>
    </div>

    <!-- Data Table Card -->
    <div class="card card-custom border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width: 60px;">No.</th>
                        <th>Naran Dadus</th>
                        <th class="text-center" style="width: 140px;">Status</th>
                        <th style="width: 150px;">Data Kria</th>
                        <th class="text-end" style="width: 160px;">Asaun</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($items as $idx => $item)
                    <tr>
                        <td class="text-center text-muted small">{{ $items->firstItem() + $idx }}</td>
                        <td>
                            <div class="fw-bold text-dark">{{ $item->name }}</div>
                        </td>
                        <td class="text-center">
                            @if($item->is_active)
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
                            {{ $item->created_at ? $item->created_at->format('d/m/Y') : '-' }}
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <!-- Toggle Active -->
                                <form action="{{ route('configurasaun.master.toggle', [$key, $item->id]) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-secondary btn-sm" title="{{ $item->is_active ? 'Halo Inativu' : 'Halo Ativu' }}">
                                        <i class="bi {{ $item->is_active ? 'bi-toggle-on text-success' : 'bi-toggle-off text-muted' }}"></i>
                                    </button>
                                </form>
                                <!-- Edit Button -->
                                <button type="button" class="btn btn-outline-primary btn-sm btn-edit" 
                                    data-id="{{ $item->id }}"
                                    data-name="{{ $item->name }}"
                                    data-active="{{ $item->is_active ? '1' : '0' }}"
                                    data-bs-toggle="modal" data-bs-target="#editModal" title="Hadia">
                                    <i class="bi bi-pencil-square"></i>
                                </button>
                                <!-- Delete Button -->
                                <button type="button" class="btn btn-outline-danger btn-sm btn-delete"
                                    data-id="{{ $item->id }}"
                                    data-name="{{ $item->name }}"
                                    data-bs-toggle="modal" data-bs-target="#deleteModal" title="Hamoos">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="text-center text-muted py-4">
                            <i class="bi bi-inbox fs-2 d-block mb-1"></i>
                            La iha dadus ne'ebé hetan iha kategoria ida ne'e.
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
        <form action="{{ route('configurasaun.master.store', $key) }}" method="POST" class="modal-content border-0 shadow">
            @csrf
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fs-6 fw-bold">
                    <i class="bi bi-plus-circle me-1"></i> Aumenta Dadus Foun ({{ $cfg['title'] }})
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Naran Dadus <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" required placeholder="Hakerek naran opsaun foun...">
                </div>
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" value="1" id="create_active" checked>
                    <label class="form-check-label small fw-bold" for="create_active">Status Ativu</label>
                </div>
            </div>
            <div class="modal-footer bg-light p-3">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Kansela</button>
                <button type="submit" class="btn btn-primary btn-sm px-3">
                    <i class="bi bi-save me-1"></i> Salva Dadus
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
                    <i class="bi bi-pencil-square me-1 text-warning"></i> Hadia Dadus ({{ $cfg['title'] }})
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold">Naran Dadus <span class="text-danger">*</span></label>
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
                    <i class="bi bi-check-lg me-1"></i> Atualiza Dadus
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
                <small class="text-muted d-block mt-2">Item: <strong id="deleteTargetName"></strong></small>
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
        const masterKey = "{{ $key }}";

        $('.btn-edit').on('click', function() {
            const id = $(this).data('id');
            const name = $(this).data('name');
            const active = $(this).data('active') == '1';

            $('#editForm').attr('action', `/konfigurasaun-dadus/master/${masterKey}/${id}`);
            $('#edit_name').val(name);
            $('#edit_active').prop('checked', active);
        });

        $('.btn-delete').on('click', function() {
            const id = $(this).data('id');
            const name = $(this).data('name');

            $('#deleteForm').attr('action', `/konfigurasaun-dadus/master/${masterKey}/${id}`);
            $('#deleteTargetName').text(name);
        });
    });
</script>
@endpush
