@extends('layouts.app')
@section('title', 'Dashboard Panitia - CampusEvent')
@section('content')
<section class="shell py-6 sm:py-9">
    <header class="relative isolate overflow-hidden rounded-[1.75rem] bg-gradient-to-br from-campus-900 via-campus-700 to-campus-500 px-5 py-6 text-white shadow-xl shadow-violet-950/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -right-10 -top-20 size-52 rounded-full border-[28px] border-white/[0.07]" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div><p class="text-xs font-black uppercase tracking-[0.18em] text-violet-200">Dashboard panitia</p><h1 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Check-in Peserta</h1><p class="mt-2 text-sm text-violet-100/80">Validasi tiket dan pantau kehadiran event yang ditugaskan.</p></div>
            <button id="panitia-logout" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/20 sm:w-auto" type="button">Keluar</button>
        </div>
    </header>

    <div class="mt-6 grid gap-5 lg:grid-cols-[minmax(16rem,.7fr)_minmax(0,1.3fr)]">
        <aside class="card h-fit overflow-hidden">
            <div class="bg-gradient-to-r from-[#F1ECFF] to-white px-5 py-4"><p class="section-kicker">Agenda</p><h2 class="mt-1 text-lg font-black text-campus-900">Event Ditugaskan</h2></div>
            <div id="panitia-events" class="space-y-2 p-5"><p class="text-sm text-slate-500">Memuat penugasan...</p></div>
        </aside>
        <div class="card min-w-0 overflow-hidden">
            <div class="bg-gradient-to-r from-white to-[#F1ECFF] px-5 py-4"><p class="section-kicker">Pemindaian</p><h2 class="mt-1 text-lg font-black text-campus-900">Validasi QR Token</h2><p class="mt-1 text-sm text-slate-500">Pilih event, lalu masukkan token dari tiket peserta.</p></div>
            <div class="p-5">
            <form id="check-in-form" class="mt-5 space-y-4">
                <div><label class="label" for="check-in-event">Event</label><select id="check-in-event" name="event_id" class="field" required><option value="">Pilih event</option></select></div>
                <div><label class="label" for="check-in-token">Kode token tiket</label><input id="check-in-token" name="qr_token" class="field font-mono" maxlength="64" autocomplete="off" required></div>
                <div id="check-in-preview" class="hidden rounded-2xl border border-[#e9e1f8] bg-[#F1ECFF]/60 p-4" aria-live="polite"></div>
                <div id="check-in-alert" aria-live="polite"></div>
                <div class="grid gap-2 sm:grid-cols-2">
                    <button id="check-in-verify" class="btn-secondary w-full" type="button">Periksa Token</button>
                    <button id="check-in-confirm" class="btn-coral w-full" type="submit" hidden disabled>Konfirmasi Check-in</button>
                </div>
            </form>
            </div>
        </div>
    </div>
    <div class="card mt-6 overflow-hidden">
        <div class="bg-gradient-to-r from-white to-[#F1ECFF] px-5 py-4"><p class="section-kicker">Kehadiran</p><h2 class="mt-1 text-lg font-black text-campus-900">Daftar Peserta</h2></div>
        <div class="p-5">
            <label class="label" for="panitia-participant-search">Cari nama atau NIM</label>
            <input id="panitia-participant-search" class="field" type="search" placeholder="Ketik nama mahasiswa atau NIM">
            <p id="panitia-participant-count" class="mt-4 text-xs font-semibold text-slate-500" aria-live="polite"></p>
            <div id="panitia-participants" class="mt-4 min-w-0">
                <p class="text-sm text-slate-500">Pilih event yang ditugaskan untuk melihat peserta dan status check-in.</p>
            </div>
        </div>
    </div>
</section>
@endsection
