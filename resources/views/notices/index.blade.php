@extends('layouts.app')

@section('title', __('notices.title') . ' - SIKK DNPCC')

@push('styles')
<style>
    .notice-card {
        border-radius: 12px;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
        border: 1px solid #e2e8f0;
        background: #ffffff;
        overflow: hidden;
        display: flex;
        flex-direction: column;
        height: 100%;
    }
    .notice-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 24px rgba(14, 34, 56, 0.08);
    }
    .badge-pulse {
        animation: pulseAnimation 1.6s infinite;
    }
    @keyframes pulseAnimation {
        0% { transform: scale(0.96); opacity: 0.9; }
        50% { transform: scale(1.05); opacity: 1; }
        100% { transform: scale(0.96); opacity: 0.9; }
    }
    .notice-img-banner {
        height: 160px;
        width: 100%;
        object-fit: cover;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-megaphone-fill text-warning me-2"></i> {{ __('notices.title') }}
        </h4>
        <p class="text-muted small mb-0">
            {{ __('notices.subtitle') }}
        </p>
    </div>
    <div class="d-flex gap-2">
        @if($canCreate)
        <a href="{{ route('notices.create') }}" class="btn btn-gov btn-sm shadow-sm">
            <i class="bi bi-plus-circle me-1"></i> {{ __('notices.create') }}
        </a>
        @endif
        <a href="{{ route('dashboard') }}" class="btn btn-light btn-sm border shadow-sm">
            <i class="bi bi-speedometer2 me-1"></i> {{ __('menu.dashboard') }}
        </a>
    </div>
</div>

<!-- Summary Statistics Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 h-100 border-start border-4 border-primary">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-bold">Informasaun Válidu</div>
                    <div class="fs-4 fw-bold text-dark">{{ $totalValid }}</div>
                </div>
                <div class="rounded-circle bg-primary-subtle p-3 text-primary">
                    <i class="bi bi-file-earmark-check fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 h-100 border-start border-4 border-warning">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-bold">Urjente & Krítiku</div>
                    <div class="fs-4 fw-bold text-danger">{{ $totalUrgent }}</div>
                </div>
                <div class="rounded-circle bg-warning-subtle p-3 text-warning">
                    <i class="bi bi-exclamation-octagon-fill fs-4 text-warning"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 h-100 border-start border-4 border-success">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-bold">Seidauk Lee</div>
                    <div class="fs-4 fw-bold text-success">{{ $unreadCount }}</div>
                </div>
                <div class="rounded-circle bg-success-subtle p-3 text-success">
                    <i class="bi bi-bell-fill fs-4"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card card-custom p-3 h-100 border-start border-4 border-secondary">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="text-muted small fw-bold">Arkivu & Pasadu</div>
                    <div class="fs-4 fw-bold text-secondary">{{ $totalExpired }}</div>
                </div>
                <div class="rounded-circle bg-secondary-subtle p-3 text-secondary">
                    <i class="bi bi-archive-fill fs-4"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Tabs & Search Filter Card -->
<div class="card card-custom mb-4">
    <div class="card-body p-3">
        <!-- Tabs Navigation -->
        <ul class="nav nav-pills gap-1 mb-3 pb-2 border-bottom">
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $tab === 'valid' ? 'active bg-navy' : 'text-dark' }}" style="font-size:0.85rem;" href="{{ route('notices.index', array_merge(request()->query(), ['tab' => 'valid'])) }}">
                    <i class="bi bi-check2-circle me-1"></i> Informasaun Válidu
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $tab === 'urgent' ? 'active bg-danger text-white' : 'text-danger' }}" style="font-size:0.85rem;" href="{{ route('notices.index', array_merge(request()->query(), ['tab' => 'urgent'])) }}">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i> Urjente & Krítiku
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $tab === 'all' ? 'active bg-secondary text-white' : 'text-dark' }}" style="font-size:0.85rem;" href="{{ route('notices.index', array_merge(request()->query(), ['tab' => 'all'])) }}">
                    <i class="bi bi-collection me-1"></i> Publikadu Hotu
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $tab === 'expired' ? 'active bg-secondary text-white' : 'text-dark' }}" style="font-size:0.85rem;" href="{{ route('notices.index', array_merge(request()->query(), ['tab' => 'expired'])) }}">
                    <i class="bi bi-clock-history me-1"></i> Validade Remata (Arkivu)
                </a>
            </li>
            @if(auth()->user()->isSuperAdmin() || auth()->user()->isAdmin())
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $tab === 'pending' ? 'active bg-warning text-dark' : 'text-warning' }}" style="font-size:0.85rem;" href="{{ route('notices.index', array_merge(request()->query(), ['tab' => 'pending'])) }}">
                    <i class="bi bi-hourglass-split me-1"></i> Hein Aprovasaun ({{ $pendingCount }})
                </a>
            </li>
            @endif
            <li class="nav-item">
                <a class="nav-link py-1 px-3 {{ $tab === 'draft' ? 'active bg-dark text-white' : 'text-dark' }}" style="font-size:0.85rem;" href="{{ route('notices.index', array_merge(request()->query(), ['tab' => 'draft'])) }}">
                    <i class="bi bi-pencil-square me-1"></i> Rascunhu (Draft)
                </a>
            </li>
        </ul>

        <!-- Filter Form -->
        <form method="GET" action="{{ route('notices.index') }}" class="row g-2 align-items-end">
            <input type="hidden" name="tab" value="{{ $tab }}">

            <div class="col-12 col-md-4">
                <label class="form-label small fw-bold mb-1">Buka Títulu ka Konteúdu</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-light"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Hakerek liafuan buka..." value="{{ $search }}">
                </div>
            </div>

            <div class="col-6 col-md-3">
                <label class="form-label small fw-bold mb-1">Kategoria</label>
                <select name="category_id" class="form-select form-select-sm">
                    <option value="">-- Kategoria Hotu --</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ $categoryId == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <label class="form-label small fw-bold mb-1">Nivel Importánsia</label>
                <select name="priority" class="form-select form-select-sm">
                    <option value="">-- Hotu --</option>
                    <option value="kritiku" {{ $priority === 'kritiku' ? 'selected' : '' }}>Krítiku</option>
                    <option value="urjente" {{ $priority === 'urjente' ? 'selected' : '' }}>Urjente</option>
                    <option value="importante" {{ $priority === 'importante' ? 'selected' : '' }}>Importante</option>
                    <option value="normal" {{ $priority === 'normal' ? 'selected' : '' }}>Normal</option>
                </select>
            </div>

            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-funnel-fill me-1"></i> Aplika Filtru
                </button>
                <a href="{{ route('notices.index', ['tab' => $tab]) }}" class="btn btn-light btn-sm border" title="Hamoos Filtru">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Notice Cards Grid -->
