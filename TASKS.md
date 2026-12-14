# CampusEvent — Status Pekerjaan Aktual

**Sistem Pendaftaran Event dan Tiket Kampus**

| Atribut | Keterangan |
| --- | --- |
| Nama proyek | CampusEvent |
| Acuan utama | `REQUIREMENTS.md`, `ARCHITECTURE.md`, dan `RULES.md` |
| Versi status | Sinkronisasi kode 14 Desember 2026 |
| Repository | https://github.com/firdayrl/Vibe-Coding |
| Lokasi lokal | `C:\xampp1\htdocs\CampusEventt` |

## 1. Legenda Status

| Status | Arti |
| --- | --- |
| `DONE` | Implementasi tersedia dan diuji dengan bukti aktual. |
| `IMPLEMENTED` | Implementasi tersedia, tetapi verifikasi tertentu masih terbatas. |
| `PARTIAL` | Sebagian kebutuhan tersedia; pemeriksaan lanjutan masih diperlukan. |
| `BLOCKED` | Bergantung pada konfigurasi atau persetujuan pengguna. |
| `NOT APPLICABLE` | Tidak menjadi fitur MVP atau tidak ada pada rancangan skema. |

## 2. Ringkasan Fase

| Fase | Cakupan | Status |
| --- | --- | --- |
| 0 — Lingkungan | XAMPP, PHP, Composer, Node.js, MariaDB, WITA | `PARTIAL` |
| 1 — Fondasi | Struktur project, `.gitignore`, Tailwind | `DONE` |
| 2 — Laravel/Sanctum/API | Framework, routing, JSON, throttling, zona waktu | `IMPLEMENTED` |
| 3 — Database | Migration users, events, registrations, tickets, committees | `IMPLEMENTED` |
| 4 — Autentikasi | Login, register, logout, role middleware | `DONE` |
| 5 — Manajemen Event | Katalog, detail, CRUD, pembatalan, daftar panitia | `DONE` |
| 6 — Pendaftaran | Transaksi, lock event, kuota, duplikasi, tiket | `DONE` |
| 7 — QR dan Check-in | QR token, detail tiket, validasi, check-in sekali pakai | `DONE` |
| 8 — Frontend | Landing, katalog, detail, dashboard per role | `DONE` |
| 9 — Pengujian | Feature test, syntax, build | `DONE` |
| 10 — Concurrency demo | 100 mahasiswa, Run ID, cleanup | `DONE` |

## 3. Status Berdasarkan ID Task Lama

Daftar ID lama dipertahankan sebagai referensi. Status tidak lagi berasal dari rencana awal.

| Rentang TASK | Nama Area | Status Aktual | Bukti |
| --- | --- | --- | --- |
| TASK-001 s.d. TASK-005 | Lingkungan dan WITA | `PARTIAL` | PHP, Laravel, dan WITA aktif. Integrasi Apache-PHP 8.5 serta dokumentasi lingkungan perlu diperbarui. |
| TASK-006 s.d. TASK-009 | Fondasi dan Tailwind | `DONE` | Struktur backend/frontend/docs tersedia; `.gitignore`; Tailwind CLI/Vite berhasil build. |
| TASK-010 s.d. TASK-015 | Laravel, Sanctum, API, Apache | `IMPLEMENTED` | Laravel API v1, Sanctum, throttling, renderer kesalahan, dan route tersedia. Konfigurasi Apache perlu verifikasi lokal. |
| TASK-016 s.d. TASK-022 | Database dan constraint | `IMPLEMENTED` | Migration users, events, registrations, tickets, event_committees, dan Sanctum tersedia. Fitur diuji memakai SQLite in-memory; verifikasi semua CHECK/locking di MariaDB harus dibedakan dari hasil tes tersebut. |
| TASK-023 s.d. TASK-029 | Autentikasi dan otorisasi | `DONE` | Login/register/logout, hash password, Sanctum, role middleware, dan tes keamanan tersedia. |
| TASK-030 s.d. TASK-038 | Event dan panitia | `DONE` | Daftar/detail publik, CRUD admin, pembatalan, soft delete, penugasan, dan daftar peserta tersedia. |
| TASK-039 s.d. TASK-047 | Pendaftaran dan overselling | `DONE` | `RegistrationService` memakai transaksi, `lockForUpdate()`, guarded decrement, unique constraint, dan QR unik. |
| TASK-048 s.d. TASK-054 | Tiket, peserta, dan check-in | `DONE` | Detail tiket, token asli, preview token, check-in sekali pakai, dan scope panitia tersedia. |
| TASK-055 s.d. TASK-063 | Frontend per role | `DONE` | Blade dan JavaScript menyediakan landing, katalog, detail, dashboard, tiket, dan check-in. |
| TASK-064 s.d. TASK-070 | Pengujian menyeluruh | `DONE` | Feature test autentikasi, presentasi, peserta, tiket, dan concurrency tersedia. |
| TASK-071 s.d. TASK-077 | Concurrency dan demonstrasi | `DONE` | Demo overselling, worker readiness, Run ID, cleanup exception-safe, dan pengujian berulang tersedia. |

