# CampusEvent — Rencana Pelaksanaan Pekerjaan (TASKS)

**Sistem Pendaftaran Event dan Tiket Kampus**

| Atribut | Keterangan |
| --- | --- |
| Nama Proyek | CampusEvent |
| Jenis Dokumen | Rencana Pelaksanaan / Task Breakdown |
| Acuan Utama | `REQUIREMENTS.md` versi 1.1, `ARCHITECTURE.md` versi 1.2, `RULES.md` versi 1.0 |
| Versi Dokumen | 1.0 |
| Status | Rencana disetujui untuk pelaksanaan bertahap |
| Tanggal | 11 Desember 2026 |
| Jumlah Fase | 11 (Fase 0 s.d. Fase 10) |
| Jumlah Task | 77 (TASK-001 s.d. TASK-077) |
| Status Seluruh Task | 70 `NOT STARTED`, 6 `DONE` (TASK-001, TASK-002, TASK-004, TASK-005, TASK-006, TASK-009), 1 `BLOCKED` (TASK-003) |

---

## 0. Cara Menggunakan Dokumen Ini

1. Baca `REQUIREMENTS.md`, `ARCHITECTURE.md`, dan `RULES.md` sebelum mengerjakan task apa pun.
2. Kerjakan **satu task pada satu waktu**; jangan memulai task berikutnya sebelum kriteria selesai task berjalan terpenuhi.
3. Perbarui kolom status pada task setelah pekerjaan benar-benar diverifikasi, bukan setelah kode ditulis.
4. Task dengan penanda **[KRITIS]** berkaitan langsung dengan pencegahan overselling, konsistensi kuota, dan pembuktian hard problem. Task ini tidak boleh dilewati, digabung, atau disederhanakan.
5. ID task bersifat tetap. Task baru hanya boleh ditambahkan dengan nomor lanjutan setelah disetujui.
6. Jangan mengubah keputusan teknologi, skema, endpoint, atau strategi locking tanpa persetujuan dan tanpa memperbarui dokumen acuan.
7. Laporkan setiap penyelesaian task dengan format pada Bagian 6.

### 0.1 Arti Status

| Status | Arti |
| --- | --- |
| `NOT STARTED` | Task belum dikerjakan. Seluruh task pada dokumen ini berstatus ini. |
| `IN PROGRESS` | Task sedang dikerjakan dan belum memenuhi kriteria selesai. |
| `BLOCKED` | Task terhenti karena dependensi atau masalah lingkungan yang harus dilaporkan. |
| `DONE` | Seluruh kriteria selesai terverifikasi dan bukti pengujian dicatat. |

### 0.2 Prinsip Pemecahan Task

- Satu task menghasilkan satu hasil yang dapat diperiksa.
- Task tidak mencakup lebih dari satu tujuan utama.
- Pekerjaan pengujian dipisahkan dari pekerjaan implementasi agar hasil dapat diverifikasi ulang.
- Task yang menyentuh transaksi, locking, atau kuota selalu diikuti task pengujian integrasi.

---

## 1. Ringkasan Fase

| Fase | Nama Fase | Rentang Task | Jumlah | Fokus Utama |
| --- | --- | --- | --- | --- |
| 0 | Verifikasi Lingkungan | TASK-001 s.d. TASK-005 | 5 | Windows, XAMPP, PHP, Composer, Node.js, MariaDB, WITA |
| 1 | Fondasi Proyek dan Git | TASK-006 s.d. TASK-009 | 4 | Struktur folder, kebijakan rahasia, Git, Tailwind v4 CLI |
| 2 | Instalasi dan Konfigurasi Laravel 13 | TASK-010 s.d. TASK-015 | 6 | Laravel, `.env`, Sanctum, API v1, CORS, rate limit, Apache |
| 3 | Database, Migration, Constraint, Relasi | TASK-016 s.d. TASK-022 | 7 | 5 tabel bisnis, token Sanctum, constraint, seeder |
| 4 | Autentikasi, Sanctum, dan Otorisasi | TASK-023 s.d. TASK-029 | 7 | Registrasi, login, logout, peran, policy, 8 jam |
| 5 | Manajemen Event dan Penugasan Panitia | TASK-030 s.d. TASK-038 | 9 | Katalog publik, CRUD event, pembatalan, panitia |
| 6 | Pendaftaran dan Pencegahan Overselling | TASK-039 s.d. TASK-047 | 9 | Transaksi, lock, guarded update, tiket, rollback |
| 7 | E-ticket, QR Code, dan Check-in | TASK-048 s.d. TASK-054 | 7 | Riwayat, tiket, QR lokal, check-in, peserta |
| 8 | Frontend Mahasiswa, Admin, Panitia | TASK-055 s.d. TASK-063 | 9 | Tailwind, `api.js`, halaman per peran, QR |
| 9 | Integrasi dan Pengujian Menyeluruh | TASK-064 s.d. TASK-070 | 7 | Kontrak API, keamanan, E2E, performa, DoD |
| 10 | Concurrency, Perbaikan, Demonstrasi | TASK-071 s.d. TASK-077 | 7 | 100/5, check-in paralel, rollback, demo |

---

## 2. Daftar Task Kritis

| Task | Nama | Alasan Kritis |
| --- | --- | --- |
| TASK-039 | Transaksi dan urutan lock pendaftaran | Menentukan apakah kuota dapat terbaca basi. |
| TASK-040 | Guarded update kuota | Menjamin kuota tidak negatif dan tidak terlampaui. |
| TASK-041 | Pencegahan pendaftaran ganda | Menjaga BR-04 dan unique constraint tetap efektif. |
| TASK-042 | Penerbitan tiket dalam transaksi | Menjamin tiket tidak pernah terpisah dari pendaftaran. |
| TASK-043 | Validasi status event dan `starts_at` | Menutup pendaftaran tepat pada waktunya. |
| TASK-044 | Rollback dan kontrak kesalahan | Menjamin tidak ada data parsial saat gagal. |
| TASK-046 | Pengujian integrasi pendaftaran | Membuktikan perilaku kuota, duplikasi, dan rollback. |
| TASK-047 | Rekonsiliasi kuota | Membuktikan `remaining_quota` konsisten dengan data. |
| TASK-072 | Pengujian 100 permintaan, kuota 5 | Pembuktian utama hard problem. |
| TASK-073 | Pengulangan 3 kali dengan data bersih | Membuktikan hasil stabil, bukan kebetulan. |
| TASK-074 | Check-in paralel dan race pembatalan | Membuktikan serialisasi lock tetap benar. |
| TASK-075 | Injeksi kegagalan dan rollback | Membuktikan AC-HP-05. |

---

## 3. Fase dan Task

### Fase 0 — Verifikasi Lingkungan

Memastikan seluruh perangkat lunak dan konfigurasi dasar tersedia sebelum menulis kode. Tidak ada instalasi framework pada fase ini; instalasi komponen yang belum ada hanya dilakukan bila verifikasi membuktikan komponen tersebut wajib dan disetujui.

**Kriteria keluar fase:** seluruh versi dan konfigurasi tercatat pada `docs/environment.md`, dan tidak ada perbedaan versi yang menghalangi stack Laravel 13, PHP 8.5.5, MariaDB 10.4.32.

#### TASK-001 — Verifikasi Windows, XAMPP, dan PHP 8.5.5

- **Tujuan.** Memastikan sistem operasi dan PHP memenuhi kebutuhan runtime Laravel 13.
- **Deskripsi.** Catat versi Windows, lokasi instalasi XAMPP, hasil `php -v`, serta daftar ekstensi `ctype`, `filter`, `hash`, `mbstring`, `openssl`, `session`, `tokenizer`, dan `pdo_mysql`. Buat folder `docs/` dan tulis hasilnya ke `docs/environment.md` beserta tanggal pemeriksaan.
- **Acuan.** `ARCHITECTURE.md` §3.3, §10.3; `ARCHITECTURE.md` §11.4 E-01; `RULES.md` §1.1.
- **Dependensi.** Tidak ada.
- **Kriteria selesai.**
  - `php -v` menunjukkan PHP 8.5.5 dan hasilnya tercatat.
  - Seluruh ekstensi wajib terdaftar sebagai aktif.
  - `docs/environment.md` memuat versi Windows, path XAMPP, dan versi PHP.
- **Bukti.** `docs/environment.md` (11 Desember 2026).
- **Status.** `DONE`

#### TASK-002 — Verifikasi Apache, Port, dan Modul Rewrite

- **Tujuan.** Memastikan Apache XAMPP dapat menyajikan aplikasi Laravel dan frontend statis.
- **Deskripsi.** Periksa status Apache, port yang dipakai (80/443 atau alternatif), modul `mod_rewrite`, dan kemampuan mengarahkan document root. Catat konfigurasi yang direncanakan untuk `backend/public` dan folder `frontend/`.
- **Acuan.** `ARCHITECTURE.md` §10.3; `RULES.md` §1.2 butir 7.
- **Dependensi.** TASK-001.
- **Kriteria selesai.**
  - Apache berjalan dan halaman uji dapat diakses melalui `http://localhost`.
  - `mod_rewrite` aktif dan tercatat.
  - Port dan rencana document root tercatat di `docs/environment.md`.
- **Bukti.** `docs/environment.md` Bagian 9 (11 Desember 2026).
- **Status.** `DONE`

#### TASK-003 — Verifikasi MariaDB 10.4.32, InnoDB, dan CHECK Constraint

- **Tujuan.** Memastikan basis data mendukung transaksi, foreign key, locking, dan CHECK constraint.
- **Deskripsi.** Jalankan pemeriksaan versi server, `innodb_version`, dan uji sederhana pembuatan tabel dengan CHECK constraint. Buat database `campusevent` beserta user aplikasi, lalu catat hasilnya. Jangan mengubah skema final pada task ini.
- **Acuan.** `ARCHITECTURE.md` §3.3, §4.1, §6.8, §10.3; `ARCHITECTURE.md` §11.4 E-02; `RULES.md` §3.1.
- **Dependensi.** TASK-001.
- **Kriteria selesai.**
  - Versi server terbaca 10.4.32 dan InnoDB aktif.
  - Uji CHECK constraint menolak data tidak valid.
  - Database `campusevent` dan user aplikasi dapat diakses dengan hak yang diperlukan.
- **Bukti.** `docs/environment.md` Bagian 10 (11 Desember 2026).
- **Status.** `BLOCKED` — versi 10.4.32 dan CHECK constraint PASS; database serta akun aplikasi tercipta, tetapi password/grant dan koneksi aplikasi belum dapat diverifikasi karena tabel privilege `mysql.db` korup.

#### TASK-004 — Verifikasi Composer, Node.js, npm, dan Tailwind CLI

