@extends('layouts.app')

@section('title', $notice->title . ' - Papan Informasaun')

@section('content')
<div class="mb-3">
    <a href="{{ route('notices.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Fila ba Papan Informasaun
    </a>
</div>

<div class="row g-4">
    <!-- Main Notice Detail Column -->
    <div class="col-lg-8">
        <div class="card card-custom p-4 shadow-sm mb-4">
            <!-- Header Badges -->
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-3 border-bottom">
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <!-- Category Badge -->
                    <span class="badge px-3 py-2 text-white" style="background: {{ $notice->category->color ?? '#0e2238' }}; font-size: 0.8rem;">
                        <i class="bi {{ $notice->category->icon ?? 'bi-info-circle' }} me-1"></i> {{ $notice->category->name }}
                    </span>

                    <!-- Priority Badge -->
                    @php $pBadge = $notice->priority_badge; @endphp
                    <span class="badge bg-{{ $pBadge['badge'] }} px-3 py-2" style="font-size: 0.8rem;">
                        <i class="bi {{ $pBadge['icon'] }} me-1"></i> {{ $pBadge['label'] }}
                    </span>

                    <!-- Status Badge if not published -->
                    @if($notice->status !== 'publikadu')
                        <span class="badge bg-{{ $notice->status_badge['badge'] }} px-3 py-2" style="font-size: 0.8rem;">
                            {{ $notice->status_badge['label'] }}
                        </span>
                    @endif
                </div>

                <div class="text-muted small">
                    <i class="bi bi-eye me-1"></i> {{ $notice->views_count }} visualizasaun
                </div>
            </div>

            <!-- Notice Title -->
            <h3 class="fw-bold mb-3" style="color: var(--primary-navy); line-height: 1.35;">
                {{ $notice->title }}
            </h3>

            <!-- Publication & Author Metadata Box -->
            <div class="bg-light rounded p-3 mb-4 border d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width: 44px; height: 44px; font-size: 16px;">
                        {{ strtoupper(substr($notice->author_name, 0, 1)) }}
                    </div>
                    <div>
                        <div class="fw-bold text-dark">{{ $notice->author_name }}</div>
                        <div class="text-muted small">{{ $notice->author_position }} • {{ $notice->author_department }}</div>
                    </div>
                </div>

                <div class="text-end small">
                    <div>
                        <i class="bi bi-calendar3 me-1 text-primary"></i> 
                        <strong>Data Publikasaun:</strong> {{ $notice->published_at ? $notice->published_at->format('d/m/Y H:i') . ' OTL' : '-' }}
                    </div>
                    @if($notice->valid_until)
                    <div class="mt-1">
                        <i class="bi bi-clock-history me-1 text-warning"></i> 
                        <strong>Períodu Validade:</strong> {{ $notice->valid_from ? $notice->valid_from->format('d/m/Y') : '' }} to'o {{ $notice->valid_until->format('d/m/Y') }}
                    </div>
                    @endif
                </div>
            </div>

            <!-- Approval Banner if pending -->
            @if($notice->status === 'hein_aprovasaun')
                <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center justify-content-between p-3 mb-4">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-hourglass-split fs-4 text-warning"></i>
                        <div>
                            <div class="fw-bold">Informasaun ne'e hein hela aprovasaun</div>
                            <div class="small">Seidauk publika ba públiku to'o hetan konfirmasaun husi Lideransa.</div>
                        </div>
                    </div>
                    @if($canApprove)
                    <form action="{{ route('notices.approve', $notice->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-success btn-sm px-3" onclick="return confirm('Ita-boot hakarak aprova no publika anúnsiu ida-ne\'e?')">
                            <i class="bi bi-check2-circle me-1"></i> Aprova & Publika Agora
                        </button>
                    </form>
                    @endif
                </div>
            @endif

            <!-- Featured Image if present -->
            @if($notice->featured_image)
                <div class="mb-4 text-center">
                    <img src="{{ asset('storage/' . $notice->featured_image) }}" class="img-fluid rounded shadow-sm border w-100" style="max-height: 420px; object-fit: cover;" alt="{{ $notice->title }}">
                </div>
            @endif

            <!-- Summary / Lead Paragraph -->
            @if($notice->summary)
                <div class="lead p-3 rounded mb-4" style="background:#f8fafc; border-left: 4px solid var(--accent-gold); font-size: 1.05rem;">
                    {{ $notice->summary }}
                </div>
            @endif

            <!-- Full Content Body -->
            <div class="notice-content mb-4" style="line-height: 1.75; font-size: 0.95rem; color: #1e293b;">
                {!! $notice->content !!}
            </div>

            <!-- Attachments Section -->
            @if($notice->attachments->isNotEmpty())
                <div class="border-top pt-4 mt-2">
                    <h6 class="fw-bold mb-3" style="color: var(--primary-navy);">
                        <i class="bi bi-paperclip me-2 text-primary fs-5"></i> Arkivu & Dokumentu Aneksu ({{ $notice->attachments->count() }})
                    </h6>
                    <div class="row g-2">
                        @foreach($notice->attachments as $att)
                            <div class="col-md-6">
                                <div class="border rounded p-3 bg-light d-flex align-items-center justify-content-between">
                                    <div class="d-flex align-items-center gap-3 min-w-0 me-2">
                                        <i class="{{ $att->file_icon_class }} fs-2"></i>
                                        <div class="min-w-0">
                                            <div class="fw-bold text-dark text-truncate" style="font-size: 0.88rem;">
                                                {{ $att->file_name }}
                                            </div>
                                            <div class="text-muted small">
                                                {{ $att->human_size }} • {{ strtoupper($att->file_type) }}
                                            </div>
                                        </div>
                                    </div>
                                    <div class="d-flex gap-1 flex-shrink-0">
                                        @if($att->is_pdf)
                                        <button class="btn btn-outline-primary btn-sm" onclick="previewPdfModal('{{ route('notices.attachments.download', $att->id) }}?preview=1', '{{ $att->file_name }}')">
                                            <i class="bi bi-eye"></i> Haree
                                        </button>
                                        @endif
                                        <a href="{{ route('notices.attachments.download', $att->id) }}" class="btn btn-primary btn-sm" download>
                                            <i class="bi bi-download"></i> Download
                                        </a>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Action buttons for author / admin -->
            @if($canEdit)
                <div class="border-top pt-3 mt-4 d-flex justify-content-between align-items-center">
                    <div class="text-muted small">
                        Kria iha: {{ $notice->created_at->format('d/m/Y H:i') }}
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route('notices.edit', $notice->id) }}" class="btn btn-warning btn-sm">
                            <i class="bi bi-pencil-square me-1"></i> Hadia Anúnsiu
                        </a>
                        <form action="{{ route('notices.destroy', $notice->id) }}" method="POST" onsubmit="return confirm('Ita-boot hakarak duni atu hamoos anúnsiu ida-ne\'e?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-outline-danger btn-sm">
                                <i class="bi bi-trash3 me-1"></i> Hamoos
                            </button>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <!-- Sidebar Column: Metadata & Related Notices -->
    <div class="col-lg-4">
        <!-- Quick Info Card -->
        <div class="card card-custom p-3 shadow-sm mb-4">
            <h6 class="fw-bold mb-3 border-bottom pb-2" style="color: var(--primary-navy);">
                <i class="bi bi-info-circle-fill text-primary me-2"></i> Informasaun Jerál
            </h6>
            <div class="small">
                <div class="mb-2 d-flex justify-content-between">
                    <span class="text-muted">Kategoria:</span>
                    <strong class="text-end">{{ $notice->category->name }}</strong>
                </div>
                <div class="mb-2 d-flex justify-content-between">
                    <span class="text-muted">Nivel:</span>
                    <span class="badge bg-{{ $pBadge['badge'] }}">{{ $pBadge['label'] }}</span>
                </div>
                <div class="mb-2 d-flex justify-content-between">
                    <span class="text-muted">Status:</span>
                    <span class="badge bg-{{ $notice->status_badge['badge'] }}">{{ $notice->status_badge['label'] }}</span>
                </div>
                <div class="mb-2 d-flex justify-content-between">
                    <span class="text-muted">Departamentu:</span>
                    <strong class="text-end">{{ $notice->author_department ?: 'DNPCC' }}</strong>
                </div>
                @if($notice->approved_by && $notice->approver)
                <div class="mb-2 d-flex justify-content-between">
                    <span class="text-muted">Aprovadu husi:</span>
                    <strong class="text-end">{{ $notice->approver->name }}</strong>
                </div>
                @endif
                <div class="d-flex justify-content-between">
                    <span class="text-muted">Data Remata:</span>
                    <strong class="text-end">{{ $notice->valid_until ? $notice->valid_until->format('d/m/Y') : 'La iha limitasaun' }}</strong>
                </div>
            </div>
        </div>

        <!-- Related Notices -->
        @if($relatedNotices->isNotEmpty())
        <div class="card card-custom p-3 shadow-sm">
            <h6 class="fw-bold mb-3 border-bottom pb-2" style="color: var(--primary-navy);">
                <i class="bi bi-collection-fill text-warning me-2"></i> Anúnsiu Seluk Relevante
            </h6>
            <div class="d-flex flex-column gap-3">
                @foreach($relatedNotices as $rel)
                    <div class="border-bottom pb-2">
                        <div class="d-flex align-items-center gap-1 mb-1">
                            <span class="badge bg-{{ $rel->priority_badge['badge'] }}" style="font-size:0.65rem;">
                                {{ $rel->priority_badge['label'] }}
                            </span>
                            <small class="text-muted ms-auto" style="font-size:0.7rem;">
                                {{ $rel->published_at ? $rel->published_at->format('d/m/Y') : '' }}
                            </small>
                        </div>
                        <a href="{{ route('notices.show', $rel->id) }}" class="text-dark fw-bold text-decoration-none hover-primary small d-block">
                            {{ $rel->title }}
                        </a>
                    </div>
                @endforeach
            </div>
        </div>
        @endif
    </div>
</div>

<!-- PDF Preview Lightbox Modal -->
<div class="modal fade" id="pdfPreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-xl">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-navy text-white" style="background:#0e2238;">
                <h6 class="modal-title fw-bold" id="pdfPreviewModalTitle">Haree Dokumentu</h6>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0" style="height: 80vh;">
                <iframe id="pdfPreviewIframe" src="" width="100%" height="100%" style="border:none;"></iframe>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function previewPdfModal(url, filename) {
        document.getElementById('pdfPreviewModalTitle').innerText = filename;
        document.getElementById('pdfPreviewIframe').src = url;
        new bootstrap.Modal(document.getElementById('pdfPreviewModal')).show();
    }
</script>
@endpush
@endsection
