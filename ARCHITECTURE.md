# CampusEvent — Dokumen Arsitektur Perangkat Lunak

**Sistem Pendaftaran Event dan Tiket Kampus**

| Atribut | Keterangan |
| --- | --- |
| Nama Proyek | CampusEvent |
| Jenis Dokumen | Software Architecture Document |
| Acuan Utama | `REQUIREMENTS.md` versi 1.1 |
| Stack | Laravel 13 (Blade + REST API), PHP 8.5.5, Tailwind CSS v4 (Vite + root CLI), Vanilla JavaScript, MariaDB 10.4.32 |
| Arsitektur | Three-Tier Architecture |
| Versi Dokumen | 1.3 |
| Status | Keputusan arsitektur disinkronkan dengan implementasi; verifikasi lingkungan tetap dicatat terpisah |
| Tanggal | 14 Desember 2026 |

---

## Status Sinkronisasi Implementasi

Dokumen ini disinkronkan dengan repository pada 14 Desember 2026. Project yang aktif berada di `backend/`: Laravel menyajikan halaman Blade, Vite memproses CSS/JavaScript aplikasi, dan JavaScript memanggil REST API Laravel untuk data serta operasi. Direktori `frontend/` pada root merupakan target build Tailwind terpisah, bukan halaman Blade yang menjadi runtime utama.

Implementasi yang diverifikasi:

- Laravel 13, Sanctum, Tailwind CSS v4, Vite, JavaScript Vanilla, dan MariaDB.
- Waktu aplikasi menggunakan `Asia/Makassar`; input `datetime-local` diperlakukan sebagai WITA dan respons jadwal API ber-offset `+08:00`.
- Admin mengelola event; panitia dibatasi pada event yang ditugaskan melalui `event_committees`.
- Pendaftaran memakai transaksi, `lockForUpdate()`, decrement kuota terproteksi, dan unique index.
- Tiket menyimpan token QR 64 karakter; endpoint validasi hanya membaca token sebelum endpoint konfirmasi check-in menyimpan waktu, status, dan petugas.
- Event tanpa pendaftaran dapat di-soft-delete; event berpendaftar ditolak untuk dihapus dan perlu dibatalkan.
- Kategori, poster, dan harga tiket belum menjadi kolom tabel events dan bukan bagian dari form/API saat ini.

Pengujian Laravel menggunakan SQLite in-memory. Hal ini membuktikan kontrak aplikasi dan pengujian fitur, tetapi bukan pengganti smoke test Apache/PHP dan concurrency InnoDB pada mesin XAMPP.

## 1. Pendahuluan

### 1.1 Tujuan Dokumen

Dokumen ini menerjemahkan kebutuhan pada `REQUIREMENTS.md` menjadi keputusan arsitektur yang dapat diimplementasikan. Dokumen mencakup pembagian lapisan sistem, rancangan basis data, kontrak REST API, strategi konkurensi untuk mencegah overselling, alur QR Code dan check-in, kontrol keamanan, struktur folder, rencana pengujian, serta catatan keputusan arsitektur.

Dokumen ini **tidak** memuat kode sumber, tidak mengubah requirement, dan tidak menambahkan fitur di luar MVP.

Pada versi 1.3, keputusan Q-01 s.d. Q-22 dipertahankan dan deskripsi implementasi diperbarui agar sesuai struktur Blade/Vite/API, model/service aktual, serta batasan data dan peran. Admin dan panitia yang ditugaskan dapat melakukan check-in, dengan cakupan panitia dibatasi melalui tabel `event_committees`.

### 1.2 Prinsip Perancangan

1. **Requirement sebagai otoritas tunggal.** Setiap keputusan harus dapat ditelusuri ke FR, BR, HP, atau NFR pada `REQUIREMENTS.md`.
2. **Backend sebagai penjaga kebenaran.** Frontend tidak dipercaya; seluruh validasi, otorisasi, dan aturan bisnis ditegakkan di Application Layer.
3. **Defense in depth.** Pencegahan overselling tidak bergantung pada satu mekanisme, melainkan kombinasi transaksi, row-level locking, constraint, dan unique index.
4. **Minimalis.** Tidak ada tabel, endpoint, atau fitur yang tidak memiliki dasar requirement.
5. **Dapat diuji.** Setiap mekanisme kritis memiliki cara verifikasi yang eksplisit, terutama skenario 100 mahasiswa dan kuota 5.

### 1.3 Ruang Lingkup

| Termasuk | Tidak Termasuk |
| --- | --- |
| Registrasi, login, logout mahasiswa | Pembayaran dan tiket berbayar |
| Penjelajahan dan detail event | Berbagai jenis tiket per event |
| Pendaftaran event dan e-ticket | Pembatalan pendaftaran oleh mahasiswa |
| Check-in QR Code oleh admin dan panitia yang ditugaskan | Persetujuan admin atas pendaftaran |
| Pengelolaan event dan kuota oleh admin | Notifikasi, aplikasi mobile, analitik |
| Pembatalan event oleh admin beserta audit `cancelled_at`/`cancelled_by` | Pembatalan pendaftaran oleh mahasiswa |
| Penugasan panitia per event oleh admin | Pembayaran dan pengembalian dana |

---

## 2. Arsitektur Sistem

### 2.1 Gambaran Three-Tier

```text
┌──────────────────────────────────────────────────────────────┐
│                    PRESENTATION LAYER                        │
│  Laravel Blade · Tailwind CSS v4 · Vanilla JavaScript         │
│  HTML server-rendered + modul JS pemanggil API                │
│  Token autentikasi disimpan di sessionStorage                 │
│  Berjalan di peramban pengguna                               │
└───────────────────────────┬──────────────────────────────────┘
                            │ HTTP/HTTPS + JSON
                            │ Authorization: Bearer <token>
                            ▼
┌──────────────────────────────────────────────────────────────┐
│                    APPLICATION LAYER                         │
│  Laravel 13 REST API · PHP 8.5.5                             │
│  Routing → Middleware (auth, role, throttle)                 │
│         → Controller → Form Request (validasi)               │
│         → Service (logika bisnis & transaksi)                │
│         → role checks / penugasan event → Model / Query      │
│         → PDO                                                 │
└───────────────────────────┬──────────────────────────────────┘
                            │ SQL (transaksi InnoDB)
                            ▼
┌──────────────────────────────────────────────────────────────┐
│                       DATA LAYER                             │
│  MariaDB 10.4.32 (XAMPP) · InnoDB · utf8mb4                  │
│  users · events · registrations · tickets · event_committees │
└──────────────────────────────────────────────────────────────┘
```

### 2.2 Tanggung Jawab Setiap Lapisan

| Lapisan | Tanggung Jawab | Batasan |
| --- | --- | --- |
| Presentation | Laravel Blade menyajikan shell halaman; JavaScript menangani interaksi, memanggil API, menyimpan access token di `sessionStorage`, dan merender QR dari token tiket. | Tidak menyimpan aturan bisnis atau mengakses basis data secara langsung. |
| Application | Autentikasi, otorisasi, validasi, logika pendaftaran, transaksi, penerbitan tiket, penugasan panitia, check-in. | Satu-satunya pihak yang boleh menulis ke basis data. |
| Data | Menyimpan data, menegakkan integritas melalui PK, FK, UNIQUE, CHECK, dan transaksi. | Tidak menyimpan logika bisnis. |

### 2.3 Alur Komunikasi

1. Apache meneruskan route web ke Laravel; Blade menyajikan shell halaman serta aset Vite.
2. JavaScript memanggil endpoint REST memakai `fetch`, JSON, dan `Authorization: Bearer <token>` untuk endpoint terlindungi.
3. Middleware, Form Request, controller, service, dan query/model Laravel menjalankan validasi, otorisasi, serta aturan bisnis.
4. Laravel mengakses MariaDB melalui transaksi dan mengembalikan JSON untuk operasi data.
5. JavaScript memperbarui DOM dengan data API; konten aplikasi dinamis bukan halaman HTML statis terpisah.

### 2.4 Ketentuan Lintas Lapisan

| ID | Ketentuan |
| --- | --- |
| AR-01 | Pembacaan dan perubahan data aplikasi dari JavaScript dilakukan melalui REST API JSON; Blade menyajikan shell halaman, bukan akses langsung frontend ke database. |
| AR-02 | Format respons sukses dan gagal konsisten (lihat Bagian 5.2). |
| AR-03 | Kesalahan tidak pernah mengembalikan stack trace atau detail SQL kepada klien. |
| AR-04 | Operasi tulis yang melibatkan lebih dari satu tabel wajib berada dalam satu transaksi basis data. |
| AR-05 | Halaman Blade dan API saat ini disajikan oleh aplikasi Laravel; CORS dibatasi melalui konfigurasi jika klien lintas-origin digunakan. |

---

## 3. Teknologi dan Alasan Pemilihan

| Teknologi | Lapisan | Fungsi | Alasan Pemilihan |
| --- | --- | --- | --- |
| HTML5 | Presentation | Struktur halaman dan formulir. | Standar web, tanpa dependensi, mudah dipahami untuk tugas akhir. |
| Laravel Blade | Presentation | Shell halaman landing, autentikasi, katalog, dashboard, tiket, dan check-in. | Terintegrasi dengan routing web Laravel; data bisnis dinamis tetap diambil lewat API. |
| Tailwind CSS v4 + Vite | Presentation | CSS halaman Laravel dibangun bersama Vite dari `backend/resources/css/app.css`. | Pipeline aset aplikasi memakai plugin Vite Laravel dan integrasi Tailwind v4. |
| Tailwind CSS v4 CLI | Frontend root | Build terpisah dari `frontend/assets/css/tailwind.css` ke `frontend/assets/css/app.css`. | Target stylesheet root yang tetap dipertahankan; bukan pipeline Blade aktif. |
| Vanilla JavaScript | Presentation | Pemanggilan API, manipulasi DOM, validasi sisi klien sebagai pelengkap, rendering QR. | Tidak memakai framework JavaScript. |
| Laravel 13 (PHP 8.5.5) | Application | Routing, validasi, middleware peran, transaksi, ORM, pengujian. | Ekosistem lengkap (Form Request, DB transaction, Eloquent, PHPUnit), mendukung PDO MariaDB, dan kompatibel dengan PHP 8.5. |
| MariaDB 10.4.32 | Data | Penyimpanan relasional. | Tersedia melalui XAMPP, mendukung InnoDB, foreign key, `SELECT ... FOR UPDATE`, `LOCK IN SHARE MODE`, dan CHECK constraint yang ditegakkan. |
| XAMPP | Lingkungan | Menjalankan Apache, PHP 8.5.5, dan MariaDB secara lokal. | Lingkungan yang telah ditetapkan pada requirement dan mudah direproduksi. |
| REST + JSON | Komunikasi | Kontrak pertukaran data. | Sederhana, dapat diuji dengan alat HTTP apa pun, memisahkan frontend dan backend. |

### 3.1 Batasan Teknologi

1. Tidak menggunakan framework JavaScript (React, Vue, Next.js), TypeScript, PostgreSQL, maupun Prisma.
2. Tidak menambahkan ORM atau layer akses data selain yang disediakan Laravel.
3. Tailwind CSS digunakan sebagai stylesheet; tidak ada framework komponen.
4. Seluruh keputusan teknologi mengikuti Bagian 2.2 dan Bagian 9 `REQUIREMENTS.md`.
5. Pipeline root Tailwind CSS v4 dibangun melalui **Tailwind v4 CLI** (`@tailwindcss/cli`) menjadi `frontend/assets/css/app.css`; halaman Laravel aktif menggunakan Vite dan `@tailwindcss/vite` pada `backend/`. CDN tidak digunakan. Tema CSS ditulis pada berkas sumber melalui `@import "tailwindcss";` dan direktif `@theme`, bukan `tailwind.config.js`.
6. Backend menggunakan Laravel 13 dengan PHP 8.5.5; versi ini tidak boleh diturunkan tanpa persetujuan karena memengaruhi kompatibilitas dan hasil pengujian.

### 3.2 Komponen Pendukung Laravel

| Komponen | Fungsi | Status |
| --- | --- | --- |
| Laravel Sanctum | Menerbitkan dan memvalidasi personal access token untuk FR-06 dan FR-07, dengan masa berlaku 8 jam (Q-21). | Diterapkan (Q-07, Q-12, Q-21). |
| PHPUnit | Pengujian unit, feature, dan integrasi. | Bawaan Laravel 13. |
| Guzzle HTTP Client | Klien uji konkurensi dengan request paralel. | Bawaan Laravel; tidak memerlukan instalasi tambahan. |
| Paket `qrcode` | Merender QR Code pada halaman tiket dari token tiket yang diterima API. | Dependency npm pada `backend/package.json`; hasil QR tidak mengganti atau membuat token baru. |
| Tailwind v4 CLI dan Vite | Menghasilkan CSS root dan aset halaman Laravel melalui dua target build. | Root memakai `@tailwindcss/cli`; backend memakai Vite Laravel. |
| Laravel Scheduler/Queue | **Tidak digunakan** pada MVP. | Di luar ruang lingkup. |

### 3.3 Kompatibilitas Laravel 13, PHP 8.5.5, dan MariaDB 10.4.32

