<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('auth.login') }} - {{ __('app.app_title') }}</title>
    
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}?v={{ filemtime(public_path('images/logo.png')) }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        :root {
            --primary-navy: #0e2238;
            --secondary-navy: #173254;
            --accent-gold: #c69214;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #5ea8e8 url("{{ asset('images/login-bg.jpg') }}") no-repeat center center fixed;
            background-size: cover;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            position: relative;
            overflow-x: hidden;
        }

        .login-card {
            background: #ffffff;
            border-radius: 16px;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.35);
            max-width: 480px;
            width: 100%;
            overflow: hidden;
            position: relative;
            z-index: 1;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }

        .gov-stripe {
            height: 5px;
            background: linear-gradient(90deg, #da291c 0%, #da291c 33%, #ffe100 33%, #ffe100 66%, #000000 66%, #000000 100%);
        }

        .login-header {
            padding: 2.2rem 2rem 1.2rem;
            text-align: center;
            background: #ffffff;
        }

        .login-logo {
            width: 86px;
            height: 86px;
            object-fit: contain;
            margin-bottom: 1rem;
            filter: drop-shadow(0 4px 6px rgba(0,0,0,0.15));
        }

        .ministry-title {
            font-size: 0.82rem;
            text-transform: uppercase;
            font-weight: 700;
            letter-spacing: 0.8px;
            color: #64748b;
            margin-bottom: 0.25rem;
        }

        .app-title {
            font-size: 1.25rem;
            font-weight: 800;
            color: var(--primary-navy);
            line-height: 1.3;
            margin-bottom: 0.35rem;
        }

        .dept-title {
            font-size: 0.78rem;
            color: var(--accent-gold);
            font-weight: 600;
            letter-spacing: 0.3px;
        }

        .login-body {
            padding: 1.2rem 2.2rem 2.2rem;
        }

        .form-label {
            font-size: 0.85rem;
            font-weight: 600;
            color: #334155;
            margin-bottom: 0.4rem;
        }

        .form-control {
            border-radius: 10px;
            padding: 0.72rem 1rem;
            font-size: 0.95rem;
            border: 1.5px solid #cbd5e1;
            transition: all 0.2s ease;
        }

        .form-control:focus {
            border-color: var(--accent-gold);
            box-shadow: 0 0 0 4px rgba(198, 146, 20, 0.15);
        }

        .input-group-text {
            background-color: transparent;
            border-color: #cbd5e1;
            cursor: pointer;
            border-radius: 0 10px 10px 0 !important;
        }

        .btn-login {
            background: linear-gradient(135deg, var(--primary-navy) 0%, var(--secondary-navy) 100%);
            color: #ffffff;
            font-weight: 700;
            font-size: 1rem;
            padding: 0.8rem;
            border-radius: 10px;
            border: none;
            width: 100%;
            transition: all 0.3s ease;
        }

        .btn-login:hover {
            background: linear-gradient(135deg, var(--secondary-navy) 0%, #1f426e 100%);
            box-shadow: 0 8px 18px rgba(14, 34, 56, 0.35);
            color: #ffffff;
        }

        .login-footer {
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
            padding: 1rem 1.5rem;
            text-align: center;
            font-size: 0.78rem;
            color: #64748b;
        }
    </style>
</head>
<body>
    <!-- Top Right Language Selector -->
    <div class="position-absolute top-0 end-0 p-3" style="z-index: 1050;">
        <div class="dropdown">
            <button class="btn btn-light bg-white border shadow-sm dropdown-toggle d-flex align-items-center gap-2 rounded-pill px-3 py-2 fw-semibold" type="button" id="langDropdownLogin" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="{{ asset(config('app.available_locales.' . app()->getLocale() . '.flag_icon', 'images/flags/tl.svg')) }}" alt="{{ config('app.available_locales.' . app()->getLocale() . '.country', 'Timor-Leste') }}" class="rounded shadow-sm border" style="width: 22px; height: 15px; object-fit: cover; display: inline-block;">
                <span class="d-none">{{ config('app.available_locales.' . app()->getLocale() . '.flag', '🇹🇱') }}</span>
                <span class="small d-none d-sm-inline">{{ config('app.available_locales.' . app()->getLocale() . '.name', 'Tetum') }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3 mt-2 p-1" style="min-width: 210px;" aria-labelledby="langDropdownLogin">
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
    </div>

    <div class="login-card">
        <div class="gov-stripe"></div>
        
        <div class="login-header">
            <img src="{{ asset('images/logo.png') }}?v={{ filemtime(public_path('images/logo.png')) }}" alt="{{ __('app.ministry_name') }}" class="login-logo">
            <div class="ministry-title">{{ __('app.ministry_title') }}</div>
            <h1 class="app-title">{{ __('app.app_title') }}</h1>
            <div class="dept-title">{{ __('app.dept_title') }}</div>
            <small class="text-muted d-block mt-1">{{ __('app.network_title') }}</small>
        </div>

        <div class="login-body">
            @if(session('info'))
            <div class="alert alert-info py-2 px-3 small rounded-3 mb-3">
                <i class="bi bi-info-circle me-1"></i> {{ session('info') }}
            </div>
            @endif

            @if($errors->any())
            <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3">
                <i class="bi bi-exclamation-triangle me-1"></i>
                @foreach($errors->all() as $err)
                    <div>{{ $err }}</div>
                @endforeach
            </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST">
                @csrf
                
                <div class="mb-3">
                    <label for="username" class="form-label">
                        <i class="bi bi-person me-1 text-muted"></i> {{ __('auth.username') }}
                    </label>
                    <input type="text" class="form-control @error('username') is-invalid @enderror" id="username" name="username" value="{{ old('username') }}" placeholder="{{ __('auth.username_placeholder') }}" required autofocus>
                </div>

                <div class="mb-3">
                    <label for="password" class="form-label">
                        <i class="bi bi-shield-lock me-1 text-muted"></i> {{ __('auth.password') }}
                    </label>
                    <div class="input-group">
                        <input type="password" class="form-control @error('password') is-invalid @enderror" id="password" name="password" placeholder="{{ __('auth.password_placeholder') }}" required>
                        <button class="input-group-text" type="button" id="togglePassword">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <div class="d-flex justify-content-between align-items-center mb-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                        <label class="form-check-label small text-muted" for="remember">
                            {{ __('auth.remember_me') }}
                        </label>
                    </div>
                    <a href="#" class="small text-decoration-none text-primary" data-bs-toggle="modal" data-bs-target="#forgotModal">
                        {{ __('auth.forgot_password') }}
                    </a>
                </div>

                <button type="submit" class="btn btn-login">
                    <i class="bi bi-box-arrow-in-right me-2"></i> {{ __('auth.btn_login') }}
                </button>
            </form>
        </div>

        <div class="login-footer">
            <div>© {{ date('Y') }} <strong>{{ __('app.dept_title') }}</strong></div>
            <div class="mt-1" style="font-size:0.72rem;">{{ __('app.security_protected') }}</div>
        </div>
    </div>

    <!-- Modal Haluhan Password -->
    <div class="modal fade" id="forgotModal" tabindex="-1" aria-labelledby="forgotModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold" id="forgotModalLabel">
                        <i class="bi bi-key me-2 text-warning"></i> {{ __('auth.password_recovery') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4 text-center">
                    <div class="mb-3 text-warning">
                        <i class="bi bi-shield-lock-fill" style="font-size: 3rem;"></i>
                    </div>
                    <h6 class="fw-bold mb-2">{{ __('auth.recovery_contact') }}</h6>
                    <p class="text-muted small mb-3">
                        {{ __('auth.recovery_policy') }}
                    </p>
                    <div class="bg-light p-3 rounded-3 text-start small">
                        <div><strong>{{ __('auth.address') }}:</strong> {{ __('auth.address_val') }}</div>
                        <div><strong>{{ __('auth.email_support') }}:</strong> suporte.sikk@dnpcc.gov.tl</div>
                        <div><strong>{{ __('auth.phone') }}:</strong> +670 333 1234 / 77123456</div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">{{ __('auth.close') }}</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const toggleBtn = document.getElementById('togglePassword');
        const passwordInput = document.getElementById('password');
        const toggleIcon = document.getElementById('toggleIcon');

        toggleBtn.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            toggleIcon.classList.toggle('bi-eye');
            toggleIcon.classList.toggle('bi-eye-slash');
        });
    </script>
</body>
</html>
