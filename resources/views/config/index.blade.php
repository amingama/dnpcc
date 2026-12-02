@extends('layouts.app')

@section('title', 'Konfigurasaun Sistema')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-sliders text-warning me-2"></i> Konfigurasaun & Backup Sistema SIKK
        </h4>
        <p class="text-muted small mb-0">Personalizasaun identidade instánsia, paramentru GPS, KoboToolbox API no backup baze de dadus.</p>
    </div>
    <div>
        <a href="{{ route('config.backup') }}" class="btn btn-outline-success btn-sm shadow-sm">
            <i class="bi bi-cloud-arrow-down me-1"></i> Download Backup Baze de Dadus (.SQL)
        </a>
    </div>
</div>

<form action="{{ route('config.update') }}" method="POST" enctype="multipart/form-data">
    @csrf

    <div class="row g-4">
        <!-- Identidade Institusionál -->
        <div class="col-12 col-lg-6">
            <div class="card card-custom h-100">
                <div class="card-header-custom">
                    <span><i class="bi bi-building me-2 text-primary"></i> Identidade Institusionál & Branding</span>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">Naran Sistema (App Name)</label>
                        <input type="text" name="app_name" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('app_name') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Sigla Sistema</label>
                        <input type="text" name="app_short_name" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('app_short_name') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Naran Ministériu Tutela</label>
                        <input type="text" name="ministry_name" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('ministry_name') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Naran Diresaun Nasionál</label>
                        <input type="text" name="directorate_name" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('directorate_name') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Naran Rede Nasionál</label>
                        <input type="text" name="network_name" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('network_name') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Enderesu Sentrál</label>
                        <input type="text" name="institution_address" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('institution_address') }}">
                    </div>

                    <div class="row g-2">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Upload Logo Foun</label>
                            <input type="file" name="logo" class="form-control form-control-sm" accept="image/*">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Upload Favicon Foun</label>
                            <input type="file" name="favicon" class="form-control form-control-sm" accept="image/*">
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Paramentru Operasionál & KoboToolbox -->
        <div class="col-12 col-lg-6">
            <div class="card card-custom mb-4">
                <div class="card-header-custom">
                    <span><i class="bi bi-geo-alt me-2 text-danger"></i> Konfigurasaun Mapa & GPS</span>
                </div>
                <div class="card-body p-4">
                    <div class="row g-3">
                        <div class="col-6">
                            <label class="form-label small fw-bold">Latitude Sentrál Mapa</label>
                            <input type="text" name="map_default_lat" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('map_default_lat', '-8.8742') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Lonjitude Sentrál Mapa</label>
                            <input type="text" name="map_default_lng" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('map_default_lng', '125.7275') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Nivel Zoom Inisiál</label>
                            <input type="number" name="map_default_zoom" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('map_default_zoom', '9') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label small fw-bold">Préfiksu Númeru Kazu</label>
                            <input type="text" name="case_number_prefix" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('case_number_prefix', 'SIKK') }}">
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-custom">
                <div class="card-header-custom">
                    <span><i class="bi bi-cloud-arrow-down me-2 text-success"></i> Konfigurasaun KoboToolbox API</span>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-bold">KoboToolbox API Endpoint</label>
                        <input type="text" name="kobo_api_url" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('kobo_api_url') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Form / Asset ID Kobo</label>
                        <input type="text" name="kobo_asset_id" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('kobo_asset_id') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Username KoboToolbox</label>
                        <input type="text" name="kobo_username" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('kobo_username') }}">
                    </div>

                    <div class="mb-3">
                        <label class="form-label small fw-bold">Limi Upload Máksimu (KB)</label>
                        <input type="number" name="max_upload_size_kb" class="form-control form-control-sm" value="{{ \App\Models\ApplicationSetting::get('max_upload_size_kb', '10240') }}">
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 text-end">
            <button type="submit" class="btn btn-gov px-4">
                <i class="bi bi-save me-1"></i> Salva Konfigurasaun Hotu
            </button>
        </div>
    </div>
</form>
@endsection