- **Tujuan.** Memastikan alat build backend dan frontend tersedia.
- **Deskripsi.** Periksa versi Composer, Node.js, npm, dan ketersediaan `npx @tailwindcss/cli`. Pastikan Composer dapat mengakses paket Laravel dan npm dapat memasang devDependency. Catat versi serta lokasi eksekusi.
- **Acuan.** `ARCHITECTURE.md` §3.2, §3.3, §9; `RULES.md` §1.2 butir 2.
- **Dependensi.** TASK-001.
- **Kriteria selesai.**
  - Versi Composer, Node.js, dan npm tercatat.
  - Perintah `npx @tailwindcss/cli --help` berhasil dijalankan.
  - Tidak ada paket proyek yang dipasang pada task ini.
- **Bukti.** Pemeriksaan aktual 12 Desember 2026: PHP 8.5.5 pada `C:\xampp\htdocs\php-8.5.5-Win32-vs17-x64\php.exe`; Composer 2.11.3 pada `C:\ProgramData\ComposerSetup\bin\composer.bat`; Node.js 24.16.0 pada `C:\Program Files\nodejs\node.exe`; npm 11.13.0; Tailwind CSS CLI 4.3.5 berhasil menampilkan `--help`. Koneksi HTTPS Packagist dan GitHub, serta npm registry, berhasil. Tidak ada `package.json`, `composer.json`, lockfile, atau `node_modules` pada proyek.
- **Status.** `DONE`

#### TASK-005 — Verifikasi Konsistensi WITA (UTC+8)

- **Tujuan.** Memastikan seluruh lapisan dapat memakai zona waktu yang sama.
- **Deskripsi.** Periksa zona waktu Windows, `date.timezone` PHP, dan `@@session.time_zone`/`@@global.time_zone` MariaDB. Uji konversi waktu dan catat rencana `APP_TIMEZONE=Asia/Makassar` serta offset koneksi database.
- **Acuan.** NFR-15; `ARCHITECTURE.md` §8.6, §10.3; Q-11; `ARCHITECTURE.md` §11.4 E-03.
- **Dependensi.** TASK-001, TASK-003.
- **Kriteria selesai.**
  - Selisih waktu PHP dan MariaDB terhadap UTC+8 terbukti nol.
  - Konfigurasi zona waktu yang akan dipakai Laravel dan koneksi database tercatat.
  - Tidak ada rencana penggunaan `+07:00` atau zona waktu lain.
- **Bukti.** Pemeriksaan aktual 12 Desember 2026 pada `docs/environment.md` Bagian 11: Windows memakai `Singapore Standard Time`/UTC+08:00; PHP CLI 8.5.5 memuat `C:\xampp\htdocs\php-8.5.5-Win32-vs17-x64\php.ini` dengan `date.timezone = Asia/Makassar` dan offset `+08:00`; MariaDB menghasilkan `TIMEDIFF(NOW(), UTC_TIMESTAMP()) = 08:00:00` dengan session/global timezone `SYSTEM`. Rancangan mencatat `APP_TIMEZONE=Asia/Makassar`.
- **Batasan.** Backend Laravel belum tersedia, sehingga pengujian runtime `APP_TIMEZONE` dan koneksi Laravel–MariaDB dilakukan pada TASK-011, bukan sebagai syarat penerapan konfigurasi pada TASK-005.
- **Status.** `DONE`

---

### Fase 1 — Fondasi Proyek dan Inisialisasi Git

Menyiapkan kerangka repositori, kebijakan berkas rahasia, dan toolchain frontend sebelum framework dipasang.

**Kriteria keluar fase:** struktur folder sesuai `ARCHITECTURE.md` §9, Git aktif dengan commit awal, dan build Tailwind v4 CLI berhasil menghasilkan `app.css`.

#### TASK-006 — Membuat Struktur Folder Proyek

- **Tujuan.** Menyediakan kerangka direktori yang sesuai rancangan.
- **Deskripsi.** Buat folder `backend/`, `frontend/`, `frontend/assets/css/`, `frontend/assets/js/`, `frontend/assets/vendor/`, `frontend/admin/`, `frontend/panitia/`, dan `docs/`. Jangan membuat file aplikasi atau source code pada task ini selain placeholder direktori.
- **Acuan.** `ARCHITECTURE.md` §9, §9.1.
- **Dependensi.** TASK-005.
- **Kriteria selesai.**
  - Seluruh folder pada struktur rancangan tersedia.
  - Tidak ada file HTML, PHP, atau JavaScript aplikasi yang dibuat.
  - Struktur tercatat pada laporan task.
- **Bukti.** Pemeriksaan aktual 12 Desember 2026: tersedia `backend/`, `backend/app/`, `backend/config/`, `backend/database/`, `backend/routes/`, `backend/tests/`, `frontend/`, `frontend/assets/css/`, `frontend/assets/js/`, `frontend/assets/vendor/`, `frontend/admin/`, `frontend/panitia/`, dan `docs/`. Folder `backend/` tidak memuat file PHP atau Laravel aplikasi. File HTML dan JavaScript frontend yang ada pada `frontend/` merupakan hasil pengembangan frontend pada tahap berikutnya dan tidak dibuat sebagai bagian pembentukan struktur TASK-006.
- **Status.** `DONE`

#### TASK-007 — Menyiapkan `.gitignore` dan Kebijakan Rahasia

- **Tujuan.** Mencegah rahasia dan dependensi masuk repositori.
- **Deskripsi.** Siapkan `.gitignore` untuk `.env`, `vendor/`, `node_modules/`, berkas log, cache, dan berkas sementara. Siapkan `backend/.env.example` hanya berisi nama variabel tanpa nilai rahasia. Pastikan hasil build CSS tidak dikecualikan tanpa keputusan tertulis.
- **Acuan.** `ARCHITECTURE.md` §8.6, §10.3; `RULES.md` §4.7.
- **Dependensi.** TASK-006.
- **Kriteria selesai.**
  - `.gitignore` memuat seluruh pola rahasia dan dependensi.
  - `.env.example` tidak memuat kredensial nyata.
  - Pemeriksaan `git status` tidak menampilkan `.env` atau `vendor/`.
- **Status.** `NOT STARTED`

#### TASK-008 — Inisialisasi Git dan Commit Awal

- **Tujuan.** Memulai riwayat versi proyek.
- **Deskripsi.** Jalankan `git init` pada root proyek, atur line ending ke LF dan encoding UTF-8, lalu buat commit awal yang memuat dokumen acuan serta struktur folder.
- **Acuan.** `RULES.md` §8 butir 1, 6, 8.
- **Dependensi.** TASK-007.
- **Kriteria selesai.**
  - Repositori Git aktif pada root proyek.
  - Commit awal berhasil dan memuat `REQUIREMENTS.md`, `ARCHITECTURE.md`, `RULES.md`, `TASKS.md`, serta struktur folder.
  - Tidak ada berkas rahasia pada commit.
- **Status.** `NOT STARTED`

#### TASK-009 — Menyiapkan Toolchain Tailwind CSS v4 CLI

- **Tujuan.** Menyediakan pipeline CSS-first tanpa CDN dan tanpa `tailwind.config.js`.
- **Deskripsi.** Inisialisasi `package.json`, pasang `@tailwindcss/cli` sebagai devDependency, buat `frontend/assets/css/tailwind.css` dengan `@import "tailwindcss";` dan direktif `@theme` dasar, lalu tambahkan skrip build `npx @tailwindcss/cli -i assets/css/tailwind.css -o assets/css/app.css --minify`.
- **Acuan.** Q-09/Q-19; `ARCHITECTURE.md` §3.1, §9; `RULES.md` §1.2 butir 2–4.
- **Dependensi.** TASK-006, TASK-004.
- **Kriteria selesai.**
  - `npm run build` menghasilkan `frontend/assets/css/app.css`.
  - Tidak ada `tailwind.config.js` dan tidak ada URL CDN.
  - Perintah build berjalan pada Node.js yang terverifikasi.
- **Bukti.** Pemeriksaan 12 Desember 2026: `package.json` menggunakan `@tailwindcss/cli` dan `tailwindcss` versi 4.3.5; `npm run build` menghasilkan `frontend/assets/css/app.css` dengan Tailwind CLI 4.3.5. Tidak ada `tailwind.config.js` dan tidak ada URL CDN.
- **Status.** `DONE`

---

### Fase 2 — Instalasi dan Konfigurasi Laravel 13

Memasang Laravel 13 sebagai REST API dan menghubungkannya dengan MariaDB, Sanctum, CORS, serta Apache.

**Kriteria keluar fase:** aplikasi Laravel berjalan melalui Apache di `backend/public`, seluruh endpoint berada di prefiks `/api/v1`, dan permintaan tidak valid menghasilkan respons JSON.

#### TASK-010 — Instalasi Laravel 13 ke Folder `backend/`

- **Tujuan.** Menyediakan kerangka REST API Laravel 13.
- **Deskripsi.** Jalankan instalasi Laravel 13 melalui Composer ke folder `backend/`, verifikasi versi framework dan PHP, lalu pastikan struktur standar Laravel tersedia. Catat versi Laravel dan Composer yang dipakai.
- **Acuan.** Q-07/Q-14; `ARCHITECTURE.md` §3.1, §3.3, §9; `RULES.md` §1.1.
- **Dependensi.** TASK-008.
- **Kriteria selesai.**
  - `php artisan --version` menunjukkan Laravel 13.
  - Tidak ada error kompatibilitas PHP.
  - Versi Laravel tercatat di `docs/environment.md`.
- **Status.** `NOT STARTED`

#### TASK-011 — Konfigurasi `.env`, `APP_KEY`, Database, dan Waktu

- **Tujuan.** Menghubungkan Laravel dengan MariaDB dan WITA.
- **Deskripsi.** Salin `.env.example` menjadi `.env`, buat `APP_KEY`, atur koneksi database `campusevent`, `APP_URL`, `APP_ENV`, `APP_DEBUG`, serta `APP_TIMEZONE=Asia/Makassar`. Pastikan koneksi database memakai offset UTC+8.
- **Acuan.** NFR-15; Q-11; `ARCHITECTURE.md` §8.6, §10.3; `RULES.md` §3.1 butir 4.
- **Dependensi.** TASK-010.
- **Kriteria selesai.**
  - `php artisan about` atau koneksi uji berhasil ke database.
  - `APP_KEY` terisi dan `.env` tidak masuk Git.
  - Waktu aplikasi dan database konsisten pada UTC+8.
- **Status.** `NOT STARTED`

#### TASK-012 — Konfigurasi Laravel Sanctum dan Masa Token 8 Jam

- **Tujuan.** Menyediakan autentikasi token sesuai FR-06 dan Q-21.
- **Deskripsi.** Pastikan Sanctum terpasang, jalankan migration `personal_access_tokens`, dan atur `SANCTUM_EXPIRATION=480`. Konfigurasikan guard API dan pastikan token yang kedaluwarsa ditolak.
- **Acuan.** FR-06, BR-17, NFR-01; Q-21; `ARCHITECTURE.md` §4.8, §8.1, §8.6.
- **Dependensi.** TASK-011.
- **Kriteria selesai.**
  - Tabel `personal_access_tokens` tersedia setelah migration.
  - Konfigurasi masa berlaku menunjukkan 480 menit.
  - Token tanpa hak akses ditolak dengan 401.
