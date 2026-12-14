@extends('layouts.app')
@section('title', 'Check-in QR - CampusEvent')
@section('content')
<section class="shell relative isolate grid min-h-[calc(100vh-8rem)] place-items-center overflow-hidden py-8 sm:py-12">
    <div class="pointer-events-none absolute left-[8%] top-12 size-40 rounded-full bg-campus-100/25 blur-3xl" aria-hidden="true"></div>
    <div class="pointer-events-none absolute bottom-8 right-[10%] size-40 rounded-full bg-coral-500/10 blur-3xl" aria-hidden="true"></div>
    <div class="relative grid w-full max-w-4xl overflow-hidden rounded-[2rem] border border-[#e9e1f8] bg-white shadow-[0_24px_70px_rgba(37,19,77,0.10)] md:grid-cols-[.8fr_1.2fr]">
        <aside class="relative hidden overflow-hidden bg-gradient-to-br from-campus-900 via-campus-700 to-campus-500 p-8 text-white md:flex md:flex-col md:justify-between">
            <div class="pointer-events-none absolute -right-20 -top-20 size-60 rounded-full border-[32px] border-white/[0.07]" aria-hidden="true"></div>
            <div class="relative">
                <span class="grid size-12 place-items-center rounded-2xl bg-coral-500 text-xl text-campus-900">⌗</span>
                <p class="mt-10 text-xs font-black uppercase tracking-[0.18em] text-violet-200">Akses petugas</p>
                <h2 class="mt-3 text-3xl font-black leading-tight">Validasi tiket dengan percaya diri.</h2>
                <p class="mt-4 text-sm leading-6 text-violet-100/80">Pastikan event yang dipilih benar sebelum memproses token dari tiket peserta.</p>
            </div>
            <div class="relative rounded-2xl border border-white/15 bg-white/10 p-4 text-sm font-semibold text-violet-100 backdrop-blur">Setiap tiket hanya dapat digunakan sesuai status yang tercatat.</div>
        </aside>
        <div class="p-5 sm:p-8">
            <p class="section-kicker">Check-in</p>
            <h1 class="mt-2 text-3xl font-black tracking-tight text-campus-900">Validasi Tiket</h1>
            <p class="mt-2 text-sm leading-6 text-slate-500">Masukkan event dan QR token untuk memeriksa tiket peserta.</p>
            <div class="mt-6 rounded-2xl bg-[#F1ECFF] p-4">
                <form id="check-in-page-form" class="space-y-4">
                    <div><label class="label" for="standalone-event">Event</label><input id="standalone-event" name="event_id" class="field" type="number" required></div>
                    <div><label class="label" for="standalone-token">QR Token</label><input id="standalone-token" name="qr_token" class="field font-mono" maxlength="64" required placeholder="Masukkan token tiket"></div>
                    <div id="standalone-check-in-alert"></div>
                    <button class="btn-coral w-full" type="submit">Validasi &amp; Check-in</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
