@extends('layouts.app')
@section('title', 'Daftar Event - CampusEvent')
@section('content')
<section class="shell py-8 sm:py-12">
    <div class="relative overflow-hidden rounded-[1.75rem] border border-[#e7dcfa] bg-gradient-to-br from-white via-[#F1ECFF] to-[#f8f3ff] p-5 sm:p-8 lg:p-9">
        <div class="pointer-events-none absolute -right-12 -top-20 size-48 rounded-full border-[24px] border-white/70" aria-hidden="true"></div>
        <div class="pointer-events-none absolute right-8 top-10 size-5 rounded-full bg-coral-500/25 blur-sm" aria-hidden="true"></div>
        <div class="relative grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(18rem,22rem)] lg:items-end lg:gap-8">
            <div>
                <p class="section-kicker">CampusEvent · Katalog publik</p>
                <h1 class="mt-2 max-w-3xl text-2xl font-black leading-tight tracking-tight text-campus-900 sm:text-3xl lg:text-4xl">Temukan event favoritmu</h1>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500">Jelajahi kegiatan kampus dan temukan pengalaman berikutnya.</p>
            </div>
            <label class="relative block w-full lg:max-w-none">
                <span class="sr-only">Cari nama atau lokasi event</span>
                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-campus-500" aria-hidden="true">⌕</span>
                <input id="event-search" type="search" class="field mt-0 pl-11" placeholder="Cari nama atau lokasi" aria-label="Cari nama atau lokasi event">
            </label>
        </div>
    </div>
    <div class="mt-6 flex items-center justify-between gap-3">
        <p class="section-kicker">Semua kegiatan</p>
        <p id="event-result-count" class="rounded-full bg-campus-50 px-3 py-1.5 text-xs font-bold text-campus-700" aria-live="polite"></p>
    </div>
    <div id="events-grid" class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3"><p class="text-sm text-slate-500">Memuat event...</p></div>
</section>
@endsection
