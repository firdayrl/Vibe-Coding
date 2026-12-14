@extends('layouts.app')
@section('title', 'CampusEvent - Katalog Event Kampus')
@section('content')
<section class="relative isolate overflow-hidden bg-gradient-to-br from-campus-900 via-campus-700 to-campus-500 text-white">
    <div class="pointer-events-none absolute -right-36 -top-40 size-[30rem] rounded-full border-[48px] border-white/[0.06]" aria-hidden="true"></div>
    <div class="pointer-events-none absolute -bottom-48 left-[38%] size-[28rem] rounded-full bg-coral-500/15 blur-3xl" aria-hidden="true"></div>
    <div class="shell relative grid min-h-[500px] items-center gap-10 py-12 sm:py-16 lg:grid-cols-[1.1fr_.9fr]">
        <div class="max-w-3xl">
            <span class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/10 px-3.5 py-2 text-xs font-bold tracking-wide text-violet-100 backdrop-blur">
                <span class="size-2 rounded-full bg-coral-500"></span>
                Portal event kampus
            </span>
            <h1 class="mt-5 text-4xl font-black leading-[1.08] tracking-tight sm:text-5xl lg:text-6xl">
                Temukan ruang untuk <span class="text-[#D7C8FF]">belajar</span>, berkarya, dan terhubung.
            </h1>
            <p class="mt-5 max-w-2xl text-base leading-7 text-violet-100 sm:text-lg sm:leading-8">
                Jelajahi seminar, workshop, kompetisi, dan kegiatan kampus. Daftar, dapatkan tiket, lalu check-in dengan mudah.
            </p>
            <div class="mt-8 flex flex-wrap gap-3">
                <a href="/events" class="btn-coral">Jelajahi Event <span aria-hidden="true">→</span></a>
                <a href="/register" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-white/25 bg-white/5 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/10">Daftar Mahasiswa</a>
            </div>
            <p class="mt-5 text-xs font-semibold tracking-wide text-violet-100/75">Cari acara · Simpan tiket digital · Tunjukkan QR saat check-in</p>
        </div>

        <div class="relative mx-auto w-full max-w-md">
            <div class="pointer-events-none absolute -inset-5 rounded-[2.5rem] bg-gradient-to-br from-coral-500/25 to-violet-300/10 blur-2xl" aria-hidden="true"></div>
            <div class="relative overflow-hidden rounded-[2rem] border border-white/20 bg-white/[0.11] p-4 shadow-2xl shadow-violet-950/25 backdrop-blur-md sm:p-5">
                <div class="relative overflow-hidden rounded-[1.5rem] bg-gradient-to-br from-[#F1ECFF] to-white p-5 text-campus-900 sm:p-6">
                    <div class="pointer-events-none absolute -right-12 -top-16 size-40 rounded-full border-[22px] border-campus-100/40" aria-hidden="true"></div>
                    <div class="relative flex items-center justify-between gap-3">
                        <span class="section-kicker">CampusEvent</span>
                        <span class="grid size-10 place-items-center rounded-2xl bg-coral-500 text-xl shadow-lg shadow-coral-500/25" aria-hidden="true">✦</span>
                    </div>
                    <div class="relative mt-8 rounded-2xl bg-white p-5 shadow-[0_14px_35px_rgba(37,19,77,0.10)]">
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-campus-500">Jelajahi pengalaman baru</p>
                        <p class="mt-2 text-2xl font-black leading-tight text-campus-900">Event kampus, satu tempat.</p>
                        <div class="mt-5 flex items-end justify-between gap-3 border-t border-campus-50 pt-4">
                            <div>
                                <p id="landing-event-count" class="text-3xl font-black text-campus-700">-</p>
                                <p class="text-xs font-semibold text-slate-500">event tersedia</p>
                            </div>
                            <span class="rounded-full bg-campus-50 px-3 py-1.5 text-xs font-bold text-campus-700">Temukan milikmu</span>
                        </div>
                    </div>
                    <div class="relative mt-4 flex items-center gap-3 rounded-2xl bg-campus-900 px-4 py-3 text-white">
                        <span class="grid size-9 place-items-center rounded-xl bg-coral-500 text-lg text-campus-900" aria-hidden="true">↗</span>
                        <p class="text-sm font-bold">Mulai jelajahi kegiatan di sekitarmu</p>
                    </div>
                </div>
            </div>
            <span class="absolute -left-3 top-12 size-9 rounded-xl border border-white/20 bg-coral-500 shadow-lg shadow-violet-950/20 sm:-left-5" aria-hidden="true"></span>
            <span class="absolute -bottom-3 right-8 size-7 rounded-full bg-[#B9A4F5] shadow-lg shadow-violet-950/20" aria-hidden="true"></span>
        </div>
    </div>
</section>

<section class="shell py-12 sm:py-16">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="section-kicker">Katalog publik</p>
            <h2 class="mt-2 text-3xl font-black tracking-tight text-campus-900 sm:text-4xl">Event terbaru</h2>
            <p class="mt-2 text-sm text-slate-500">Pilih kegiatan yang membuat pengalaman kampusmu lebih berwarna.</p>
        </div>
        <a href="/events" class="inline-flex min-h-11 items-center font-bold text-campus-600 hover:text-campus-700">Lihat semua event <span class="ml-2" aria-hidden="true">→</span></a>
    </div>
    <div id="landing-events" class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
        <p class="text-sm text-slate-500">Memuat event...</p>
    </div>
</section>
@endsection
