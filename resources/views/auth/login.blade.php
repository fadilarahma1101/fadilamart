@extends('layouts.app')

@section('title', 'Masuk — FadilaMart Inventory')

@php
    // Prioritas file gambar yang ditaruh di public/images/login-bg.(jpg|jpeg|png|webp|svg) atau LOGIN_BACKGROUND_URL di .env
    $defaultBgUrl = env('LOGIN_BACKGROUND_URL');
    if (! $defaultBgUrl) {
        foreach (['jpg', 'jpeg', 'png', 'webp', 'svg'] as $ext) {
            if (file_exists(public_path("images/login-bg.{$ext}"))) {
                $defaultBgUrl = "/images/login-bg.{$ext}";
                break;
            }
        }
    }
@endphp

@push('backdrop')
<div id="login-bg-layer"
     aria-hidden="true"
     class="fixed inset-0 z-0 bg-cover bg-center bg-no-repeat"
     style="background-color: #17181C; @if($defaultBgUrl) background-image: url('{{ $defaultBgUrl }}'); @endif">
</div>
<div aria-hidden="true"
     class="fixed inset-0 z-0 pointer-events-none"
     style="background: radial-gradient(circle at 50% 45%, rgba(17, 17, 17, 0.12) 0%, rgba(17, 17, 17, 0.45) 100%);">
</div>
@endpush

@section('content')
<div class="relative w-full max-w-[440px] mx-auto">
    <!-- Kartu Frosted Glass -->
    <div class="ag-stagger ag-preview-3d rounded-[28px] p-8 sm:p-10 text-white"
         style="background: linear-gradient(155deg, rgba(255, 255, 255, 0.14) 0%, rgba(17, 17, 17, 0.46) 45%, rgba(17, 17, 17, 0.62) 100%); backdrop-filter: blur(24px) saturate(155%); -webkit-backdrop-filter: blur(24px) saturate(155%); border: 1px solid rgba(255, 255, 255, 0.22); box-shadow: 0 32px 72px rgba(0, 0, 0, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.24);">

        <!-- Emblem Brand Terpusat -->
        <div class="ag-stagger flex justify-center mb-5">
            <div class="h-11 w-11 rounded-2xl bg-white/15 backdrop-blur-md border border-white/25 flex items-center justify-center shadow-sm">
                <svg class="w-5 h-5 text-[#F36827]" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 3L3 10.5V20a1 1 0 001 1h5.5v-6h5v6H20a1 1 0 001-1v-9.5L12 3z" />
                </svg>
            </div>
        </div>

        <!-- Judul & Subjudul Terpusat -->
        <div class="ag-stagger text-center space-y-2 mb-7">
            <h1 class="dm-heading text-3xl font-semibold tracking-tight text-white">
                Selamat <span class="text-[#F36827]">datang!</span>
            </h1>
            <p class="text-xs sm:text-[13px] text-white/75 leading-relaxed max-w-xs mx-auto">
                Masuk untuk mengelola inventaris, transaksi stok, dan pemantauan gudang FadilaMart.
            </p>
        </div>

        <!-- Form Masuk -->
        <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
            @csrf

            <div class="ag-stagger">
                <label for="email" class="block text-xs font-medium text-white/85 mb-1.5">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                       placeholder="Masukkan email Anda"
                       class="w-full rounded-2xl bg-white/[0.10] border border-white/[0.20] px-4 py-3 text-sm text-white placeholder:text-white/45 focus:outline-none focus:bg-white/[0.15] focus:border-[#F36827] focus:ring-2 focus:ring-[#F36827]/30 transition">
            </div>

            <div class="ag-stagger">
                <label for="password" class="block text-xs font-medium text-white/85 mb-1.5">Password</label>
                <div class="relative">
                    <input id="password" name="password" type="password" required
                           placeholder="Masukkan password"
                           class="w-full rounded-2xl bg-white/[0.10] border border-white/[0.20] pl-4 pr-11 py-3 text-sm text-white placeholder:text-white/45 focus:outline-none focus:bg-white/[0.15] focus:border-[#F36827] focus:ring-2 focus:ring-[#F36827]/30 transition">
                    <button type="button" id="toggle-password"
                            aria-label="Tampilkan atau sembunyikan password"
                            class="absolute inset-y-0 right-0 px-3.5 flex items-center text-white/60 hover:text-white transition">
                        <svg id="eye-open" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        <svg id="eye-closed" class="w-4 h-4 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                        </svg>
                    </button>
                </div>
            </div>

            <div class="ag-stagger flex items-center justify-between pt-1 text-xs">
                <label class="inline-flex items-center gap-2 text-white/85 cursor-pointer select-none">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-white/30 bg-white/10 accent-[#F36827]">
                    <span>Ingat saya</span>
                </label>
                <span class="text-white/55">Admin &amp; Staf</span>
            </div>

            <div class="ag-stagger pt-2">
                <button type="submit"
                        class="w-full rounded-full bg-white text-[#111111] hover:bg-[#F3F4F6] py-3 text-sm font-semibold shadow-[0_12px_28px_rgba(0,0,0,0.28)] transition transform hover:-translate-y-0.5">
                    Masuk
                </button>
            </div>
        </form>

        <div class="ag-stagger mt-7 pt-5 border-t border-white/15 text-center text-[11px] text-white/60">
            FadilaMart Inventory &bull; Akses akun dikelola oleh Admin
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('toggle-password');
    const input = document.getElementById('password');
    const eyeOpen = document.getElementById('eye-open');
    const eyeClosed = document.getElementById('eye-closed');

    if (toggle && input) {
        toggle.addEventListener('click', function () {
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            if (eyeOpen && eyeClosed) {
                eyeOpen.classList.toggle('hidden', isHidden);
                eyeClosed.classList.toggle('hidden', !isHidden);
            }
        });
    }
});
</script>
@endsection
