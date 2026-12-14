@extends('layouts.app')
@section('title', 'Dashboard Mahasiswa - CampusEvent')
@section('content')
<section class="shell py-6 sm:py-9">
    <header class="relative isolate overflow-hidden rounded-[1.75rem] bg-gradient-to-br from-campus-900 via-campus-700 to-campus-500 px-5 py-6 text-white shadow-xl shadow-violet-950/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -right-10 -top-20 size-52 rounded-full border-[28px] border-white/[0.07]" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-28 left-[45%] size-56 rounded-full bg-coral-500/15 blur-2xl" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-xs font-black uppercase tracking-[0.18em] text-violet-200">Dashboard mahasiswa</p>
                <h1 id="student-greeting" class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Halo, Mahasiswa</h1>
                <p class="mt-2 text-sm text-violet-100/80">Kelola aktivitas dan tiket event kampusmu di sini.</p>
            </div>
            <a href="/events" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-coral-500 px-5 py-3 text-sm font-black text-campus-900 shadow-lg transition hover:bg-coral-600 sm:w-auto">Cari Event <span aria-hidden="true">→</span></a>
        </div>
    </header>

    <div class="mt-6 grid gap-5 lg:grid-cols-[.32fr_.68fr]">
        <aside class="card h-fit p-4 sm:p-5">
            <p class="section-kicker">Menu</p>
            <nav class="mt-3 flex flex-wrap gap-1">
                <a href="/dashboard" class="min-h-11 flex-1 rounded-xl bg-campus-50 px-3 py-3 text-sm font-bold text-campus-700">Ringkasan</a>
                <a href="/events" class="min-h-11 flex-1 rounded-xl px-3 py-3 text-sm font-bold text-slate-500 transition hover:bg-campus-50 hover:text-campus-700">Daftar Event</a>
                <button id="logout-button" class="min-h-11 w-full rounded-xl px-3 py-3 text-left text-sm font-bold text-red-600 transition hover:bg-red-50 sm:w-auto sm:flex-1" type="button">Keluar</button>
            </nav>
            <div class="mt-5 rounded-2xl bg-gradient-to-br from-[#F1ECFF] to-white p-4">
                <span class="grid size-10 place-items-center rounded-xl bg-white text-xl text-campus-600 shadow-sm" aria-hidden="true">✦</span>
                <p class="mt-3 text-sm font-bold text-campus-900">Siap untuk pengalaman baru?</p>
                <p class="mt-1 text-xs leading-5 text-slate-500">Jelajahi kegiatan kampus dan simpan tiket digitalmu.</p>
            </div>
        </aside>
        <div class="min-w-0">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="relative overflow-hidden rounded-2xl border border-[#e7dcfa] bg-gradient-to-br from-white to-[#F1ECFF] p-5 shadow-[0_12px_30px_rgba(37,19,77,0.06)]">
                    <span class="absolute -right-3 -top-5 size-20 rounded-full bg-campus-100/30" aria-hidden="true"></span>
                    <div class="relative flex items-center justify-between gap-3"><div><p class="text-sm font-semibold text-slate-500">Pendaftaran saya</p><p id="student-registration-count" class="mt-2 text-3xl font-black text-campus-900">-</p></div><span class="grid size-12 place-items-center rounded-2xl bg-white text-xl text-campus-600 shadow-sm" aria-hidden="true">▣</span></div>
                </div>
                <div class="relative overflow-hidden rounded-2xl border border-[#f9ddcf] bg-gradient-to-br from-white to-[#fff3ec] p-5 shadow-[0_12px_30px_rgba(37,19,77,0.06)]">
                    <span class="absolute -right-3 -top-5 size-20 rounded-full bg-coral-500/10" aria-hidden="true"></span>
                    <div class="relative flex items-center justify-between gap-3"><div><p class="text-sm font-semibold text-slate-500">Status akun</p><p class="mt-2 text-lg font-black text-emerald-600">Aktif</p></div><span class="grid size-12 place-items-center rounded-2xl bg-white text-xl text-coral-500 shadow-sm" aria-hidden="true">✓</span></div>
                </div>
            </div>
            <div class="card mt-5 p-5 sm:p-6">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"><div><p class="section-kicker">Aktivitasmu</p><h2 class="mt-1 text-xl font-black text-campus-900">Pendaftaran Saya</h2></div><a href="/events" class="text-sm font-bold text-campus-600 hover:text-campus-700">Cari event <span aria-hidden="true">→</span></a></div>
                <div id="student-registrations" class="mt-4 space-y-3"><p class="text-sm text-slate-500">Memuat pendaftaran...</p></div>
            </div>
        </div>
    </div>
</section>
@endsection
