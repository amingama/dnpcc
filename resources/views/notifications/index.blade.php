@extends('layouts.app')

@section('title', 'Sentru Notifikasaun')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-bell-fill text-warning me-2"></i> Sentru Notifikasaun Sistema
        </h4>
        <p class="text-muted small mb-0">Avizu kazu foun, desizaun mediasaun, no atividade sira iha sistema.</p>
    </div>
    <form action="{{ route('notifications.mark-read') }}" method="POST">
        @csrf
        <button type="submit" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-check2-all me-1"></i> Marka Lee Hotu
        </button>
    </form>
</div>

<div class="card card-custom">
    <div class="list-group list-group-flush">
        @forelse($notifications as $n)
        <a href="{{ $n->url ?: '#' }}" class="list-group-item list-group-item-action p-3 {{ !$n->is_read ? 'bg-light' : '' }}">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <span class="fw-bold text-primary">{{ $n->title }}</span>
                <small class="text-muted">{{ $n->created_at->diffForHumans() }}</small>
            </div>
            <p class="mb-0 small text-muted">{{ $n->message }}</p>
        </a>
        @empty
        <div class="p-5 text-center text-muted">
            <i class="bi bi-bell-slash fs-1 d-block mb-2 text-secondary"></i>
            La iha notifikasaun ba momentu ne'e.
        </div>
        @endforelse
    </div>

    @if($notifications->hasPages())
    <div class="card-footer bg-white border-top py-2 px-3">
        {{ $notifications->links('pagination::bootstrap-5') }}
    </div>
    @endif
</div>
@endsection