Pemeriksaan dilakukan terhadap `composer.json` Laravel 13 dan dokumentasi database Laravel 13:

| Pemeriksaan | Temuan | Kesimpulan |
| --- | --- | --- |
| Persyaratan PHP Laravel 13 | `composer.json` menetapkan `"php": "^8.3"` dan menyertakan `symfony/polyfill-php85`. | PHP 8.5.5 **memenuhi** persyaratan versi. |
| Dukungan MariaDB | Dokumentasi Laravel 13 menyatakan dukungan MariaDB 10.3+. | MariaDB 10.4.32 **memenuhi** batas minimum yang didokumentasikan. |
| Ekstensi PHP | Laravel membutuhkan `ctype`, `filter`, `hash`, `mbstring`, `openssl`, `session`, `tokenizer`, serta `pdo_mysql` untuk MariaDB. | Seluruh ekstensi wajib aktif pada build PHP 8.5.5 di XAMPP. |
| Konfigurasi PDO | Laravel 13 menggunakan `Pdo\Mysql` pada PHP 8.5 untuk opsi SSL. | Tidak ada perubahan konfigurasi aplikasi; gunakan config bawaan. |
| Batas dukungan MariaDB | MariaDB 10.4 sudah melewati masa pemeliharaan reguler. | Tidak ada patch keamanan baru; risiko diterima karena lingkungan lokal, tetapi harus dicatat pada laporan. |
| Build PHP pada XAMPP | Rilis XAMPP tertentu belum tentu menyertakan PHP 8.5.5. | Perlu verifikasi `php -v` dan `php -m`; bila tidak tersedia, gunakan PHP 8.5.5 standalone dengan Apache (Q-14). |

Langkah verifikasi yang wajib dijalankan sebelum implementasi (belum dilakukan pada penyusunan dokumen ini):

1. `php -v` menunjukkan 8.5.5 dan `php -m` memuat seluruh ekstensi di atas.
2. `composer check-platform-reqs` tidak menghasilkan pelanggaran.
3. `php artisan migrate` dan seluruh test suite berjalan pada MariaDB 10.4.32.
4. Uji konkurensi Bagian 10.2 dijalankan pada kombinasi versi final dan hasilnya dicatat.

### 3.4 Matriks Hak Akses

Matriks ini konsisten dengan matriks hak akses `REQUIREMENTS.md` versi 1.1 dan menjadi acuan otorisasi pada desain endpoint.

| Kemampuan | Mahasiswa | Admin | Panitia |
| --- | --- | --- | --- |
| Registrasi akun mahasiswa | Ya | Tidak | Tidak |
| Login (NIM untuk mahasiswa; username untuk admin/panitia) | Ya | Ya | Ya |
| Melihat daftar dan detail event | Ya | Ya | Ya |
| Mendaftar event | Ya | Tidak | Tidak |
| Melihat e-ticket milik sendiri | Ya | Tidak | Tidak |
| Melihat daftar peserta | Tidak | Semua event | Hanya event yang ditugaskan |
| Melakukan check-in QR Code | Tidak | Semua event | Hanya event yang ditugaskan |
| Membuat, mengubah, menghapus/membatalkan event | Tidak | Ya | Tidak |
| Mengatur kuota event | Tidak | Ya | Tidak |
| Menugaskan/mencabut panitia pada event | Tidak | Ya | Tidak |

---

## 4. Desain Database

### 4.1 Prinsip Perancangan Data

1. Seluruh tabel menggunakan engine **InnoDB** agar transaksi, foreign key, dan row-level locking tersedia.
2. Seluruh tabel menggunakan `utf8mb4` dengan collation `utf8mb4_unicode_ci`.
3. Primary key menggunakan `BIGINT UNSIGNED AUTO_INCREMENT`.
4. Waktu disimpan sebagai `DATETIME`; aplikasi menggunakan zona waktu **WITA (Asia/Makassar, UTC+8)** secara konsisten (Q-11).
5. Penghapusan data bisnis tidak dilakukan secara fisik pada MVP; integritas historis dijaga.
6. Setiap constraint diberi nama eksplisit agar mudah dirujuk pada pengujian dan pesan kesalahan.

### 4.2 Entity Relationship Diagram

```text
                        ┌──────────────┐
                        │    users     │
                        │──────────────│
                        │ id (PK)      │
                        │ nim (UQ)     │
                        │ username(UQ) │
                        │ name         │
                        │ password     │
                        │ role         │
                        └───┬──────┬───┘
                  1:N       │      │       1:N
              ┌─────────────┘      └──────────────┐
              ▼                                   ▼
   ┌──────────────────────┐           ┌──────────────────────────┐
   │    registrations     │           │     event_committees     │
   │──────────────────────│           │──────────────────────────│
   │ id (PK)              │           │ id (PK)                  │
   │ event_id (FK)        │           │ event_id (FK)            │
   │ user_id (FK)         │           │ user_id (FK)             │
   │ registered_at        │           │ assigned_at              │
   │ UQ(event_id,user_id) │           │ UQ(event_id,user_id)     │
   └──────────┬───────────┘           └────────────┬─────────────┘
              │ 1:1                                │ N:1
              ▼                                    │
   ┌──────────────────────┐                        │
   │       tickets        │                        │
   │──────────────────────│                        │
   │ id (PK)              │                        │
   │ registration_id (UQ) │                        │
   │ qr_token (UQ)        │                        │
   │ status               │                        │
   │ checked_in_at        │                        │
   │ checked_in_by (FK)   │                        │
   └──────────────────────┘                        │
                                                   │
   ┌───────────────────────────────────────────────▼────────────┐
   │                          events                            │
   │────────────────────────────────────────────────────────────│
   │ id (PK) · name · description · organizer · location        │
   │ starts_at · ends_at · quota · remaining_quota              │
   │ status · cancelled_at · cancelled_by · deleted_at          │
   └────────────────────────────────────────────────────────────┘
```

Kardinalitas:

| Relasi | Kardinalitas | Aturan |
| --- | --- | --- |
| users → registrations | 1 : N | Mahasiswa dapat mendaftar banyak event, maksimal satu kali per event. |
| events → registrations | 1 : N | Satu event memiliki banyak pendaftaran, dibatasi kuota. |
| registrations → tickets | 1 : 1 | Tepat satu tiket untuk setiap pendaftaran berhasil. |
| users → event_committees | 1 : N | Seorang panitia dapat ditugaskan pada banyak event. |
| events → event_committees | 1 : N | Satu event dapat memiliki banyak panitia. |
| users → tickets (checked_in_by) | 1 : N | Admin atau panitia yang ditugaskan dapat melakukan banyak check-in. |
| users → events (cancelled_by) | 1 : N | Admin dapat membatalkan banyak event; setiap pembatalan mencatat aktor. |

### 4.3 Tabel `users`

Menyimpan seluruh aktor (mahasiswa, admin, panitia) dalam satu tabel dengan pembeda peran. Pendekatan ini menghindari duplikasi logika autentikasi dan tabel terpisah yang tidak dibutuhkan requirement.

| Kolom | Tipe | Null | Constraint / Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | BIGINT UNSIGNED | Tidak | PK, AUTO_INCREMENT | Identifier internal. |
| `nim` | VARCHAR(20) | Ya | UNIQUE `uq_users_nim` | Wajib untuk mahasiswa; NULL untuk admin/panitia. |
| `username` | VARCHAR(50) | Ya | UNIQUE `uq_users_username` | Wajib untuk admin/panitia; NULL untuk mahasiswa. |
| `name` | VARCHAR(100) | Tidak | — | Nama lengkap. |
| `password` | VARCHAR(255) | Tidak | — | Hash password (bcrypt/Argon2), bukan teks biasa. |
| `role` | ENUM('mahasiswa','admin','panitia') | Tidak | DEFAULT 'mahasiswa' | Menentukan hak akses. |
| `created_at` | DATETIME | Ya | — | Waktu pembuatan akun. |
| `updated_at` | DATETIME | Ya | — | Waktu pembaruan terakhir. |

Constraint tambahan:

| Nama | Ekspresi | Tujuan |
| --- | --- | --- |
| `chk_users_identity` | `(role = 'mahasiswa' AND nim IS NOT NULL AND username IS NULL) OR (role IN ('admin','panitia') AND nim IS NULL AND username IS NOT NULL)` | Menjamin setiap akun memiliki tepat satu identitas login sesuai perannya. |

Catatan: MariaDB mengizinkan banyak nilai `NULL` pada kolom UNIQUE, sehingga kombinasi `nim`/`username` di atas tetap valid.

Index:

| Index | Kolom | Tujuan |
| --- | --- | --- |
| `uq_users_nim` | `nim` | Menegakkan FR-02/BR-01 dan mempercepat login mahasiswa. |
| `uq_users_username` | `username` | Login admin/panitia dan mencegah duplikasi. |

### 4.4 Tabel `events`

| Kolom | Tipe | Null | Constraint / Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | BIGINT UNSIGNED | Tidak | PK, AUTO_INCREMENT | Identifier event. |
| `name` | VARCHAR(150) | Tidak | — | Nama event (FR-08). |
| `description` | TEXT | Tidak | — | Deskripsi event (FR-09). |
| `organizer` | VARCHAR(150) | Tidak | — | Penyelenggara (FR-08). |
| `location` | VARCHAR(200) | Tidak | — | Lokasi (FR-08, FR-09). |
| `starts_at` | DATETIME | Tidak | — | Jadwal mulai (FR-09). |
| `ends_at` | DATETIME | Tidak | — | Jadwal selesai (FR-09). |
| `quota` | INT UNSIGNED | Tidak | CHECK `quota > 0` | Kuota total (FR-31, BR-02). |
| `remaining_quota` | INT UNSIGNED | Tidak | CHECK `remaining_quota >= 0` dan `remaining_quota <= quota` | Sisa kuota yang dikurangi secara atomik (FR-17, BR-08). |
| `status` | ENUM('aktif','dibatalkan') | Tidak | DEFAULT 'aktif' | Status pengelolaan event (FR-11, FR-16). |
| `cancelled_at` | DATETIME | Ya | DEFAULT NULL | Waktu pembatalan dicatat (FR-32, BR-14, Q-18). |
| `cancelled_by` | BIGINT UNSIGNED | Ya | FK → `users.id`, ON DELETE RESTRICT, DEFAULT NULL | Admin yang membatalkan event (FR-32, BR-14, Q-18). |
| `deleted_at` | DATETIME | Ya | DEFAULT NULL | Soft delete untuk FR-33/BR-12 (AD-17). |
| `created_at` | DATETIME | Ya | — | Waktu pembuatan. |
| `updated_at` | DATETIME | Ya | — | Waktu pembaruan. |

Constraint tambahan:

| Nama | Ekspresi | Tujuan |
| --- | --- | --- |
| `chk_events_schedule` | `ends_at > starts_at` | Menjamin rentang jadwal valid. |
| `chk_events_remaining` | `remaining_quota <= quota` | Mencegah sisa kuota melebihi kuota. |
| `chk_events_quota_positive` | `quota > 0` | Event tanpa kapasitas tidak dapat dibuat. |
| `chk_events_cancelled` | `(status = 'aktif' AND cancelled_at IS NULL AND cancelled_by IS NULL) OR (status = 'dibatalkan' AND cancelled_at IS NOT NULL AND cancelled_by IS NOT NULL)` | Menjamin pembatalan selalu memiliki waktu dan aktor (Q-18). |

Index:

| Index | Kolom | Tujuan |
| --- | --- | --- |
| `idx_events_status_starts` | `status`, `starts_at` | Daftar event terurut jadwal (FR-08). |
| `idx_events_deleted` | `deleted_at` | Menyaring event terhapus. |
| `idx_events_cancelled_by` | `cancelled_by` | Mendukung foreign key dan penelusuran aktor pembatalan (Q-18). |

Status efektif event diturunkan dari kombinasi `status`, `deleted_at`, dan waktu server (WITA):

| Kondisi | Pendaftaran | Check-in | Tiket |
| --- | --- | --- | --- |
| `status = 'aktif'`, `deleted_at IS NULL`, `NOW() < starts_at - 1 jam` | Dibuka (Q-02) | Belum dibuka | Aktif |
| `status = 'aktif'`, `deleted_at IS NULL`, `starts_at - 1 jam ≤ NOW() < starts_at` | Dibuka | Dibuka (Q-15) | Aktif |
| `status = 'aktif'`, `deleted_at IS NULL`, `starts_at ≤ NOW() ≤ ends_at` | Ditutup | Dibuka | Aktif |
| `status = 'aktif'`, `deleted_at IS NULL`, `NOW() > ends_at` | Ditutup | Ditutup | Aktif, tidak dapat check-in |
| `status = 'dibatalkan'`, `deleted_at IS NULL` | Ditutup | Ditutup | **Tidak berlaku** |
| `deleted_at IS NOT NULL` | Ditutup | Ditutup | **Tidak berlaku** |

Label katalog publik diturunkan untuk memenuhi FR-10, FR-11, dan Q-20:

| Label | Kondisi | Tampil di Katalog Publik |
| --- | --- | --- |
| **Aktif** | `status = 'aktif'`, `deleted_at IS NULL`, `NOW() ≤ ends_at`, `remaining_quota > 0` | Ya |
| **Kuota Penuh** | `status = 'aktif'`, `deleted_at IS NULL`, `NOW() ≤ ends_at`, `remaining_quota = 0` | Ya |
| **Tidak Aktif** | `status = 'aktif'`, `deleted_at IS NULL`, `NOW() > ends_at` | Ya |
| **Dibatalkan** | `status = 'dibatalkan'`, `deleted_at IS NULL` | Ya (Q-20) |
| — | `deleted_at IS NOT NULL` | Tidak |

Label ini tidak disimpan sebagai kolom tambahan. `GET /events` mengembalikan seluruh event yang belum di-soft-delete, termasuk event yang dibatalkan, agar peserta tetap dapat melihat status event dan riwayat tiketnya.

Pembatalan dan penghapusan event **tidak** mengubah baris `tickets` dan **tidak** menghapus pendaftaran. Keberlakuan tiket dihitung dari status event saat tiket dibaca atau divalidasi, sehingga riwayat tetap utuh (Q-04, BR-12). Pembatalan dilakukan dengan mengubah `events.status` menjadi `dibatalkan` **dan** mengisi `cancelled_at` serta `cancelled_by` di dalam transaksi yang mengunci baris event (Q-18); dengan demikian tidak ada pendaftaran baru yang dapat menyelinap di antara validasi dan commit. Perubahan status bersifat satu arah (`aktif` → `dibatalkan`) dan tidak dapat dikembalikan, agar tiket yang sudah dinyatakan tidak berlaku tidak pernah aktif kembali secara diam-diam.

Catatan penting: `remaining_quota` adalah **counter yang dikelola aplikasi di dalam transaksi**, bukan nilai yang dihitung ulang setiap request. Kolom ini dipertahankan agar FR-17 ("mengurangi sisa kuota secara atomik") terpenuhi dan agar baris event dapat dikunci dengan `SELECT ... FOR UPDATE`.

### 4.5 Tabel `registrations`

| Kolom | Tipe | Null | Constraint / Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | BIGINT UNSIGNED | Tidak | PK, AUTO_INCREMENT | Identifier pendaftaran. |
| `event_id` | BIGINT UNSIGNED | Tidak | FK → `events.id`, ON DELETE RESTRICT | Event yang diikuti. |
| `user_id` | BIGINT UNSIGNED | Tidak | FK → `users.id`, ON DELETE RESTRICT | Mahasiswa peserta. |
| `registered_at` | DATETIME | Tidak | DEFAULT CURRENT_TIMESTAMP | Waktu pendaftaran berhasil (NFR-11). |
| `created_at` | DATETIME | Ya | — | Metadata. |
| `updated_at` | DATETIME | Ya | — | Metadata. |

Constraint dan index:

| Nama | Jenis | Kolom / Ekspresi | Tujuan |
| --- | --- | --- | --- |
| `uq_registrations_event_user` | UNIQUE | `(event_id, user_id)` | Menegakkan BR-04/FR-15 dan HP-07: satu mahasiswa hanya satu pendaftaran per event. |
| `idx_registrations_user_time` | INDEX | `(user_id, registered_at)` | Riwayat pendaftaran mahasiswa (FR-19). |
| `fk_registrations_event` | FOREIGN KEY | `event_id` → `events.id` | Integritas referensial. |
| `fk_registrations_user` | FOREIGN KEY | `user_id` → `users.id` | Integritas referensial. |

Catatan: tidak ada kolom `status` pada `registrations` karena MVP tidak mengenal pembatalan pendaftaran (FR-18/BR-05). Status yang ditampilkan pada riwayat (FR-19) diturunkan dari `tickets.status` dan status efektif event, sehingga tidak terjadi duplikasi kebenaran. Prefix `event_id` pada unique index juga melayani query daftar peserta per event (FR-30).

### 4.6 Tabel `tickets`

| Kolom | Tipe | Null | Constraint / Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | BIGINT UNSIGNED | Tidak | PK, AUTO_INCREMENT | Identifier tiket. |
| `registration_id` | BIGINT UNSIGNED | Tidak | UNIQUE, FK → `registrations.id`, ON DELETE RESTRICT | Relasi 1:1 dengan pendaftaran (FR-20). |
| `qr_token` | CHAR(64) | Tidak | UNIQUE | Token acak 32 byte dalam bentuk hex (FR-21). |
| `status` | ENUM('aktif','sudah_check_in') | Tidak | DEFAULT 'aktif' | Status tiket (FR-24). |
| `checked_in_at` | DATETIME | Ya | DEFAULT NULL | Waktu check-in (FR-29, NFR-11). |
| `checked_in_by` | BIGINT UNSIGNED | Ya | FK → `users.id`, ON DELETE RESTRICT | Admin atau panitia yang memvalidasi (audit). |
| `created_at` | DATETIME | Ya | — | Waktu penerbitan. |
| `updated_at` | DATETIME | Ya | — | Metadata. |

Constraint tambahan:

| Nama | Ekspresi | Tujuan |
| --- | --- | --- |
| `chk_tickets_checkin_state` | `(status = 'aktif' AND checked_in_at IS NULL AND checked_in_by IS NULL) OR (status = 'sudah_check_in' AND checked_in_at IS NOT NULL AND checked_in_by IS NOT NULL)` | Menjamin konsistensi status dan jejak check-in. |

Index:

| Index | Kolom | Tujuan |
| --- | --- | --- |
| `uq_tickets_registration` | `registration_id` | Menjamin tepat satu tiket per pendaftaran (FR-20). |
| `uq_tickets_qr_token` | `qr_token` | Pencarian check-in dan jaminan keunikan token (FR-21). |
| `idx_tickets_status` | `status` | Filter status peserta (FR-30). |

Keberlakuan tiket **tidak** disimpan sebagai kolom tersendiri. Status tiket tetap dua nilai sesuai FR-24, sedangkan status tampilan diturunkan saat pembacaan:

| `tickets.status` | Status event | Status tampilan e-ticket |
| --- | --- | --- |
| `aktif` | Aktif, belum dibatalkan/dihapus | `aktif` |
| `sudah_check_in` | Aktif, belum dibatalkan/dihapus | `sudah_check_in` |
| `aktif` | `dibatalkan` atau `deleted_at` terisi | `tidak_berlaku` |
| `sudah_check_in` | `dibatalkan` atau `deleted_at` terisi | `sudah_check_in` (riwayat) dengan penanda `tidak_berlaku` |

Pendekatan turunan dipilih agar pembatalan event tidak memerlukan pembaruan massal yang panjang, tidak menimbulkan race dengan check-in, dan tidak menghapus riwayat (Q-04). Validasi check-in tetap menolak tiket yang event-nya dibatalkan atau dihapus.

### 4.7 Tabel `event_committees`

Tabel penghubung banyak-ke-banyak antara panitia dan event (Q-03). Admin tidak dicatat di sini karena admin memiliki akses global; tabel ini hanya memuat pengguna berperan `panitia`.

| Kolom | Tipe | Null | Constraint / Default | Keterangan |
| --- | --- | --- | --- | --- |
| `id` | BIGINT UNSIGNED | Tidak | PK, AUTO_INCREMENT | Identifier penugasan. |
| `event_id` | BIGINT UNSIGNED | Tidak | FK → `events.id`, ON DELETE RESTRICT | Event yang ditugaskan. |
| `user_id` | BIGINT UNSIGNED | Tidak | FK → `users.id`, ON DELETE RESTRICT | Panitia yang ditugaskan. |
| `assigned_at` | DATETIME | Tidak | DEFAULT CURRENT_TIMESTAMP | Waktu penugasan. |
| `created_at` | DATETIME | Ya | — | Metadata. |
| `updated_at` | DATETIME | Ya | — | Metadata. |

Constraint dan index:

| Nama | Jenis | Kolom / Ekspresi | Tujuan |
| --- | --- | --- | --- |
| `uq_committees_event_user` | UNIQUE | `(event_id, user_id)` | Mencegah penugasan ganda pada event yang sama. |
| `idx_committees_user_event` | INDEX | `(user_id, event_id)` | Daftar event yang ditugaskan kepada seorang panitia (Q-03). |
| `fk_committees_event` | FOREIGN KEY | `event_id` → `events.id` | Integritas referensial. |
| `fk_committees_user` | FOREIGN KEY | `user_id` → `users.id` | Integritas referensial. |

Ketentuan tambahan:

1. Hanya pengguna dengan `role = 'panitia'` yang boleh ditugaskan. Batasan ini ditegakkan di service dan policy karena MariaDB tidak dapat memeriksa kolom tabel lain melalui CHECK constraint.
2. Satu panitia boleh ditugaskan pada banyak event; satu event boleh memiliki banyak panitia.
3. Penugasan dapat dicabut dengan menghapus baris; ini bukan penghapusan data transaksi, sehingga tidak melanggar BR-12. Jejak check-in tetap tersimpan pada `tickets.checked_in_by`.
4. Otorisasi panitia dihitung sebagai `EXISTS (SELECT 1 FROM event_committees WHERE event_id = ? AND user_id = ?)`, bukan dari data yang dikirim klien (BR-18).
5. Event yang di-soft-delete tetap mempertahankan baris penugasan untuk keperluan audit, tetapi tidak dapat diakses melalui endpoint operasional.
6. Penugasan hanya boleh dilakukan pada event yang berstatus `aktif` dan belum dihapus; permintaan untuk event yang dibatalkan/dihapus ditolak dengan `409 EVENT_NOT_ACTIVE`.

### 4.8 Tabel Pendukung `personal_access_tokens`

Tabel ini dikelola Laravel Sanctum dan bukan tabel bisnis. Keberadaannya diperlukan untuk memenuhi FR-06 (token autentikasi) dan FR-07 (token tidak berlaku setelah logout).

| Kolom | Tipe | Keterangan |
| --- | --- | --- |
| `id` | BIGINT UNSIGNED PK | Identifier token. |
| `tokenable_type`, `tokenable_id` | VARCHAR(255), BIGINT UNSIGNED | Relasi polimorfik ke `users`. |
| `name` | VARCHAR(255) | Nama perangkat/sesi. |
| `token` | CHAR(64) UNIQUE | Hash SHA-256 dari token; token asli hanya dikirim sekali ke klien. |
| `abilities` | TEXT | Kemampuan token. |
| `last_used_at`, `expires_at` | DATETIME NULL | Audit dan masa berlaku. |

Ketentuan masa berlaku token (Q-21):

1. `expires_at` diisi `NOW() + 8 jam` saat login berhasil.
2. Konfigurasi Sanctum menggunakan `expiration = 480` menit; token yang kedaluwarsa ditolak dengan `401 UNAUTHENTICATED`.
3. Logout tetap mencabut token aktif lebih awal tanpa menunggu masa berlaku berakhir (FR-07).
4. Masa berlaku tidak diperpanjang otomatis; pengguna harus login ulang setelah 8 jam.
| `created_at`, `updated_at` | DATETIME | Metadata. |

### 4.9 Ringkasan Integritas

| Requirement | Mekanisme Database |
| --- | --- |
| FR-02 / BR-01 — NIM unik | `uq_users_nim` |
| BR-04 / FR-15 — satu pendaftaran per mahasiswa per event | `uq_registrations_event_user` |
| FR-20 — satu tiket per pendaftaran | `uq_tickets_registration` |
| FR-21 — token unik | `uq_tickets_qr_token` |
| BR-08 / BR-09 — kuota tidak negatif dan tidak terlampaui | `chk_events_remaining`, `chk_events_quota_positive`, transaksi + row lock |
| BR-10 — kuota tidak lebih kecil dari pendaftaran | Validasi aplikasi di dalam transaksi + pemeriksaan `COUNT` |
| FR-24 / FR-29 — konsistensi status check-in | `chk_tickets_checkin_state` |
| FR-26 / FR-37 / Q-03 — panitia hanya untuk event yang ditugaskan | `uq_committees_event_user` + pemeriksaan keberadaan baris penugasan |
| Q-04 — pembatalan tidak menghapus riwayat | `events.status`, `events.cancelled_at`, `events.cancelled_by`, `events.deleted_at`, `ON DELETE RESTRICT`, status tiket diturunkan |
| Q-18 / BR-14 — pembatalan tercatat | `chk_events_cancelled` + kolom `cancelled_at` dan `cancelled_by` |
| Q-21 / BR-17 — token kedaluwarsa | `personal_access_tokens.expires_at` + konfigurasi Sanctum 480 menit |
| BR-12 — penghapusan tidak merusak data | Soft delete + ON DELETE RESTRICT |
| NFR-06 — integritas data | PK, FK, UNIQUE, CHECK, transaksi InnoDB |

### 4.10 Rekonsiliasi Kuota

`remaining_quota` dan jumlah baris `registrations` harus selalu memenuhi:

```text
remaining_quota = quota - COUNT(registrations WHERE event_id = event.id)
```

Karena pendaftaran tidak dapat dibatalkan (BR-05) dan seluruh penulisan pendaftaran memegang lock baris event, kedua nilai tersebut konsisten. Dokumen ini menetapkan **query rekonsiliasi** yang dijalankan pada pengujian integrasi dan sebelum demonstrasi:

```text
SELECT e.id, e.quota, e.remaining_quota, COUNT(r.id) AS terdaftar
FROM events e
LEFT JOIN registrations r ON r.event_id = e.id
GROUP BY e.id, e.quota, e.remaining_quota
HAVING e.remaining_quota <> e.quota - COUNT(r.id);
```

Hasil kosong berarti konsisten. Query ini adalah alat verifikasi, bukan fitur aplikasi.

---

## 5. Desain REST API

### 5.1 Konvensi

| Aspek | Ketentuan |
| --- | --- |
| Base URL | `/api/v1` |
| Format | JSON (`Content-Type: application/json`) |
| Autentikasi | `Authorization: Bearer <token>` untuk endpoint terlindungi |
| Penamaan | Resource jamak, kata benda, huruf kecil, pemisah tanda hubung |
| Status sukses | 200 (baca/ubah), 201 (buat), 204 (hapus tanpa body) |
| Status gagal | 401, 403, 404, 409, 422, 429, 500, 503 |
| Idempotensi | `GET` aman; `POST` tidak idempoten; `DELETE` idempoten secara semantik |
| Versi | Prefix `v1` disiapkan agar perubahan kontrak tidak merusak klien |

### 5.2 Format Respons

Sukses:

```json
{
  "success": true,
  "message": "Pendaftaran berhasil.",
  "data": { }
}
```

Gagal:

```json
{
  "success": false,
  "message": "Kuota event telah habis.",
  "error_code": "QUOTA_EXHAUSTED",
  "errors": { }
}
```

`errors` hanya diisi pada kesalahan validasi (422) dan tidak pernah memuat detail internal.

### 5.3 Daftar Endpoint

#### 5.3.1 Publik

| Method | URL | Fungsi | Auth | Otorisasi | FR |
| --- | --- | --- | --- | --- | --- |
| POST | `/api/v1/auth/register` | Registrasi akun mahasiswa. | Tidak | Hanya membuat peran `mahasiswa`. | FR-01, FR-02, FR-03 |
| POST | `/api/v1/auth/login` | Login dengan NIM/username dan password. | Tidak | — | FR-04, FR-05, FR-06 |
| GET | `/api/v1/events` | Daftar event yang belum dihapus, termasuk event dibatalkan, beserta label status, status kuota, dan jumlah pendaftar. | Tidak | — | FR-08, FR-10, FR-11, Q-20 |
| GET | `/api/v1/events/{id}` | Detail event dan sisa kuota. | Tidak | — | FR-09 |

Catatan: sesuai Q-01, daftar dan detail event bersifat publik agar calon peserta dapat melihat event sebelum membuat akun. Endpoint yang mengubah data dan endpoint data pribadi tetap memerlukan token.

#### 5.3.2 Mahasiswa dan Sesi

| Method | URL | Fungsi | Auth | Otorisasi | FR |
| --- | --- | --- | --- | --- | --- |
| POST | `/api/v1/auth/logout` | Mencabut token aktif. | Bearer | Semua peran. | FR-07 |
| POST | `/api/v1/events/{id}/registrations` | Mendaftar event dan menerbitkan tiket. | Bearer | Peran `mahasiswa`. | FR-12 s.d. FR-17 |
| GET | `/api/v1/me/registrations` | Riwayat pendaftaran milik sendiri beserta status tiket. | Bearer | Peran `mahasiswa`; hanya data sendiri. | FR-19 |
| GET | `/api/v1/me/tickets/{id}` | Detail e-ticket, token QR, dan `status_tampilan`. | Bearer | Peran `mahasiswa`; hanya tiket sendiri. | FR-22, FR-23, FR-24, Q-04 |

#### 5.3.3 Panitia, Peserta, dan Check-in

| Method | URL | Fungsi | Auth | Otorisasi | FR |
| --- | --- | --- | --- | --- | --- |
| GET | `/api/v1/me/committees` | Daftar event yang ditugaskan kepada panitia yang login. | Bearer | Peran `panitia`; hanya penugasan sendiri. | Q-03, mendukung FR-26 |
| GET | `/api/v1/events/{id}/participants` | Daftar peserta (`name`, `nim`, `event_name`, `registered_at`, `registration_status`, `check_in_status`, dan `checked_in_at`). | Bearer | `admin` (semua event) atau `panitia` yang ditugaskan pada event tersebut. | FR-30, FR-37 |
| POST | `/api/v1/events/{id}/check-ins/validate` | Memeriksa token, event, status tiket, jendela waktu, dan menampilkan identitas peserta tanpa mengubah status tiket. | Bearer | `admin` atau `panitia` yang ditugaskan pada event tersebut. | FR-25 s.d. FR-29 |
| POST | `/api/v1/events/{id}/check-ins` | Validasi token QR dan check-in. | Bearer | `admin` (semua event) atau `panitia` yang ditugaskan pada event tersebut; hanya dalam jendela waktu check-in. | FR-25 s.d. FR-29, Q-05, Q-13, Q-15 |

Catatan: nama dan NIM peserta diambil melalui relasi `registrations.user`. `registration_status` bernilai `terdaftar` karena tabel `registrations` tidak memiliki kolom status dan pendaftaran tidak dapat dibatalkan pada MVP; status kehadiran diturunkan dari `tickets.status`. Panitia yang tidak ditugaskan pada event menerima `403 NOT_ASSIGNED`. Pemeriksaan dilakukan di backend berdasarkan tabel `event_committees`, bukan berdasarkan parameter dari klien.

Validasi token untuk dashboard panitia bersifat hanya-baca. Setelah identitas dan event cocok, panitia mengonfirmasi melalui endpoint check-in yang sama; backend kembali memeriksa penugasan, status tiket, dan jendela waktu di dalam transaksi sebelum menyimpan `sudah_check_in`.

#### 5.3.4 Admin

| Method | URL | Fungsi | Auth | Otorisasi | FR |
| --- | --- | --- | --- | --- | --- |
| POST | `/api/v1/events` | Membuat event baru. | Bearer | Peran `admin`. | FR-31, FR-35 |
| PATCH | `/api/v1/events/{id}` | Mengubah data event, kuota, dan/atau membatalkan event; pembatalan mengisi `cancelled_at` dan `cancelled_by` tanpa menghapus registrasi maupun tiket. | Bearer | Peran `admin`. | FR-32, FR-34, FR-35, Q-04, Q-18 |
| DELETE | `/api/v1/events/{id}` | Soft delete hanya jika belum ada pendaftar; mengembalikan `409 EVENT_HAS_REGISTRATIONS` jika sudah ada pendaftar. | Bearer | Peran `admin`. | FR-33, Q-04 |
| GET | `/api/v1/events/{id}/committees` | Daftar panitia yang ditugaskan. | Bearer | Peran `admin`. | FR-36, Q-03 |
| POST | `/api/v1/events/{id}/committees` | Menugaskan panitia (`user_id`) pada event. | Bearer | Peran `admin`; target harus berperan `panitia`. | FR-36, Q-03 |
| DELETE | `/api/v1/events/{id}/committees/{userId}` | Mencabut penugasan panitia. | Bearer | Peran `admin`. | FR-36, Q-03 |

Catatan: matriks hak akses pada `REQUIREMENTS.md` versi 1.1 dan Bagian 3.4 dokumen ini telah konsisten — admin dapat melakukan check-in pada semua event, sedangkan panitia hanya pada event yang ditugaskan (Q-05, Q-13). Pembatalan event bersifat satu arah; `cancelled_at` dan `cancelled_by` diisi oleh server, bukan dari payload klien (Q-18).

Jadwal event (`starts_at` dan `ends_at`) memakai WITA (`Asia/Makassar`). Form `datetime-local` mengirim nilai waktu lokal tanpa offset, misalnya `2026-12-14T06:00`; backend menafsirkannya sebagai WITA dan menyimpan waktu dinding tersebut pada kolom `DATETIME`. Request yang menyertakan offset eksplisit diperlakukan sebagai timestamp dan dinormalisasi ke WITA. Respons mengembalikan ISO 8601 dengan offset `+08:00`; frontend harus memformatnya di `Asia/Makassar` dan tidak mengubah nilai form melalui `Date.toISOString()`.

### 5.4 Contoh Alur Request dan Response

#### 5.4.1 Login

```http
POST /api/v1/auth/login
Content-Type: application/json

{ "identifier": "202310001", "password": "rahasia" }
```

```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "token": "1|9f2c...",
    "expires_at": "2026-12-11T18:15:00+08:00",
    "user": { "id": 12, "name": "Budi", "role": "mahasiswa" }
  }
}
```

#### 5.4.2 Pendaftaran Berhasil

```http
POST /api/v1/events/7/registrations
Authorization: Bearer 1|9f2c...
```

```json
{
  "success": true,
  "message": "Pendaftaran berhasil.",
  "data": {
    "registration": { "id": 301, "event_id": 7, "registered_at": "2026-12-11T10:15:00+08:00" },
    "ticket": { "id": 288, "status": "aktif", "qr_token": "a3f1...64_karakter" },
    "remaining_quota": 4
  }
}
```

#### 5.4.3 Kuota Habis

```http
POST /api/v1/events/7/registrations
Authorization: Bearer 1|9f2c...
```

```json
{
  "success": false,
  "message": "Kuota event telah habis.",
  "error_code": "QUOTA_EXHAUSTED"
}
```
Status HTTP: `409 Conflict`.

#### 5.4.4 Check-in

```http
POST /api/v1/events/7/check-ins
Authorization: Bearer 2|7ab4...
Content-Type: application/json

{ "qr_token": "a3f1...64_karakter" }
```

```json
{
  "success": true,
  "message": "Check-in berhasil.",
  "data": {
    "ticket_id": 288,
    "status": "sudah_check_in",
    "checked_in_at": "2026-12-11T13:02:11+08:00",
    "participant": { "nim": "202310001", "name": "Budi" }
  }
}
```

#### 5.4.5 Pembatalan Event

```http
PATCH /api/v1/events/7
Authorization: Bearer 3|admin...
Content-Type: application/json

{ "status": "dibatalkan" }
```

```json
{
  "success": true,
  "message": "Event dibatalkan. Seluruh tiket terkait menjadi tidak berlaku.",
  "data": {
    "id": 7,
    "status": "dibatalkan",
    "label_katalog": "Dibatalkan",
    "cancelled_at": "2026-12-11T14:20:00+08:00",
    "cancelled_by": { "id": 3, "username": "admin" }
  }
}
```

Event tetap muncul pada `GET /events` dengan `label_katalog: "Dibatalkan"` (Q-20). E-ticket milik peserta kemudian menampilkan `status_tampilan: "tidak_berlaku"` tanpa menghapus baris pendaftaran, tiket, atau riwayat check-in. Percobaan check-in menghasilkan `409 TICKET_INVALIDATED`.

### 5.5 Kode Kesalahan

| `error_code` | HTTP | Kondisi | FR |
| --- | --- | --- | --- |
| `VALIDATION_ERROR` | 422 | Input tidak lengkap/tidak valid. | FR-03, FR-35 |
| `UNAUTHENTICATED` | 401 | Token tidak ada/tidak berlaku. | FR-06, NFR-01 |
| `FORBIDDEN` | 403 | Peran tidak berhak. | NFR-03, NFR-04 |
| `NOT_FOUND` | 404 | Resource tidak ada atau bukan milik pengguna. | FR-22 |
| `QUOTA_EXHAUSTED` | 409 | Sisa kuota nol. | FR-14, BR-09 |
| `ALREADY_REGISTERED` | 409 | Pendaftaran ganda. | FR-15, BR-04 |
| `EVENT_NOT_ACTIVE` | 409 | Event dibatalkan/dihapus atau `starts_at` telah tercapai sehingga pendaftaran ditutup. | FR-11, FR-16, BR-15 |
| `QUOTA_BELOW_REGISTRATIONS` | 422 | Kuota baru lebih kecil dari jumlah peserta. | FR-34, BR-10 |
| `TICKET_ALREADY_USED` | 409 | QR Code telah dipakai. | FR-27, BR-07 |
| `TICKET_EVENT_MISMATCH` | 422 | Tiket bukan milik event yang divalidasi. | FR-26, FR-28 |
| `TICKET_INVALIDATED` | 409 | Event dibatalkan atau dihapus sehingga tiket tidak berlaku. | Q-04, BR-12 |
| `CHECK_IN_NOT_OPEN` | 409 | Check-in dilakukan sebelum jendela dibuka (`starts_at - 1 jam`). | Q-15, BR-16 |
| `CHECK_IN_CLOSED` | 409 | Check-in dilakukan setelah `ends_at`. | Q-15, BR-16 |
| `NOT_ASSIGNED` | 403 | Panitia tidak ditugaskan pada event yang bersangkutan. | FR-37, Q-03, Q-13 |
| `COMMITTEE_ALREADY_ASSIGNED` | 409 | Panitia sudah memiliki penugasan pada event tersebut. | FR-36, Q-03 |
| `USER_NOT_PANITIA` | 422 | Pengguna yang akan ditugaskan bukan berperan panitia. | FR-36, Q-03 |
| `TOO_MANY_REQUESTS` | 429 | Melebihi batas laju permintaan. | NFR-16, Q-08 |
| `SERVER_ERROR` | 500 | Kegagalan tak terduga; tanpa detail internal. | NFR-10 |
| `SERVICE_UNAVAILABLE` | 503 | Deadlock/lock timeout setelah retry habis. | HP-06, NFR-10 |