- **Status.** `NOT STARTED`

#### TASK-013 — Routing API v1 dan Format Respons JSON

- **Tujuan.** Menyeragamkan kontrak respons dan penanganan kesalahan.
- **Deskripsi.** Daftarkan seluruh route pada `routes/api.php` dengan prefiks `/api/v1`, buat `ApiExceptionRenderer` untuk format `success`, `message`, `data`, dan `error_code`, serta pastikan 404/422/500 tidak mengembalikan HTML.
- **Acuan.** `ARCHITECTURE.md` §5.1, §5.2, §5.5; `RULES.md` §2.4, §4.7.
- **Dependensi.** TASK-011.
- **Kriteria selesai.**
  - Seluruh route masa depan berada di bawah `/api/v1`.
  - Respons kesalahan berformat JSON konsisten.
  - `APP_DEBUG=false` tidak menampilkan stack trace.
- **Status.** `NOT STARTED`

#### TASK-014 — Konfigurasi CORS dan Rate Limiter

- **Tujuan.** Membatasi origin frontend dan menyiapkan seluruh batas laju permintaan.
- **Deskripsi.** Atur CORS hanya untuk origin frontend lokal yang eksplisit, lalu definisikan rate limiter: login 5/menit, registrasi akun 3/jam, pendaftaran event 10/menit, check-in 60/menit, dan endpoint baca 120/menit. Pastikan respons 429 memuat `Retry-After` bila relevan.
- **Acuan.** NFR-16; Q-08/Q-16; `ARCHITECTURE.md` §8.4; `RULES.md` §4.6.
- **Dependensi.** TASK-013.
- **Kriteria selesai.**
  - Konfigurasi CORS tidak memakai wildcard.
  - Kelima limiter terdefinisi dengan angka yang sama seperti dokumen acuan.
  - Uji sederhana menunjukkan respons 429.
- **Status.** `NOT STARTED`

#### TASK-015 — Konfigurasi Apache untuk `backend/public` dan Smoke Test

- **Tujuan.** Memastikan API dapat diakses melalui localhost tanpa `php artisan serve`.
- **Deskripsi.** Arahkan virtual host atau document root Apache ke `backend/public`, aktifkan rewrite, dan uji permintaan HTTP ke endpoint publik. Pastikan respons berupa JSON, bukan halaman HTML atau daftar direktori.
- **Acuan.** `ARCHITECTURE.md` §10.3; `RULES.md` §1.2 butir 7.
- **Dependensi.** TASK-013, TASK-014.
- **Kriteria selesai.**
  - `http://localhost/api/v1/...` dapat diakses melalui Apache.
  - Permintaan ke route yang belum ada menghasilkan JSON 404.
  - Tidak ada akses langsung ke folder `backend/` di luar `public/`.
- **Status.** `NOT STARTED`

---

### Fase 3 — Database, Migration, Constraint, dan Relasi

Membangun skema final melalui migration Laravel, termasuk seluruh constraint, index, dan relasi yang menjadi pertahanan terakhir integritas data.

**Kriteria keluar fase:** `php artisan migrate:fresh --seed` berhasil, seluruh constraint terpasang, dan pengujian integrasi membuktikan constraint menolak data tidak valid.

#### TASK-016 — Migration Tabel `users`

- **Tujuan.** Menyediakan tabel pengguna dengan identitas login tunggal sesuai peran.
- **Deskripsi.** Buat migration `users` dengan kolom `id`, `name`, `nim`, `username`, `password`, `role`, timestamp, serta `chk_users_identity`, `uq_users_nim`, dan `uq_users_username`.
- **Acuan.** FR-01, FR-02, FR-04; BR-01; `ARCHITECTURE.md` §4.3, §4.9.
- **Dependensi.** TASK-011.
- **Kriteria selesai.**
  - Migration berjalan tanpa error.
  - NIM dan username duplikat ditolak database.
  - Kombinasi identitas yang tidak sesuai peran ditolak CHECK constraint.
- **Status.** `NOT STARTED`

#### TASK-017 — Migration Tabel `events`

- **Tujuan.** Menyediakan data event beserta kuota, jadwal, pembatalan, dan soft delete.
- **Deskripsi.** Buat tabel `events` dengan kolom sesuai rancangan, `chk_events_schedule`, `chk_events_remaining`, `chk_events_quota_positive`, `chk_events_cancelled`, serta index `idx_events_status_starts`, `idx_events_deleted`, dan `idx_events_cancelled_by`.
- **Acuan.** FR-08, FR-09, FR-11, FR-31, FR-32; BR-02, BR-10, BR-14; Q-18, Q-20; `ARCHITECTURE.md` §4.4, §4.9.
- **Dependensi.** TASK-016.
- **Kriteria selesai.**
  - Seluruh kolom dan constraint terbentuk.
  - `ends_at <= starts_at`, kuota tidak positif, dan pembatalan tanpa aktor ditolak.
  - Index yang direncanakan tersedia.
- **Status.** `NOT STARTED`

#### TASK-018 — Migration Tabel `registrations`

- **Tujuan.** Mencatat pendaftaran unik mahasiswa per event.
- **Deskripsi.** Buat tabel `registrations` dengan foreign key ke `events` dan `users`, `uq_registrations_event_user`, dan `idx_registrations_user_time`.
- **Acuan.** FR-12 s.d. FR-19; BR-04, BR-05; HP-07; `ARCHITECTURE.md` §4.5, §4.9.
- **Dependensi.** TASK-017.
- **Kriteria selesai.**
  - Foreign key memakai `ON DELETE RESTRICT`.
  - Pasangan `(event_id, user_id)` duplikat ditolak.
  - Index riwayat pendaftaran tersedia.
- **Status.** `NOT STARTED`

#### TASK-019 — Migration Tabel `tickets`

- **Tujuan.** Menyediakan tiket unik dengan token QR dan status check-in.
- **Deskripsi.** Buat tabel `tickets` dengan `registration_id` unik, `qr_token CHAR(64)`, status `aktif`/`sudah_check_in`, `checked_in_at`, `checked_in_by`, `uq_tickets_registration`, `uq_tickets_qr_token`, `idx_tickets_status`, `chk_tickets_checkin_state`, dan foreign key terkait.
- **Acuan.** FR-20, FR-21, FR-24, FR-29; BR-06, BR-07; `ARCHITECTURE.md` §4.6, §4.9.
- **Dependensi.** TASK-018.
- **Kriteria selesai.**
  - Satu pendaftaran hanya dapat memiliki satu tiket.
  - Token QR duplikat ditolak.
  - Status `sudah_check_in` tanpa timestamp atau petugas ditolak.
- **Status.** `NOT STARTED`

#### TASK-020 — Migration Tabel `event_committees`

- **Tujuan.** Mencatat penugasan panitia per event.
- **Deskripsi.** Buat tabel `event_committees` dengan foreign key ke `events` dan `users`, `uq_committees_event_user`, dan `idx_committees_user_event`.
- **Acuan.** FR-36, FR-37; BR-18; Q-03; `ARCHITECTURE.md` §4.7, §4.9.
- **Dependensi.** TASK-017.
- **Kriteria selesai.**
  - Penugasan ganda pada event yang sama ditolak.
  - Foreign key memakai `ON DELETE RESTRICT`.
  - Index daftar penugasan panitia tersedia.
- **Status.** `NOT STARTED`

#### TASK-021 — Seeder Akun Admin dan Panitia

- **Tujuan.** Menyediakan akun awal untuk pengujian dan demonstrasi.
- **Deskripsi.** Buat `AdminSeeder` dan `PanitiaSeeder` dengan password yang di-hash, lalu pastikan akun hanya dibuat sekali (idempoten). Jangan menaruh password nyata pada repositori selain nilai demonstrasi yang disetujui.
- **Acuan.** FR-04; `ARCHITECTURE.md` §9, §10.3; `RULES.md` §3.1 butir 7.
- **Dependensi.** TASK-016, TASK-020.
- **Kriteria selesai.**
  - Seeder berjalan tanpa duplikasi saat dijalankan ulang.
  - Password tersimpan dalam bentuk hash.
  - Akun admin dan panitia dapat dipakai untuk login pada fase berikutnya.
- **Status.** `NOT STARTED`

#### TASK-022 — Verifikasi Skema dan Pengujian Integrasi Constraint

- **Tujuan.** Membuktikan skema final menolak seluruh data tidak valid.
- **Deskripsi.** Jalankan `migrate:fresh --seed`, periksa struktur tabel dan index, lalu buat pengujian integrasi untuk duplikasi NIM, duplikasi pendaftaran, kuota melebihi batas, tiket ganda, check-in tidak konsisten, dan penugasan ganda.
- **Acuan.** NFR-06, NFR-07; HP-07; `ARCHITECTURE.md` §4.9; `RULES.md` §3.2–§3.4.
- **Dependensi.** TASK-019, TASK-020, TASK-021.
- **Kriteria selesai.**
  - `migrate:fresh --seed` berhasil dari kondisi kosong.
  - Seluruh pengujian constraint lulus.
  - Tidak ada constraint yang dihapus atau dilemahkan.
- **Status.** `NOT STARTED`

---

### Fase 4 — Autentikasi, Sanctum, dan Otorisasi

Menerapkan registrasi, login, logout, pembatasan peran, dan policy objek.

**Kriteria keluar fase:** mahasiswa dapat registrasi dan login dengan NIM, admin/panitia login dengan username, token berlaku 8 jam, dan seluruh endpoint terlindungi menolak akses tanpa hak.

#### TASK-023 — Endpoint Registrasi Mahasiswa

- **Tujuan.** Memenuhi alur pembuatan akun mahasiswa.
- **Deskripsi.** Implementasikan `POST /api/v1/auth/register` dengan `RegisterRequest`, validasi NIM/nama/password, pemaksaan peran `mahasiswa`, dan pemetaan NIM duplikat menjadi respons 409/422 yang sesuai. Terapkan rate limit 3 akun/jam.
- **Acuan.** FR-01, FR-02, FR-03; BR-01; NFR-05, NFR-16; `ARCHITECTURE.md` §5.3.1, §8.4; `RULES.md` §4.
- **Dependensi.** TASK-022.
- **Kriteria selesai.**
  - Registrasi valid menghasilkan akun berperan `mahasiswa`.
  - NIM duplikat ditolak tanpa membuat akun kedua.
  - Input tidak valid menghasilkan 422 dengan pesan yang jelas.
- **Status.** `NOT STARTED`

#### TASK-024 — Endpoint Login NIM/Username dan Penerbitan Token

