@extends('layouts.app')

@section('title', 'Mapa Konflitus Timor-Leste')

@push('styles')
<style>
    #mapContainer {
        height: calc(100vh - 270px);
        min-height: 550px;
        border-radius: 12px;
        position: relative;
        z-index: 1;
        border: 1px solid var(--card-border);
    }

    .map-legend {
        background: rgba(255, 255, 255, 0.95);
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 0.8rem;
        box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        border: 1px solid #cbd5e1;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-bottom: 4px;
    }

    .legend-color {
        width: 14px;
        height: 14px;
        border-radius: 50%;
        display: inline-block;
        border: 1px solid rgba(0,0,0,0.2);
    }

    .custom-marker-pin {
        width: 28px;
        height: 28px;
        border-radius: 50% 50% 50% 0;
        position: absolute;
        transform: rotate(-45deg);
        left: 50%;
        top: 50%;
        margin: -14px 0 0 -14px;
        box-shadow: 0 2px 5px rgba(0,0,0,0.3);
        border: 2px solid #ffffff;
    }

    .custom-marker-pin::after {
        content: '';
        width: 10px;
        height: 10px;
        margin: 7px 0 0 7px;
        background: #ffffff;
        position: absolute;
        border-radius: 50%;
    }
</style>
@endpush

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
    <div>
        <h4 class="fw-bold mb-1" style="color: var(--primary-navy);">
            <i class="bi bi-geo-alt-fill text-danger me-2"></i> Mapa Interativu Konflitus Timor-Leste
        </h4>
        <p class="text-muted small mb-0">Vizualizasaun jeográfika no distribuisaun kazu konflitus komunitária tuir GPS loloos.</p>
    </div>
    <div class="d-flex gap-2">
        <button class="btn btn-outline-primary btn-sm" id="btnMapLocate">
            <i class="bi bi-crosshair me-1"></i> Deteta Ha'u-nia Fatin
        </button>
        <button class="btn btn-outline-secondary btn-sm" id="btnToggleFullscreen">
            <i class="bi bi-arrows-fullscreen me-1"></i> Ekrã Kompletu
        </button>
    </div>
</div>

