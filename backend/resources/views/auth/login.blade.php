@extends('layouts.app')
@section('title', 'Masuk - CampusEvent')
@section('content')
<section class="shell grid min-h-[calc(100vh-8rem)] place-items-center py-8 sm:py-12">
    <div class="grid w-full max-w-5xl overflow-hidden rounded-[2rem] border border-[#e9e1f8] bg-white shadow-[0_24px_70px_rgba(37,19,77,0.10)] lg:grid-cols-[.9fr_1.1fr]">
        <aside class="relative hidden min-h-[34rem] overflow-hidden bg-gradient-to-br from-campus-900 via-campus-700 to-campus-500 p-9 text-white lg:flex lg:flex-col lg:justify-between">
            <div class="pointer-events-none absolute -right-20 -top-20 size-64 rounded-full border-[34px] border-white/[0.07]" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-28 -left-20 size-72 rounded-full bg-coral-500/15 blur-2xl" aria-hidden="true"></div>
            <div class="relative">
                <span class="grid size-12 place-items-center rounded-2xl bg-white/15 text-sm font-black ring-1 ring-white/20">CE</span>
                <p class="mt-10 text-xs font-black uppercase tracking-[0.2em] text-violet-200">Selamat datang kembali</p>
                <h2 class="mt-3 text-4xl font-black leading-tight">Event kampusmu menanti.</h2>
                <p class="mt-4 max-w-sm leading-7 text-violet-100/85">Masuk untuk mengelola kegiatan, menemukan event, atau memeriksa tiket digitalmu.</p>
            </div>
            <div class="relative rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 place-items-center rounded-xl bg-coral-500 text-xl text-campus-900" aria-hidden="true">✦</span>
                    <div><p class="font-bold">Satu akun, pengalaman utuh</p><p class="mt-1 text-xs text-violet-100/75">Daftar · Tiket · Check-in</p></div>
                </div>
            </div>
        </aside>
        <div class="p-5 sm:p-9 lg:p-10">
            <div class="mb-7">
                <p class="section-kicker">CampusEvent</p>
                <h1 class="mt-2 text-3xl font-black tracking-tight text-campus-900">Masuk ke akun</h1>
                <p class="mt-2 text-sm leading-6 text-slate-500">Gunakan NIM untuk mahasiswa atau username untuk admin/panitia.</p>
            </div>
            <div id="login-alert"></div>
            <form id="login-form" class="mt-5 space-y-4">
                <div><label class="label" for="identifier">NIM atau Username</label><input id="identifier" name="identifier" class="field" required autocomplete="username"></div>
                <div><label class="label" for="password">Password</label><input id="password" name="password" type="password" class="field" required autocomplete="current-password"></div>
                <button class="btn-primary w-full" type="submit">Masuk</button>
            </form>
            <p class="mt-5 text-center text-sm text-slate-500">Belum punya akun mahasiswa? <a class="font-bold text-campus-600 hover:text-campus-700" href="/register">Daftar</a></p>
        </div>
    </div>
</section>
@endsection
