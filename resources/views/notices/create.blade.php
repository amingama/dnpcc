@extends('layouts.app')

@section('title', 'Publika Informasaun Foun - Papan Informasaun')

@section('content')
<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-pencil-square text-warning me-2"></i> Formuláriu Publika Informasaun Foun
        </h4>
        <p class="text-muted small mb-0">Hatama dadus anúnsiu, komunikadu, ka avizu institusionál foun ba Papan Informasaun Digital.</p>
    </div>
    <a href="{{ route('notices.index') }}" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i> Kansela & Fila
    </a>
</div>

<div class="card card-custom shadow-sm p-4">
    <form action="{{ route('notices.store') }}" method="POST" enctype="multipart/form-data">
        @csrf

        <div class="row g-3">
            <!-- 1. Title -->
            <div class="col-12">
                <label class="form-label small fw-bold">Títulu Informasaun / Anúnsiu <span class="text-danger">*</span></label>
                <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" placeholder="Ezemplu: Despasu kona-ba Servisu no Horáriu Feriadu Nasionál" value="{{ old('title') }}" required>
                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <!-- 2. Category & Priority -->
            <div class="col-md-6">
                <label class="form-label small fw-bold">Kategoria Informasaun <span class="text-danger">*</span></label>
                <select name="category_id" class="form-select @error('category_id') is-invalid @enderror" required>
                    <option value="">-- Hili Kategoria --</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}" {{ old('category_id') == $cat->id ? 'selected' : '' }}>
                            {{ $cat->name }}
                        </option>
                    @endforeach
                </select>
                @error('category_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-bold">Nivel Importánsia <span class="text-danger">*</span></label>
                <select name="priority" class="form-select @error('priority') is-invalid @enderror" required>
                    <option value="normal" {{ old('priority', 'normal') === 'normal' ? 'selected' : '' }}>NORMAL – Informasaun jerál</option>
                    <option value="importante" {{ old('priority') === 'importante' ? 'selected' : '' }}>IMPORTANTE – Presiza atensaun funsionáriu</option>
                    <option value="urjente" {{ old('priority') === 'urjente' ? 'selected' : '' }}>URJENTE – Presiza atensaun lalais</option>
                    <option value="kritiku" {{ old('priority') === 'kritiku' ? 'selected' : '' }}>KRÍTIKU – Asaun imediata no prioridade aas liu</option>
                </select>
                @error('priority') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <!-- 3. Dates -->
            <div class="col-md-4">
                <label class="form-label small fw-bold">Data & Oras Publikasaun <span class="text-danger">*</span></label>
                <input type="datetime-local" name="published_at" class="form-control form-control-sm @error('published_at') is-invalid @enderror" value="{{ old('published_at', now()->format('Y-m-d\TH:i')) }}" required>
                <small class="text-muted" style="font-size:0.7rem;">Zona oras: Timor-Leste (OTL / UTC+9)</small>
                @error('published_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-bold">Data Hahú Validade <span class="text-danger">*</span></label>
                <input type="date" name="valid_from" class="form-control form-control-sm @error('valid_from') is-invalid @enderror" value="{{ old('valid_from', now()->toDateString()) }}" required>
                @error('valid_from') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-bold">Data Remata Validade</label>
                <input type="date" name="valid_until" class="form-control form-control-sm @error('valid_until') is-invalid @enderror" value="{{ old('valid_until') }}">
                <small class="text-muted" style="font-size:0.7rem;">Husik mamuk se anúnsiu válidu permanente</small>
                @error('valid_until') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <!-- 4. Author details (Read only display) -->
            <div class="col-md-6">
                <label class="form-label small fw-bold">Naran Ema Ne'ebé Publika</label>
                <input type="text" class="form-control form-control-sm bg-light" value="{{ $user->name }}" readonly>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-bold">Pozisaun & Departamentu</label>
                <input type="text" class="form-control form-control-sm bg-light" value="{{ ($user->position ?: 'Ofisiál DNPCC') . ' • ' . ($user->department ?: 'Ministério do Interior') }}" readonly>
            </div>

            <!-- 5. Summary -->
            <div class="col-12">
                <label class="form-label small fw-bold">Resumu Informasaun (Snippet)</label>
                <textarea name="summary" class="form-control form-control-sm @error('summary') is-invalid @enderror" rows="2" placeholder="Resumu badak kona-ba konteúdu prinsipál ne'ebé sei hatudu iha kartaun dashboard...">{{ old('summary') }}</textarea>
                @error('summary') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <!-- 6. Full Content -->
            <div class="col-12">
                <label class="form-label small fw-bold">Konteúdu Kompletu Anúnsiu <span class="text-danger">*</span></label>
                <textarea name="content" class="form-control @error('content') is-invalid @enderror" rows="8" placeholder="Hakerek konteúdu kompletu anúnsiu iha ne'e..." required>{{ old('content') }}</textarea>
                @error('content') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <!-- 7. Media & Attachments -->
            <div class="col-md-6">
                <label class="form-label small fw-bold">Fotografia ka Imajen Anúnsiu (Opsionál)</label>
                <input type="file" name="featured_image" class="form-control form-control-sm @error('featured_image') is-invalid @enderror" accept="image/*">
                <small class="text-muted" style="font-size:0.7rem;">Suporta JPG, PNG, WEBP (Max: 5MB)</small>
                @error('featured_image') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-bold">Anexa Dokumentu ka Arkivu (Bele liu ida)</label>
                <input type="file" name="attachments[]" class="form-control form-control-sm @error('attachments.*') is-invalid @enderror" multiple>
                <small class="text-muted" style="font-size:0.7rem;">Suporta PDF, Word (DOCX), Excel (XLSX), PPTX, ZIP (Max: 25MB)</small>
                @error('attachments.*') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <!-- 8. Publication Status -->
            <div class="col-12">
                <label class="form-label small fw-bold">Status Publikasaun <span class="text-danger">*</span></label>
                <div class="d-flex gap-4 p-3 bg-light rounded border">
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="status" id="status_publika" value="publikadu" {{ old('status', 'publikadu') === 'publikadu' ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold text-success" for="status_publika">
                            <i class="bi bi-broadcast me-1"></i> Publika Agora
                        </label>
                        <div class="text-muted" style="font-size:0.72rem;">Informasaun sei mosu kedas iha Papan Informasaun no Dashboard.</div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="status" id="status_draft" value="rascunhu" {{ old('status') === 'rascunhu' ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold text-secondary" for="status_draft">
                            <i class="bi bi-pencil me-1"></i> Rai Rascunhu (Draft)
                        </label>
                        <div class="text-muted" style="font-size:0.72rem;">Rai hela atu hadia tan molok publika.</div>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="radio" name="status" id="status_hein" value="hein_aprovasaun" {{ old('status') === 'hein_aprovasaun' ? 'checked' : '' }}>
                        <label class="form-check-label fw-bold text-warning" for="status_hein">
                            <i class="bi bi-hourglass-split me-1"></i> Hein Aprovasaun
                        </label>
                        <div class="text-muted" style="font-size:0.72rem;">Submete ba lideransa atu fó autorizasaun.</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="border-top pt-3 mt-4 d-flex justify-content-end gap-2">
            <a href="{{ route('notices.index') }}" class="btn btn-secondary btn-sm px-3">Kansela</a>
            <button type="submit" class="btn btn-gov btn-sm px-4 shadow-sm">
                <i class="bi bi-check2-circle me-1"></i> Submete Informasaun
            </button>
        </div>
    </form>
</div>
@endsection