<!-- Map Filter Toolbar -->
<div class="card card-custom mb-3">
    <div class="card-body p-2">
        <form id="mapFilterForm" class="row g-2 align-items-center">
            <div class="col-6 col-md-3">
                <select name="municipio_id" id="map_municipio_id" class="form-select form-select-sm">
                    <option value="">-- Munisípiu Hotu (14) --</option>
                    @foreach($municipios as $m)
                        <option value="{{ $m->id }}" data-lat="{{ $m->latitude }}" data-lng="{{ $m->longitude }}">{{ $m->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <select name="status" id="map_status" class="form-select form-select-sm">
                    <option value="">-- Status Hotu --</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->name }}">{{ $st->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-3">
                <select name="conflict_type" id="map_conflict_type" class="form-select form-select-sm">
                    <option value="">-- Tipu Konflitu Hotu --</option>
                    @foreach($conflictTypes as $ct)
                        <option value="{{ $ct->name }}">{{ $ct->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-6 col-md-2">
                <select name="annual" id="map_annual" class="form-select form-select-sm">
                    <option value="">-- Tinan Hotu --</option>
                    @foreach($years as $yr)
                        <option value="{{ $yr }}">{{ $yr }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-md-2 d-flex gap-1">
                <button type="button" class="btn btn-gov btn-sm w-100" id="btnApplyMapFilter">
                    <i class="bi bi-funnel-fill me-1"></i> Aplika
                </button>
                <button type="button" class="btn btn-light btn-sm border" id="btnResetMapFilter" title="Reset">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Map Container with floating stats and legend -->
<div class="card card-custom p-0 overflow-hidden position-relative shadow-sm">
    <div id="mapContainer"></div>

    <!-- Floating Legend -->
    <div class="map-legend position-absolute bottom-0 start-0 m-3 z-3">
        <div class="fw-bold mb-1 border-bottom pb-1 small">Legenda Status Konflitu:</div>
        <div class="legend-item"><span class="legend-color" style="background:#dc3545;"></span> <span>Ativu</span></div>
        <div class="legend-item"><span class="legend-color" style="background:#ffc107;"></span> <span>Iha Mediasaun</span></div>
        <div class="legend-item"><span class="legend-color" style="background:#28a745;"></span> <span>Rezolvidu</span></div>
        <div class="legend-item"><span class="legend-color" style="background:#17a2b8;"></span> <span>Pending</span></div>
        <div class="legend-item"><span class="legend-color" style="background:#6c757d;"></span> <span>Arkivadu</span></div>
    </div>

    <!-- Floating Counter -->
    <div class="position-absolute top-0 end-0 m-3 z-3 bg-white px-3 py-2 rounded-3 shadow-sm border small">
        <span class="text-muted">Total Pontu GPS: </span>
        <strong id="markerTotalCount" class="text-primary fs-6">0</strong>
    </div>
</div>
@endsection

@push('scripts')
<script>
    let map, markerClusterGroup, userLocationMarker;

    const defaultLat = -8.8742;
    const defaultLng = 125.7275;
    const defaultZoom = 9;

    function initMap() {
        map = L.map('mapContainer', {
            center: [defaultLat, defaultLng],
            zoom: defaultZoom,
            zoomControl: true
        });

        // OpenStreetMap Tile Layer
        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '© OpenStreetMap Timor-Leste'
        }).addTo(map);

        markerClusterGroup = L.markerClusterGroup({
            showCoverageOnHover: false,
            maxClusterRadius: 40
        });
        map.addLayer(markerClusterGroup);

        loadMapMarkers();
    }

    function createColoredMarker(lat, lng, color) {
        const markerHtml = `<div class="custom-marker-pin" style="background-color: ${color};"></div>`;
        const icon = L.divIcon({
            className: 'custom-div-icon',
            html: markerHtml,
            iconSize: [30, 42],
            iconAnchor: [15, 42],
            popupAnchor: [0, -36]
        });
        return L.marker([lat, lng], { icon: icon });
    }

    function loadMapMarkers() {
        const formData = $('#mapFilterForm').serialize();

        $.getJSON("{{ route('api.map.markers') }}?" + formData, function (data) {
            markerClusterGroup.clearLayers();

            const features = data.features || [];
            $('#markerTotalCount').text(features.length);

            features.forEach(function (f) {
                const coords = f.geometry.coordinates; // [lng, lat]
                const props = f.properties;
                const lat = coords[1];
                const lng = coords[0];

                const marker = createColoredMarker(lat, lng, props.status_color || '#dc3545');

                const popupContent = `
                    <div style="min-width: 220px; font-family: 'Plus Jakarta Sans', sans-serif;">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-1 mb-2">
                            <strong style="color:#0e2238;">${props.case_number}</strong>
                            <span class="badge" style="background:${props.status_color}; color:#fff; font-size:10px;">${props.status}</span>
                        </div>
                        <div style="font-size: 11px; line-height: 1.5; color:#475569;">
                            <div><b>Loron:</b> ${props.registration_date}</div>
                            <div><b>Munisípiu:</b> ${props.municipio} / ${props.posto}</div>
                            <div><b>Suku / Aldeia:</b> ${props.suco} - ${props.aldeia}</div>
                            <div><b>Tipu:</b> ${props.conflict_type}</div>
                            <div><b>Nivel:</b> ${props.conflict_level}</div>
                            <div><b>Mediasaun:</b> ${props.mediation_decision}</div>
                        </div>
                        <div class="mt-2 pt-2 border-top text-end">
                            <a href="${props.detail_url}" class="btn btn-sm btn-primary" style="font-size:11px; padding: 2px 8px;">
                                Haree Detallu Kazu <i class="bi bi-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                `;

                marker.bindPopup(popupContent);
                markerClusterGroup.addLayer(marker);
            });
        });
    }

    $('#btnApplyMapFilter').on('click', function () {
        loadMapMarkers();
        const munOpt = $('#map_municipio_id').find(':selected');
        const lat = munOpt.data('lat');
        const lng = munOpt.data('lng');
        if (lat && lng) {
            map.setView([lat, lng], 11);
        }
    });

    $('#btnResetMapFilter').on('click', function () {
        $('#mapFilterForm')[0].reset();
        map.setView([defaultLat, defaultLng], defaultZoom);
        loadMapMarkers();
    });

    // Device GPS Button
    $('#btnMapLocate').on('click', function () {
        if (!navigator.geolocation) {
            alert('Navegadór la suporta GPS.');
            return;
        }

        const btn = $(this);
        btn.html('<i class="bi bi-arrow-repeat spin"></i> Deteta hela...');

        navigator.geolocation.getCurrentPosition(
            function (position) {
                const lat = position.coords.latitude;
                const lng = position.coords.longitude;

                if (userLocationMarker) {
                    map.removeLayer(userLocationMarker);
                }

                userLocationMarker = L.circleMarker([lat, lng], {
                    radius: 8,
                    fillColor: '#3b82f6',
                    color: '#ffffff',
                    weight: 2,
                    opacity: 1,
                    fillOpacity: 0.8
                }).addTo(map).bindPopup("<b>Fatin Ita-boot nian</b>").openPopup();

                map.setView([lat, lng], 14);
                btn.html('<i class="bi bi-check-circle"></i> Fatin Hetan Ona');
                setTimeout(() => btn.html('<i class="bi bi-crosshair me-1"></i> Deteta Ha\'u-nia Fatin'), 3000);
            },
            function (err) {
                alert('La bele hetan GPS: ' + err.message);
                btn.html('<i class="bi bi-crosshair me-1"></i> Deteta Ha\'u-nia Fatin');
            }
        );
    });

    // Fullscreen Toggle
    $('#btnToggleFullscreen').on('click', function () {
        const container = document.getElementById('mapContainer');
        if (!document.fullscreenElement) {
            container.requestFullscreen().catch(err => alert(`Error: ${err.message}`));
        } else {
            document.exitFullscreen();
        }
    });

    $(document).ready(function () {
        initMap();
    });
</script>
@endpush