### 5.6 Keterkaitan Endpoint dengan FR

| FR | Endpoint |
| --- | --- |
| FR-01 s.d. FR-03 | `POST /auth/register` |
| FR-04 s.d. FR-06 | `POST /auth/login` |
| FR-07 | `POST /auth/logout` |
| FR-08, FR-10, FR-11 | `GET /events` |
| FR-09 | `GET /events/{id}` |
| FR-12 s.d. FR-17 | `POST /events/{id}/registrations` |
| FR-18 | Tidak ada endpoint pembatalan pendaftaran (sengaja tidak disediakan). |
| FR-19 | `GET /me/registrations` |
| FR-20, FR-21 | Terbentuk di dalam transaksi `POST /events/{id}/registrations`. |
| FR-22 s.d. FR-24 | `GET /me/tickets/{id}` |
| FR-25 s.d. FR-29, FR-37 | `POST /events/{id}/check-ins` (admin atau panitia yang ditugaskan) |
| FR-30, FR-37 | `GET /events/{id}/participants` |
| Q-03 — penugasan panitia | `GET /me/committees`, `GET/POST/DELETE /events/{id}/committees` |
| Q-04 — pembatalan event | `PATCH /events/{id}` dengan `status = "dibatalkan"`; `DELETE /events/{id}` untuk soft delete |
| Q-05 / Q-13 — check-in oleh admin | `POST /events/{id}/check-ins` dengan peran `admin` |
| Q-15 — jendela check-in | Validasi waktu pada `POST /events/{id}/check-ins` |
| Q-18 — audit pembatalan | `PATCH /events/{id}` mengisi `cancelled_at` dan `cancelled_by` |
| Q-21 — masa berlaku token | `expires_at` pada respons login dan validasi Sanctum |
| FR-31, FR-35 | `POST /events` |
| FR-32, FR-34, FR-35 | `PATCH /events/{id}` |
| FR-33 | `DELETE /events/{id}` |
| FR-36 | `GET/POST/DELETE /events/{id}/committees` |

---

## 6. Strategi Pencegahan Overselling

Bagian ini memenuhi Bab 6 `REQUIREMENTS.md` (HP-01 s.d. HP-07) dan menjadi prioritas tertinggi.

### 6.1 Prinsip Defense in Depth

Overselling dicegah oleh **lima lapis pertahanan** yang saling melengkapi:

| Lapis | Mekanisme | Mencegah |
| --- | --- | --- |
| L1 | Transaksi database eksplisit | Perubahan parsial. |
| L2 | `SELECT ... FOR UPDATE` pada baris `events` | Pembacaan kuota usang (race condition). |
| L3 | `UPDATE ... WHERE remaining_quota > 0` dengan pemeriksaan affected rows | Penurunan kuota di bawah nol. |
| L4 | `CHECK (remaining_quota >= 0)` dan `CHECK (remaining_quota <= quota)` | Pelanggaran kuota akibat bug aplikasi. |
| L5 | `UNIQUE(event_id, user_id)` | Pendaftaran ganda. |

Tidak ada satu lapis pun yang dianggap cukup. Locking mencegah race condition, sedangkan constraint tetap melindungi data apabila logika aplikasi keliru atau ada penulisan di luar alur normal.

### 6.2 Urutan Proses Pendaftaran

Seluruh langkah berikut berada dalam **satu transaksi** dan satu koneksi database.

```text
1. MULAI TRANSAKSI
2. SELECT id, status, starts_at, ends_at, quota, remaining_quota, deleted_at
   FROM events WHERE id = :event_id
   FOR UPDATE;
   -> Jika tidak ada / deleted_at tidak NULL: rollback, 404.
3. Validasi event:
   - status = 'aktif'
   - deleted_at IS NULL
   - waktu server (WITA) < starts_at, sehingga pendaftaran masih dibuka (Q-02)
     -> jika tidak: rollback, 409 EVENT_NOT_ACTIVE
4. Cek duplikasi:
   SELECT 1 FROM registrations
   WHERE event_id = :event_id AND user_id = :user_id;
   -> Jika ada: rollback, 409 ALREADY_REGISTERED
5. Cek kuota:
   - Jika remaining_quota <= 0: rollback, 409 QUOTA_EXHAUSTED
6. Kurangi kuota secara terproteksi:
   UPDATE events
   SET remaining_quota = remaining_quota - 1
   WHERE id = :event_id AND remaining_quota > 0;
   -> Jika affected rows <> 1: rollback, 409 QUOTA_EXHAUSTED
7. INSERT INTO registrations (event_id, user_id, registered_at) ...
   -> Jika duplicate key: rollback, 409 ALREADY_REGISTERED
8. INSERT INTO tickets (registration_id, qr_token, status='aktif') ...
   -> Token dihasilkan sebelum insert; jika bentrok unik, ulangi pembuatan token
      maksimal 3 kali di dalam transaksi yang sama.
9. COMMIT
10. Kembalikan 201 beserta data pendaftaran, tiket, dan remaining_quota terbaru.
```

Pendaftaran ditutup ketika salah satu kondisi terpenuhi: `remaining_quota = 0` atau `NOW() >= starts_at` (BR-15). Kedua kondisi diperiksa di dalam transaksi yang memegang lock baris event, sehingga tidak ada pendaftaran yang lolos setelah kuota habis atau event dimulai.

### 6.3 Mengapa Baris Event Dikunci

Locking dilakukan pada **baris event yang spesifik**, bukan pada tabel maupun seluruh event:

1. Seluruh pendaftar untuk event yang sama diserialisasi, sehingga tidak ada dua transaksi yang membaca `remaining_quota` yang sama.
2. Pendaftar event berbeda tidak saling memblokir, sehingga throughput tetap wajar.
3. Baris event menyimpan kuota, status, dan jadwal, sehingga satu lock melindungi seluruh validasi yang bergantung pada data tersebut.
4. Lock dilepas otomatis saat `COMMIT` atau `ROLLBACK`, sehingga tidak ada lock yang tertinggal.

`FOR UPDATE` hanya boleh dijalankan di dalam transaksi eksplisit. Di luar transaksi, InnoDB tidak mempertahankan lock dan jaminan hilang.

### 6.4 Rollback

Rollback dijalankan apabila:

| Kondisi | Status |
| --- | --- |
| Event tidak ditemukan atau terhapus | 404 |
| Event tidak aktif / pendaftaran ditutup | 409 |
| Kuota habis | 409 |
| Pendaftaran duplikat | 409 |
| Kegagalan insert tiket | 500 |
| Deadlock atau lock timeout yang tidak berhasil di-retry | 503 |
| Exception tak terduga | 500 |

Karena penurunan kuota, insert pendaftaran, dan insert tiket berada di transaksi yang sama, rollback mengembalikan `remaining_quota` ke nilai semula dan tidak meninggalkan baris yatim. Tidak ada mekanisme kompensasi manual.

### 6.5 Pencegahan Pendaftaran Ganda

1. **Pemeriksaan aplikasi** pada langkah 4 dilakukan setelah baris event dikunci. Karena seluruh pendaftaran event tersebut diserialisasi, pemeriksaan ini tidak dapat dilewati oleh request paralel.
2. **Unique index** `uq_registrations_event_user` menjadi penjaga terakhir. Bila dua transaksi tetap mencoba menyisipkan pasangan yang sama, database menolak salah satunya dengan duplicate key, dan aplikasi memetakannya ke `409 ALREADY_REGISTERED`.
3. Kedua mekanisme diperlukan: pemeriksaan aplikasi memberi pesan yang ramah, sedangkan unique index menjamin kebenaran data.

### 6.6 Menjamin Tiket Hanya Dibuat Jika Pendaftaran Berhasil

1. `tickets.registration_id` adalah `NOT NULL` dan `UNIQUE`, sehingga tiket tidak dapat berdiri sendiri tanpa pendaftaran.
2. Insert tiket berada setelah insert pendaftaran dalam transaksi yang sama; kegagalan insert tiket membatalkan pendaftaran.
3. Foreign key `ON DELETE RESTRICT` mencegah penghapusan pendaftaran yang masih memiliki tiket.
4. Jumlah tiket selalu sama dengan jumlah pendaftaran berhasil (AC-HP-04). Verifikasi:

```text
SELECT COUNT(*) FROM registrations;  -- harus sama dengan
SELECT COUNT(*) FROM tickets;
```

### 6.7 Deadlock dan Kegagalan Transaksi

| Aspek | Ketentuan |
| --- | --- |
| Urutan lock | Selalu `events` → (`event_committees` atau `registrations`) → `tickets`. Pendaftaran, ubah kuota, pembatalan/penghapusan event, penugasan panitia, dan check-in mengikuti urutan ini. |
| Cakupan transaksi | Transaksi dijaga pendek; tidak ada pemanggilan HTTP, pengiriman email, atau pembuatan gambar di dalam transaksi. |
| Retry | Deadlock (SQLSTATE `40001`/error 1213) di-retry maksimal 3 kali dengan jeda singkat dan acak (exponential backoff). Laravel menyediakan parameter attempts pada `DB::transaction`. |
| Lock timeout | `innodb_lock_wait_timeout` diturunkan pada level sesi (misalnya 10 detik) agar request gagal cepat alih-alih menggantung. |
| Kegagalan setelah retry | Kembalikan `503 Service Unavailable` dengan pesan umum dan header `Retry-After`. |
| Logging | Detail teknis dicatat di log server, tidak dikirim ke klien. |

### 6.8 Kesesuaian dengan MariaDB 10.4.32 dan InnoDB

| Ketentuan | Penerapan |
| --- | --- |
| Engine | Seluruh tabel bisnis menggunakan InnoDB. MyISAM tidak digunakan karena tidak mendukung transaksi dan row-level locking. |
| Isolasi | Default `REPEATABLE READ`; `SELECT ... FOR UPDATE` melakukan *current read* sehingga melihat versi terbaru dan mengunci baris. |
| `SKIP LOCKED` / `NOWAIT` | **Tidak tersedia pada MariaDB 10.4** dan tidak boleh digunakan. Serialisasi mengandalkan lock baris dan transaksi pendek. |
| CHECK constraint | Didukung dan ditegakkan sejak MariaDB 10.2.1, sehingga aman digunakan pada 10.4.32. |
| Foreign key | Memerlukan index pada kolom anak; seluruh FK dilengkapi index. |
| Autoincrement | Tidak diandalkan untuk urutan logis; urutan waktu memakai `registered_at`. |
| Collation | `utf8mb4_unicode_ci` untuk perbandingan NIM dan nama yang konsisten. |
| Timezone | `DATETIME` tidak menyimpan zona waktu; aplikasi dan MariaDB dikonfigurasi pada **WITA (Asia/Makassar, UTC+8)** (Q-11). |

### 6.9 Skenario 100 Mahasiswa, Kuota 5

| Tahap | Perilaku yang Diharapkan |
| --- | --- |
| 100 request masuk hampir bersamaan | Satu request memperoleh lock baris event; 99 lainnya menunggu. |
| 5 request pertama | Masing-masing menurunkan kuota dan menyisipkan pendaftaran + tiket, lalu commit. |
| Request ke-6 dan seterusnya | Setelah lock diperoleh, membaca `remaining_quota = 0`, rollback, mengembalikan 409. |
| Hasil akhir | 5 pendaftaran, 5 tiket, `remaining_quota = 0`, tidak ada 5xx, tidak ada data parsial. |
| Batas waktu | Seluruh 100 request selesai ≤ 30 detik; pendaftaran p95 ≤ 2.000 ms dan p99 ≤ 5.000 ms (NFR-08). |

---

## 7. Alur QR Code dan Check-in

### 7.1 Pembuatan Token QR

| Aspek | Ketentuan |
| --- | --- |
| Sumber acak | `random_bytes(32)` dari CSPRNG PHP. |
| Representasi | Hex 64 karakter (`bin2hex`), disimpan pada `tickets.qr_token CHAR(64)`. |
| Entropi | 256 bit; token tidak dapat ditebak dan tidak memuat NIM, user id, atau event id. |
| Keunikan | Dijamin `uq_tickets_qr_token`; generator mencoba token unik maksimal 10 kali di dalam transaksi. |
| Waktu pembuatan | Di dalam transaksi pendaftaran, sebelum insert tiket. |
| Format QR | QR Code berisi token mentah; tidak berupa URL yang dapat dipindai pihak ketiga. |
| Rendering | Paket `qrcode` pada `backend/resources/js/app.js` merender QR lokal dari token yang diterima; tidak memakai CDN atau endpoint gambar backend. |

### 7.2 Penyimpanan dan Penampilan

1. Token disimpan sebagai nilai opaque; tidak di-hash karena e-ticket harus dapat ditampilkan ulang (FR-23).
2. Token diperlakukan sebagai **bearer credential**: hanya dikembalikan kepada pemilik tiket melalui endpoint ber-otorisasi.
3. Token tidak boleh dicatat pada log aplikasi, pesan kesalahan, atau URL query string.
4. Respons daftar peserta **tidak** memuat token; hanya status kehadiran.

