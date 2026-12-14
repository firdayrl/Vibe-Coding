@extends('layouts.app')
@section('title', 'Registrasi Mahasiswa - CampusEvent')
@section('content')
<section class="shell grid min-h-[calc(100vh-8rem)] place-items-center py-8 sm:py-12">
    <div class="grid w-full max-w-5xl overflow-hidden rounded-[2rem] border border-[#e9e1f8] bg-white shadow-[0_24px_70px_rgba(37,19,77,0.10)] lg:grid-cols-[.9fr_1.1fr]">
        <aside class="relative hidden min-h-[42rem] overflow-hidden bg-gradient-to-br from-campus-900 via-campus-700 to-campus-500 p-9 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="pointer-events-none absolute -right-20 -top-20 size-64 rounded-full border-[34px] border-white/[0.07]" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-28 -left-20 size-72 rounded-full bg-coral-500/15 blur-2xl" aria-hidden="true"></div>
            <div class="relative">
                <span class="grid size-12 place-items-center rounded-2xl bg-white/15 text-sm font-black ring-1 ring-white/20">CE</span>
                <p class="mt-10 text-xs font-black uppercase tracking-[0.2em] text-violet-200">Mulai jelajahi</p>
                <h2 class="mt-3 text-4xl font-black leading-tight">Buka pintu ke pengalaman kampus.</h2>
                <p class="mt-4 max-w-sm leading-7 text-violet-100/85">Buat akun mahasiswa untuk mendaftar event dan mengakses tiket digitalmu.</p>
            </div>
            <div class="relative flex items-center gap-3 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
                <span class="grid size-10 place-items-center rounded-xl bg-coral-500 text-xl text-campus-900" aria-hidden="true">✦</span>
                <div><p class="font-bold">Sederhana sejak langkah pertama</p><p class="mt-1 text-xs text-violet-100/75">Akun mahasiswa dengan NIM kampus</p></div>
            </div>
        </aside>
        <div class="p-5 sm:p-9 lg:p-10">
            <div class="mb-7">
                <p class="section-kicker">Registrasi mahasiswa</p>
                <h1 class="mt-2 text-3xl font-black tracking-tight text-campus-900">Buat akun CampusEvent</h1>
                <p class="mt-2 text-sm text-slate-500">Lengkapi data mahasiswa untuk mulai menggunakan layanan.</p>
            </div>
            <div id="register-alert"></div>
            <form id="register-form" class="mt-5 space-y-4">
                <div>
                    <label class="label" for="nim">NIM</label>
                    <input id="nim" name="nim" class="field" required maxlength="20" pattern="[A-Za-z0-9]+" autocomplete="username" placeholder="Contoh: 202310001">
                    <p class="mt-1.5 text-xs leading-5 text-slate-500">Gunakan NIM mahasiswa yang digunakan kampus, maksimal 20 karakter alfanumerik. Tidak harus 8 karakter.</p>
                </div>
                <div><label class="label" for="name">Nama Lengkap</label><input id="name" name="name" class="field" required maxlength="100" autocomplete="name"></div>
                <div>
                    <label class="label" for="password">Password</label>
                    <input id="password" name="password" type="password" class="field" required minlength="6" autocomplete="new-password">
                    <p class="mt-1.5 text-xs text-slate-500">Minimal 6 karakter.</p>
                </div>
                <div><label class="label" for="password_confirmation">Konfirmasi Password</label><input id="password_confirmation" name="password_confirmation" type="password" class="field" required minlength="6" autocomplete="new-password"></div>
                <button class="btn-primary w-full" type="submit">Daftar sebagai Mahasiswa</button>
            </form>
            <p class="mt-5 text-center text-sm text-slate-500">Sudah punya akun? <a class="font-bold text-campus-600 hover:text-campus-700" href="/login">Masuk</a></p>
        </div>
    </div>
</section>
@endsection
