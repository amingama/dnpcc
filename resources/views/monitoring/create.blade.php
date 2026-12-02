@extends('layouts.app')

@section('title', 'Rejistu Monitorizasaun Kampu')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-eye-fill text-warning me-2"></i> Rejistu Vizita Monitorizasaun Kampu
        </h4>
        <p class="text-muted small mb-0">Hatama rezultadu vizita akompanhamentu ba kazu konflitu komunitária.</p>
    </div>
    <a href="{{ route('monitoring.index') }}" class="btn btn-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Fila ba Lista
    </a>
</div>

<div class="card card-custom">
    <div class="card-body p-4">
        <form action="{{ route('monitoring.store') }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small fw-bold">Hili Kazu Konflitu <span class="text-danger">*</span></label>
                    <select name="conflict_case_id" class="form-select form-select-sm" required>
                        <option value="">-- Hili Kazu --</option>
                        @foreach($cases as $c)
                            <option value="{{ $c->id }}" {{ (old('conflict_case_id', $selectedCaseId) == $c->id) ? 'selected' : '' }}>
                                {{ $c->case_number }} - {{ $c->municipio_name }} ({{ $c->status }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Data Vizita Kampu <span class="text-danger">*</span></label>
                    <input type="date" name="visit_date" class="form-control form-control-sm" value="{{ old('visit_date', date('Y-m-d')) }}" required>
                </div>

                <div class="col-md-3">
                    <label class="form-label small fw-bold">Status Avaliasaun Foun <span class="text-danger">*</span></label>
                    <select name="monitoring_status" class="form-select form-select-sm" required>
                        <option value="Ativu">Ativu</option>
                        <option value="Iha Prosesu">Iha Prosesu</option>
                        <option value="Rezolvidu" selected>Rezolvidu</option>
                        <option value="Arkivadu">Arkivadu</option>
                    </select>
                </div>

                <div class="col-12">
                    <label class="form-label small fw-bold">Rezultadu Vizita Kampu <span class="text-danger">*</span></label>
                    <textarea name="field_findings" rows="4" class="form-control form-control-sm" placeholder="Hakerek observasaun terenu, situasaun pás komunitária, no relasaun entre parte sira..." required>{{ old('field_findings') }}</textarea>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-bold">Cumprimentu Akordu</label>
                    <select name="agreement_compliance" class="form-select form-select-sm">
                        <option value="Cumpridu">Cumpridu Ho Di'ak</option>
                        <option value="Cumpridu Balun">Cumpridu Balun (Parsiál)</option>
                        <option value="Violasaun">Iha Violasaun Akordu</option>
                        <option value="Seidauk Iha Akordu">Seidauk Iha Akordu</option>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-bold">Dokumentasaun Evidénsia (PDF/Imajen)</label>
                    <input type="file" name="documentation_file" class="form-control form-control-sm" accept=".pdf,.doc,.docx,.jpg,.png">
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-bold">Nota Violasaun (Karik Iha)</label>
                    <textarea name="violation_notes" rows="2" class="form-control form-control-sm" placeholder="Esplika karik parte ruma la kumpre akordu...">{{ old('violation_notes') }}</textarea>
                </div>

                <div class="col-md-6">
                    <label class="form-label small fw-bold">Razaun Kazu Seidauk Rezolve (Karik Iha)</label>
                    <textarea name="unresolved_reasons" rows="2" class="form-control form-control-sm" placeholder="Esplika dezafiu sira ne'ebé kazu infrenta...">{{ old('unresolved_reasons') }}</textarea>
                </div>

                <div class="col-12 mt-4 pt-3 border-top d-flex justify-content-end gap-2">
                    <a href="{{ route('monitoring.index') }}" class="btn btn-secondary btn-sm">Kansela</a>
                    <button type="submit" class="btn btn-gov btn-sm px-4">
                        <i class="bi bi-check-lg me-1"></i> Salva Rezultadu Monitorizasaun
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
@endsection