### 7.3 Validasi oleh Admin atau Panitia yang Ditugaskan

Pemeriksaan pada dashboard memiliki dua request:

1. `POST /events/{id}/check-ins/validate` memvalidasi role/assignment panitia, status event, token, relasi registration dan mahasiswa, kecocokan event, status tiket, serta jendela waktu. Endpoint ini hanya-baca dan menampilkan identitas peserta; ia tidak menjamin tiket tetap aktif sampai konfirmasi.
2. `POST /events/{id}/check-ins` mengulangi validasi penting di backend. Controller memastikan token terhubung ke event yang dipilih. `TicketService` menjalankan transaksi, membaca tiket dan registration, mengambil shared lock pada event, mengunci tiket dengan `FOR UPDATE`, memeriksa status tiket, assignment panitia dan jendela waktu, lalu melakukan guarded update.

Urutan inti service:

```text
BEGIN
  SELECT ticket by qr_token
  SELECT registration by ticket.registration_id
  SELECT event WITH trashed + shared lock
  reject deleted/cancelled event
  SELECT ticket FOR UPDATE
  reject used ticket
  verify event_committees for panitia
  verify check-in window
  UPDATE tickets
    SET status = 'sudah_check_in',
        checked_in_at = :now,
        checked_in_by = :actor_id
    WHERE id = :ticket_id AND status = 'aktif'
  require exactly one affected row
COMMIT
```

Token tidak ditemukan menghasilkan 404; token event lain menghasilkan 422; token terpakai menghasilkan 409. Penolakan assignment menghasilkan 403. Respons preview tidak mengubah data dan konfirmasi selalu mengulangi pemeriksaan dalam transaksi.

Jendela check-in ditetapkan **mulai 1 jam sebelum `starts_at` sampai dengan `ends_at`** (Q-15, BR-16). Di luar jendela tersebut, check-in ditolak dengan `409 CHECK_IN_NOT_OPEN` atau `409 CHECK_IN_CLOSED` sebelum baris tiket disentuh.

`LOCK IN SHARE MODE` tersedia pada MariaDB 10.4 dan memungkinkan banyak check-in berjalan bersamaan pada event yang sama, sambil memblokir `UPDATE events` dari proses pembatalan sampai transaksi check-in selesai. Urutan lock tetap `events` → `tickets`, konsisten dengan alur pendaftaran sehingga tidak membentuk siklus deadlock.

Pemeriksaan `affected rows` pada langkah 7 adalah pengaman tambahan: walaupun lock sudah mencegah balapan, kondisi `status = 'aktif'` memastikan tidak ada pembaruan ganda.

### 7.4 Pencegahan Penggunaan QR Code Lebih dari Satu Kali

1. `t.status = 'aktif'` diperiksa di dalam transaksi setelah baris tiket dikunci.
2. `UPDATE ... WHERE status = 'aktif'` hanya berhasil sekali; permintaan berikutnya menghasilkan 0 affected rows.
3. `checked_in_at` dan `checked_in_by` diisi bersamaan, sehingga status dan jejak audit tidak pernah terpisah.
4. `chk_tickets_checkin_state` mencegah status `sudah_check_in` tanpa timestamp atau tanpa petugas.
5. Status dan jadwal event diperiksa di bawah `LOCK IN SHARE MODE`, sehingga pembatalan/penghapusan event tidak dapat berjalan di tengah check-in. Tiket pada event yang dibatalkan ditolak dengan `409 TICKET_INVALIDATED` meskipun baris tiketnya masih berstatus `aktif`, dan check-in di luar jendela `starts_at - 1 jam` s.d. `ends_at` ditolak sebelum tiket diperbarui.
6. Pembatalan event **tidak** mengubah `tickets.status`; keberlakuan diturunkan dari status event agar riwayat check-in tetap utuh.
7. Tidak ada endpoint yang mengizinkan reset status tiket atau pembatalan check-in.

### 7.5 Check-in Bersamaan

Dua petugas (admin atau panitia yang ditugaskan) dapat memindai token yang sama pada saat yang hampir bersamaan:

| Urutan | Perilaku |
| --- | --- |
| Request A | Memperoleh shared lock event dan lock baris tiket, memvalidasi `aktif`, memperbarui status, commit. |
| Request B | Menunggu lock tiket; setelah A commit, membaca status `sudah_check_in`, rollback, 409. |
| Pembatalan bersamaan | Pembatalan event menunggu shared lock dilepas; setelah check-in commit, event berstatus dibatalkan dan check-in berikutnya ditolak. |
| Hasil | Tepat satu check-in berhasil; tidak ada pembaruan ganda; tidak ada check-in pada event yang sudah dibatalkan. |

Karena check-in mengambil shared lock pada baris event lalu lock pada baris tiket, urutan lock tetap konsisten dengan pendaftaran (`events` → `tickets`).

---

## 8. Keamanan

### 8.1 Autentikasi dan Otorisasi

| Aspek | Ketentuan | Requirement |
| --- | --- | --- |
| Registrasi | Hanya membuat akun peran `mahasiswa`; peran tidak dapat dikirim dari klien. | FR-01, NFR-03 |
| Login | Memverifikasi identitas (NIM untuk mahasiswa, username untuk admin/panitia) dan menghasilkan token; pesan gagal tidak membedakan identitas salah atau password salah. | FR-04, FR-05, NFR-01 |
| Masa berlaku token | Token Sanctum kedaluwarsa setelah 8 jam (`expiration = 480` menit); tidak diperpanjang otomatis. | FR-06, BR-17, Q-21 |
| Logout | Mencabut token yang sedang digunakan; token lain milik pengguna tidak terpengaruh. | FR-07 |
| Middleware peran | Endpoint admin/panitia dilindungi pemeriksaan peran sebelum controller dijalankan. | NFR-03, NFR-04 |
| Cakupan panitia | Panitia hanya dapat mengakses peserta dan check-in untuk event yang tercatat pada `event_committees`; admin memiliki akses global. | FR-37, BR-18, Q-03, Q-05, Q-13 |
| Otorisasi objek | Controller membatasi tiket ke pemilik registration; role middleware dan pemeriksaan `event_committees` membatasi akses admin/panitia. | FR-22, NFR-03 |
| Penolakan | 401 untuk tidak terautentikasi, 403 untuk peran/cakupan tidak berhak, tanpa membocorkan keberadaan data. | NFR-04, NFR-10 |

### 8.2 Password

1. Disimpan menggunakan `password_hash` (bcrypt) atau Argon2id melalui `Hash` Laravel (NFR-02).
2. Panjang minimum divalidasi di backend; password tidak pernah dikembalikan pada respons.
3. Perbandingan menggunakan fungsi verifikasi bawaan, bukan perbandingan string.
4. Rehash otomatis dipertimbangkan bila algoritma berubah.

### 8.3 Validasi Backend

| Data | Validasi |
| --- | --- |
| NIM | Wajib, panjang maksimum 20, pola angka/huruf yang disepakati, unik. |
| Username | Wajib untuk admin/panitia, panjang 3–50, unik, tanpa spasi. |
| Nama | Wajib, panjang 1–100. |
| Password | Wajib, panjang minimum 8, dikonfirmasi saat registrasi. |
| Event | Nama, deskripsi, penyelenggara, lokasi wajib; `ends_at > starts_at`; kuota bilangan bulat > 0. |
| Kuota baru | Tidak boleh kurang dari jumlah pendaftaran berhasil. |
| QR token | Wajib, tepat 64 karakter hex. |
| Check-in | Event harus aktif, petugas berhak, dan waktu berada dalam jendela `starts_at - 1 jam` s.d. `ends_at`. |
| Pembatalan event | Hanya menerima `status = "dibatalkan"`; `cancelled_at` dan `cancelled_by` diisi server, bukan dari klien. |

Validasi frontend bersifat pelengkap; keputusan akhir selalu di backend (NFR-05).

### 8.4 Perlindungan Endpoint

1. Seluruh endpoint tulis dan data pribadi memerlukan Bearer token.
2. Rate limiting diterapkan pada login, registrasi, pendaftaran, dan check-in sesuai Q-08 dan NFR-16.
3. CORS dibatasi melalui konfigurasi Laravel; halaman Blade memakai origin yang sama, dan klien lintas-origin hanya diizinkan bila origin-nya dikonfigurasi.
4. Metode HTTP dibatasi sesuai kontrak; metode lain menghasilkan 405.
5. Query menggunakan binding parameter (Eloquent/Query Builder), tidak ada konkatenasi SQL.
6. `APP_DEBUG=false` pada lingkungan demonstrasi agar stack trace tidak terekspos.
7. Karena autentikasi memakai Bearer token (bukan cookie sesi), proteksi CSRF berbasis cookie tidak diperlukan; token tidak boleh disimpan di cookie yang dapat dibaca JavaScript.

Kebijakan rate limit yang diterapkan:

| Aksi | Batas | Kunci Pembatas | Respons |
| --- | --- | --- | --- |
| Login | 5 percobaan/menit | NIM/username + alamat IP | 429 + `Retry-After` |
| Registrasi akun | 3 akun/jam | Alamat IP | 429 |
| Pendaftaran event | 10 permintaan/menit | `user_id` | 429 |
| Check-in | 60 permintaan/menit | `user_id` petugas | 429 |
| Endpoint baca | 120 permintaan/menit | `user_id` atau IP | 429 |

Nilai ini disetujui pada Q-16; setiap nilai dapat disesuaikan melalui konfigurasi throttle tanpa mengubah kontrak API. Batas dipilih agar tidak mengganggu pengujian 100 mahasiswa (setiap mahasiswa hanya mengirim satu pendaftaran) dan tetap membatasi brute force.

### 8.5 Pengamanan Token Tiket

1. Token hanya dikembalikan pada respons pendaftaran dan endpoint tiket milik sendiri.
2. Token tidak dimasukkan ke URL, log, atau pesan kesalahan.
3. Token tidak dapat ditebak (256 bit acak) dan tidak berurutan.
4. Check-in memerlukan peran admin atau panitia yang ditugaskan pada event, sehingga token yang bocor tidak dapat divalidasi oleh mahasiswa maupun panitia lain.
5. Token tidak di-hash karena harus ditampilkan ulang; risikonya dimitigasi dengan otorisasi ketat dan transport aman.

### 8.6 Konfigurasi dan Environment

| Item | Ketentuan |
| --- | --- |
| `APP_KEY` | Dibuat saat instalasi, disimpan hanya di `.env`, tidak dibagikan. |
| Kredensial database | Hanya di `.env`; `.env` tidak masuk repositori. |
| `.env.example` | Memuat nama variabel tanpa nilai rahasia. |
| `APP_ENV` | `local` saat pengembangan, `production` saat demonstrasi. |
| `APP_DEBUG` | `true` hanya saat pengembangan lokal; `false` saat pengujian performa dan demonstrasi. |
| CORS | Daftar origin eksplisit, bukan wildcard. |
| `APP_TIMEZONE` | `Asia/Makassar` (WITA, UTC+8) pada aplikasi dan koneksi database (Q-11). |
| `SANCTUM_EXPIRATION` | `480` menit (8 jam) sesuai Q-21/BR-17. |
| HTTPS | Wajib pada deployment nyata; HTTP hanya untuk lingkungan lokal XAMPP. |

### 8.7 Penyimpanan Token di Frontend

1. Token autentikasi disimpan di **`sessionStorage`**, bukan `localStorage` (Q-10), sehingga token hilang saat tab ditutup dan tidak bertahan lintas sesi peramban.
2. JavaScript menggunakan fungsi `api()` pada `resources/js/app.js` untuk header autentikasi dan penanganan 401; token autentikasi tidak ditulis ke DOM, URL, atau `console.log`.
3. Halaman menampilkan data pengguna menggunakan `textContent`/atribut yang aman, bukan `innerHTML` dari data server, untuk mengurangi risiko XSS.
4. Respons 401 dari API menghapus token dan mengarahkan pengguna ke halaman login.
5. `sessionStorage` tetap dapat dibaca oleh skrip yang berhasil menjalankan XSS; karena itu validasi dan escaping di frontend wajib disertai kebijakan backend yang ketat.
6. Token e-ticket tidak disimpan di `sessionStorage`; token tersebut hanya ditampilkan pada halaman tiket setelah diambil dari API dengan Bearer token.
7. Token yang kedaluwarsa setelah 8 jam diperlakukan sama seperti token tidak valid: API mengembalikan 401, frontend menghapus `sessionStorage`, dan pengguna diarahkan ke halaman login.

---

## 9. Struktur Folder Proyek

Struktur berikut adalah rancangan; belum ada kode yang dibuat.

