@extends('layouts.app')

@section('title', 'Hadia Informasaun - Papan Informasaun')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-pencil-square text-warning me-2"></i> Hadia Informasaun
        </h4>
        <p class="text-muted small mb-0">Atualiza dadus anúnsiu: "{{ $notice->title }}".</p>
    </div>
    <a href="{{ route('notices.show', $notice->id) }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kansela & Fila
    </a>
</div>

<div class="card card-custom shadow-sm p-4">
    <form action="{{ route('notices.update', $notice->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-3">
            <!-- 1. Title -->
            <div class="col-12">
                <label class="form-label small fw-bold">Títulu Informasaun / Anúnsiu <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $notice->title) }}" required>
                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <!-- 2. Category & Priority -->
            <div class="col-md-6">
                <label class="form-label small fw-bold">Kategoria Informasaun <span class="text-danger">*</span></label>
                <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id', $notice->category_id) == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-bold">Nivel Importánsia <span class="text-danger">*</span></label>
                <select name="priority" class="form-select @error('priority') is-invalid @enderror" required>
                    <option value="normal" {{ old('priority', $notice->priority) === 'normal' ? 'selected' : '' }}>NORMAL – Informasaun jerál</option>
                    <option value="importante" {{ old('priority', $notice->priority) === 'importante' ? 'selected' : '' }}>IMPORTANTE – Presiza atensaun funsionáriu</option>
                    <option value="urjente" {{ old('priority', $notice->priority) === 'urjente' ? 'selected' : '' }}>URJENTE – Presiza atensaun lalais</option>
                    <option value="kritiku" {{ old('priority', $notice->priority) === 'kritiku' ? 'selected' : '' }}>KRÍTIKU – Asaun imediata no prioridade aas liu</option>
                </select>
                @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <!-- 3. Dates -->
            <div class="col-md-4">
                <label class="form-label small fw-bold">Data & Oras Publikasaun <span class="text-danger">*</span></label>
                <input type="datetime-local" name="published_at" class="form-control form-control-sm @error('published_at') is-invalid @enderror" value="{{ old('published_at', $notice->published_at ? $notice->published_at->format('Y-m-d\TH:i') : '') }}" required>
                @error('published_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-bold">Data Hahú Validade <span class="text-danger">*</span></label>
                <input type="date" name="valid_from" class="form-control form-control-sm @error('valid_from') is-invalid @enderror" value="{{ old('valid_from', $notice->valid_from ? $notice->valid_from->format('Y-m-d') : '') }}" required>
                @error('valid_from') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-bold">Data Remata Validade</label>
                <input type="date" name="valid_until" class="form-control form-control-sm @error('valid_until') is-invalid @enderror" value="{{ old('valid_until', $notice->valid_until ? $notice->valid_until->format('Y-m-d') : '') }}">
                @error('valid_until') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <!-- 4. Summary -->
            <div class="col-12">
                <label class="form-label small fw-bold">Resumu Informasaun (Snippet)</label>
                <textarea name="summary" class="form-control form-control-sm @error('summary') is-invalid @enderror" rows="2">{{ old('summary', $notice->summary) }}</textarea>
                @error('summary') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <!-- 5. Full Content -->
            <div class="col-12">
                <label class="form-label small fw-bold">Konteúdu Kompletu Anúnsiu <span class="text-danger">*</span></label>
                <textarea name="content" class="form-control @error('content') is-invalid @enderror" rows="8" required>{{ old('content', $notice->content) }}</textarea>
                @error('content') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <!-- 6. Media & Attachments -->
            <div class="col-md-6">
                <label class="form-label small fw-bold">Troka Fotografia / Imajen (Opsionál)</label>
                @if($notice->featured_image)
                    <div class="mb-2">
                        <img src="{{ asset('storage/' . $notice->featured_image) }}" class="rounded border" style="height: 60px; object-fit: cover;">
                        <span class="small text-muted ms-2">Imajen ezistente</span>
                    </div>
                @endif
                <input type="file" name="featured_image" class="form-control form-control-sm" accept="image/*">
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-bold">Aumenta Dokumentu Aneksu Foun</label>
                <input type="file" name="attachments[]" class="form-control form-control-sm" multiple>
            </div>

            <!-- 7. Publication Status -->
            <div class="col-12">
                <label class="form-label small fw-bold">Status Publikasaun <span class="text-danger">*</span></label>
                <div class="d-flex gap-4 p-3 bg-light rounded border">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="status" id="status_publika" value="publikadu" {{ old('status', $notice->status) === 'publikadu' ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold text-success" for="status_publika">Publikadu</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="status" id="status_draft" value="rascunhu" {{ old('status', $notice->status) === 'rascunhu' ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold text-secondary" for="status_draft">Rascunhu (Draft)</label>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="status" id="status_arkivadu" value="arkivadu" {{ old('status', $notice->status) === 'arkivadu' ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold text-dark" for="status_arkivadu">Arkivadu</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="border-top pt-3 mt-4 d-flex justify-content-end gap-2">
            <a href="{{ route('notices.show', $notice->id) }}" class="btn btn-secondary btn-sm px-3">Kansela</a>
            <button type="submit" class="btn btn-gov btn-sm px-4 shadow-sm">
                <i class="bi bi-check2-circle me-1"></i> Atualiza Anúnsiu
            </button>
        </div>
    </form>
</div>
@endsection
