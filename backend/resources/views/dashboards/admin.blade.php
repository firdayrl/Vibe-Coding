@extends('layouts.app')
@section('title', 'Dashboard Admin - CampusEvent')
@section('content')
<section class="shell py-6 sm:py-9">
    <header class="relative isolate overflow-hidden rounded-[1.75rem] bg-gradient-to-br from-campus-900 via-campus-700 to-campus-500 px-5 py-6 text-white shadow-xl shadow-violet-950/15 sm:px-8 sm:py-8">
        <div class="pointer-events-none absolute -right-10 -top-20 size-52 rounded-full border-[28px] border-white/[0.07]" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div><p class="text-xs font-black uppercase tracking-[0.18em] text-violet-200">Dashboard admin</p><h1 class="mt-2 text-3xl font-black tracking-tight sm:text-4xl">Kelola Event Kampus</h1><p class="mt-2 text-sm text-violet-100/80">Atur kegiatan dan pantau pendaftaran dalam satu ruang kerja.</p></div>
            <button id="admin-logout" class="inline-flex min-h-11 w-full items-center justify-center rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/20 sm:w-auto" type="button">Keluar</button>
        </div>
    </header>

    <div class="mt-5 grid gap-3 sm:grid-cols-3">
        <article class="relative overflow-hidden rounded-2xl border border-[#e9e1f8] bg-white p-4 shadow-[0_12px_30px_rgba(37,19,77,0.06)] sm:p-5">
            <div class="flex items-center justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Total event</p><p id="admin-stat-total" class="mt-2 text-3xl font-black text-campus-900">-</p></div><span class="grid size-11 place-items-center rounded-2xl bg-campus-50 text-xl text-campus-600" aria-hidden="true">▦</span></div>
        </article>
        <article class="relative overflow-hidden rounded-2xl border border-[#e9e1f8] bg-gradient-to-br from-white to-[#F1ECFF] p-4 shadow-[0_12px_30px_rgba(37,19,77,0.06)] sm:p-5">
            <div class="flex items-center justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Event aktif</p><p id="admin-stat-active" class="mt-2 text-3xl font-black text-campus-900">-</p></div><span class="grid size-11 place-items-center rounded-2xl bg-white text-xl text-campus-600 shadow-sm" aria-hidden="true">✦</span></div>
        </article>
        <article class="relative overflow-hidden rounded-2xl border border-[#f9ddcf] bg-gradient-to-br from-white to-[#fff3ec] p-4 shadow-[0_12px_30px_rgba(37,19,77,0.06)] sm:p-5">
            <div class="flex items-center justify-between gap-3"><div><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Sisa kuota</p><p id="admin-stat-quota" class="mt-2 text-3xl font-black text-campus-900">-</p></div><span class="grid size-11 place-items-center rounded-2xl bg-white text-xl text-[#d66b43] shadow-sm" aria-hidden="true">⌁</span></div>
        </article>
    </div>

    <div class="mt-6 grid gap-5 lg:grid-cols-[minmax(18rem,.82fr)_minmax(0,1.18fr)]">
        <aside class="card h-fit overflow-hidden">
            <div class="bg-gradient-to-r from-[#F1ECFF] to-white px-5 py-4">
                <p class="section-kicker">Publikasikan</p>
                <h2 class="mt-1 text-lg font-black text-campus-900">Buat Event</h2>
            </div>
            <div class="p-5">
            <form id="admin-event-form" class="mt-4 space-y-3">
                <div><label class="label" for="admin-name">Nama Event</label><input id="admin-name" name="name" class="field" required></div>
                <div><label class="label" for="admin-description">Deskripsi</label><textarea id="admin-description" name="description" class="field min-h-24" required></textarea></div>
                <div><label class="label" for="admin-organizer">Penyelenggara</label><input id="admin-organizer" name="organizer" class="field" required></div>
                <div><label class="label" for="admin-location">Lokasi</label><input id="admin-location" name="location" class="field" required></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="label" for="admin-starts">Mulai</label><input id="admin-starts" name="starts_at" class="field" type="datetime-local" required></div>
                    <div><label class="label" for="admin-ends">Selesai</label><input id="admin-ends" name="ends_at" class="field" type="datetime-local" required></div>
                </div>
                <div><label class="label" for="admin-quota">Kuota</label><input id="admin-quota" name="quota" class="field" type="number" min="1" required></div>
                <div id="admin-event-alert"></div>
                <button class="btn-primary w-full" type="submit">Buat Event</button>
            </form>
            </div>
        </aside>

        <div class="card min-w-0 overflow-hidden">
            <div class="flex flex-col gap-3 bg-gradient-to-r from-white to-[#F1ECFF] px-5 py-4 sm:flex-row sm:items-center sm:justify-between"><div><p class="section-kicker">Aktivitas</p><h2 class="mt-1 text-xl font-black text-campus-900">Event Terdaftar</h2></div><button id="admin-refresh" class="btn-secondary w-full sm:w-auto" type="button">Muat Ulang</button></div>
            <div id="admin-events" class="space-y-3 p-5"><p class="text-sm text-slate-500">Memuat event...</p></div>
        </div>
    </div>

    <dialog id="admin-edit-event-dialog" aria-labelledby="admin-edit-event-title" class="m-auto max-h-[90vh] w-[min(42rem,calc(100%_-_2rem))] overflow-y-auto rounded-3xl p-0 shadow-2xl backdrop:bg-slate-950/60">
        <div class="overflow-hidden rounded-3xl bg-white">
            <header class="flex items-start justify-between gap-4 bg-gradient-to-r from-[#F1ECFF] to-white px-5 py-4 sm:px-6">
                <div>
                    <p class="section-kicker">Pengelolaan</p>
                    <h2 id="admin-edit-event-title" class="mt-1 text-xl font-black text-campus-900">Edit Event</h2>
                </div>
                <button class="admin-edit-event-close btn-secondary min-h-10 shrink-0" type="button" aria-label="Tutup form edit">Tutup</button>
            </header>
            <form id="admin-edit-event-form" class="space-y-3 p-5 sm:p-6">
                <div><label class="label" for="admin-edit-name">Nama Event</label><input id="admin-edit-name" name="name" class="field" maxlength="150" required></div>
                <div><label class="label" for="admin-edit-description">Deskripsi</label><textarea id="admin-edit-description" name="description" class="field min-h-24" required></textarea></div>
                <div><label class="label" for="admin-edit-organizer">Penyelenggara</label><input id="admin-edit-organizer" name="organizer" class="field" maxlength="150" required></div>
                <div><label class="label" for="admin-edit-location">Lokasi</label><input id="admin-edit-location" name="location" class="field" maxlength="200" required></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="label" for="admin-edit-starts">Mulai (WITA)</label><input id="admin-edit-starts" name="starts_at" class="field" type="datetime-local" required></div>
                    <div><label class="label" for="admin-edit-ends">Selesai (WITA)</label><input id="admin-edit-ends" name="ends_at" class="field" type="datetime-local" required></div>
                </div>
                <div><label class="label" for="admin-edit-quota">Kuota</label><input id="admin-edit-quota" name="quota" class="field" type="number" min="1" required></div>
                <div id="admin-edit-event-alert" aria-live="polite"></div>
                <footer class="flex flex-col-reverse gap-2 pt-2 sm:flex-row sm:justify-end">
                    <button class="admin-edit-event-close btn-secondary" type="button">Batal</button>
                    <button class="btn-primary" type="submit">Simpan Perubahan</button>
                </footer>
            </form>
        </div>
    </dialog>

    <section class="card mt-6 min-w-0 overflow-hidden">
        <header class="bg-gradient-to-r from-white to-[#F1ECFF] px-5 py-4">
            <p class="section-kicker">Peserta</p>
            <h2 class="mt-1 text-xl font-black text-campus-900">Daftar Peserta Event</h2>
            <p class="mt-1 text-sm text-slate-500">Pilih event untuk melihat pendaftaran dan status kehadiran mahasiswa.</p>
        </header>
        <div class="p-5">
            <div class="grid gap-3 md:grid-cols-2">
                <div>
                    <label class="label" for="admin-participant-event">Event</label>
                    <select id="admin-participant-event" class="field">
                        <option value="">Memuat event...</option>
                    </select>
                </div>
                <div>
                    <label class="label" for="admin-participant-search">Cari nama atau NIM</label>
                    <input id="admin-participant-search" class="field" type="search" placeholder="Ketik nama mahasiswa atau NIM">
                </div>
            </div>
            <p id="admin-participant-count" class="mt-4 text-xs font-semibold text-slate-500" aria-live="polite"></p>
            <div id="admin-participants" class="mt-3 min-w-0">
                <p class="text-sm text-slate-500">Pilih event untuk memuat daftar peserta.</p>
            </div>
        </div>
    </section>

    <section class="group mt-6 overflow-hidden rounded-[1.75rem] border border-[#e9e1f8] bg-white shadow-[0_16px_40px_rgba(37,19,77,0.08)] transition duration-300 hover:border-campus-100">
        <header class="relative overflow-hidden bg-gradient-to-br from-campus-900 via-campus-700 to-campus-500 px-5 py-6 text-white sm:px-7 sm:py-7">
            <div class="pointer-events-none absolute -right-10 -top-14 size-44 rounded-full border-[22px] border-white/10"></div>
            <div class="pointer-events-none absolute -bottom-24 left-[38%] size-40 rounded-full bg-coral-500/15"></div>
            <div class="relative grid gap-5 lg:grid-cols-[1fr_auto] lg:items-end">
                <div class="max-w-3xl">
                    <span class="badge border border-white/20 bg-white/15 text-violet-100">Demonstrasi sistem</span>
                    <h2 class="mt-3 text-xl font-black sm:text-2xl">Uji Pencegahan Ticket Overselling</h2>
                    <p class="mt-2 text-sm leading-6 text-violet-100">
                        Pengujian pendaftaran paralel melalui API nyata. Kesiapan worker diperiksa sebelum data sementara dibuat,
                        lalu seluruh fixture dibersihkan setelah hasil database diverifikasi.
                    </p>
                </div>
                <div class="grid grid-cols-2 gap-3 sm:min-w-[17rem]">
                    <div class="rounded-xl border border-white/20 bg-white/10 px-4 py-3 backdrop-blur-sm">
                        <p class="text-xs font-bold uppercase tracking-wide text-white/70">Total request</p>
                        <p id="concurrency-demo-total" class="mt-1 text-lg font-black">Belum dijalankan</p>
                    </div>
                    <div class="rounded-xl border border-white/20 bg-coral-500/20 px-4 py-3 backdrop-blur-sm">
                        <p class="text-xs font-bold uppercase tracking-wide text-white/70">Kuota pengujian</p>
                        <p id="concurrency-demo-quota" class="mt-1 text-lg font-black">Belum dijalankan</p>
                    </div>
                </div>
            </div>
        </header>
        <div class="p-5 sm:p-7">
            <div id="concurrency-demo-alert" aria-live="polite"></div>
            <div id="concurrency-demo-results" class="mt-4"></div>
            <div class="mt-5 flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs leading-5 text-slate-500">
                    Hasil, status, dan rincian respons ditampilkan dari hasil API untuk setiap eksekusi.
                </p>
                <button id="run-concurrency-demo" class="btn-primary w-full shrink-0 sm:w-auto" type="button">
                    Jalankan Simulasi 100 Mahasiswa
                </button>
            </div>
        </div>
    </section>
</section>
@endsection
