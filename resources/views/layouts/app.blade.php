<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('menu.dashboard')) - SIKK DNPCC | {{ __('app.ministry_name') }}</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}?v={{ filemtime(public_path('images/logo.png')) }}">

    <!-- Google Fonts & Bootstrap Icons & FontAwesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.css" />
    <link rel="stylesheet" href="https://unpkg.com/leaflet.markercluster@1.5.3/dist/MarkerCluster.Default.css" />

    <style>
        :root {
            --primary-navy: #0e2238;
            --secondary-navy: #173254;
            --accent-gold: #c69214;
            --accent-gold-light: #fdf6e7;
            --body-bg: #f4f6fa;
            --card-border: #e2e8f0;
            --text-dark: #1e293b;
            --sidebar-width: 270px;
        }

        body {
            font-family: 'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--body-bg);
            color: var(--text-dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            overflow-x: hidden;
        }

        /* Sidebar Styling */
        #sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            max-height: 100vh;
            background: linear-gradient(180deg, var(--primary-navy) 0%, #0a192c 100%);
            color: #e2e8f0;
            position: fixed;
            top: 0;
            left: 0;
            bottom: 0;
            z-index: 1040;
            transition: all 0.3s ease;
            box-shadow: 4px 0 16px rgba(0,0,0,0.12);
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        #sidebar.collapsed {
            margin-left: calc(-1 * var(--sidebar-width));
        }

        .sidebar-brand {
            padding: 1.25rem 1rem;
            background: rgba(0, 0, 0, 0.35);
            border-bottom: 2px solid var(--accent-gold);
            display: flex;
            align-items: center;
            gap: 12px;
            flex-shrink: 0;
        }

        .sidebar-brand img {
            width: 44px;
            height: 44px;
            object-fit: contain;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.3));
        }

        .sidebar-brand-text h6 {
            font-weight: 800;
            font-size: 0.95rem;
            letter-spacing: 0.5px;
            color: #ffffff;
            margin: 0;
        }

        .sidebar-brand-text small {
            font-size: 0.7rem;
            color: var(--accent-gold);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: block;
        }

        .sidebar-menu {
            padding: 1rem 0 3.5rem 0;
            overflow-y: auto;
            overflow-x: hidden;
            flex-grow: 1;
            /* Visible scrollbar for Firefox */
            scrollbar-width: thin;
            scrollbar-color: rgba(198, 146, 20, 0.8) rgba(0, 0, 0, 0.3);
        }

        /* WebKit custom visible scrollbar styling for sidebar */
        .sidebar-menu::-webkit-scrollbar,
        #sidebar::-webkit-scrollbar {
            width: 7px;
        }

        .sidebar-menu::-webkit-scrollbar-track,
        #sidebar::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.35);
        }

        .sidebar-menu::-webkit-scrollbar-thumb,
        #sidebar::-webkit-scrollbar-thumb {
            background: rgba(198, 146, 20, 0.8);
            border-radius: 4px;
        }

        .sidebar-menu::-webkit-scrollbar-thumb:hover,
        #sidebar::-webkit-scrollbar-thumb:hover {
            background: var(--accent-gold);
        }

        .sidebar-heading {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 1px;
            color: #94a3b8;
            font-weight: 700;
            padding: 0.75rem 1.25rem 0.35rem;
        }

        .nav-link-custom {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.7rem 1.25rem;
            color: #cbd5e1;
            font-size: 0.88rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.2s ease;
            border-left: 4px solid transparent;
        }

        .nav-link-custom i {
            font-size: 1.15rem;
            width: 24px;
            text-align: center;
            color: #94a3b8;
            transition: color 0.2s ease;
        }

        .nav-link-custom:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.06);
            border-left-color: var(--accent-gold);
        }

        .nav-link-custom:hover i {
            color: var(--accent-gold);
        }

        .nav-link-custom.active {
            color: #ffffff;
            background: rgba(198, 146, 20, 0.18);
            border-left-color: var(--accent-gold);
            font-weight: 700;
        }

        .nav-link-custom.active i {
            color: var(--accent-gold);
        }

        .sidebar-submenu {
            background: rgba(0, 0, 0, 0.22);
            padding: 0.35rem 0 0.5rem 0;
            margin: 0.2rem 0.6rem 0.4rem 1.25rem;
            border-left: 2px solid rgba(198, 146, 20, 0.4);
            border-radius: 4px;
            max-height: 380px;
            overflow-y: auto;
            scrollbar-width: thin;
            scrollbar-color: rgba(198, 146, 20, 0.6) rgba(0, 0, 0, 0.2);
        }

        .sidebar-submenu::-webkit-scrollbar {
            width: 5px;
        }
        .sidebar-submenu::-webkit-scrollbar-track {
            background: rgba(0, 0, 0, 0.2);
        }
        .sidebar-submenu::-webkit-scrollbar-thumb {
            background: rgba(198, 146, 20, 0.6);
            border-radius: 4px;
        }
        .sidebar-submenu::-webkit-scrollbar-thumb:hover {
            background: var(--accent-gold);
        }

        .nav-sublink-custom {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 0.32rem 0.85rem;
            color: #94a3b8;
            font-size: 0.78rem;
            font-weight: 500;
            text-decoration: none;
            transition: all 0.15s ease;
            border-radius: 4px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        .nav-sublink-custom:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.08);
        }

        .nav-sublink-custom.active {
            color: #ffffff;
            background: rgba(198, 146, 20, 0.25);
            font-weight: 700;
        }

        .nav-sublink-custom i {
            font-size: 0.75rem;
            width: 14px;
            text-align: center;
            color: var(--accent-gold);
        }

        .sidebar-subheading {
            font-size: 0.62rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--accent-gold);
            font-weight: 700;
            padding: 0.4rem 0.85rem 0.15rem;
        }

        /* Main Content Wrapper */
        #content-wrapper {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        #content-wrapper.expanded {
            margin-left: 0;
        }

        /* Top Header Navbar */
        .top-navbar {
            background: #ffffff;
            border-bottom: 1px solid var(--card-border);
            padding: 0.75rem 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1030;
            box-shadow: 0 1px 3px rgba(0,0,0,0.04);
        }

        /* Cards & Components */
        .card-custom {
            background: #ffffff;
            border-radius: 12px;
            border: 1px solid var(--card-border);
            box-shadow: 0 1px 3px rgba(0,0,0,0.03);
            margin-bottom: 1.5rem;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .card-custom:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
        }

        .card-header-custom {
            background: transparent;
            border-bottom: 1px solid var(--card-border);
            padding: 1rem 1.25rem;
            font-weight: 700;
            font-size: 1rem;
            color: var(--primary-navy);
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        /* Government Official Accent Strip */
        .gov-accent-strip {
            height: 4px;
            background: linear-gradient(90deg, #da291c 0%, #da291c 33%, #ffe100 33%, #ffe100 66%, #000000 66%, #000000 100%);
        }

        /* Badges */
        .badge-ativu, .badge-danger {
            background-color: #fee2e2 !important;
            color: #b91c1c !important;
            border: 1px solid #fca5a5;
            font-weight: 600;
        }
        .badge-mediasaun, .badge-warning {
            background-color: #fef3c7 !important;
            color: #b45309 !important;
            border: 1px solid #fcd34d;
            font-weight: 600;
        }
        .badge-rezolvidu, .badge-success {
            background-color: #dcfce7 !important;
            color: #15803d !important;
            border: 1px solid #86efac;
            font-weight: 600;
        }
        .badge-arkivadu, .badge-secondary {
            background-color: #f1f5f9 !important;
            color: #475569 !important;
            border: 1px solid #cbd5e1;
            font-weight: 600;
        }
        .badge-pending, .badge-info {
            background-color: #e0f2fe !important;
            color: #0369a1 !important;
            border: 1px solid #7dd3fc;
            font-weight: 600;
        }

        /* Buttons */
        .btn-gov {
            background: var(--primary-navy);
            color: #ffffff;
            font-weight: 600;
            border: none;
            padding: 0.55rem 1.15rem;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        .btn-gov:hover {
            background: var(--secondary-navy);
            color: #ffffff;
            box-shadow: 0 4px 10px rgba(14, 34, 56, 0.25);
        }

        .btn-gold {
            background: var(--accent-gold);
            color: #ffffff;
            font-weight: 600;
            border: none;
            padding: 0.55rem 1.15rem;
            border-radius: 8px;
        }
        .btn-gold:hover {
            background: #ab7d10;
            color: #ffffff;
        }

        /* Tab styling for 8 tabs */
        .nav-tabs-gov .nav-link {
            font-weight: 600;
            color: #64748b;
            border: 1px solid transparent;
            padding: 0.75rem 1rem;
            font-size: 0.88rem;
            border-radius: 8px 8px 0 0;
        }
        .nav-tabs-gov .nav-link.active {
            color: var(--primary-navy);
            background-color: #ffffff;
            border-color: var(--card-border) var(--card-border) #ffffff;
            border-top: 3px solid var(--accent-gold);
        }

        /* Bootstrap 5 Pagination Styling & SVG Protection */
        .pagination {
            margin-bottom: 0;
            gap: 3px;
        }
        .pagination .page-item .page-link {
            border-radius: 6px;
            color: var(--primary-navy);
            border: 1px solid var(--card-border);
            padding: 0.35rem 0.75rem;
            font-size: 0.85rem;
            transition: all 0.15s ease;
        }
        .pagination .page-item.active .page-link {
            background-color: var(--primary-navy);
            border-color: var(--primary-navy);
            color: #ffffff;
            font-weight: 700;
        }
        .pagination .page-item .page-link:hover {
            background-color: rgba(14, 34, 56, 0.08);
            border-color: var(--accent-gold);
            color: var(--primary-navy);
        }
        /* Protect pagination SVGs and container from blowing up */
        nav svg,
        .pagination svg,
        nav[aria-label*="Pagination"] svg,
        svg.w-5, svg.h-5 {
            width: 1.15rem !important;
            height: 1.15rem !important;
            max-width: 1.15rem !important;
            max-height: 1.15rem !important;
            display: inline-block !important;
            vertical-align: middle !important;
        }
        nav[aria-label*="Pagination"] {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 0.5rem;
        }

        @media (max-width: 991.98px) {
            #sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
            }
            #sidebar.show {
                margin-left: 0;
            }
            #content-wrapper {
                margin-left: 0;
            }
        }
    </style>
    @stack('styles')