- **Tujuan.** Menyediakan autentikasi tunggal untuk seluruh peran.
- **Deskripsi.** Implementasikan `POST /api/v1/auth/login` menggunakan `identifier` dan `password`, verifikasi melalui hash, terbitkan token Sanctum, dan kembalikan `expires_at` delapan jam. Pesan gagal login tidak boleh mengungkap bagian yang salah.
- **Acuan.** FR-04, FR-05, FR-06; BR-17; Q-12, Q-21; `ARCHITECTURE.md` §5.4.1, §8.1.
- **Dependensi.** TASK-023.
- **Kriteria selesai.**
  - Mahasiswa berhasil login dengan NIM; admin/panitia dengan username.
  - Respons memuat token dan `expires_at` 8 jam.
  - Kredensial salah menghasilkan 401 tanpa membocorkan penyebab.
- **Status.** `NOT STARTED`

#### TASK-025 — Endpoint Logout dan Pencabutan Token

- **Tujuan.** Memungkinkan pengguna mengakhiri sesi secara aman.
- **Deskripsi.** Implementasikan `POST /api/v1/auth/logout` yang mencabut hanya token aktif. Pastikan token lain milik pengguna tidak ikut dicabut.
- **Acuan.** FR-07; `ARCHITECTURE.md` §5.3.2, §8.1.
- **Dependensi.** TASK-024.
- **Kriteria selesai.**
  - Token yang dipakai logout langsung ditolak pada permintaan berikutnya.
  - Token lain tetap berlaku.
  - Logout tanpa token menghasilkan 401.
- **Status.** `NOT STARTED`

#### TASK-026 — Middleware Peran dan Pengelompokan Route

- **Tujuan.** Menegakkan otorisasi berbasis peran di backend.
- **Deskripsi.** Buat `EnsureRole` dan kelompokkan route publik, mahasiswa, panitia, admin, serta route yang dapat diakses admin dan panitia. Pastikan pemeriksaan peran tidak bergantung pada data klien.
- **Acuan.** NFR-03, NFR-04; BR-11; `ARCHITECTURE.md` §5.3, §8.1; `RULES.md` §4.3.
- **Dependensi.** TASK-025.
- **Kriteria selesai.**
  - Peran yang tidak sesuai menerima 403.
  - Route publik tetap dapat diakses tanpa token.
  - Tidak ada endpoint yang lolos tanpa middleware yang direncanakan.
- **Status.** `NOT STARTED`

#### TASK-027 — Policy Objek untuk Event, Pendaftaran, Tiket, dan Panitia

- **Tujuan.** Membatasi akses pada tingkat objek, bukan hanya peran.
- **Deskripsi.** Implementasikan `EventPolicy`, `RegistrationPolicy`, `TicketPolicy`, dan `CommitteePolicy`, termasuk kepemilikan data mahasiswa dan cakupan panitia melalui `event_committees`.
- **Acuan.** FR-22, FR-30, FR-37; NFR-03; BR-18; Q-03, Q-05; `ARCHITECTURE.md` §8.1, §9.1.
- **Dependensi.** TASK-026.
- **Kriteria selesai.**
  - Mahasiswa tidak dapat membuka data pengguna lain.
  - Panitia tidak dapat mengakses event yang tidak ditugaskan.
  - Admin memiliki akses global sesuai matriks.
- **Status.** `NOT STARTED`

#### TASK-028 — Verifikasi Rate Limit Login dan Registrasi Akun

- **Tujuan.** Membuktikan perlindungan terhadap percobaan berulang.
- **Deskripsi.** Uji login ke-6 dalam satu menit dan registrasi ke-4 dalam satu jam dari identitas/IP yang sama. Pastikan respons 429 dan `Retry-After` pada login.
- **Acuan.** NFR-16; Q-08/Q-16; `ARCHITECTURE.md` §8.4; `RULES.md` §4.6.
- **Dependensi.** TASK-025.
- **Kriteria selesai.**
  - Login ke-6 menghasilkan 429 dengan `Retry-After`.
  - Registrasi melebihi batas menghasilkan 429.
  - Permintaan yang masih dalam batas tidak terganggu.
- **Status.** `NOT STARTED`

#### TASK-029 — Pengujian Feature Autentikasi dan Otorisasi

- **Tujuan.** Mengunci perilaku autentikasi sebelum fitur bisnis dibangun.
- **Deskripsi.** Buat pengujian untuk registrasi valid/duplikat, login tiap peran, kredensial salah, logout, 401 tanpa token, 403 peran salah, akses data sendiri, dan token kedaluwarsa menggunakan waktu uji.
- **Acuan.** FR-01 s.d. FR-07; NFR-01 s.d. NFR-04; `ARCHITECTURE.md` §10.1; `RULES.md` §7.2.
- **Dependensi.** TASK-027, TASK-028.
- **Kriteria selesai.**
  - Seluruh pengujian autentikasi dan otorisasi lulus.
  - Token berumur lebih dari 8 jam ditolak 401.
  - Hasil pengujian dicatat.
- **Status.** `NOT STARTED`

---

### Fase 5 — Manajemen Event dan Penugasan Panitia

Membangun katalog publik, pengelolaan event oleh admin, pembatalan, penghapusan aman, dan penugasan panitia.

**Kriteria keluar fase:** katalog publik menampilkan label status yang benar, admin dapat membuat/mengubah/membatalkan/menghapus event, dan cakupan panitia ditegakkan.

#### TASK-030 — Endpoint Daftar Event Publik dan Label Status

- **Tujuan.** Menampilkan katalog event sesuai status dan kuota.
- **Deskripsi.** Implementasikan `GET /api/v1/events` untuk event yang belum dihapus, termasuk event dibatalkan, dengan label "Aktif", "Kuota Penuh", "Tidak Aktif", atau "Dibatalkan" serta informasi ringkas event.
- **Acuan.** FR-08, FR-10, FR-11; Q-01, Q-20; `ARCHITECTURE.md` §5.3.1, §5.4.
- **Dependensi.** TASK-017, TASK-022.
- **Kriteria selesai.**
  - Event aktif, penuh, berakhir, dan dibatalkan tampil dengan label benar.
  - Event terhapus tidak tampil.
  - Endpoint dapat diakses tanpa token.
- **Status.** `NOT STARTED`

#### TASK-031 — Endpoint Detail Event Publik

- **Tujuan.** Menyediakan informasi lengkap sebelum pendaftaran.
- **Deskripsi.** Implementasikan `GET /api/v1/events/{id}` dengan deskripsi, jadwal, lokasi, kuota, dan sisa kuota. Pastikan event terhapus menghasilkan 404.
- **Acuan.** FR-09; Q-01; `ARCHITECTURE.md` §5.3.1.
- **Dependensi.** TASK-030.
- **Kriteria selesai.**
  - Detail event valid menampilkan seluruh data yang diwajibkan.
  - Event terhapus atau tidak ada menghasilkan 404.
  - Tidak ada data internal yang bocor.
- **Status.** `NOT STARTED`

#### TASK-032 — Endpoint Pembuatan Event oleh Admin

- **Tujuan.** Memungkinkan admin menambah event baru.
- **Deskripsi.** Implementasikan `POST /api/v1/events` dengan `StoreEventRequest`, validasi jadwal, kuota, dan field wajib, serta penyimpanan `remaining_quota = quota`.
- **Acuan.** FR-31, FR-35; BR-02; NFR-05; `ARCHITECTURE.md` §5.3.4.
- **Dependensi.** TASK-027, TASK-022.
- **Kriteria selesai.**
  - Admin dapat membuat event valid dan langsung tampil di katalog.
  - Input tidak valid menghasilkan 422.
  - Mahasiswa dan panitia menerima 403.
- **Status.** `NOT STARTED`

#### TASK-033 — Endpoint Perubahan Event dan Kuota

- **Tujuan.** Memungkinkan admin memperbarui data dan kuota secara aman.
- **Deskripsi.** Implementasikan `PATCH /api/v1/events/{id}` untuk data event dan kuota, dengan aturan kuota baru tidak boleh lebih kecil dari jumlah pendaftaran berhasil. Perubahan `remaining_quota` dihitung dari data pendaftaran, bukan dari nilai klien.
- **Acuan.** FR-32, FR-34, FR-35; BR-10; `ARCHITECTURE.md` §5.3.4.
- **Dependensi.** TASK-032.
- **Kriteria selesai.**
  - Perubahan data valid berhasil dan tercermin pada detail.
  - Kuota lebih kecil dari pendaftaran ditolak.
  - Klien tidak dapat menetapkan `remaining_quota` secara langsung.
- **Status.** `NOT STARTED`

#### TASK-034 — Pembatalan Event dengan Audit

- **Tujuan.** Membatalkan event tanpa menghapus riwayat.
- **Deskripsi.** Tangani `status = "dibatalkan"` pada `PATCH`, isi `cancelled_at` dan `cancelled_by` dari server, larang pengaktifan kembali, dan pertahankan event pada katalog publik dengan label "Dibatalkan".
- **Acuan.** FR-32; BR-14; Q-04, Q-18, Q-20; `ARCHITECTURE.md` §4.4, §5.4.5.
- **Dependensi.** TASK-033.
- **Kriteria selesai.**
  - Pembatalan mengisi waktu dan aktor yang benar.
  - Event tetap tampil di katalog dengan label "Dibatalkan".
  - Upaya mengaktifkan kembali event yang dibatalkan ditolak.
- **Status.** `NOT STARTED`

#### TASK-035 — Penghapusan Event dan Penurunan Status Tiket

- **Tujuan.** Menghapus event secara aman tanpa kehilangan riwayat.
- **Deskripsi.** Implementasikan `DELETE /api/v1/events/{id}` sebagai soft delete. Pastikan tiket dan pendaftaran tetap ada, serta status tampilan tiket menjadi "Tidak Berlaku".
- **Acuan.** FR-24, FR-33; BR-12; Q-04; `ARCHITECTURE.md` §5.3.4, §7.2.
- **Dependensi.** TASK-033.
- **Kriteria selesai.**
  - Event terhapus tidak tampil di katalog.
  - Baris pendaftaran, tiket, dan riwayat check-in tetap ada.
  - Tiket event terhapus terbaca sebagai "Tidak Berlaku".
- **Status.** `NOT STARTED`

#### TASK-036 — Endpoint Penugasan dan Pencabutan Panitia

- **Tujuan.** Memungkinkan admin mengelola panitia per event.
- **Deskripsi.** Implementasikan `GET`, `POST`, dan `DELETE /api/v1/events/{id}/committees`, validasi target berperan `panitia`, tangani penugasan ganda dengan 409 `COMMITTEE_ALREADY_ASSIGNED`, dan sediakan `GET /api/v1/me/committees` untuk panitia.
- **Acuan.** FR-36; Q-03; `ARCHITECTURE.md` §5.3.3, §5.3.4, §9.1.
- **Dependensi.** TASK-032, TASK-027.
- **Kriteria selesai.**
  - Admin dapat menugaskan dan mencabut panitia.
  - Pengguna non-panitia ditolak dengan `USER_NOT_PANITIA`.
  - Panitia melihat daftar penugasan miliknya sendiri.