## 4. Fitur yang Terverifikasi

- Registrasi mahasiswa dan login NIM/username.
- Middleware role untuk mahasiswa, admin, dan panitia.
- Katalog/detail event publik.
- Pembuatan, edit, pembatalan, dan penghapusan aman event oleh admin.
- Soft delete event tanpa peserta; event berpeserta dibatalkan.
- Pendaftaran dengan transaksi database dan `lockForUpdate()`.
- Pencegahan pendaftaran ganda dan kuota negatif.
- Tiket dengan token QR 64 karakter.
- Detail tiket hanya untuk pemilik mahasiswa.
- Validasi token sebelum konfirmasi check-in.
- Check-in sekali pakai dengan waktu dan petugas tersimpan.
- Pembatasan panitia pada event yang ditugaskan.
- Daftar peserta dengan pencarian nama/NIM.
- Simulasi overselling 100 permintaan dan kuota 5.
- Build frontend root dan backend.
- Penyimpanan waktu sesuai WITA pada form/create/edit.

## 5. Belum Dinyatakan Tuntas

- Verifikasi live menggunakan akun mahasiswa/panitia milik pengguna belum dilakukan pada sesi pengujian terakhir.
- Assignment panitia untuk Event 26 belum dilakukan karena membutuhkan sesi admin.
- Pemeriksaan visual seluruh breakpoint belum digabungkan sebagai bukti otomatis.
- Integrasi Apache dengan PHP 8.5.5 perlu diperiksa ulang pada lingkungan XAMPP aktual.
- Pemeriksaan data production MariaDB tidak boleh dilakukan tanpa persetujuan.

## 6. Bukti Pengujian Terakhir

- Laravel test suite lengkap: `31` tes lulus, `271` assertion.
- Pemeriksaan sintaks PHP untuk controller, route, seeder, dan test: lulus.
- `node --check resources/js/app.js`: lulus.
- `npm run build` pada backend: lulus.
- Build memakai Vite dan Tailwind CSS v4.
- Pengujian Laravel menggunakan SQLite in-memory melalui `phpunit.xml`.
- Tidak ada migration, reset, atau penghapusan data production yang dijalankan untuk sinkronisasi ini.

## 7. Aturan Pembaruan Task

1. Status `DONE` hanya diberikan setelah kode tersedia dan pengujian relevan lulus.
2. Jangan menandai fitur live sebagai selesai hanya berdasarkan unit test atau build.
3. Pembaruan database atau migration memerlukan persetujuan terpisah.
4. Kebutuhan baru ditambahkan setelah task lama dengan ID lanjutan.
5. TASKS.md harus diperbarui bersama perubahan arsitektur atau kontrak API.