```text
CampusEventt/
├── .github/
│   └── workflows/
│       └── campusevent-ci.yml
├── README.md
├── REQUIREMENTS.md
├── ARCHITECTURE.md
├── RULES.md
├── TASKS.md
├── docs/
│   ├── environment.md
│   ├── installation.md
│   └── concurrency-demo.md
├── frontend/                       # target build Tailwind root terpisah
│   └── assets/css/
│       ├── tailwind.css
│       └── app.css                 # hasil build root
├── package.json                    # target CLI Tailwind root
├── package-lock.json
└── backend/                        # aplikasi web Blade + REST API Laravel
│   ├── app/
│   │   ├── Exceptions/
│   │   │   ├── ApiExceptionRenderer.php
│   │   │   ├── ConcurrencyDemoAlreadyRunningException.php
│   │   │   ├── ConcurrencyDemoClientUnavailableException.php
│   │   │   └── ConcurrencyWorkersUnavailableException.php
│   │   ├── Http/
│   │   │   ├── Controllers/Api/
│   │   │   │   ├── AuthController.php
│   │   │   │   ├── EventController.php
│   │   │   │   ├── EventCommitteeController.php
│   │   │   │   ├── RegistrationController.php
│   │   │   │   ├── TicketController.php
│   │   │   │   └── ConcurrencyDemoController.php
│   │   │   ├── Middleware/
│   │   │   │   └── EnsureRole.php
│   │   │   ├── Requests/
│   │   │   │   ├── RegisterRequest.php
│   │   │   │   ├── LoginRequest.php
│   │   │   │   ├── StoreEventRequest.php
│   │   │   │   ├── UpdateEventRequest.php
│   │   │   │   ├── CheckInRequest.php
│   │   │   │   └── AssignCommitteeRequest.php
│   │   ├── Models/
│   │   │   ├── User.php
│   │   │   ├── Event.php
│   │   │   ├── Registration.php
│   │   │   ├── Ticket.php
│   │   │   └── EventCommittee.php
│   │   └── Services/
│   │       ├── RegistrationService.php
│   │       ├── TicketService.php
│   │       ├── EventService.php
│   │       └── ConcurrencyDemoService.php
│   ├── config/
│   │   ├── auth.php
│   │   ├── cors.php
│   │   └── database.php
│   ├── database/
│   │   ├── migrations/
│   │   │   └── users, events, registrations, tickets, committees, Sanctum
│   │   └── seeders/
│   │       ├── DatabaseSeeder.php
│   │       ├── WorkshopRegistrationTestEventSeeder.php
│   │       └── TodayStudentCheckInEventSeeder.php
│   ├── resources/
│   │   ├── css/app.css
│   │   ├── js/app.js
│   │   └── views/                  # Blade: auth, events, dashboards, tickets
│   ├── routes/
│   │   ├── api.php
│   │   └── web.php
│   ├── tests/
│   │   ├── Feature/
│   │   └── Unit/
│   ├── .env.example
    ├── composer.json
    ├── composer.lock
    ├── package-lock.json
    └── package.json                # Vite, Tailwind Vite plugin, qrcode
```

Halaman runtime menggunakan Blade di `backend/resources/views/`; JavaScript aplikasi terpusat di `backend/resources/js/app.js`, sementara Vite membaca `backend/vite.config.js` untuk menghasilkan aset `backend/public/build`. Root memiliki pipeline build Tailwind CSS CLI terpisah yang membaca `frontend/assets/css/tailwind.css`. Kedua target build tidak berarti terdapat dua aplikasi frontend runtime.

### 9.1 Pemisahan Tanggung Jawab

| Modul | Tanggung Jawab | Tidak Boleh |
| --- | --- | --- |
| Controller | Menerima request, memanggil service, mengembalikan resource. | Memuat logika transaksi yang panjang. |
| Form Request | Validasi dan normalisasi input. | Mengakses database untuk aturan bisnis kompleks. |
| Service | Logika bisnis, transaksi, locking, orkestrasi. | Menangani detail HTTP. |
| `EventCommitteeController` | Mengelola assignment panitia dan mencatat waktu penugasan. | Memberi panitia akses ke event yang tidak ditugaskan. |
| Middleware dan service | Otorisasi berbasis role; pemeriksaan assignment dilakukan pada endpoint/service terkait. | Mempercayai role atau event ID yang hanya dikirim oleh klien. |
| Model | Relasi, scope, cast. | Menjalankan transaksi lintas entitas. |
| `resources/js/app.js` | Wrapper `api()`, penanganan token/401, rendering dan interaksi halaman. | Menjadi otoritas validasi, kuota, autentikasi, atau otorisasi. |

---

## 10. Pengujian dan Deployment

### 10.1 Rencana Pengujian

| Tingkat | Cakupan | Contoh |
| --- | --- | --- |
| Unit | Fungsi murni dan aturan tunggal. | Panjang/format token QR, penentuan status event, validasi kuota, policy. |
| Integrasi | Interaksi dengan MariaDB dan constraint. | Duplikasi NIM, duplikasi pendaftaran, kuota negatif, tiket ganda, check-in tanpa timestamp, penugasan panitia ganda. |
| Feature/API | Kontrak endpoint dan status HTTP. | Registrasi, login, 401/403, 422, 409, 404, 429, daftar peserta, penugasan panitia, pembatalan event, jendela check-in, kedaluwarsa token. |
| Concurrency | Perilaku di bawah request paralel. | 100 pendaftaran untuk kuota 5; dua check-in untuk satu token. |
| Regresi | Menjaga perilaku setelah perubahan. | Seluruh suite dijalankan sebelum demonstrasi. |

### 10.2 Verifikasi Skenario 100 Mahasiswa dan Kuota 5

**Persiapan data uji:**

1. Buat 100 akun mahasiswa dengan NIM berbeda.
2. Buat satu event berkuota 5, berstatus aktif, dengan `starts_at` di masa depan (WITA) agar pendaftaran masih dibuka sesuai Q-02.
3. Pastikan `remaining_quota = 5` dan `COUNT(registrations) = 0`.
4. Nonaktifkan `APP_DEBUG`, aktifkan cache konfigurasi, dan lakukan pemanasan satu request.

**Eksekusi:**

1. Kirim 100 request `POST /api/v1/events/{id}/registrations` secara paralel dengan 100 token berbeda, menggunakan Guzzle `Pool` di dalam test suite (tanpa pcntl sehingga kompatibel dengan Windows/XAMPP).
2. Catat status HTTP, waktu respons tiap request, dan `error_code`.
3. Ulangi minimal 3 kali dengan data bersih untuk memastikan hasil stabil.

**Assertion wajib:**

| No | Assertion | Dasar |
| --- | --- | --- |
| 1 | Jumlah respons 201 tepat 5. | AC-HP-01, NFR-08 |
| 2 | Jumlah respons 409 tepat 95, seluruhnya `QUOTA_EXHAUSTED`. | FR-14 |
| 3 | Tidak ada respons 5xx maupun 429. | NFR-08 |
| 4 | `remaining_quota = 0` dan tidak pernah negatif. | AC-HP-02 |
| 5 | `COUNT(registrations) = 5` dan `COUNT(tickets) = 5`. | AC-HP-04 |
| 6 | Tidak ada pasangan `(event_id, user_id)` ganda. | AC-HP-03 |
| 7 | Seluruh `qr_token` unik dan panjangnya 64 karakter. | FR-21 |
| 8 | Tidak ada baris tiket tanpa pendaftaran. | HP-04 |
| 9 | Total waktu ≤ 30 detik; pendaftaran p95 ≤ 2.000 ms, p99 ≤ 5.000 ms. | NFR-08 |
| 10 | Query rekonsiliasi Bagian 4.10 tidak mengembalikan baris. | NFR-06, NFR-07 |

**Batas NFR-08 yang diukur pada pengujian:**

| Operasi | Target |
| --- | --- |
| Membaca daftar/detail event | p95 ≤ 1.000 ms |
| Pendaftaran (transaksi dan locking) | p95 ≤ 2.000 ms |
| Pendaftaran (p99) | ≤ 5.000 ms |
| Check-in QR Code | p95 ≤ 1.000 ms |
| Login | p95 ≤ 1.500 ms |
| 100 permintaan bersamaan, kuota 5 | Selesai ≤ 30 detik |

**Uji rollback (AC-HP-05):**

1. Sisipkan kegagalan buatan setelah penurunan kuota (misalnya listener uji yang melempar exception sebelum insert tiket).
2. Kirim satu pendaftaran.
3. Pastikan `remaining_quota` tidak berubah, tidak ada baris `registrations`, dan tidak ada baris `tickets`.
4. Hapus mekanisme kegagalan buatan setelah pengujian.

**Uji check-in bersamaan:**

1. Siapkan satu tiket aktif.
2. Kirim dua request check-in paralel dengan token yang sama.
3. Pastikan tepat satu respons 200 dan satu respons 409 `TICKET_ALREADY_USED`.
4. Pastikan `checked_in_at` hanya terisi satu kali.

**Uji penugasan dan pembatalan:**

| No | Skenario | Hasil yang Diharapkan |
| --- | --- | --- |
| 1 | Panitia yang ditugaskan melakukan check-in. | 200; `checked_in_by` berisi id panitia. |
| 2 | Panitia yang tidak ditugaskan melakukan check-in. | 403 `NOT_ASSIGNED`; tidak ada perubahan tiket. |
| 3 | Admin melakukan check-in pada event mana pun. | 200; `checked_in_by` berisi id admin. |
| 4 | Menugaskan pengguna berperan mahasiswa sebagai panitia. | 422 `USER_NOT_PANITIA`. |
| 5 | Menugaskan panitia yang sama dua kali pada event yang sama. | 409 `COMMITTEE_ALREADY_ASSIGNED`; hanya satu baris. |
| 6 | Event dibatalkan, lalu tiket di-check-in. | 409 `TICKET_INVALIDATED`; baris tiket dan riwayat tetap ada. |
| 7 | Event dibatalkan, lalu e-ticket dibuka. | `status_tampilan = "tidak_berlaku"`; data pendaftaran tetap dapat diakses. |
| 8 | Event di-soft-delete, lalu tiket di-check-in. | 409 `TICKET_INVALIDATED`; tidak ada baris yang terhapus. |
| 9 | Pembatalan event bersamaan dengan check-in. | Hasil serialisasi konsisten: tidak ada check-in yang lolos setelah pembatalan commit. |
| 10 | Waktu respons dan timestamp menggunakan WITA. | `registered_at`/`checked_in_at` konsisten pada UTC+8. |
| 11 | Check-in 2 jam sebelum `starts_at`. | 409 `CHECK_IN_NOT_OPEN`; tiket tidak berubah. |
| 12 | Check-in 45 menit sebelum `starts_at`. | 200; tiket menjadi `sudah_check_in`. |
| 13 | Check-in setelah `ends_at`. | 409 `CHECK_IN_CLOSED`; tiket tidak berubah. |
| 14 | Admin membatalkan event. | 200; `cancelled_at` dan `cancelled_by` terisi sesuai waktu dan aktor. |
| 15 | `GET /events` setelah pembatalan. | Event tetap tampil dengan label "Dibatalkan". |
| 16 | Token autentikasi berumur lebih dari 8 jam. | 401 `UNAUTHENTICATED`; token tidak dapat dipakai. |
| 17 | Login ke-6 dalam satu menit dari identitas/IP yang sama. | 429 `TOO_MANY_REQUESTS` dengan `Retry-After`. |
| 18 | Pendaftaran dikirim setelah `starts_at`. | 409 `EVENT_NOT_ACTIVE` meskipun kuota tersedia. |

### 10.3 Lingkungan Pengembangan Lokal

| Komponen | Ketentuan |
| --- | --- |
| Web server | Apache dari XAMPP. |
| Framework | Laravel 13 (lihat verifikasi kompatibilitas Bagian 3.3). |
| PHP | PHP 8.5.5 dengan ekstensi `ctype`, `filter`, `hash`, `mbstring`, `openssl`, `session`, `tokenizer`, dan `pdo_mysql`. |
| Database | MariaDB 10.4.32, database `campusevent`, user khusus aplikasi. |
| Backend | Diarahkan ke folder `backend/public` sebagai document root. |
| Frontend | Halaman aktif disajikan Blade dan aset Vite dari Laravel; root Tailwind CLI adalah target build terpisah. |
| Tailwind | Backend memakai plugin Tailwind Vite; root CSS memakai Tailwind v4 CLI. CDN tidak dipakai. |
| Zona waktu | `APP_TIMEZONE=Asia/Makassar`; koneksi database menggunakan offset yang sama. |
| Migrasi | Migration Laravel tersedia; periksa status dan target database sebelum `php artisan migrate`. Hindari reset database berisi data. |
| Konfigurasi | `.env` berisi koneksi database, `APP_KEY`, dan zona waktu. CORS dibatasi bila klien lintas-origin digunakan. |
| Pengukuran performa | Menggunakan Apache, bukan `php artisan serve`, dengan `APP_DEBUG=false`. |
| Pencatatan hasil | Simpan versi PHP, versi Laravel, spesifikasi perangkat, dan konfigurasi cache bersama hasil uji. |

### 10.4 Kriteria Keluar (Definition of Done)