- **Status.** `NOT STARTED`

#### TASK-037 — Penegakan Cakupan Panitia

- **Tujuan.** Membatasi panitia hanya pada event yang ditugaskan.
- **Deskripsi.** Terapkan pemeriksaan `event_committees` pada akses peserta dan check-in. Panitia yang tidak ditugaskan menerima 403 `NOT_ASSIGNED`; admin tetap memiliki akses global.
- **Acuan.** FR-37; BR-13, BR-18; Q-03, Q-05, Q-13; `ARCHITECTURE.md` §3.4, §7.3.
- **Dependensi.** TASK-036.
- **Kriteria selesai.**
  - Panitia yang ditugaskan dapat mengakses event terkait.
  - Panitia lain menerima 403 meskipun mengetahui `event_id`.
  - Pemeriksaan dilakukan di backend, bukan dari parameter klien.
- **Status.** `NOT STARTED`

#### TASK-038 — Pengujian Feature Event dan Penugasan Panitia

- **Tujuan.** Memverifikasi seluruh perilaku pengelolaan event.
- **Deskripsi.** Uji daftar/detail publik, pembuatan, perubahan kuota, pembatalan, penghapusan, penugasan/pencabutan, label katalog, serta akses per peran.
- **Acuan.** FR-08 s.d. FR-11, FR-30 s.d. FR-37; BR-10, BR-12, BR-14, BR-18; `ARCHITECTURE.md` §10.2.
- **Dependensi.** TASK-029, TASK-037.
- **Kriteria selesai.**
  - Seluruh pengujian event dan penugasan lulus.
  - Label "Dibatalkan" dan "Tidak Aktif" terbukti pada respons.
  - Hasil pengujian dicatat.
- **Status.** `NOT STARTED`

---

### Fase 6 — Pendaftaran Mahasiswa dan Pencegahan Overselling

Bagian paling penting proyek. Seluruh task pada fase ini bersifat kritis dan tidak boleh disederhanakan.

**Kriteria keluar fase:** pendaftaran berhasil hanya jika kuota tersedia dan waktu masih dibuka, kuota berkurang secara atomik, tiket terbit dalam transaksi yang sama, kegagalan tidak meninggalkan data parsial, dan seluruh pengujian integrasi lulus.

#### TASK-039 — `RegistrationService`: Transaksi dan Urutan Lock [KRITIS]

- **Tujuan.** Menjamin pemeriksaan dan pengurangan kuota terjadi dalam satu transaksi dengan lock yang benar.
- **Deskripsi.** Buat `RegistrationService` yang membuka transaksi, mengunci baris event dengan `SELECT ... FOR UPDATE`, lalu melakukan validasi dan penulisan dalam urutan `events` → `registrations` → `tickets`. Jangan memakai `SKIP LOCKED` atau `NOWAIT`.
- **Acuan.** HP-01, HP-02, HP-03; NFR-09; `ARCHITECTURE.md` §6.2, §6.3, §6.8; `RULES.md` §5.1–§5.2.
- **Dependensi.** TASK-018, TASK-023, TASK-027.
- **Kriteria selesai.**
  - Lock event diperoleh di dalam transaksi eksplisit.
  - Urutan lock sesuai dokumen dan tidak ada lock tabel penuh.
  - Tidak ada `SKIP LOCKED`/`NOWAIT` pada kode.
- **Status.** `NOT STARTED`

#### TASK-040 — Guarded Update Kuota [KRITIS]

- **Tujuan.** Mencegah kuota negatif dan pendaftaran melebihi kapasitas.
- **Deskripsi.** Gunakan `UPDATE events SET remaining_quota = remaining_quota - 1 WHERE id = :id AND remaining_quota > 0`, periksa affected rows, dan rollback dengan 409 `QUOTA_EXHAUSTED` bila bukan satu.
- **Acuan.** FR-14, FR-17; BR-08, BR-09; HP-02; AC-HP-02; `ARCHITECTURE.md` §6.2; `RULES.md` §5.3.
- **Dependensi.** TASK-039.
- **Kriteria selesai.**
  - Kuota tidak pernah menjadi negatif.
  - Affected rows selain satu memicu rollback.
  - Respons kuota habis memakai `QUOTA_EXHAUSTED`.
- **Status.** `NOT STARTED`

#### TASK-041 — Pencegahan Pendaftaran Ganda [KRITIS]

- **Tujuan.** Menegakkan satu pendaftaran per mahasiswa per event.
- **Deskripsi.** Lakukan pemeriksaan aplikasi di dalam transaksi dan pertahankan `uq_registrations_event_user`. Petakan duplicate key menjadi 409 `ALREADY_REGISTERED`.
- **Acuan.** FR-15; BR-04; HP-07; AC-HP-03; `ARCHITECTURE.md` §6.5; `RULES.md` §5.5.
- **Dependensi.** TASK-039.
- **Kriteria selesai.**
  - Pendaftaran kedua ditolak tanpa mengubah kuota.
  - Unique constraint tetap ada dan terbukti aktif.
  - Respons duplikat konsisten.
- **Status.** `NOT STARTED`

#### TASK-042 — Penerbitan Tiket dan Token QR dalam Transaksi [KRITIS]

- **Tujuan.** Menjamin setiap pendaftaran berhasil memiliki tepat satu tiket.
- **Deskripsi.** Buat `TicketTokenGenerator` berbasis `random_bytes(32)`/hex 64 karakter, lalu terbitkan tiket di dalam transaksi yang sama setelah pendaftaran berhasil. Tangani bentrok token maksimal tiga kali.
- **Acuan.** FR-17, FR-20, FR-21; BR-06; HP-04; AC-HP-04; `ARCHITECTURE.md` §7.1; `RULES.md` §5.6, §6.1.
- **Dependensi.** TASK-039, TASK-019.
- **Kriteria selesai.**
  - Jumlah tiket sama dengan jumlah pendaftaran berhasil.
  - Token unik dan panjang 64 karakter.
  - Kegagalan insert tiket membatalkan seluruh transaksi.
- **Status.** `NOT STARTED`

#### TASK-043 — Validasi Status Event dan Batas `starts_at` [KRITIS]

- **Tujuan.** Menutup pendaftaran tepat pada waktunya.
- **Deskripsi.** Tolak pendaftaran bila event tidak aktif, dibatalkan, terhapus, atau `NOW() >= starts_at`, meskipun kuota masih tersedia. Gunakan waktu WITA yang konsisten.
- **Acuan.** FR-12, FR-16; BR-15; Q-02, Q-22; `ARCHITECTURE.md` §6.2; `RULES.md` §5.4.
- **Dependensi.** TASK-039.
- **Kriteria selesai.**
  - Pendaftaran setelah `starts_at` ditolak 409 `EVENT_NOT_ACTIVE`.
  - Event dibatalkan/terhapus tidak dapat didaftari.
  - Tidak ada kuota yang berkurang pada penolakan.
- **Status.** `NOT STARTED`

#### TASK-044 — Rollback dan Pemetaan Kesalahan Pendaftaran [KRITIS]

- **Tujuan.** Menjamin kegagalan tidak meninggalkan data parsial.
- **Deskripsi.** Pastikan seluruh jalur gagal melakukan rollback dan mengembalikan kode yang tepat: 404, 409, 422, 429, 500, 503. Sertakan retry deadlock maksimal tiga kali.
- **Acuan.** HP-05, HP-06; AC-HP-05; NFR-10; `ARCHITECTURE.md` §6.4, §6.7.
- **Dependensi.** TASK-040, TASK-041, TASK-042, TASK-043.
- **Kriteria selesai.**
  - Tidak ada baris parsial setelah kegagalan.
  - Kode kesalahan sesuai tabel rollback.
  - Tidak ada stack trace pada respons.
- **Status.** `NOT STARTED`

#### TASK-045 — Rate Limit Pendaftaran Event

- **Tujuan.** Membatasi laju permintaan pendaftaran per pengguna.
- **Deskripsi.** Terapkan limiter 10 permintaan/menit pada endpoint pendaftaran dan uji respons 429.
- **Acuan.** NFR-16; Q-08/Q-16; `ARCHITECTURE.md` §8.4; `RULES.md` §4.6.
- **Dependensi.** TASK-044.
- **Kriteria selesai.**
  - Permintaan ke-11 dalam satu menit ditolak 429.
  - Pendaftaran yang sah di bawah batas tetap berhasil.
  - Tidak ada kuota yang berubah karena permintaan yang ditolak.
- **Status.** `NOT STARTED`

#### TASK-046 — Pengujian Integrasi Pendaftaran [KRITIS]

- **Tujuan.** Membuktikan seluruh aturan pendaftaran dan kuota bekerja.
- **Deskripsi.** Uji pendaftaran berhasil, kuota habis, duplikat, event dibatalkan, event terhapus, `starts_at` tercapai, tiket tepat satu, serta injeksi kegagalan untuk rollback. Gunakan database uji MariaDB.
- **Acuan.** FR-12 s.d. FR-18; BR-04, BR-05, BR-08, BR-09, BR-15; HP-01 s.d. HP-07; AC-HP-01 s.d. AC-HP-05; `ARCHITECTURE.md` §10.2.
- **Dependensi.** TASK-044, TASK-045.
- **Kriteria selesai.**
  - Seluruh skenario lulus pada MariaDB 10.4.32.
  - Kuota dan jumlah tiket konsisten setelah setiap skenario.
  - Uji rollback membuktikan tidak ada data parsial.
  - Tidak ada endpoint pembatalan pendaftaran mahasiswa; pendaftaran bersifat final.
- **Status.** `NOT STARTED`

#### TASK-047 — Rekonsiliasi Kuota [KRITIS]

- **Tujuan.** Menyediakan alat verifikasi konsistensi kuota.
- **Deskripsi.** Implementasikan query rekonsiliasi pada Bagian 4.10 sebagai perintah artisan atau skrip verifikasi, lalu jalankan setelah pengujian. Hasil wajib kosong.
- **Acuan.** NFR-06, NFR-07; `ARCHITECTURE.md` §4.10; `RULES.md` §3.5.
- **Dependensi.** TASK-046.
- **Kriteria selesai.**
  - Perintah mengembalikan nol baris pada data konsisten.
  - Perintah mendeteksi ketidaksesuaian bila data sengaja dibuat tidak konsisten.
  - Hasil dijalankan dicatat.
- **Status.** `NOT STARTED`

---

### Fase 7 — E-ticket, QR Code, dan Check-in

Membangun riwayat pendaftaran, e-ticket, rendering QR lokal, daftar peserta, serta check-in yang aman dan sesuai jendela waktu.

**Kriteria keluar fase:** tiket hanya dapat dilihat pemiliknya, QR dirender lokal, check-in hanya berhasil sekali dan di dalam jendela waktu, serta cakupan panitia ditegakkan.

#### TASK-048 — Endpoint Detail E-ticket dan Status Tampilan

