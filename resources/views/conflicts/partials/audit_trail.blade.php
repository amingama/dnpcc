@php
    $isCreate = !isset($case);

    if ($isCreate) {
        $userAuth = auth()->user();
        $criadorName = $userAuth ? ($userAuth->name ?: $userAuth->username) : 'Sistema';
        $dataRegistu = now('Asia/Dili')->format('d/m/Y');
        $horasRegistu = now('Asia/Dili')->format('H:i:s') . ' OTL';
        $alteraHusi = '-';
        $dataAltera = '-';
        $horasAltera = '-';
    } else {
        $criadorName = $case->creator?->name ?? $case->kobo_submitted_by ?? ($case->creator?->username ?? '-');
        $dataRegistu = $case->created_at 
            ? $case->created_at->setTimezone('Asia/Dili')->format('d/m/Y') 
            : ($case->registration_date ? $case->registration_date->format('d/m/Y') : '-');
        $horasRegistu = $case->created_at 
            ? ($case->created_at->setTimezone('Asia/Dili')->format('H:i:s') . ' OTL') 
            : '-';

        $hasBeenUpdated = $case->updated_by && $case->updated_at && ($case->updated_by != $case->created_by || $case->updated_at->gt($case->created_at));
        
        if ($hasBeenUpdated || $case->updated_by) {
            $alteraHusi = $case->updater?->name ?? ($case->updater?->username ?? ($case->updated_by ? 'Utilizador' : '-'));
            $dataAltera = $case->updated_at ? $case->updated_at->setTimezone('Asia/Dili')->format('d/m/Y') : '-';
            $horasAltera = $case->updated_at ? ($case->updated_at->setTimezone('Asia/Dili')->format('H:i:s') . ' OTL') : '-';
        } else {
            $alteraHusi = '-';
            $dataAltera = '-';
            $horasAltera = '-';
        }
    }
@endphp

<!-- AUDIT TRAIL / LOCK PANEL -->
<div class="card border-0 shadow-sm rounded-3 mb-4" style="background-color: #f8fafc; border-left: 5px solid #00bcd4 !important;">
    <div class="card-body p-3 p-md-4">
        <div class="d-flex align-items-center gap-2 mb-1">
            <i class="bi bi-shield-lock-fill text-info fs-5"></i>
            <h6 class="fw-bold mb-0" style="color: #0f172a; letter-spacing: 0.3px;">
                AUDIT TRAIL - SEGURANSA & ISTÓRIKU DADUS
            </h6>
        </div>
        <p class="text-muted small mb-3">
            Kampu sira-ne'e protejidu (Disabled / Read-Only) hodi hatudu sé mak rejista foun no sé mak ikus liu halo alterasaun.
        </p>

        <div class="row g-3">
            <!-- Baris Pertama – Informasaun Rejistu -->
            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold text-secondary mb-1">
                    <i class="bi bi-person-fill text-primary me-1"></i> Criador (Rejistadu Husi)
                </label>
                <input type="text" class="form-control form-control-sm bg-white" value="{{ $criadorName }}" disabled readonly style="cursor: not-allowed; font-weight: 500;">
                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Naran utilizador ne'ebé kria dadus</small>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold text-secondary mb-1">
                    <i class="bi bi-calendar-event-fill text-primary me-1"></i> Data Registu
                </label>
                <input type="text" class="form-control form-control-sm bg-white" value="{{ $dataRegistu }}" disabled readonly style="cursor: not-allowed; font-weight: 500;">
                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Data kazu rejistadu iha sistema</small>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold text-secondary mb-1">
                    <i class="bi bi-clock-history text-primary me-1"></i> Horas Registu
                </label>
                <input type="text" class="form-control form-control-sm bg-white" value="{{ $horasRegistu }}" disabled readonly style="cursor: not-allowed; font-weight: 500;">
                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Oras rejistu tuir fusu oráriu OTL</small>
            </div>

            <!-- Baris Kedua – Informasaun Atualizasaun -->
            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold text-secondary mb-1">
                    <i class="bi bi-person-check-fill text-success me-1"></i> Altera Husi (Últimu Atualiza)
                </label>
                <input type="text" class="form-control form-control-sm bg-white" value="{{ $alteraHusi }}" disabled readonly style="cursor: not-allowed; font-weight: 500;">
                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Naran utilizador ne'ebé ikus liu hadia</small>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold text-secondary mb-1">
                    <i class="bi bi-calendar-check-fill text-success me-1"></i> Data Altera
                </label>
                <input type="text" class="form-control form-control-sm bg-white" value="{{ $dataAltera }}" disabled readonly style="cursor: not-allowed; font-weight: 500;">
                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Data ikus liu halo alterasaun</small>
            </div>

            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold text-secondary mb-1">
                    <i class="bi bi-clock-fill text-success me-1"></i> Horas Altera
                </label>
                <input type="text" class="form-control form-control-sm bg-white" value="{{ $horasAltera }}" disabled readonly style="cursor: not-allowed; font-weight: 500;">
                <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">Oras alterasaun ikus tuir OTL</small>
            </div>
        </div>
    </div>
</div>
