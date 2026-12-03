@extends('layouts.guest')
@section('title', 'Login Admin | ' . ($globalInstitution->name ?? \App\Models\Setting::getValue('app_name', 'E-Ujian PRO')))
@section('inline_errors', true)

@section('main_content')
@php
    $subdomain = request()->route('subdomain');
    $loginAction = $subdomain ? route('institution.login', $subdomain) : route('login');
@endphp
<div class="w-full max-w-md">
    <!-- Login Card -->
    <div class="bg-white rounded-2xl shadow-[0_24px_40px_rgba(25,28,29,0.06)] p-6 sm:p-8 relative overflow-hidden border border-slate-200/70">
        <!-- Decorative top bar -->
        <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-[#003778] to-[#0a4da1]"></div>

        <div class="text-center mb-6 sm:mb-7">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#eef2ff] text-[#003778] text-xs font-semibold mb-3">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                </svg>
                Portal Admin &amp; Pengajar
            </span>
            <h1 class="text-2xl sm:text-3xl font-bold text-[#191c1d] tracking-tight mb-1.5">Selamat Datang</h1>
            <p class="text-sm sm:text-base text-[#424752]">Masuk untuk mengelola sistem ujian sekolah Anda.</p>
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

            <!-- Email Field -->
            <div>
                <label class="block text-sm font-medium text-[#191c1d] mb-2" for="email">Email</label>
                <div class="relative">
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z" />
                        </svg>
                    </div>
                    <input id="email" name="email" type="email"
                           autocomplete="email"
                           autocapitalize="none"
                           autocorrect="off"
                           spellcheck="false"
                           inputmode="email"
                           required
                           value="{{ old('email') }}"
                           class="input-edu"
                           placeholder="nama@sekolah.sch.id" autofocus>
                </div>
            </div>

            <!-- Password Field -->
            <div>
                <div class="flex justify-between items-center mb-2">
                    <label class="block text-sm font-medium text-[#191c1d]" for="password">Password</label>
                    <a class="text-sm font-medium text-[#003778] hover:text-[#0a4da1] transition-colors" href="{{ route('password.request') }}">Lupa Password?</a>
                </div>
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
                <input id="remember_me" name="remember" type="checkbox" {{ old('remember') ? 'checked' : '' }} class="h-4 w-4 text-[#003778] border-[#c3c6d3] rounded focus:ring-[#003778]">
                <label for="remember_me" class="ml-2 block text-sm text-[#424752] cursor-pointer select-none">
                    Ingat Saya
                </label>
            </div>

            <!-- Tombol Masuk -->
            <div>
                <button type="submit"
                        data-loading-text="Memproses..."
                        class="w-full min-h-[48px] flex items-center justify-center py-3 px-4 rounded-xl font-semibold text-white bg-gradient-to-br from-[#003778] to-[#0a4da1] hover:opacity-95 transition-all duration-200 shadow-[0_4px_12px_rgba(0,55,120,0.18)] group">
                    <span data-submit-label>Masuk ke Sistem</span>
                    <svg class="w-5 h-5 ml-2 group-hover:translate-x-0.5 transition-transform" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5L21 12m0 0l-7.5 7.5M21 12H3" />
                    </svg>
                </button>
            </div>
        </form>

        @if(!$subdomain && Route::has('register.sekolah'))
            <div class="mt-7 text-center border-t border-[#e1e3e4] pt-5">
                <p class="text-sm text-[#424752]">
                    Belum punya akun lembaga?
                    <a class="font-bold text-[#003778] hover:text-[#0a4da1] transition-colors" href="{{ route('register.sekolah') }}">Daftar di sini</a>
                </p>
            </div>
        @endif
    </div>

    <!-- Help Info -->
    <div class="mt-6 text-center">
        <p class="text-xs text-[#424752] flex items-center justify-center gap-1.5">
            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
            </svg>
            Kesulitan masuk? Hubungi administrator institusi Anda.
        </p>
    </div>
</div>
@endsection