- **Tujuan.** Menyediakan e-ticket lengkap bagi pemiliknya.
- **Deskripsi.** Implementasikan `GET /api/v1/me/tickets/{id}` dengan data event, identitas peserta, status tiket, token QR, dan `status_tampilan` turunan ("aktif", "sudah_check_in", "tidak_berlaku").
- **Acuan.** FR-22, FR-23, FR-24; Q-04; `ARCHITECTURE.md` §5.3.2, §7.2.
- **Dependensi.** TASK-042, TASK-044.
- **Kriteria selesai.**
  - Pemilik tiket dapat membuka tiketnya.
  - Pengguna lain menerima 404/403.
  - Tiket event dibatalkan/terhapus terbaca "Tidak Berlaku" tanpa kehilangan data.
- **Status.** `NOT STARTED`

#### TASK-049 — Endpoint Riwayat Pendaftaran Mahasiswa

- **Tujuan.** Menampilkan seluruh pendaftaran dan status tiket milik mahasiswa.
- **Deskripsi.** Implementasikan `GET /api/v1/me/registrations` dengan data event dan status tiket, hanya untuk pengguna yang login.
- **Acuan.** FR-19; `ARCHITECTURE.md` §5.3.2.
- **Dependensi.** TASK-048.
- **Kriteria selesai.**
  - Mahasiswa hanya melihat pendaftarannya sendiri.
  - Status tiket dan event tampil konsisten.
  - Pengguna tanpa token menerima 401.
- **Status.** `NOT STARTED`

#### TASK-050 — Pustaka QR Lokal dan Modul Rendering

- **Tujuan.** Merender QR di frontend tanpa CDN dan tanpa endpoint gambar.
- **Deskripsi.** Simpan pustaka QR di `frontend/assets/vendor/qrcode.min.js`, buat `frontend/assets/js/qr.js` untuk merender token ke elemen kanvas/DOM, dan pastikan token tidak ditulis ke URL atau log.
- **Acuan.** FR-21; Q-06; `ARCHITECTURE.md` §7.1, §7.2, §9; `RULES.md` §6.2.
- **Dependensi.** TASK-009, TASK-042.
- **Kriteria selesai.**
  - QR dapat dirender dari token uji tanpa koneksi internet.
  - Tidak ada URL CDN pada halaman.
  - Token tidak muncul pada URL atau `console.log`.
- **Status.** `NOT STARTED`

#### TASK-051 — `CheckInService`: Validasi dan Lock Check-in

- **Tujuan.** Menjamin check-in valid, aman, dan hanya sekali.
- **Deskripsi.** Buat `CheckInService` yang mengambil shared lock event, memvalidasi status/deleted/jendela waktu, mengunci tiket dengan `FOR UPDATE`, memvalidasi kepemilikan event, lalu memperbarui status dengan kondisi `status = 'aktif'`.
- **Acuan.** FR-25 s.d. FR-29; BR-07, BR-16; Q-15; `ARCHITECTURE.md` §7.3–§7.5; `RULES.md` §6.3–§6.4.
- **Dependensi.** TASK-037, TASK-044.
- **Kriteria selesai.**
  - Check-in di luar jendela waktu ditolak.
  - Tiket yang sudah check-in ditolak.
  - `checked_in_at` dan `checked_in_by` terisi bersamaan.
- **Status.** `NOT STARTED`

#### TASK-052 — Endpoint Check-in dan Kode Kesalahan

- **Tujuan.** Menyediakan kontrak API check-in bagi admin dan panitia.
- **Deskripsi.** Implementasikan `POST /api/v1/events/{id}/check-ins` dengan `CheckInRequest`, otorisasi admin/panitia, serta kode `CHECK_IN_NOT_OPEN`, `CHECK_IN_CLOSED`, `TICKET_INVALIDATED`, `TICKET_ALREADY_USED`, `TICKET_EVENT`, dan `NOT_ASSIGNED`.
- **Acuan.** FR-25 s.d. FR-29; BR-13, BR-18; Q-05, Q-13; `ARCHITECTURE.md` §5.3.3, §5.5.
- **Dependensi.** TASK-051.
- **Kriteria selesai.**
  - Admin dapat check-in pada event mana pun.
  - Panitia hanya pada event yang ditugaskan.
  - Seluruh kode kesalahan sesuai skenario.
- **Status.** `NOT STARTED`

#### TASK-053 — Endpoint Daftar Peserta dan Status Kehadiran

- **Tujuan.** Memudahkan petugas memantau kehadiran.
- **Deskripsi.** Implementasikan `GET /api/v1/events/{id}/participants` untuk admin dan panitia yang ditugaskan, tanpa menyertakan token QR pada respons.
- **Acuan.** FR-30, FR-37; Q-17; `ARCHITECTURE.md` §5.3.3, §7.2.
- **Dependensi.** TASK-051.
- **Kriteria selesai.**
  - Daftar peserta memuat status kehadiran.
  - Respons tidak memuat `qr_token`.
  - Panitia tanpa penugasan menerima 403.
- **Status.** `NOT STARTED`

#### TASK-054 — Pengujian QR, Tiket, dan Check-in

- **Tujuan.** Memverifikasi seluruh perilaku tiket dan check-in.
- **Deskripsi.** Uji kepemilikan tiket, status tampilan, check-in 2 jam sebelum mulai, 45 menit sebelum mulai, setelah `ends_at`, event dibatalkan, event terhapus, event berbeda, token tidak valid, check-in ganda, admin, serta panitia yang ditugaskan/tidak ditugaskan.
- **Acuan.** FR-19 s.d. FR-30; BR-06, BR-07, BR-13, BR-16; `ARCHITECTURE.md` §10.2 (skenario 1–15).
- **Dependensi.** TASK-052, TASK-053, TASK-050.
- **Kriteria selesai.**
  - Seluruh skenario check-in dan tiket lulus.
  - Riwayat tidak berubah pada penolakan.
  - Hasil pengujian dicatat.
- **Status.** `NOT STARTED`

---

### Fase 8 — Frontend Mahasiswa, Admin, dan Panitia

Membangun antarmuka statis dengan Tailwind v4, Vanilla JavaScript, dan satu wrapper API.

**Kriteria keluar fase:** seluruh halaman dapat dipakai melalui localhost, memakai `app.css` hasil build, menyimpan token hanya di `sessionStorage`, dan menangani 401/429 dengan benar.

#### TASK-055 — Layout Dasar dan Komponen Tailwind

- **Tujuan.** Menyediakan kerangka tampilan yang konsisten.
- **Deskripsi.** Buat layout dasar (header, navigasi per peran, kontainer, kartu, tombol, formulir, tabel, notifikasi) memakai kelas Tailwind dan hasil build CLI. Pastikan tampilan responsif dasar.
- **Acuan.** Q-09/Q-19; `ARCHITECTURE.md` §9; `RULES.md` §2.5.
- **Dependensi.** TASK-009, TASK-013.
- **Kriteria selesai.**
  - Halaman contoh memakai `app.css` hasil build.
  - Tidak ada CDN dan tidak ada `tailwind.config.js`.
  - Layout tampil wajar pada lebar desktop dan ponsel.
- **Status.** `NOT STARTED`

#### TASK-056 — Wrapper `api.js` dan Pengelolaan Token

- **Tujuan.** Memusatkan komunikasi API dan penanganan sesi.
- **Deskripsi.** Buat `frontend/assets/js/api.js` dengan base URL, header Bearer, parsing JSON, penanganan 401 (hapus token dan arahkan ke login), serta penanganan 429. Token dibaca/ditulis hanya melalui `sessionStorage`.
- **Acuan.** Q-10; NFR-01; `ARCHITECTURE.md` §8.7; `RULES.md` §2.5, §4.2.
- **Dependensi.** TASK-055, TASK-024.
- **Kriteria selesai.**
  - Tidak ada pemanggilan `fetch` langsung di luar wrapper.
  - Token tidak ditulis ke DOM, URL, `localStorage`, atau log.
  - Respons 401 dan 429 ditangani seragam.
- **Status.** `NOT STARTED`

#### TASK-057 — Halaman Registrasi, Login, dan Logout

- **Tujuan.** Menyediakan alur autentikasi bagi seluruh peran.
- **Deskripsi.** Buat `register.html`, `login.html`, dan aksi logout. Tampilkan pesan kesalahan yang jelas, simpan token melalui wrapper, dan arahkan pengguna sesuai peran.
- **Acuan.** FR-01 s.d. FR-07; Q-10, Q-12; `ARCHITECTURE.md` §9.
- **Dependensi.** TASK-056, TASK-029.
- **Kriteria selesai.**
  - Registrasi dan login berhasil melalui localhost.
  - Pesan kesalahan tidak membocorkan detail internal.
  - Logout menghapus `sessionStorage` dan mengarahkan ke login.
- **Status.** `NOT STARTED`

#### TASK-058 — Halaman Katalog dan Detail Event

- **Tujuan.** Menampilkan event publik kepada calon peserta.
- **Deskripsi.** Buat `index.html` dan `event.html` yang mengambil data dari API, menampilkan label status, sisa kuota, jadwal, dan tombol daftar sesuai kondisi.
- **Acuan.** FR-08 s.d. FR-11; Q-01, Q-20; `ARCHITECTURE.md` §9.
- **Dependensi.** TASK-055, TASK-030, TASK-031.
- **Kriteria selesai.**
  - Katalog dan detail tampil tanpa login.
  - Label "Kuota Penuh", "Tidak Aktif", dan "Dibatalkan" benar.
  - Data dirender dengan `textContent`, bukan `innerHTML` dari server.
- **Status.** `NOT STARTED`

#### TASK-059 — Dashboard Mahasiswa dan Alur Pendaftaran

- **Tujuan.** Memungkinkan mahasiswa mendaftar dan melihat riwayat.
- **Deskripsi.** Buat `dashboard.html` dengan riwayat pendaftaran, status tiket, dan aksi pendaftaran dari halaman detail. Tangani `QUOTA_EXHAUSTED`, `ALREADY_REGISTERED`, `EVENT_NOT_ACTIVE`, dan 429.
- **Acuan.** FR-12 s.d. FR-19; Q-02, Q-22; `ARCHITECTURE.md` §5.4.2, §5.4.3.
- **Dependensi.** TASK-056, TASK-058, TASK-046.
- **Kriteria selesai.**
  - Pendaftaran berhasil menampilkan tiket baru.
  - Setiap kode kesalahan menampilkan pesan yang sesuai.
  - Kuota tidak pernah dihitung ulang atau diubah di frontend.
- **Status.** `NOT STARTED`

#### TASK-060 — Halaman E-ticket dan Rendering QR

