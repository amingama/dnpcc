@extends('layouts.app')

@section('title', 'Hadia Utilizador ' . $user->name)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-pencil-square text-warning me-2"></i> Hadia Utilizador: {{ $user->name }}
        </h4>
        <p class="text-muted small mb-0">Atualiza informasaun konta utilizador, papél, munisípiu no postu administrativu.</p>
    </div>
    <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Fila ba Lista
    </a>
</div>

<div class="card card-custom">
    <div class="card-body p-4">
        <form action="{{ route('users.update', $user->id) }}" method="POST">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Naran Kompletu <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name', $user->name) }}" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Username <span class="text-danger">*</span></label>
                    <input type="text" name="username" class="form-control form-control-sm" value="{{ old('username', $user->username) }}" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email', $user->email) }}" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Papél (Role) <span class="text-danger">*</span></label>
                    <select name="role_id" class="form-select form-select-sm" required>
                        @foreach($roles as $r)
                            <option value="{{ $r->id }}" {{ old('role_id', $user->role_id) == $r->id ? 'selected' : '' }}>{{ $r->display_name }} ({{ $r->name }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Munisípiu</label>
                    <select name="municipio_id" id="municipio_id" class="form-select form-select-sm">
                        <option value="">-- Nasionál (Hotu) --</option>
                        @foreach($municipios as $m)
                            <option value="{{ $m->id }}" {{ old('municipio_id', $user->municipio_id) == $m->id ? 'selected' : '' }}>{{ $m->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Posto</label>
                    <select name="posto_id" id="posto_id" class="form-select form-select-sm" {{ old('municipio_id', $user->municipio_id) ? '' : 'disabled' }}>
                        <option value="">-- Hili Posto --</option>
                        @if(isset($postos))
                            @foreach($postos as $p)
                                <option value="{{ $p->id }}" {{ old('posto_id', $user->posto_id) == $p->id ? 'selected' : '' }}>{{ $p->name }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Telefone</label>
                    <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone', $user->phone) }}">
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-bold">Password Foun (Mamuk se lakohi troka)</label>
                    <input type="password" name="password" class="form-control form-control-sm" placeholder="Husik mamuk se la troka">
                </div>

                <div class="col-md-6 d-flex align-items-center mt-4">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_active" value="1" id="is_active" {{ $user->is_active ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold small" for="is_active">Konta Ativu</label>
                    </div>
                </div>

                <div class="col-12 mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                    <a href="{{ route('users.index') }}" class="btn btn-secondary btn-sm">Kansela</a>
                    <button type="submit" class="btn btn-gov btn-sm px-4">
                        <i class="bi bi-check-lg me-1"></i> Atualiza Utilizador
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

        // On change Munisipiu -> reset & reload Posto
        munSelect.on('change', function() {
            const munId = $(this).val();
            if (!munId) {
                postoSelect.html('<option value="">-- Hili Posto --</option>').prop('disabled', true).val('');
            } else {
                fetchPostos(munId, null);
            }
        });

        // If munisipiu has value on page load but posto is not loaded
        const currentMun = munSelect.val();
        const currentPosto = "{{ old('posto_id', $user->posto_id) }}";
        if (currentMun && (!postoSelect.children('option').length || postoSelect.children('option').length <= 1)) {
            fetchPostos(currentMun, currentPosto);
        }
    });
</script>
@endpush
