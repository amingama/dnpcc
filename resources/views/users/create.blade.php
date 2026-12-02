@extends('layouts.app')

@section('title', 'Kria Utilizador Foun')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-person-plus-fill text-warning me-2"></i> Kria Utilizador Foun
        </h4>
        <p class="text-muted small mb-0">Rejistu konta foun ba Superadmin, Admin Munisípiu ka Ofisiál Kampu.</p>
    </div>
    <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Fila ba Lista
    </a>
</div>

<div class="card card-custom">
    <div class="card-body p-4">
        <form action="{{ route('users.store') }}" method="POST">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Naran Kompletu <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name') }}" placeholder="Ez: António da Silva" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control form-control-sm" value="{{ old('username') }}" placeholder="ez: asilva" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email') }}" placeholder="asilva@dnpcc.gov.tl" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Papél / Nivel Asesu (Role) <span class="text-danger">*</span></label>
                    <select name="role_id" class="form-select form-select-sm" required>
                        <option value="">-- Hili Papél --</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->id }}" {{ old('role_id') == $r->id ? 'selected' : '' }}>{{ $r->display_name }} ({{ $r->name }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Munisípiu</label>
                    <select name="municipio_id" id="municipio_id" class="form-select form-select-sm">
                        <option value="">-- Nasionál (Munisípiu Hotu) --</option>
                        @foreach($municipios as $m)
                            <option value="{{ $m->id }}" {{ old('municipio_id') == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Posto</label>
                    <select name="posto_id" id="posto_id" class="form-select form-select-sm" {{ old('municipio_id') ? '' : 'disabled' }}>
                        <option value="">-- Hili Posto --</option>
                        @if(isset($postos))
                            @foreach($postos as $p)
                                <option value="{{ $p->id }}" {{ old('posto_id') == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Telefone</label>
                    <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone') }}" placeholder="+670 77123456">
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-bold">Password Inisiál <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control form-control-sm" placeholder="Mínimu karaktér 6" required>
                </div>

                <div class="col-md-6 d-flex align-items-center mt-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" checked>
                        <label class="form-check-label fw-bold small" for="is_active">Konta Ativu Imediatamente</label>
                    </div>
                </div>

                <div class="col-12 mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                    <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">Kansela</a>
                    <button type="submit" class="btn btn-gov btn-sm px-4">
                        <i class="bi bi-check-lg me-1"></i> Salva Utilizador Foun
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        const routes = {
            postos: "{{ route('api.postos') }}"
        };

        const munSelect = $('#municipio_id');
        const postoSelect = $('#posto_id');

        function fetchPostos(munId, selPosto) {
            postoSelect.html('<option value="">-- Karregando Posto... --</option>').prop('disabled', true);

            if (!munId) {
                postoSelect.html('<option value="">-- Hili Posto --</option>').prop('disabled', true);
                return;
            }

            $.getJSON(routes.postos, { municipio_id: munId })
                .done(function(data) {
                    let html = '<option value="">-- Hili Posto --</option>';
                    if (Array.isArray(data)) {
                        data.forEach(function(p) {
                            const isSel = (selPosto && (selPosto == p.id || selPosto.toString().toLowerCase() === p.name.toString().toLowerCase())) ? 'selected' : '';
                            html += `<option value="${p.id}" ${isSel}>${p.label || p.name}</option>`;
                        });
                    }
                    postoSelect.html(html).prop('disabled', false);
                })
                .fail(function() {
                    postoSelect.html('<option value="">-- Falla karrega Posto --</option>').prop('disabled', false);
                });
        }

        munSelect.on('change', function() {
            const munId = $(this).val();
            if (!munId) {
                postoSelect.html('<option value="">-- Hili Posto --</option>').prop('disabled', true).val('');
            } else {
                fetchPostos(munId, null);
            }
        });

        // Preload if old values exist after validation error
        const initialMun = "{{ old('municipio_id') }}";
        const initialPosto = "{{ old('posto_id') }}";
        if (initialMun) {
            fetchPostos(initialMun, initialPosto);
        }
    });
</script>
@endpush
