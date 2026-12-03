@extends('layouts.guest')
@section('title', 'Login Peserta | ' . ($globalInstitution->name ?? \App\Models\Setting::getValue('app_name', 'E-Ujian PRO')))
@section('inline_errors', true)

@section('main_content')
@php
    $subdomain = request()->route('subdomain');
    $loginAction = $subdomain ? route('institution.student.login', $subdomain) : route('student.login');
    $homeUrl = $subdomain ? route('institution.landing', $subdomain) : url('/');
@endphp
<div class="w-full max-w-md">
    <!-- Login Card -->
    <div class="bg-white rounded-2xl shadow-[0_24px_40px_rgba(25,28,29,0.06)] p-6 sm:p-8 relative overflow-hidden border border-slate-200/70">
        <!-- Decorative top bar -->
        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-[#003778] to-[#0a4da1]"></div>

        <div class="text-center mb-6 sm:mb-7">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#eef2ff] text-[#003778] text-xs font-semibold mb-3">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                </svg>
                Portal Peserta Ujian
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#191c1d] tracking-tight mb-1.5">Masuk Ujian</h1>
            <p class="text-sm sm:text-base text-[#424752]">Masukkan NIS dan password Anda untuk memulai sesi.</p>
        </div>

        @if($errors->any() || session('error'))
            <div class="mb-5 rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700" role="alert">
                <div class="font-semibold mb-1">Login gagal</div>
                <ul class="list-disc list-inside space-y-0.5">
                    @if(session('error'))
                        <li>{{ session('error') }}</li>
                    @endif
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form class="space-y-5" action="{{ $loginAction }}" method="POST" data-auth-form>
            @csrf

            <!-- NIS Field -->
            <div>
                <label class="block text-sm font-medium text-[#191c1d] mb-2" for="nis">NIS / Nomor Induk Siswa</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 002.25-2.25V6.75A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25v10.5A2.25 2.25 0 004.5 19.5zm6-10.125a1.875 1.875 0 11-3.75 0 1.875 1.875 0 013.75 0zm1.294 6.336a6.721 6.721 0 01-3.17.789 6.721 6.721 0 01-3.168-.789 3.376 3.376 0 016.338 0z" />
                        </svg>
                    </div>
                    <input id="nis" name="nis" type="text" required
                           value="{{ old('nis') }}"
                           autocomplete="username"
                           autocapitalize="none"
                           autocorrect="off"
                           spellcheck="false"
                           class="input-edu"
                           placeholder="Contoh: 123456" autofocus>
                </div>
            </div>

            <!-- Password Field -->
            <div>
                <label class="block text-sm font-medium text-[#191c1d] mb-2" for="password">Password</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                        </svg>
                    </div>
                    <input id="password" name="password" type="password" required
                           autocomplete="current-password"
                           class="input-edu pr-12"
                           placeholder="Masukkan password">
                    <button type="button"
                            onclick="togglePasswordVisibility(this)"
                            aria-label="Tampilkan atau sembunyikan password"
                            aria-pressed="false"
                            class="absolute inset-y-0 right-0 px-3 min-w-[44px] flex items-center justify-center text-slate-400 hover:text-[#191c1d] transition-colors">
                        <svg id="eye-open-icon" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <svg id="eye-closed-icon" class="w-5 h-5 hidden" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 001.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.45 10.45 0 0112 4.5c4.756 0 8.773 3.162 10.065 7.498a10.523 10.523 0 01-4.293 5.774M6.228 6.228L3 3m3.228 3.228l3.65 3.65m7.894 7.894L21 21m-3.228-3.228l-3.65-3.65m0 0a3 3 0 10-4.243-4.243m4.242 4.242L9.88 9.88" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Remember Me -->
            <div class="flex items-center">
                <input id="remember" name="remember" type="checkbox" {{ old('remember') ? 'checked' : '' }} class="h-4 w-4 text-[#003778] border-[#c3c6d3] rounded focus:ring-[#003778]">
                <label for="remember" class="ml-2 block text-sm text-[#424752] cursor-pointer select-none">
                    Ingat Saya
                </label>
            </div>

            <!-- Tombol Masuk -->
            <div>
                <button type="submit"
                        data-loading-text="Memverifikasi..."
                        class="w-full min-h-[48px] flex items-center justify-center py-3 px-4 rounded-xl font-semibold text-white bg-gradient-to-br from-[#003778] to-[#0a4da1] hover:opacity-95 transition-all duration-200 shadow-[0_4px_12px_rgba(0,55,120,0.18)] group">
                    <span data-submit-label>Mulai Ujian</span>
                    <svg class="w-5 h-5 ml-2 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.91 11.672a.375.375 0 010 .656l-5.603 3.113a.375.375 0 01-.557-.328V8.887c0-.286.307-.466.557-.327l5.603 3.112z" />
                    </svg>
                </button>
            </div>
        </form>

        <div class="mt-7 text-center border-t border-[#e1e3e4] pt-5">
            <a href="{{ $homeUrl }}"
               class="text-sm font-semibold text-[#424752] hover:text-[#003778] transition inline-flex items-center gap-1.5 group">
                <svg class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                </svg>
                Kembali ke Beranda
            </a>
        </div>
    </div>
</div>
@endsection
