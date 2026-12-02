@extends('layouts.app')

@section('title', 'Perfil Rasik & Seguransa')

@section('content')
<div class="mb-4">
    <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
        <i class="bi bi-person-circle text-warning me-2"></i> Perfil Utilizador & Password
    </h4>
    <p class="text-muted small mb-0">Atualiza informasaun pesoál no seguransa konta nian.</p>
</div>

<div class="row g-4">
    <!-- Perfil Form -->
    <div class="col-12 col-md-6">
        <div class="card card-custom h-100">
            <div class="card-header-custom">
                <span><i class="bi bi-person me-2 text-primary"></i> Informasaun Perfil</span>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <div class="d-flex align-items-center gap-3 mb-4">
                        @if($user->avatar)
                            <img src="{{ asset('storage/' . $user->avatar) }}" class="rounded-circle border" width="64" height="64" style="object-fit:cover;">
                        @else
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold fs-4" style="width:64px; height:64px;">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                        @endif
                        <div>
                            <label class="form-label small fw-bold mb-1">Foto Perfil (Avatar)</label>
                            <input type="file" name="avatar" class="form-control form-control-sm" accept="image/*">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Naran Kompletu</label>
                        <input type="text" name="name" class="form-control form-control-sm" value="{{ old('name', $user->name) }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username</label>
                        <input type="text" class="form-control form-control-sm bg-light" value="{{ $user->username }}" readonly>
                        <small class="text-muted" style="font-size:0.75rem;">Username labele troka rasik.</small>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Email</label>
                        <input type="email" name="email" class="form-control form-control-sm" value="{{ old('email', $user->email) }}" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Telefone</label>
                        <input type="text" name="phone" class="form-control form-control-sm" value="{{ old('phone', $user->phone) }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Papél (Role)</label>
                        <input type="text" class="form-control form-control-sm bg-light" value="{{ $user->role?->display_name ?? 'Utilizador' }}" readonly>
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-gov btn-sm px-4">
                            <i class="bi bi-save me-1"></i> Atualiza Perfil
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Password Form -->
    <div class="col-12 col-md-6">
        <div class="card card-custom h-100">
            <div class="card-header-custom">
                <span><i class="bi bi-shield-lock me-2 text-danger"></i> Troka Password</span>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('profile.password') }}" method="POST">
                    @csrf

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Password Atual <span class="text-danger">*</span></label>
                        <input type="password" name="current_password" class="form-control form-control-sm" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Password Foun <span class="text-danger">*</span></label>
                        <input type="password" name="password" class="form-control form-control-sm" placeholder="Mínimu karaktér 6" required>
                    </div>

                    <div class="mb-4">
                        <label class="form-label small fw-bold">Konfirma Password Foun <span class="text-danger">*</span></label>
                        <input type="password" name="password_confirmation" class="form-control form-control-sm" placeholder="Repete password foun" required>
                    </div>

                    <div class="alert alert-light border small text-muted mb-4">
                        <i class="bi bi-info-circle me-1 text-primary"></i>
                        Favor uza password ne'ebé seguru ho kombinasaun letra, númeru no símbolu.
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-danger btn-sm px-4">
                            <i class="bi bi-key me-1"></i> Salva Password Foun
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
