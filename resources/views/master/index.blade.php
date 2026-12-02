@extends('layouts.app')

@section('title', 'Master Data')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-database-fill-gear text-warning me-2"></i> Jestaun Master Dadus Sistema
        </h4>
        <p class="text-muted small mb-0">Estrutura administrativa (Munisípiu, Posto, Suku, Aldeia) no kategoria konflitus.</p>
    </div>
</div>

<div class="card card-custom">
    <div class="card-header bg-white border-bottom p-2">
        <ul class="nav nav-tabs nav-tabs-gov border-0" id="masterTab" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" id="regions-tab" data-bs-toggle="tab" data-bs-target="#tab-regions" type="button" role="tab">
                    <i class="bi bi-geo-alt me-1"></i> Estrutura Wilayah (Munisípiu, Posto, Suku, Aldeia)
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="types-tab" data-bs-toggle="tab" data-bs-target="#tab-types" type="button" role="tab">
                    <i class="bi bi-tags me-1"></i> Tipu & Nivel Konflitu
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="causes-tab" data-bs-toggle="tab" data-bs-target="#tab-causes" type="button" role="tab">
                    <i class="bi bi-diagram-2 me-1"></i> Abut & Konsekuénsia
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="crimes-tab" data-bs-toggle="tab" data-bs-target="#tab-crimes" type="button" role="tab">
                    <i class="bi bi-shield-x me-1"></i> Tipu Krime
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="disputants-tab" data-bs-toggle="tab" data-bs-target="#tab-disputants" type="button" role="tab">
                    <i class="bi bi-people me-1"></i> Okupasaun & Vulnerabilidade
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" id="statuses-tab" data-bs-toggle="tab" data-bs-target="#tab-statuses" type="button" role="tab">
                    <i class="bi bi-check2-circle me-1"></i> Status Konflitu
                </button>
            </li>
        </ul>
    </div>

    <div class="card-body p-4">
        <div class="tab-content" id="masterTabContent">
            
            <!-- TAB 1: REGIONS -->
            <div class="tab-pane fade show active" id="tab-regions" role="tabpanel">
                <div class="row g-4">
                    <div class="col-md-5">
                        <h6 class="fw-bold text-primary mb-2 border-bottom pb-2">
                            14 Munisípiu Nasionál (MUNISPIIO.xlsx)
                        </h6>
                        <div class="table-responsive" style="max-height: 480px;">
                            <table class="table table-sm table-hover align-middle small mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>No</th>
                                        <th>Munisípiu</th>
                                        <th>Kódigu</th>
                                        <th>Posto</th>
                                        <th>Kazu</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($municipios as $idx => $m)
                                    <tr>
                                        <td>{{ $idx + 1 }}</td>
                                        <td class="fw-bold">{{ $m->name }}</td>
                                        <td><code>{{ $m->code }}</code></td>
                                        <td><span class="badge bg-light text-dark border">{{ $m->postos_count }}</span></td>
                                        <td><span class="badge bg-primary-subtle text-primary">{{ $m->conflicts_count }}</span></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="col-md-7">
                        <h6 class="fw-bold text-primary mb-2 border-bottom pb-2">
                            Postos Administrativus (kabupatenkota.csv)
                        </h6>
                        <div class="table-responsive" style="max-height: 480px;">
                            <table class="table table-sm table-hover align-middle small mb-0">
                                <thead class="table-light sticky-top">
                                    <tr>
                                        <th>No</th>
                                        <th>Posto</th>
                                        <th>Munisípiu</th>
                                        <th>Filter Kobo</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($postos as $idx => $p)
                                    <tr>
                                        <td>{{ $postos->firstItem() + $idx }}</td>
                                        <td class="fw-semibold">{{ $p->name }}</td>
                                        <td>{{ $p->municipio?->name ?? $p->filter_provinsi }}</td>
                                        <td><small class="text-muted">{{ $p->filter_provinsi }}</small></td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-2">{{ $postos->links('pagination::bootstrap-5') }}</div>
                    </div>
                </div>
            </div>

            <!-- TAB 2: TIPU & NIVEL -->
            <div class="tab-pane fade" id="tab-types" role="tabpanel">
                <div class="row g-4">
                    <div class="col-md-7">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <h6 class="fw-bold text-primary mb-0">Tipu Konflitu (ou03l08)</h6>
                            <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addConflictTypeModal">
                                <i class="bi bi-plus-lg me-1"></i> Aumenta Tipu
                            </button>
                        </div>
                        <ul class="list-group list-group-flush small">
                            @foreach($conflictTypes as $ct)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-tag text-warning me-2"></i> {{ $ct->name }}</span>
                                <span class="badge bg-success-subtle text-success">Ativu</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="col-md-5">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <h6 class="fw-bold text-primary mb-0">Nivel Konflitu (ct13u16)</h6>
                        </div>
                        <ul class="list-group list-group-flush small">
                            @foreach($conflictLevels as $cl)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-layers text-info me-2"></i> {{ $cl->name }}</span>
                                <span class="badge {{ $cl->badge_class }}">{{ $cl->name }}</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <!-- TAB 3: CAUSES & CONSEQUENCES -->
            <div class="tab-pane fade" id="tab-causes" role="tabpanel">
                <div class="row g-4">
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <h6 class="fw-bold text-primary mb-0">Abut Konflitu / Causa Raiz (nq5aq00)</h6>
                            <button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addCauseModal">
                                <i class="bi bi-plus-lg me-1"></i> Aumenta Abut
                            </button>
                        </div>
                        <ul class="list-group list-group-flush small" style="max-height: 400px; overflow-y:auto;">
                            @foreach($conflictCauses as $cc)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ $cc->name }}</span>
                                <span class="badge bg-light text-muted border">Kategoria</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <h6 class="fw-bold text-primary mb-0">Konsekuénsia Konflitu</h6>
                        </div>
                        <ul class="list-group list-group-flush small" style="max-height: 400px; overflow-y:auto;">
                            @foreach($conflictConsequences as $cq)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span>{{ $cq->name }}</span>
                                <span class="badge bg-light text-muted border">Kategoria</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <!-- TAB 4: CRIMES -->
            <div class="tab-pane fade" id="tab-crimes" role="tabpanel">
                <div class="row g-4">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary mb-2 border-bottom pb-2">Krime Públiku (qr79t98)</h6>
                        <ul class="list-group list-group-flush small">
                            @foreach($crimeTypes->where('category', 'Publiku') as $cr)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-shield-slash text-danger me-2"></i> {{ $cr->name }}</span>
                                <span class="badge bg-danger-subtle text-danger">Públiku</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary mb-2 border-bottom pb-2">Krime Semi-Públiku (lp1ik42)</h6>
                        <ul class="list-group list-group-flush small">
                            @foreach($crimeTypes->where('category', 'Semi Publiku') as $cr)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <span><i class="bi bi-exclamation-triangle text-warning me-2"></i> {{ $cr->name }}</span>
                                <span class="badge bg-warning-subtle text-warning">Semi-Públiku</span>
                            </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <!-- TAB 5: OCCUPATION & VULNERABILITY -->
            <div class="tab-pane fade" id="tab-disputants" role="tabpanel">
                <div class="row g-4">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary mb-2 border-bottom pb-2">Okupasaun (ho4yg74)</h6>
                        <ul class="list-group list-group-flush small">
                            @foreach($occupations as $occ)
                            <li class="list-group-item">{{ $occ->name }}</li>
                            @endforeach
                        </ul>
                    </div>

                    <div class="col-md-6">
                        <h6 class="fw-bold text-primary mb-2 border-bottom pb-2">Vulnerabilidade (ei9gu26)</h6>
                        <ul class="list-group list-group-flush small">
                            @foreach($vulnerabilities as $vul)
                            <li class="list-group-item">{{ $vul->name }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>

            <!-- TAB 6: STATUSES -->
            <div class="tab-pane fade" id="tab-statuses" role="tabpanel">
                <h6 class="fw-bold text-primary mb-3 border-bottom pb-2">Konfigurasaun Status Konflitu & Kór Marker</h6>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered small align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Status</th>
                                <th>Badge UI</th>
                                <th>Kór Marker Mapa</th>
                                <th>Deskrisaun</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($statuses as $st)
                            <tr>
                                <td class="fw-bold">{{ $st->name }}</td>
                                <td><span class="badge {{ $st->badge_class }}">{{ $st->name }}</span></td>
                                <td>
                                    <span class="d-inline-block rounded-circle me-1 border" style="width:14px; height:14px; background:{{ $st->marker_color }};"></span>
                                    <code>{{ $st->marker_color }}</code>
                                </td>
                                <td>{{ $st->description ?? '-' }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</div>

<!-- Modal Aumenta Tipu Konflitu -->
<div class="modal fade" id="addConflictTypeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('master.items.store', 'conflict_type') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Aumenta Tipu Konflitu Foun</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Naran Tipu Konflitu</label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Ez: Disputa Fonte Água" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Kansela</button>
                    <button type="submit" class="btn btn-gov btn-sm">Salva Kategoria</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Aumenta Abut Konflitu -->
<div class="modal fade" id="addCauseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form action="{{ route('master.items.store', 'conflict_cause') }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Aumenta Abut Konflitu Foun</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body p-3">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Naran Abut Konflitu</label>
                        <input type="text" name="name" class="form-control form-control-sm" placeholder="Ez: Disputa Estrada Komunitária" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Kansela</button>
                    <button type="submit" class="btn btn-gov btn-sm">Salva</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
