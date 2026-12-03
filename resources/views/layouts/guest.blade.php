<!DOCTYPE html>
<html lang="id" translate="no" class="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="google" content="notranslate">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    @php
        $isTenant = isset($globalInstitution) && $globalInstitution;
        $subdomain = request()->route('subdomain');
        $appName = $isTenant ? $globalInstitution->name : \App\Models\Setting::getValue('app_name', 'E-Ujian PRO');

        if ($isTenant && $globalInstitution->logo) {
            $logoPath = \Illuminate\Support\Str::startsWith($globalInstitution->logo, ['http://', 'https://']) ? $globalInstitution->logo : asset('storage/' . $globalInstitution->logo);
        } else {
            $rawLogo = \App\Models\Setting::getValue('app_logo', 'img/logo-placeholder.png');
            if (\Illuminate\Support\Str::startsWith($rawLogo, ['http://', 'https://'])) {
                $logoPath = $rawLogo;
            } elseif (\Illuminate\Support\Str::startsWith($rawLogo, 'img/')) {
                $logoPath = asset($rawLogo);
            } else {
                $logoPath = asset('storage/' . $rawLogo);
            }
        }

        $homeUrl = $subdomain ? route('institution.landing', $subdomain) : url('/');
        $adminLoginUrl = $subdomain ? route('institution.login', $subdomain) : route('login');
        $studentLoginUrl = $subdomain ? route('institution.student.login', $subdomain) : route('student.login');
        $isAdminLoginRoute = Route::is('login') || Route::is('institution.login');
        $isStudentLoginRoute = Route::is('student.login') || Route::is('institution.student.login');
        $isLoginRoute = $isAdminLoginRoute || $isStudentLoginRoute;
    @endphp

    <title>@yield('title', $appName)</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ $logoPath }}">

    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if(!($isLoginRoute))
        <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    @endif

    <!-- Tailwind Play CDN -->
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#003778",
                        "primary-container": "#0a4da1",
                        "on-primary": "#ffffff",
                        "secondary": "#525f73",
                        "surface": "#f8f9fa",
                        "on-surface": "#191c1d",
                        "surface-container-lowest": "#ffffff",
                        "surface-container-highest": "#e1e3e4",
                        "outline-variant": "#c3c6d3",
                        "on-surface-variant": "#424752",
                    },
                    fontFamily: {
                        sans: ['"Public Sans"', 'ui-sans-serif', 'system-ui', '-apple-system', 'BlinkMacSystemFont', '"Segoe UI"', 'Roboto', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style type="text/tailwindcss">
        @layer utilities {
            .glass-panel {
                @apply bg-white/80 backdrop-blur-[20px] shadow-[0_8px_40px_rgba(25,28,29,0.06)];
            }
            .primary-gradient {
                @apply bg-gradient-to-br from-primary to-primary-container text-on-primary;
            }
            .input-edu {
                @apply block w-full min-h-[48px] pl-11 pr-3 py-3 bg-[#f1f5f9] border border-[#cbd5e1] rounded-xl text-base text-[#191c1d] placeholder:text-slate-400 transition-all duration-200 focus:bg-white focus:border-[#003778] focus:ring-2 focus:ring-[#003778]/20 focus:outline-none;
            }
        }
        body {
            @apply font-sans bg-surface text-on-surface antialiased flex flex-col min-h-screen;
        }
        @if(!($isLoginRoute))
        .material-symbols-outlined {
            font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
        }
        @endif
    </style>
    @yield('styles')
</head>
<body class="min-h-screen flex flex-col antialiased notranslate">

    <header class="bg-[#f8f9fa] w-full top-0 z-50 border-b border-slate-200/60">
        <div class="flex justify-between items-center w-full px-4 sm:px-8 py-3.5 max-w-7xl mx-auto gap-3">
            <a href="{{ $homeUrl }}" class="flex items-center gap-2.5 min-w-0 hover:opacity-85 transition-opacity">
                <img src="{{ $logoPath }}" alt="Logo {{ $appName }}" class="h-8 w-8 object-contain rounded shrink-0">
                <span translate="no" class="text-lg sm:text-xl font-bold tracking-tight text-[#0A4DA1] truncate">
                    {{ $appName }}
                </span>
            </a>
            <div class="flex items-center gap-3 sm:gap-5 shrink-0">
                @if($isLoginRoute)
                    @if($isStudentLoginRoute)
                        <a class="text-slate-600 font-medium hover:text-[#003778] transition-colors text-xs sm:text-sm whitespace-nowrap" href="{{ $adminLoginUrl }}">Login Admin</a>
                    @else
                        <a class="text-slate-600 font-medium hover:text-[#003778] transition-colors text-xs sm:text-sm whitespace-nowrap" href="{{ $studentLoginUrl }}">Login Peserta</a>
                    @endif
                    @if(!$isTenant && Route::has('register.sekolah'))
                        <a class="text-slate-600 font-medium hover:text-[#003778] transition-colors text-xs sm:text-sm whitespace-nowrap" href="{{ route('register.sekolah') }}">Daftar</a>
                    @endif
                    <span class="text-[#0A4DA1] font-bold border-b-2 border-[#0A4DA1] pb-1 text-xs sm:text-sm whitespace-nowrap">Masuk</span>
                @elseif(Route::is('register.sekolah'))
                    <span class="text-[#0A4DA1] font-bold border-b-2 border-[#0A4DA1] pb-1 text-xs sm:text-sm whitespace-nowrap">Daftar</span>
                    <a class="text-slate-600 font-medium hover:text-[#003778] transition-colors text-xs sm:text-sm whitespace-nowrap" href="{{ $adminLoginUrl }}">Masuk</a>
                @endif
            </div>
        </div>
    </header>

    <main class="flex-grow flex items-center justify-center py-6 sm:py-10 px-4 sm:px-6 lg:px-8 relative overflow-hidden bg-surface">
        {{-- Background decorative elements --}}
        <div class="absolute top-[-10%] left-[-5%] w-[40%] h-[50%] bg-[#d6e3fb]/30 rounded-[100%] blur-[100px] pointer-events-none"></div>
        <div class="absolute bottom-[-10%] right-[-5%] w-[50%] h-[60%] bg-[#0a4da1]/10 rounded-[100%] blur-[120px] pointer-events-none"></div>

        @yield('main_content')
    </main>

    <footer class="bg-[#e7e8e9] w-full py-6 sm:py-8 mt-auto border-t border-slate-200/80">
        <div class="flex flex-col md:flex-row justify-between items-center px-4 sm:px-8 w-full max-w-7xl mx-auto space-y-3 md:space-y-0 text-center md:text-left">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-slate-500 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                </svg>
                <span translate="no" class="text-base font-bold text-slate-700">{{ $appName }}</span>
            </div>
            <div class="text-xs sm:text-sm text-slate-600">
                Platform Ujian Berbasis Komputer (CBT)
            </div>
            <div class="text-xs sm:text-sm text-slate-500">
                &copy; {{ date('Y') }} <span translate="no">{{ $appName }}</span>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof Swal !== 'undefined') {
                @if(session('success'))
                    Swal.fire({
                        icon: 'success',
                        title: 'Berhasil!',
                        text: "{{ session('success') }}",
                        showConfirmButton: false,
                        timer: 3000,
                        customClass: { popup: 'rounded-2xl shadow-xl' }
                    });
                @endif

                @if(session('error'))
                    Swal.fire({
                        icon: 'error',
                        title: 'Kesalahan',
                        text: "{{ session('error') }}",
                        confirmButtonColor: '#003778',
                        customClass: { popup: 'rounded-2xl shadow-xl' }
                    });
                @endif

                @if($errors->any() && !View::hasSection('inline_errors'))
                    Swal.fire({
                        icon: 'error',
                        title: "{{ ($isAdminLoginRoute || $isStudentLoginRoute) ? 'Login Gagal' : 'Periksa Kembali' }}",
                        html: '<div class="text-center text-sm">@foreach($errors->all() as $error){{ $error }}<br>@endforeach</div>',
                        confirmButtonColor: '#003778',
                        customClass: { popup: 'rounded-2xl shadow-xl' }
                    });
                @endif
            }

            document.querySelectorAll('form[data-auth-form]').forEach(function (form) {
                form.addEventListener('submit', function () {
                    const submitBtn = form.querySelector('button[type="submit"]');
                    if (!submitBtn || submitBtn.disabled) return;
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-75', 'cursor-not-allowed');
                    const labelEl = submitBtn.querySelector('[data-submit-label]');
                    if (labelEl) {
                        labelEl.textContent = submitBtn.getAttribute('data-loading-text') || 'Memproses...';
                    }
                });
            });
        });

        window.togglePasswordVisibility = function (btn) {
            const passwordInput = document.getElementById('password');
            if (!passwordInput) return;
            const isHidden = passwordInput.type === 'password';
            passwordInput.type = isHidden ? 'text' : 'password';
            if (btn) {
                btn.setAttribute('aria-pressed', isHidden ? 'true' : 'false');
            }
            const openIcon = document.getElementById('eye-open-icon');
            const closedIcon = document.getElementById('eye-closed-icon');
            if (openIcon && closedIcon) {
                openIcon.classList.toggle('hidden', isHidden);
                closedIcon.classList.toggle('hidden', !isHidden);
            }
        };
    </script>
    @yield('scripts')
</body>
</html>