- **Tujuan.** Menampilkan tiket lengkap dengan QR yang dapat dipindai.
- **Deskripsi.** Buat `ticket.html` yang mengambil tiket melalui API, menampilkan informasi event/peserta/status, dan merender QR dengan modul lokal. Sembunyikan QR untuk tiket yang tidak berlaku.
- **Acuan.** FR-22, FR-23, FR-24; Q-04, Q-06; `ARCHITECTURE.md` §7.1, §7.2.
- **Dependensi.** TASK-056, TASK-059, TASK-050.
- **Kriteria selesai.**
  - QR tampil untuk tiket aktif.
  - Status "Sudah Check-in" dan "Tidak Berlaku" ditampilkan benar.
  - Tiket pengguna lain tidak dapat dibuka.
- **Status.** `NOT STARTED`

#### TASK-061 — Halaman Admin: Event dan Penugasan Panitia

- **Tujuan.** Menyediakan antarmuka pengelolaan event dan panitia.
- **Deskripsi.** Buat `admin/events.html`, `admin/event-form.html`, dan `admin/committees.html` untuk membuat, mengubah kuota, membatalkan, menghapus, serta menugaskan/mencabut panitia.
- **Acuan.** FR-31 s.d. FR-37; Q-03, Q-18, Q-20; `ARCHITECTURE.md` §9.
- **Dependensi.** TASK-056, TASK-038.
- **Kriteria selesai.**
  - Admin dapat menyelesaikan seluruh alur event melalui UI.
  - Konfirmasi pembatalan/penghapusan ditampilkan sebelum dikirim.
  - Kesalahan validasi backend ditampilkan ke pengguna.
- **Status.** `NOT STARTED`

#### TASK-062 — Halaman Panitia: Event, Peserta, dan Check-in

- **Tujuan.** Menyediakan antarmuka operasional panitia.
- **Deskripsi.** Buat `panitia/events.html`, `panitia/participants.html`, dan `panitia/check-in.html` dengan daftar event yang ditugaskan, daftar peserta, serta input token manual dan pemindaian QR bila tersedia.
- **Acuan.** FR-25 s.d. FR-30, FR-37; Q-05, Q-13; `ARCHITECTURE.md` §9.
- **Dependensi.** TASK-056, TASK-037, TASK-052, TASK-053, TASK-050.
- **Kriteria selesai.**
  - Panitia hanya melihat event yang ditugaskan.
  - Check-in berhasil menampilkan status terbaru.
  - Kode `NOT_ASSIGNED`, `CHECK_IN_NOT_OPEN`, `CHECK_IN_CLOSED`, dan `TICKET_ALREADY_USED` ditampilkan jelas.
- **Status.** `NOT STARTED`

#### TASK-063 — Audit Status UI, Aksesibilitas, dan Responsif

- **Tujuan.** Menyamakan kualitas antarmuka di seluruh halaman.
- **Deskripsi.** Periksa status memuat, kosong, dan gagal pada semua halaman; pastikan label formulir, kontras, navigasi keyboard dasar, dan tata letak responsif. Hapus akses ke halaman yang tidak sesuai peran.
- **Acuan.** NFR-12, NFR-13; `RULES.md` §2.5, §8.
- **Dependensi.** TASK-057 s.d. TASK-062.
- **Kriteria selesai.**
  - Tidak ada halaman tanpa status memuat/gagal.
  - Tidak ada tautan ke halaman di luar hak peran pengguna.
  - Tampilan dapat dipakai pada lebar 360 px dan desktop.
- **Status.** `NOT STARTED`

---

### Fase 9 — Integrasi dan Pengujian Menyeluruh

Menjalankan verifikasi lintas fitur, keamanan, performa, dan kesiapan demonstrasi.

**Kriteria keluar fase:** seluruh kontrak API, skenario keamanan, alur E2E, dan target NFR-08 terverifikasi serta tercatat.

#### TASK-064 — Pengujian Kontrak Seluruh Endpoint

- **Tujuan.** Memastikan 17 endpoint berperilaku sesuai kontrak.
- **Deskripsi.** Uji method, status HTTP, bentuk respons, dan kode kesalahan untuk seluruh endpoint pada Bagian 5.3, termasuk kasus 401, 403, 404, 409, 422, dan 429.
- **Acuan.** `ARCHITECTURE.md` §5.3, §5.5, §10.1, §10.4 butir 1.
- **Dependensi.** TASK-063, TASK-054, TASK-038.
- **Kriteria selesai.**
  - Seluruh endpoint memiliki pengujian yang lulus.
  - Tidak ada endpoint di luar dokumen.
  - Status dan `error_code` konsisten.
- **Status.** `NOT STARTED`

#### TASK-065 — Pengujian Keamanan dan Hak Akses

- **Tujuan.** Membuktikan tidak ada akses lintas pengguna atau lintas event.
- **Deskripsi.** Uji IDOR pada tiket/pendaftaran, akses admin tanpa peran, panitia lintas event, mahasiswa ke endpoint admin, token tidak valid, serta pembatasan data pribadi.
- **Acuan.** NFR-01 s.d. NFR-04; BR-11, BR-13, BR-18; `ARCHITECTURE.md` §8.1–§8.5.
- **Dependensi.** TASK-064.
- **Kriteria selesai.**
  - Seluruh upaya akses tidak sah ditolak.
  - Tidak ada kebocoran data pengguna lain pada respons.
  - Hasil pengujian dicatat.
- **Status.** `NOT STARTED`

#### TASK-066 — Verifikasi Rate Limit, Token 8 Jam, dan WITA

- **Tujuan.** Memverifikasi kebutuhan keamanan dan waktu yang bersifat lintas fitur.
- **Deskripsi.** Uji kelima limiter, token kedaluwarsa setelah 8 jam, timestamp pendaftaran/check-in/pembatalan, serta tampilan waktu WITA pada API.
- **Acuan.** NFR-15, NFR-16; BR-14, BR-17; `ARCHITECTURE.md` §8.4, §8.6, §10.4 butir 11–12.
- **Dependensi.** TASK-065, TASK-028, TASK-045.
- **Kriteria selesai.**
  - Seluruh limiter menghasilkan 429 pada ambang yang benar.
  - Token berumur lebih dari 8 jam ditolak.
  - Tidak ada timestamp yang memakai offset selain UTC+8.
- **Status.** `NOT STARTED`

#### TASK-067 — Pengujian E2E Manual per Peran melalui Localhost

- **Tujuan.** Memastikan alur pengguna nyata berjalan dari awal sampai akhir.
- **Deskripsi.** Jalankan skenario mahasiswa (registrasi → login → daftar → tiket → QR), admin (login → buat event → tugaskan panitia → batalkan), dan panitia (login → pilih event → check-in → lihat peserta) melalui Apache dan frontend statis.
- **Acuan.** Seluruh FR; `ARCHITECTURE.md` §9, §10.3; `RULES.md` §8.
- **Dependensi.** TASK-066.
- **Kriteria selesai.**
  - Ketiga alur selesai tanpa intervensi manual pada database.
  - Check-in berhasil pada jendela waktu yang diuji.
  - Bukti berupa catatan langkah dan hasil dicatat.
- **Status.** `NOT STARTED`

#### TASK-068 — Pengukuran Performa NFR-08

- **Tujuan.** Membuktikan target waktu respons tercapai pada Apache.
- **Deskripsi.** Ukur p95/p99 untuk baca event, pendaftaran, check-in, dan login dengan `APP_DEBUG=false` serta konfigurasi cache. Catat spesifikasi perangkat dan versi perangkat lunak.
- **Acuan.** NFR-08; `ARCHITECTURE.md` §10.2, §10.3.
- **Dependensi.** TASK-067, TASK-015.
- **Kriteria selesai.**
  - Seluruh target p95/p99 terukur dan tercatat.
  - Pengukuran memakai Apache, bukan `php artisan serve`.
  - Konfigurasi cache dan `APP_DEBUG` tercatat.
- **Status.** `NOT STARTED`

#### TASK-069 — Audit Peramban, Aset, dan Konsol

- **Tujuan.** Memastikan frontend siap demonstrasi tanpa ketergantungan jaringan.
- **Deskripsi.** Uji pada peramban modern, periksa tidak ada CDN, tidak ada error konsol, tidak ada permintaan aset gagal, dan tidak ada token pada log/URL.
- **Acuan.** NFR-13; Q-06, Q-09, Q-10; `RULES.md` §1.2 butir 4, §2.5.
- **Dependensi.** TASK-068.
- **Kriteria selesai.**
  - Halaman berfungsi tanpa akses internet.
  - Konsol bersih dari error.
  - Tidak ada token autentikasi pada URL atau log.
- **Status.** `NOT STARTED`

#### TASK-070 — Pemeriksaan Definition of Done dan Perbaikan Defect

- **Tujuan.** Menutup seluruh celah sebelum pengujian konkurensi final.
- **Deskripsi.** Bandingkan hasil dengan 12 butir DoD, catat defect, perbaiki, dan jalankan ulang pengujian terkait. Perbarui `TASKS.md` hanya untuk status, bukan cakupan.
- **Acuan.** `ARCHITECTURE.md` §10.4; NFR-08; `RULES.md` §7.5, §8.
- **Dependensi.** TASK-069.
- **Kriteria selesai.**
  - Setiap butir DoD memiliki bukti atau defect tercatat.
  - Seluruh defect kritis sudah diperbaiki.
  - Regresi terkait lulus.
- **Status.** `NOT STARTED`

---

### Fase 10 — Pengujian Concurrency, Perbaikan, dan Persiapan Demonstrasi

Membuktikan hard problem secara eksplisit dan menyiapkan demonstrasi akhir.

**Kriteria keluar fase:** skenario 100/5 lulus seluruh 10 assertion pada tiga pengulangan, check-in paralel dan rollback terbukti, serta demonstrasi dapat dijalankan dari data bersih.

#### TASK-071 — Data Uji 100 Mahasiswa dan Event Kuota 5

- **Tujuan.** Menyediakan data deterministik untuk pengujian konkurensi.
- **Deskripsi.** Buat perintah atau skrip penyiapan yang membuat 100 akun mahasiswa dengan NIM berbeda, satu event aktif berkuota 5 dengan `starts_at` di masa depan, dan reset data sebelum setiap pengulangan.
- **Acuan.** `ARCHITECTURE.md` §10.2 (persiapan data); NFR-08; `RULES.md` §7.3.
- **Dependensi.** TASK-046.
- **Kriteria selesai.**
  - Tepat 100 akun dan satu event kuota 5 terbentuk.
  - `remaining_quota = 5` dan `COUNT(registrations) = 0`.
  - Reset mengembalikan kondisi awal secara konsisten.
- **Status.** `NOT STARTED`

#### TASK-072 — Pengujian 100 Permintaan Bersamaan, Kuota 5 [KRITIS]