</head>
<body>
    <div class="gov-accent-strip"></div>

    <!-- Sidebar Navigation -->
    <aside id="sidebar">
        <div class="sidebar-brand">
            <img src="{{ asset('images/logo.png') }}?v={{ filemtime(public_path('images/logo.png')) }}" alt="Logo Ministério do Interior DNPCC">
            <div class="sidebar-brand-text">
                <h6>SIKK - DNPCC</h6>
                <small>{{ __('app.ministry_name') }}</small>
            </div>
        </div>

        <div class="sidebar-menu">
            <div class="sidebar-heading">{{ __('menu.main_menu') }}</div>
            
            <a href="{{ route('dashboard') }}" class="nav-link-custom {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i>
                <span>{{ __('menu.dashboard') }}</span>
            </a>

            <a href="{{ route('messages.index') }}" class="nav-link-custom {{ request()->routeIs('messages.*') ? 'active' : '' }}" title="{{ __('menu.messages') }}">
                <i class="bi bi-chat-dots-fill"></i>
                <span>{{ __('menu.messages') }}</span>
                <span class="badge bg-danger rounded-pill ms-auto unread-messages-count" id="sidebarMsgBadge" style="display: none; font-size: 0.72rem;">0</span>
            </a>

            <a href="{{ route('notices.index') }}" class="nav-link-custom {{ request()->routeIs('notices.*') ? 'active' : '' }}" title="{{ __('menu.notices') }}">
                <i class="bi bi-megaphone-fill"></i>
                <span>{{ __('menu.notices') }}</span>
            </a>

            <div class="sidebar-heading">{{ __('menu.conflict_management') }}</div>

            <a href="{{ route('conflicts.index') }}" class="nav-link-custom {{ request()->routeIs('conflicts.index') ? 'active' : '' }}">
                <i class="bi bi-folder2-open"></i>
                <span>{{ __('menu.conflicts') }}</span>
            </a>

            <a href="{{ route('conflicts.create') }}" class="nav-link-custom {{ request()->routeIs('conflicts.create') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-plus"></i>
                <span>{{ __('menu.new_conflict') }}</span>
            </a>

            @if(auth()->check() && (auth()->user()->isSuperAdmin() || auth()->user()->isAdmin()))
            <a href="#collapseKonfigurasaun" class="nav-link-custom d-flex justify-content-between align-items-center {{ request()->routeIs('configurasaun.*') ? 'active' : '' }}" data-bs-toggle="collapse" role="button" aria-expanded="{{ request()->routeIs('configurasaun.*') ? 'true' : 'false' }}">
                <div class="d-flex align-items-center gap-2">
                    <i class="bi bi-sliders2-vertical"></i>
                    <span>{{ __('menu.data_configuration') }}</span>
                </div>
                <i class="bi bi-chevron-down small" style="font-size: 0.75rem; width: auto;"></i>
            </a>
            <div class="collapse {{ request()->routeIs('configurasaun.*') ? 'show' : '' }}" id="collapseKonfigurasaun">
                <div class="sidebar-submenu">
                    <div class="sidebar-subheading">{{ __('menu.administrative_data') }}</div>
                    <a href="{{ route('configurasaun.municipios') }}" class="nav-sublink-custom {{ request()->routeIs('configurasaun.municipios*') ? 'active' : '' }}" title="{{ __('menu.municipios') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.municipios') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.postos') }}" class="nav-sublink-custom {{ request()->routeIs('configurasaun.postos*') ? 'active' : '' }}" title="{{ __('menu.postos') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.postos') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.sucos') }}" class="nav-sublink-custom {{ request()->routeIs('configurasaun.sucos*') ? 'active' : '' }}" title="{{ __('menu.sucos') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.sucos') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.aldeias') }}" class="nav-sublink-custom {{ request()->routeIs('configurasaun.aldeias*') ? 'active' : '' }}" title="{{ __('menu.aldeias') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.aldeias') }}</span>
                    </a>

                    <div class="sidebar-subheading mt-2">{{ __('menu.dropdown_data') }}</div>
                    <a href="{{ route('configurasaun.master.index', 'fonte-informasaun') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/fonte-informasaun*') ? 'active' : '' }}" title="{{ __('menu.fonte_informasaun') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.fonte_informasaun') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'tipu-konflitu') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/tipu-konflitu*') ? 'active' : '' }}" title="{{ __('menu.tipu_konflitu') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.tipu_konflitu') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'abut-konflitu') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/abut-konflitu*') ? 'active' : '' }}" title="{{ __('menu.abut_konflitu') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.abut_konflitu') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'konsekuensia-konflitu') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/konsekuensia-konflitu*') ? 'active' : '' }}" title="{{ __('menu.konsekuensia_konflitu') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.konsekuensia_konflitu') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'natureza-konflitus') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/natureza-konflitus*') ? 'active' : '' }}" title="{{ __('menu.natureza_konflitus') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.natureza_konflitus') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'involve-krime') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/involve-krime*') ? 'active' : '' }}" title="{{ __('menu.involve_krime') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.involve_krime') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'okupasaun') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/okupasaun*') ? 'active' : '' }}" title="{{ __('menu.okupasaun') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.okupasaun') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'vulnerabilidade-1') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/vulnerabilidade-1*') ? 'active' : '' }}" title="{{ __('menu.vulnerabilidade_1') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.vulnerabilidade_1') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'vulnerabilidade-2') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/vulnerabilidade-2*') ? 'active' : '' }}" title="{{ __('menu.vulnerabilidade_2') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.vulnerabilidade_2') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'tipu-referal') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/tipu-referal*') ? 'active' : '' }}" title="{{ __('menu.tipu_referal') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.tipu_referal') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'mediasaun-uluk-ona') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/mediasaun-uluk-ona*') ? 'active' : '' }}" title="{{ __('menu.mediasaun_uluk_ona') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.mediasaun_uluk_ona') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'desizaun-dnpcc') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/desizaun-dnpcc*') ? 'active' : '' }}" title="{{ __('menu.desizaun_dnpcc') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.desizaun_dnpcc') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'razaun-arkivu') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/razaun-arkivu*') ? 'active' : '' }}" title="{{ __('menu.razaun_arkivu') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.razaun_arkivu') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'implementasaun-akordu') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/implementasaun-akordu*') ? 'active' : '' }}" title="{{ __('menu.implementasaun_akordu') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.implementasaun_akordu') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'entidade-mediasaun') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/entidade-mediasaun*') ? 'active' : '' }}" title="{{ __('menu.entidade_mediasaun') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.entidade_mediasaun') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'violasaun-direitu-umanu') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/violasaun-direitu-umanu*') ? 'active' : '' }}" title="{{ __('menu.violasaun_direitu_umanu') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.violasaun_direitu_umanu') }}</span>
                    </a>
                    <a href="{{ route('configurasaun.master.index', 'ekipa-mediasaun') }}" class="nav-sublink-custom {{ request()->is('konfigurasaun-dadus/master/ekipa-mediasaun*') ? 'active' : '' }}" title="{{ __('menu.ekipa_mediasaun') }}">
                        <i class="bi bi-dot"></i> <span>{{ __('menu.ekipa_mediasaun') }}</span>
                    </a>
                </div>
            </div>
            @endif

            <a href="{{ route('disputantes.index') }}" class="nav-link-custom {{ request()->routeIs('disputantes.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i>
                <span>{{ __('menu.disputantes') }}</span>
            </a>

            <a href="{{ route('mediation.index') }}" class="nav-link-custom {{ request()->routeIs('mediation.*') ? 'active' : '' }}">
                <i class="bi bi-chat-quote"></i>
                <span>{{ __('menu.mediation') }}</span>
            </a>

            <a href="{{ route('agreements.index') }}" class="nav-link-custom {{ request()->routeIs('agreements.*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-check"></i>
                <span>{{ __('menu.agreements') }}</span>
            </a>

            <div class="sidebar-heading">{{ __('menu.map_monitoring') }}</div>

            <a href="{{ route('map.index') }}" class="nav-link-custom {{ request()->routeIs('map.*') ? 'active' : '' }}">
                <i class="bi bi-geo-alt-fill"></i>
                <span>{{ __('menu.map') }}</span>
            </a>

            <a href="{{ route('monitoring.index') }}" class="nav-link-custom {{ request()->routeIs('monitoring.*') ? 'active' : '' }}">
                <i class="bi bi-eye"></i>
                <span>{{ __('menu.monitoring') }}</span>
            </a>

            <a href="{{ route('reports.index') }}" class="nav-link-custom {{ request()->routeIs('reports.*') ? 'active' : '' }}">
                <i class="bi bi-file-earmark-bar-graph"></i>
                <span>{{ __('menu.reports') }}</span>
            </a>

            @if(auth()->user()->isSuperAdmin() || auth()->user()->isAdmin())
            <div class="sidebar-heading">{{ __('menu.administration') }}</div>

            <a href="{{ route('master.index') }}" class="nav-link-custom {{ request()->routeIs('master.*') ? 'active' : '' }}">
                <i class="bi bi-database"></i>
                <span>{{ __('menu.master_data') }}</span>
            </a>
            @endif

            @if(auth()->user()->isSuperAdmin())
            <a href="{{ route('users.index') }}" class="nav-link-custom {{ request()->routeIs('users.*') ? 'active' : '' }}">
                <i class="bi bi-person-gear"></i>
                <span>{{ __('menu.users') }}</span>
            </a>

            <a href="{{ route('audit.index') }}" class="nav-link-custom {{ request()->routeIs('audit.*') ? 'active' : '' }}">
                <i class="bi bi-shield-check"></i>
                <span>{{ __('menu.audit_log') }}</span>
            </a>

            <a href="{{ route('config.index') }}" class="nav-link-custom {{ request()->routeIs('config.*') ? 'active' : '' }}">
                <i class="bi bi-sliders"></i>
                <span>{{ __('menu.config') }}</span>
            </a>

            <a href="{{ route('kobo.index') }}" class="nav-link-custom {{ request()->routeIs('kobo.*') ? 'active' : '' }}">
                <i class="bi bi-arrow-repeat"></i>
                <span>{{ __('menu.kobo_sync') }}</span>
            </a>
            @endif

            <div class="sidebar-heading">{{ __('menu.personal_account') }}</div>

            <a href="{{ route('profile') }}" class="nav-link-custom {{ request()->routeIs('profile') ? 'active' : '' }}">
                <i class="bi bi-person-circle"></i>
                <span>{{ __('menu.profile') }}</span>
            </a>

            <form action="{{ route('logout') }}" method="POST" id="logout-form">
                @csrf
                <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="nav-link-custom text-danger">
                    <i class="bi bi-box-arrow-right text-danger"></i>
                    <span>{{ __('menu.logout') }}</span>
                </a>
            </form>
        </div>
    </aside>

    <!-- Content Wrapper -->
    <div id="content-wrapper">
        <!-- Top Navbar -->
        <nav class="top-navbar d-flex align-items-center justify-content-between">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light btn-sm border" id="sidebarToggle" type="button" title="Hakiduk/Loke Sidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-none d-md-block">
                    <span class="badge bg-light text-dark border px-2 py-1 me-2">
                        <i class="bi bi-building me-1 text-primary"></i>
                        {{ __('app.dept_title') }}
                    </span>
                    <span class="text-muted small">{{ __('app.network_title') }}</span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-2 gap-md-3">
                <!-- Top Right Language Selector -->
                <div class="dropdown">
                    <button class="btn btn-light d-flex align-items-center gap-2 rounded-pill px-2 py-1 border shadow-sm" type="button" id="topNavLangDropdown" data-bs-toggle="dropdown" aria-expanded="false" title="{{ __('app.select_language') }}">
                        <img src="{{ asset(config('app.available_locales.' . app()->getLocale() . '.flag_icon', 'images/flags/tl.svg')) }}" alt="{{ config('app.available_locales.' . app()->getLocale() . '.country', 'Timor-Leste') }}" class="rounded shadow-sm border" style="width: 22px; height: 15px; object-fit: cover; display: inline-block;">
                        <span class="d-none">{{ config('app.available_locales.' . app()->getLocale() . '.flag', '🇹🇱') }}</span>
                        <span class="small fw-semibold d-none d-sm-inline">{{ config('app.available_locales.' . app()->getLocale() . '.name', 'Tetum') }}</span>
                        <i class="bi bi-chevron-down text-muted small ms-1"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 p-1" style="min-width: 210px;" aria-labelledby="topNavLangDropdown">
                        <li class="dropdown-header small text-muted text-uppercase fw-bold pb-1">{{ __('app.language') }}</li>
                        @foreach(config('app.available_locales', []) as $code => $loc)
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 py-2 px-3 rounded-2 {{ app()->getLocale() == $code ? 'active fw-bold' : '' }}" href="{{ route('lang.switch', $code) }}">
                                <img src="{{ asset($loc['flag_icon']) }}" alt="{{ $loc['country'] ?? $loc['name'] }}" class="rounded shadow-sm border" style="width: 22px; height: 15px; object-fit: cover; display: inline-block;">
                                <span class="d-none">{{ $loc['flag'] }}</span>
                                <span>{{ $loc['name'] }}</span>
                                <small class="text-muted ms-auto" style="font-size: 0.75rem;">{{ $loc['country'] ?? '' }}</small>
                                @if(app()->getLocale() == $code)
                                    <i class="bi bi-check-lg ms-1 text-success"></i>
                                @endif
                            </a>
                        </li>
                        @endforeach
                    </ul>
                </div>

                <!-- Internal Messaging Shortcut -->
                <a href="{{ route('messages.index') }}" class="btn btn-light position-relative rounded-circle p-2" title="{{ __('menu.messages') }}" id="topNavMsgBtn">
                    <i class="bi bi-chat-dots fs-5"></i>
                    <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger unread-messages-count" id="topNavMsgBadge" style="display: none; font-size: 0.68rem;">
                        0
                    </span>
                </a>

                <!-- Notifications Dropdown -->
                @php
                    $unreadCount = \App\Models\Notification::where('is_read', false)->count();
                    $topNotifications = \App\Models\Notification::latest('id')->limit(5)->get();
                @endphp
                <div class="dropdown">
                    <button class="btn btn-light position-relative rounded-circle p-2" type="button" id="notifDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-bell fs-5"></i>
                        @if($unreadCount > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">
                            {{ $unreadCount }}
                        </span>
                        @endif
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0 p-2" style="width: 320px;" aria-labelledby="notifDropdown">
                        <li class="d-flex justify-content-between align-items-center px-2 py-1 border-bottom mb-2">
                            <span class="fw-bold small">{{ __('app.notifications') }} ({{ $unreadCount }})</span>
                            <form action="{{ route('notifications.mark-read') }}" method="POST" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-link btn-sm p-0 text-decoration-none small text-muted">{{ __('app.mark_all_read') }}</button>
                            </form>
                        </li>
                        @forelse($topNotifications as $n)
                        <li>
                            <a class="dropdown-item rounded p-2 mb-1 {{ !$n->is_read ? 'bg-light fw-bold' : '' }}" href="{{ $n->url ?: '#' }}">
                                <div class="small text-truncate">{{ $n->title }}</div>
                                <div class="text-muted" style="font-size: 0.75rem;">{{ Str::limit($n->message, 60) }}</div>
                                <div class="text-muted" style="font-size: 0.7rem;">{{ $n->created_at->diffForHumans() }}</div>
                            </a>
                        </li>
                        @empty
                        <li class="px-2 py-3 text-center text-muted small">{{ __('app.no_notifications') }}</li>
                        @endforelse
                        <li class="border-top mt-2 pt-1 text-center">
                            <a href="{{ route('notifications.index') }}" class="btn btn-link btn-sm text-decoration-none">{{ __('app.view_all') }}</a>
                        </li>
                    </ul>
                </div>

                <!-- User Profile Dropdown -->
                <div class="dropdown">
                    <button class="btn btn-light d-flex align-items-center gap-2 rounded-pill px-3 py-1 border" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
                        @if(auth()->user()->avatar)
                            <img src="{{ asset('storage/' . auth()->user()->avatar) }}" class="rounded-circle" width="30" height="30" style="object-fit:cover;">
                        @else
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center fw-bold" style="width:30px; height:30px; font-size:13px;">
                                {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                            </div>
                        @endif
                        <div class="text-start d-none d-sm-block">
                            <div class="fw-bold small lh-1">{{ auth()->user()->name }}</div>
                            <small class="text-muted" style="font-size: 0.7rem;">{{ auth()->user()->role?->display_name ?? 'Utilizador' }}</small>
                        </div>
                        <i class="bi bi-chevron-down text-muted small"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0" aria-labelledby="userMenu">
                        <li>
                            <div class="px-3 py-2 border-bottom">
                                <p class="mb-0 fw-bold">{{ auth()->user()->name }}</p>
                                <small class="text-muted">{{ auth()->user()->email }}</small>
                            </div>
                        </li>
                        <li><a class="dropdown-item py-2" href="{{ route('profile') }}"><i class="bi bi-person me-2"></i> {{ __('auth.profile') }}</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="{{ route('logout') }}" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item py-2 text-danger">
                                    <i class="bi bi-box-arrow-right me-2"></i> {{ __('auth.logout') }}
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Main Body Content -->
        <main class="flex-grow-1 p-3 p-md-4">
            <!-- Flash Message Alerts -->
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show shadow-sm border-0 d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-check-circle-fill fs-5 text-success"></i>
                <div>{{ session('success') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 d-flex align-items-center gap-2 mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
                <div>{{ session('error') }}</div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show shadow-sm border-0 mb-4" role="alert">
                <div class="d-flex align-items-center gap-2 mb-1">
                    <i class="bi bi-x-circle-fill fs-5 text-danger"></i>
                    <strong class="text-danger">{{ __('app.fix_errors') }}</strong>
                </div>
                <ul class="mb-0 ps-4 small">
                    @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="bg-white border-top py-3 px-4 text-center text-md-start d-flex flex-column flex-md-row justify-content-between align-items-center text-muted small mt-auto">
            <div>
                © {{ date('Y') }} <strong>{{ __('app.dept_title') }}</strong>. {{ __('app.footer_copyright') }}
            </div>
            <div class="mt-2 mt-md-0">
                <span>{{ __('app.ministry_title') }}</span>
            </div>
        </footer>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://unpkg.com/leaflet.markercluster@1.5.3/dist/leaflet.markercluster.js"></script>

    <script>
        // Global App Routes & Configuration
        window.SIKK = {
            baseUrl: "{{ url('/') }}",
            routes: {
                postos: "{{ route('api.postos') }}",
                sucos: "{{ route('api.sucos') }}",
                aldeias: "{{ route('api.aldeias') }}"
            }
        };

        // Global unread badge & presence updater for internal messaging
        @auth
        function syncGlobalUnreadMessages() {
            fetch("{{ route('messages.unread-count') }}")
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        const count = data.total_unread;
                        const topBadge = document.getElementById('topNavMsgBadge');
                        const sideBadge = document.getElementById('sidebarMsgBadge');

                        if (count > 0) {
                            if (topBadge) {
                                topBadge.innerText = count > 99 ? '99+' : count;
                                topBadge.style.display = 'inline-block';
                            }
                            if (sideBadge) {
                                sideBadge.innerText = count > 99 ? '99+' : count;
                                sideBadge.style.display = 'inline-block';
                            }
                        } else {
                            if (topBadge) topBadge.style.display = 'none';
                            if (sideBadge) sideBadge.style.display = 'none';
                        }
                    }
                }).catch(e => {});
        }

        function sendPresenceHeartbeat() {
            fetch("{{ route('messages.presence') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ status: 'online' })
            }).catch(e => {});
        }

        // Run on load and periodically
        syncGlobalUnreadMessages();
        setInterval(syncGlobalUnreadMessages, 15000); // every 15s
        setInterval(sendPresenceHeartbeat, 60000); // every 60s
        @endauth
    </script>
    @stack('scripts')
</body>
</html>