1. Seluruh endpoint pada Bagian 5.3 lulus pengujian feature, termasuk kasus 401/403/409/422.
2. Seluruh constraint pada Bagian 4.9 terbukti menolak data tidak valid pada pengujian integrasi.
3. Skenario 100/5 lulus seluruh 10 assertion dan uji rollback.
4. Uji check-in bersamaan lulus.
5. Uji penugasan panitia, pembatalan event, dan check-in admin lulus.
6. Target NFR-08 terukur dan tercatat.
7. Tidak ada endpoint atau tabel di luar cakupan dokumen ini.
8. Verifikasi kompatibilitas Laravel 13/PHP 8.5.5/MariaDB 10.4.32 pada Bagian 3.3 selesai dan hasilnya dicatat.
9. Pembatalan event mengisi `cancelled_at` dan `cancelled_by`, serta event tetap tampil di katalog publik berlabel "Dibatalkan".
10. Check-in hanya berhasil di dalam jendela `starts_at - 1 jam` s.d. `ends_at`.
11. Token autentikasi ditolak setelah 8 jam.
12. Rate limit pada Bagian 8.4 terbukti aktif pada pengujian feature.

---

## 11. Keputusan Arsitektur

### 11.1 Keputusan yang Sudah Disepakati (Berasal dari REQUIREMENTS.md)

| ID | Keputusan | Dasar |
| --- | --- | --- |
| AD-01 | Arsitektur three-tier dengan pemisahan presentasi, aplikasi, dan data. | Bagian 2.2, Bagian 9 |
| AD-02 | Frontend HTML5 + Tailwind CSS + Vanilla JavaScript tanpa framework JS. | Bagian 2.2, Bagian 9 |
| AD-03 | Backend Laravel 13 dengan PHP 8.5.5 sebagai REST API JSON. | Bagian 2.2, Bagian 9 |
| AD-04 | Database MariaDB 10.4.32 melalui XAMPP. | Bagian 2.2, NFR-14 |
| AD-05 | Autentikasi berbasis token pada endpoint terlindungi. | FR-06, FR-07 |
| AD-06 | Satu event = satu jenis tiket = satu kuota; seluruh event gratis. | BR-02, BR-03 |
| AD-07 | Pendaftaran final, tanpa pembatalan. | FR-18, BR-05 |
| AD-08 | Tepat satu tiket per pendaftaran berhasil. | FR-20, BR-06 |
| AD-09 | QR Code sekali pakai. | FR-27, BR-07 |
| AD-10 | Otorisasi berbasis peran ditegakkan di backend. | BR-11, NFR-03 |
| AD-11 | Pencegahan overselling memakai transaksi, locking, rollback, dan constraint. | HP-01 s.d. HP-07 |

### 11.2 Keputusan Q-01 s.d. Q-22 yang Diterapkan

| ID | Keputusan | Penerapan pada Dokumen |
| --- | --- | --- |
| Q-01 | Daftar dan detail event dapat diakses tanpa login. | `GET /events` dan `GET /events/{id}` tetap publik (Bagian 5.3.1). |
| Q-02 | Pendaftaran ditutup saat `starts_at`; event dianggap berakhir pada `ends_at`. | Validasi pendaftaran memakai `NOW() < starts_at` (Bagian 4.4, 6.2; BR-15). |
| Q-03 | Panitia ditugaskan per event. | Tabel `event_committees`, endpoint penugasan, dan pembatasan akses (Bagian 4.7, 5.3.3, 5.3.4; FR-36, FR-37). |
| Q-04 | Pembatalan event membuat tiket tidak berlaku tanpa menghapus riwayat. | Status efektif tiket diturunkan dari status event; tidak ada pembaruan massal atau penghapusan (Bagian 4.4, 4.6, 7.3). |
| Q-05 | Admin dan panitia yang ditugaskan memiliki hak check-in. | Otorisasi check-in diperluas pada Bagian 3.4, 5.3.3, dan 8.1; FR-25 s.d. FR-30. |
| Q-06 | QR Code dirender di frontend. | Dependency npm `qrcode` pada backend merender QR dari token tiket yang diberikan API, tanpa endpoint gambar (Bagian 7.1, 9). |
| Q-07 | Laravel 13, PHP 8.5.5, MariaDB 10.4.32. | Ditetapkan pada metadata, Bagian 3, dan Bagian 10.3; kompatibilitas diverifikasi pada Bagian 3.3. |
| Q-08 | Rate limit diterapkan dengan batas yang ditetapkan. | Tabel kebijakan pada Bagian 8.4; nilai disetujui Q-16. |
| Q-09 | Tailwind dibangun melalui CLI. | Target CSS Tailwind root memakai CLI; UI Blade aktif dibangun dengan Vite. Tidak memakai CDN (Bagian 3.1, 9, 10.3). |
| Q-10 | Token autentikasi disimpan di `sessionStorage`. | Kebijakan penyimpanan dan penanganan 401 pada Bagian 8.7. |
| Q-11 | Zona waktu acuan adalah WITA. | `Asia/Makassar` (UTC+8) pada aplikasi, database, dan contoh respons (Bagian 4.1, 5.4, 8.6; NFR-15). |
| Q-12 | Admin/panitia memakai username; mahasiswa memakai NIM. | Kolom `nim` dan `username` dengan CHECK identitas (Bagian 4.3, 8.3; FR-04). |
| Q-13 | Admin dan panitia yang ditugaskan boleh check-in; panitia hanya pada event yang ditugaskan. | Matriks `REQUIREMENTS.md` dan Bagian 3.4 diselaraskan; tidak ada lagi konflik (FR-25 s.d. FR-30, BR-13). |
| Q-14 | Lingkungan target tetap PHP 8.5.5 + MariaDB 10.4.32. | Bagian 3.3 dan 10.3; verifikasi build XAMPP wajib dilakukan sebelum implementasi. |
| Q-15 | Check-in dibuka 1 jam sebelum `starts_at` dan ditutup pada `ends_at`. | Validasi jendela waktu pada Bagian 4.4, 7.3, dan 8.3 (BR-16). |
| Q-16 | Angka rate limit disetujui. | Tabel pada Bagian 8.4; tidak ada angka yang masih menunggu konfirmasi. |
| Q-17 | Panitia dapat melihat daftar peserta untuk event yang ditugaskan tanpa batas waktu tambahan. | Akses dibatasi hanya oleh penugasan pada Bagian 5.3.3 dan 8.1. |
| Q-18 | Pembatalan event mencatat `cancelled_at` dan `cancelled_by`. | Kolom dan CHECK pada Bagian 4.4; alur pada Bagian 5.4.5; audit NFR-11. |
| Q-19 | Tailwind CSS v4 dengan CLI. | Konfigurasi CSS-first tanpa `tailwind.config.js`; CLI root dan plugin Vite backend adalah target build yang terpisah (Bagian 3.1, 9, 10.3). |
| Q-20 | Event yang dibatalkan tetap tampil di katalog publik berlabel "Dibatalkan". | `GET /events` mengembalikan event non-deleted termasuk yang dibatalkan (Bagian 4.4, 5.3.1, 5.4.5). |
| Q-21 | Token Sanctum berlaku 8 jam. | `expires_at` dan `expiration = 480` menit (Bagian 4.8, 8.1, 8.6; BR-17). |
| Q-22 | Pendaftaran ditutup tepat pada `starts_at` (konfirmasi Q-02). | Validasi `NOW() < starts_at` pada Bagian 6.2 dan skenario uji Bagian 10.2. |

### 11.3 Keputusan Teknis Tambahan

| ID | Keputusan | Alasan | Dampak Bila Ditolak |
| --- | --- | --- | --- |
| AD-12 | Lima tabel bisnis: `users`, `events`, `registrations`, `tickets`, `event_committees`. | Memetakan seluruh FR dan Q-03 tanpa tabel berlebih. | Penugasan panitia tidak dapat ditegakkan. |
| AD-13 | Satu tabel `users` dengan kolom peran. | Menghindari duplikasi autentikasi. | Perlu tabel per peran dan logika login ganda. |
| AD-14 | `remaining_quota` disimpan sebagai counter. | Memenuhi FR-17 dan menyediakan baris untuk dikunci. | Alternatif: hitung dari `COUNT` di dalam lock (lebih lambat, tetapi valid). |
| AD-15 | `UNIQUE(event_id, user_id)` pada pendaftaran dan penugasan. | HP-07, BR-04, dan Q-03. | Duplikasi hanya dicegah aplikasi; rawan race. |
| AD-16 | Laravel Sanctum untuk token. | Sesuai ekosistem Laravel dan FR-06/FR-07. | Perlu mekanisme token lain. |
| AD-17 | Soft delete (`deleted_at`) pada `events`; pembatalan memakai `status`. | Memenuhi FR-33/BR-12 tanpa kehilangan riwayat. | Alternatif: hard delete dengan RESTRICT (event tidak dapat dihapus bila ada peserta). |
| AD-18 | Token QR 32 byte acak, disimpan apa adanya. | Harus dapat ditampilkan ulang (FR-23). | Alternatif: hash + regenerasi, tetapi e-ticket lama tidak dapat ditampilkan. |
| AD-19 | Check-in berskala event dengan shared lock pada baris event. | Mencegah pembatalan menyelinap di tengah check-in tanpa menyerialkan seluruh check-in. | Perlu lock eksklusif event (lebih lambat) atau risiko race pembatalan. |
| AD-20 | Keberlakuan tiket diturunkan, bukan disimpan sebagai kolom. | Satu sumber kebenaran, tanpa pembaruan massal saat pembatalan. | Perlu kolom status tambahan dan update massal. |
| AD-21 | Retry deadlock maksimal 3 kali, lalu 503. | Menjaga request tidak menggantung. | Perlu kebijakan retry lain. |
| AD-22 | Penugasan panitia dapat dicabut dengan menghapus baris. | Penugasan bukan data transaksi; audit check-in tetap tersimpan. | Perlu mekanisme soft delete pada penugasan. |
| AD-23 | Pembatalan mencatat `cancelled_at` dan `cancelled_by` pada `events`. | Memenuhi Q-18/BR-14 dan NFR-11 tanpa tabel audit terpisah. | Riwayat pembatalan tidak dapat ditelusuri. |
| AD-24 | Token Sanctum kedaluwarsa 8 jam. | Memenuhi Q-21/BR-17 dan mengurangi risiko token bocor. | Token berlaku tanpa batas; risiko keamanan meningkat. |
| AD-25 | Tailwind CSS v4 dengan konfigurasi CSS-first. | Memenuhi Q-19; tidak memerlukan `tailwind.config.js`. | Perintah build dan struktur CSS harus disesuaikan. |
| AD-26 | Jendela check-in `starts_at - 1 jam` s.d. `ends_at`. | Memenuhi Q-15/BR-16 dan mencegah check-in terlalu awal. | Perlu validasi waktu tambahan pada service dan pengujian. |
| AD-27 | Event dibatalkan tetap tampil di katalog publik berlabel "Dibatalkan". | Memenuhi Q-20 dan FR-11; peserta tetap dapat melihat status event. | Katalog perlu menyertakan event non-aktif. |

### 11.4 Catatan Lingkungan dan Verifikasi

Seluruh keputusan produk Q-01 s.d. Q-22 telah diterapkan dan tidak ada pertanyaan desain yang tersisa. Butir berikut adalah verifikasi lingkungan yang harus diselesaikan sebelum implementasi dan demonstrasi:

| ID | Butir Verifikasi | Mengapa Penting | Tindakan |
| --- | --- | --- | --- |
| E-01 | Apakah build XAMPP pada mesin penguji menyediakan PHP 8.5.5 dan ekstensi yang disyaratkan? | Seluruh pengujian dan NFR-08 bergantung pada versi ini. | Jalankan `php -v`, `php -m`, dan `composer check-platform-reqs`; bila tidak tersedia, gunakan PHP 8.5.5 standalone dengan Apache. |
| E-02 | Apakah MariaDB 10.4.32 tersedia dan CHECK constraint ditegakkan? | MariaDB 10.4 sudah melewati pemeliharaan reguler, tetapi tetap menjadi lingkungan target. | Verifikasi versi dengan `SELECT VERSION();` dan jalankan uji constraint pada migrasi. |
| E-03 | Apakah konfigurasi zona waktu WITA konsisten antara PHP, Laravel, dan koneksi MariaDB? | Selisih zona waktu dapat menggeser jendela pendaftaran dan check-in. | Bandingkan `date_default_timezone_get()`, `APP_TIMEZONE`, dan `SELECT NOW();`. |

---

## 12. Penutup

Dokumen ini menetapkan arsitektur yang konsisten dengan `REQUIREMENTS.md` versi 1.1, dengan penekanan pada pencegahan overselling melalui transaksi, row-level locking pada baris event, update kuota yang terproteksi, serta constraint dan unique index sebagai pertahanan terakhir. Versi 1.3 menyelaraskan deskripsi dengan Blade/Vite yang aktif, pipeline Tailwind root yang terpisah, route validasi token, penghapusan aman event, dan bukti pengujian in-memory.

Seluruh keputusan Q-01 s.d. Q-22 tercatat pada Bagian 11.2, sedangkan keputusan teknis tambahan tercatat pada Bagian 11.3. Pertanyaan lingkungan yang masih memerlukan verifikasi dicatat pada Bagian 11.4; dokumen arsitektur tidak menganggap pemeriksaan Apache atau MariaDB produksi lulus hanya berdasarkan test SQLite.

Dokumen ini **tidak** menggantikan `REQUIREMENTS.md`; kedua dokumen telah disinkronkan, dan apabila di kemudian hari terjadi pertentangan, `REQUIREMENTS.md` menjadi acuan yang berlaku sampai dilakukan amendemen resmi.