- **Tujuan.** Membuktikan sistem tidak overselling di bawah beban paralel.
- **Deskripsi.** Gunakan Guzzle `Pool` untuk mengirim 100 permintaan pendaftaran paralel dengan 100 token berbeda. Catat status, `error_code`, waktu respons, serta jalankan assertion kuota, tiket, duplikasi, dan rekonsiliasi.
- **Acuan.** HP-01 s.d. HP-07; AC-HP-01 s.d. AC-HP-06; NFR-08, NFR-09; `ARCHITECTURE.md` §10.2; `RULES.md` §7.3.
- **Dependensi.** TASK-071, TASK-068.
- **Kriteria selesai.**
  - Tepat 5 respons 201 dan 95 respons 409 `QUOTA_EXHAUSTED`.
  - `remaining_quota = 0`, tidak negatif, dan tidak ada duplikasi.
  - Seluruh 10 assertion Bagian 10.2 lulus.
- **Status.** `NOT STARTED`

#### TASK-073 — Pengulangan Tiga Kali dan Pencatatan Hasil [KRITIS]

- **Tujuan.** Membuktikan hasil konkurensi stabil.
- **Deskripsi.** Ulangi skenario 100/5 minimal tiga kali dengan data bersih. Simpan status HTTP, waktu, hasil assertion, versi PHP/Laravel/MariaDB, dan spesifikasi perangkat.
- **Acuan.** `ARCHITECTURE.md` §10.2 (eksekusi butir 3), §10.3; `RULES.md` §7.3 butir 4.
- **Dependensi.** TASK-072.
- **Kriteria selesai.**
  - Tiga pengulangan menghasilkan pola hasil yang sama.
  - Seluruh hasil dan waktu tercatat.
  - Tidak ada kegagalan yang tidak dijelaskan.
- **Status.** `NOT STARTED`

#### TASK-074 — Check-in Paralel dan Race dengan Pembatalan [KRITIS]

- **Tujuan.** Membuktikan satu tiket hanya dapat check-in sekali dan pembatalan terserialisasi.
- **Deskripsi.** Kirim dua check-in paralel untuk satu token; pastikan tepat satu 200 dan satu 409 `TICKET_ALREADY_USED`. Uji pembatalan event bersamaan dengan check-in dan pastikan tidak ada check-in yang lolos setelah pembatalan commit.
- **Acuan.** FR-25 s.d. FR-29; BR-07, BR-13, BR-16; `ARCHITECTURE.md` §7.5, §10.2; `RULES.md` §6.6.
- **Dependensi.** TASK-052, TASK-034, TASK-073.
- **Kriteria selesai.**
  - Hanya satu check-in berhasil per token.
  - `checked_in_at` terisi satu kali.
  - Hasil race pembatalan konsisten.
- **Status.** `NOT STARTED`

#### TASK-075 — Injeksi Kegagalan dan Verifikasi Rollback [KRITIS]

- **Tujuan.** Membuktikan tidak ada data parsial saat transaksi gagal.
- **Deskripsi.** Simulasikan kegagalan setelah penurunan kuota, lalu pastikan kuota tidak berubah dan tidak ada baris pendaftaran/tiket. Hapus mekanisme kegagalan setelah pengujian.
- **Acuan.** HP-05, HP-06; AC-HP-05; `ARCHITECTURE.md` §10.2 (uji rollback); `RULES.md` §5.7.
- **Dependensi.** TASK-044, TASK-073.
- **Kriteria selesai.**
  - Kuota kembali seperti sebelum transaksi.
  - Tidak ada pendaftaran atau tiket tersisa.
  - Mekanisme uji tidak tertinggal pada kode produksi.
- **Status.** `NOT STARTED`

#### TASK-076 — Perbaikan Akhir dan Regresi Menyeluruh

- **Tujuan.** Memastikan perbaikan tidak menurunkan perilaku lain.
- **Deskripsi.** Perbaiki defect yang ditemukan pada fase 9–10, lalu jalankan seluruh suite unit, integrasi, feature, dan concurrency. Ulangi rekonsiliasi kuota.
- **Acuan.** `ARCHITECTURE.md` §10.1, §10.4; `RULES.md` §7.5.
- **Dependensi.** TASK-073, TASK-074, TASK-075.
- **Kriteria selesai.**
  - Seluruh suite lulus pada MariaDB 10.4.32.
  - Rekonsiliasi kuota mengembalikan nol baris.
  - Hasil regresi tercatat.
- **Status.** `NOT STARTED`

#### TASK-077 — Persiapan Demonstrasi dan Penandaan Rilis

- **Tujuan.** Menyiapkan kondisi akhir yang dapat didemonstrasikan.
- **Deskripsi.** Jalankan `migrate:fresh --seed`, build Tailwind, siapkan akun dan event demonstrasi, catat langkah demo per peran, lalu buat tag rilis setelah seluruh DoD terpenuhi.
- **Acuan.** `ARCHITECTURE.md` §10.3, §10.4; `RULES.md` §7.5, §8.
- **Dependensi.** TASK-076.
- **Kriteria selesai.**
  - Aplikasi dapat diakses melalui localhost dari kondisi bersih.
  - Aset CSS hasil build tersedia tanpa CDN.
  - Seluruh 12 butir DoD memiliki bukti dan tag rilis dibuat.
- **Status.** `NOT STARTED`

---

## 4. Jalur Dependensi Utama

```text
TASK-001 (lingkungan)
  → TASK-003 (MariaDB)
  → TASK-005 (WITA)
  → TASK-006 (struktur)
  → TASK-008 (Git)
  → TASK-010 (Laravel 13)
  → TASK-011 (.env)
  → TASK-016 (users)
  → TASK-017 (events)
  → TASK-018 (registrations)
  → TASK-019 (tickets)
  → TASK-022 (verifikasi skema)
  → TASK-023 (registrasi akun)
  → TASK-027 (policy)
  → TASK-032 (buat event)
  → TASK-039 (transaksi + lock)  [KRITIS]
  → TASK-040 (guarded update)    [KRITIS]
  → TASK-044 (rollback)          [KRITIS]
  → TASK-046 (uji integrasi)     [KRITIS]
  → TASK-071 (data 100/5)
  → TASK-072 (uji 100/5)         [KRITIS]
  → TASK-073 (3 pengulangan)     [KRITIS]
  → TASK-076 (regresi)
  → TASK-077 (demonstrasi)
```

Dependensi lain bercabang dari jalur di atas, terutama Fase 7 (tiket/check-in), Fase 8 (frontend), dan Fase 9 (pengujian menyeluruh).

---

## 5. Pemetaan Kebutuhan ke Fase

| Kebutuhan | Fase Terkait |
| --- | --- |
| FR-01 s.d. FR-07 (registrasi, login, token, logout) | 2, 3, 4, 8 |
| FR-08 s.d. FR-11 (katalog dan label event) | 3, 5, 8 |
| FR-12 s.d. FR-19 (pendaftaran dan riwayat) | 3, 5, 6, 7, 8 |
| FR-20 s.d. FR-24 (e-ticket dan QR) | 3, 6, 7, 8 |
| FR-25 s.d. FR-30 (check-in dan peserta) | 3, 5, 7, 8 |
| FR-31 s.d. FR-37 (pengelolaan event dan panitia) | 3, 5, 8 |
| BR-01 s.d. BR-18 | 3, 4, 5, 6, 7 |
| HP-01 s.d. HP-07 dan AC-HP-01 s.d. AC-HP-06 | 3, 6, 10 |
| NFR-01 s.d. NFR-04 (keamanan autentikasi/otorisasi) | 2, 4, 9 |
| NFR-05, NFR-10, NFR-12 (validasi, kesalahan, pemeliharaan) | 2, 3, 5, 8, 9 |
| NFR-06, NFR-07 (integritas dan konsistensi) | 3, 6, 10 |
| NFR-08, NFR-09 (kinerja dan konkurensi) | 9, 10 |
| NFR-11 (audit) | 3, 5, 7 |
| NFR-13 s.d. NFR-15 (peramban, portabilitas, WITA) | 0, 2, 8, 9 |
| NFR-16 (rate limiting) | 2, 4, 6, 9 |

---

## 6. Format Laporan Penyelesaian Task

Setiap task yang selesai dilaporkan dengan:

1. ID dan nama task.
2. Berkas yang dibuat atau diubah.
3. Perintah yang dijalankan.
4. Hasil verifikasi dan pengujian, termasuk status lulus/gagal.
5. Penyimpangan dari rencana (bila ada) beserta alasannya.
6. Status akhir: `DONE` atau `BLOCKED`.

Task tidak boleh ditandai `DONE` apabila:

- kriteria selesai belum seluruhnya terpenuhi;
- pengujian terkait belum dijalankan;
- masih ada data uji atau mekanisme kegagalan buatan yang tertinggal;
- solusi yang dipakai menghapus atau melemahkan constraint, atau mengubah strategi locking tanpa persetujuan.

---

## 7. Status Pelaksanaan Terkini

Sebanyak **70 task** berstatus `NOT STARTED`, **6 task** berstatus `DONE`, dan **1 task** berstatus `BLOCKED`.

| Task | Status | Bukti |
| --- | --- | --- |
| TASK-001 — Verifikasi Windows, XAMPP, dan PHP 8.5.5 | `DONE` | `docs/environment.md` |
| TASK-002 — Verifikasi Apache, Port, dan Modul Rewrite | `DONE` | `docs/environment.md` Bagian 9 |
| TASK-003 — Verifikasi MariaDB 10.4.32, InnoDB, dan CHECK Constraint | `BLOCKED` | `docs/environment.md` Bagian 10; database dan akun tercipta, tetapi tabel privilege `mysql.db` korup sehingga password/grant/koneksi aplikasi belum terverifikasi |
| TASK-004 — Verifikasi Composer, Node.js, npm, dan Tailwind CLI | `DONE` | PHP 8.5.5, Composer 2.11.3, Node.js 24.16.0, npm 11.13.0, Tailwind CLI 4.3.5; konektivitas Composer dan npm berhasil; tidak ada paket proyek yang dipasang |
| TASK-005 — Verifikasi Konsistensi WITA (UTC+8) | `DONE` | Windows UTC+08:00; PHP CLI 8.5.5 memakai `Asia/Makassar/+08:00`; MariaDB `TIMEDIFF` = `08:00:00`; rancangan Laravel mencatat `APP_TIMEZONE=Asia/Makassar`; runtime Laravel dicadangkan untuk TASK-011 |
| TASK-006 — Membuat Struktur Folder Proyek | `DONE` | Backend beserta lima subfolder, struktur frontend, aset frontend, dan `docs/` tersedia; backend tidak memuat file PHP atau Laravel aplikasi |
| TASK-009 — Menyiapkan Toolchain Tailwind CSS v4 CLI | `DONE` | `package.json`, `package-lock.json`, `frontend/assets/css/tailwind.css`, dan `npm run build` menghasilkan `frontend/assets/css/app.css` dengan Tailwind 4.3.5 |

**Task yang menunggu keputusan:** `TASK-003` — perlu penanganan tabel privilege `mysql.db` sebelum password, grant, dan koneksi aplikasi dapat diverifikasi.

**Task berikutnya setelah TASK-004:** `TASK-005 — Verifikasi Konsistensi WITA (UTC+8)`.