@if($notices->isEmpty())
    <div class="card card-custom p-5 text-center text-muted">
        <i class="bi bi-megaphone fs-1 text-secondary mb-3"></i>
        <h5 class="fw-bold">La iha anúnsiu hetan</h5>
        <p class="small mb-0">La iha publikasaun ne'ebé tuir filtru ka kategoria ne'ebé ita hili.</p>
    </div>
@else
    <div class="row g-4 mb-4">
        @foreach($notices as $notice)
            @php
                $pBadge = $notice->priority_badge;
                $isRead = $notice->isReadBy(auth()->user());
            @endphp
            <div class="col-12 col-md-6 col-lg-4">
                <div class="notice-card {{ $pBadge['card_border'] }}">
                    <!-- Card Header / Image -->
                    @if($notice->featured_image)
                        <img src="{{ asset('storage/' . $notice->featured_image) }}" class="notice-img-banner" alt="{{ $notice->title }}">
                    @else
                        <div class="p-3 text-white d-flex align-items-center justify-content-between" style="background: {{ $notice->category->color ?? '#0e2238' }};">
                            <div class="d-flex align-items-center gap-2">
                                <i class="bi {{ $notice->category->icon ?? 'bi-info-circle' }} fs-5"></i>
                                <span class="fw-bold small">{{ $notice->category->name }}</span>
                            </div>
                            <span class="badge bg-light text-dark" style="font-size:0.7rem;">
                                {{ $notice->published_at ? $notice->published_at->format('d/m/Y') : '-' }}
                            </span>
                        </div>
                    @endif

                    <div class="p-3 d-flex flex-column flex-grow-1">
                        <!-- Badges Row -->
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <div class="d-flex align-items-center gap-1">
                                <!-- Priority badge -->
                                <span class="badge bg-{{ $pBadge['badge'] }} {{ $pBadge['pulse'] ? 'badge-pulse' : '' }}" style="font-size:0.68rem;">
                                    <i class="bi {{ $pBadge['icon'] }} me-1"></i> {{ $pBadge['label'] }}
                                </span>

                                <!-- New Badge -->
                                @if($notice->isNew())
                                    <span class="badge bg-success" style="font-size:0.68rem;">FOUN</span>
                                @endif

                                <!-- Unread Dot -->
                                @if(!$isRead)
                                    <span class="badge bg-primary" title="Seidauk Lee" style="font-size:0.65rem;"><i class="bi bi-circle-fill"></i> Seidauk Lee</span>
                                @endif
                            </div>

                            @if($notice->valid_until)
                                <small class="text-muted" style="font-size:0.7rem;">
                                    @if($notice->isExpired())
                                        <span class="text-danger fw-bold"><i class="bi bi-x-circle me-1"></i> Remata ona</span>
                                    @elseif($notice->isExpiringSoon())
                                        <span class="text-warning fw-bold"><i class="bi bi-clock-history me-1"></i> Atu remata</span>
                                    @else
                                        Válidu to'o: {{ $notice->valid_until->format('d/m/Y') }}
                                    @endif
                                </small>
                            @endif
                        </div>

                        <!-- Title -->
                        <h6 class="fw-bold mb-2">
                            <a href="{{ route('notices.show', $notice->id) }}" class="text-dark text-decoration-none hover-primary">
                                {{ $notice->title }}
                            </a>
                        </h6>

                        <!-- Summary Snippet -->
                        <p class="text-muted small flex-grow-1 mb-3" style="line-height:1.45; font-size:0.83rem;">
                            {{ Str::limit($notice->summary ?: strip_tags($notice->content), 120) }}
                        </p>

                        <!-- Attachments indicator if present -->
                        @if($notice->attachments->isNotEmpty())
                            <div class="d-flex align-items-center gap-2 mb-3 p-2 bg-light rounded" style="font-size:0.75rem;">
                                <i class="bi bi-paperclip text-primary fs-6"></i>
                                <span class="fw-bold text-dark">{{ $notice->attachments->count() }} Arkivu Aneksu:</span>
                                <span class="text-muted text-truncate">{{ $notice->attachments->first()->file_name }}</span>
                            </div>
                        @endif

                        <!-- Footer Row: Author & Action Button -->
                        <div class="pt-2 border-top d-flex align-items-center justify-content-between mt-auto">
                            <div class="min-w-0 me-2">
                                <div class="fw-bold text-dark text-truncate" style="font-size:0.78rem;">
                                    <i class="bi bi-person me-1 text-secondary"></i>{{ $notice->author_name }}
                                </div>
                                <div class="text-muted text-truncate" style="font-size:0.7rem;">
                                    {{ $notice->author_department ?: 'DNPCC' }}
                                </div>
                            </div>
                            <div class="d-flex gap-1 flex-shrink-0">
                                @if($notice->attachments->isNotEmpty())
                                    <a href="{{ route('notices.attachments.download', $notice->attachments->first()->id) }}" class="btn btn-outline-secondary btn-sm p-1" title="Download Arkivu" style="width:30px; height:30px;" download>
                                        <i class="bi bi-download"></i>
                                    </a>
                                @endif
                                <a href="{{ route('notices.show', $notice->id) }}" class="btn btn-gov btn-sm px-2 py-1" style="font-size:0.78rem;">
                                    Lee Informasaun <i class="bi bi-arrow-right ms-1"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Pagination -->
    <div class="d-flex justify-content-center">
        {{ $notices->links('pagination::bootstrap-5') }}
    </div>
@endif

@endsection
