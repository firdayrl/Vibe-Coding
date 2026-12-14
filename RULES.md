# CampusEvent — Aturan Pelaksanaan Proyek (RULES)

**Sistem Pendaftaran Event dan Tiket Kampus**

| Atribut | Keterangan |
| --- | --- |
| Nama Proyek | CampusEvent |
| Jenis Dokumen | Project Rules / Aturan Pelaksanaan |
| Acuan Utama | `REQUIREMENTS.md` versi 1.1 dan `ARCHITECTURE.md` versi 1.2 |
| Versi Dokumen | 1.0 |
| Status | Berlaku untuk seluruh implementasi MVP |
| Tanggal | 11 Desember 2026 |

---

## 0. Kedudukan Dokumen

1. `REQUIREMENTS.md` adalah **otoritas kebutuhan**. Seluruh FR, BR, HP, NFR, dan kriteria penerimaan berasal dari dokumen tersebut.
2. `ARCHITECTURE.md` adalah **acuan desain** yang menerjemahkan requirement menjadi keputusan teknologi, basis data, API, alur, dan pengujian.
3. `RULES.md` adalah **aturan operasional** bagi pelaksana dan agen coding. Dokumen ini tidak boleh menambah fitur, mengubah requirement, atau menyimpang dari arsitektur.
4. Apabila terjadi pertentangan, urutan acuan adalah: `REQUIREMENTS.md` → `ARCHITECTURE.md` → `RULES.md`.
5. Keputusan arsitektur hanya boleh diubah setelah memperoleh persetujuan eksplisit dan memperbarui dokumen acuan yang terkait.

---

## 1. Aturan Penggunaan Teknologi

### 1.1 Teknologi Wajib

| Lapisan | Teknologi | Ketentuan |
| --- | --- | --- |
| Presentasi | HTML5, Tailwind CSS v4, Vanilla JavaScript | Tanpa framework JavaScript; CSS dibangun dengan Tailwind v4 CLI. |
| Logika Bisnis | Laravel 13, PHP 8.5.5 | REST API JSON; seluruh validasi dan otorisasi di backend. |
| Data | MariaDB 10.4.32 melalui XAMPP | Engine InnoDB, `utf8mb4`, transaksi dan row-level locking. |
| Arsitektur | Three-Tier Architecture | Pemisahan presentasi, aplikasi, dan data. |
| Komunikasi | REST API JSON | Base URL `/api/v1`; format respons konsisten. |

### 1.2 Ketentuan Teknologi

1. Versi Laravel, PHP, MariaDB, dan Tailwind **tidak boleh diubah** tanpa persetujuan dan pembaruan dokumen acuan.
2. Tailwind CSS **v4** dibangun melalui CLI lokal (`@tailwindcss/cli`) menjadi `frontend/assets/css/app.css`.
3. Konfigurasi tema Tailwind menggunakan pendekatan CSS-first (`@import "tailwindcss";` dan `@theme`); tidak menggunakan `tailwind.config.js`.
4. CDN **dilarang** untuk Tailwind, pustaka QR, maupun aset lain yang diperlukan saat demonstrasi.
5. Frontend berupa halaman statis yang memanggil API; tidak ada server-side rendering dan tidak ada akses langsung ke basis data.
6. Seluruh waktu menggunakan zona waktu **WITA (Asia/Makassar, UTC+8)** pada aplikasi, database, dan tampilan.
7. Backend berjalan pada Apache XAMPP dengan document root `backend/public`; pengukuran performa tidak menggunakan `php artisan serve`.

---

## 2. Aturan Struktur Kode

### 2.1 Pemisahan Tanggung Jawab

| Lapisan | Boleh | Tidak Boleh |
| --- | --- | --- |
| Frontend (`frontend/`) | HTML, Tailwind, modul JavaScript, pemanggilan API, rendering QR, validasi UX. | Mengakses database, menyimpan aturan bisnis, menentukan otorisasi, mengurangi kuota. |
| Backend (`backend/`) | Routing, validasi, otorisasi, service, transaksi, model, resource. | Menampilkan HTML halaman pengguna atau menyimpan logika presentasi. |
| Database (`backend/database/`) | Migration, seeder, constraint, index, relasi. | Perubahan skema manual di luar migration. |

Alur backend yang wajib diikuti:

```text
Route → Middleware → Controller → Form Request → Service → Policy → Model/Query Builder → PDO
```

### 2.2 Konvensi Penamaan

| Objek | Konvensi | Contoh |
| --- | --- | --- |
| Kelas PHP | PascalCase, singular | `EventCommittee`, `CheckInService` |
| Method/fungsi PHP | camelCase, diawali kata kerja | `assignCommittee()`, `checkIn()` |
| Variabel PHP/JavaScript | camelCase | `remainingQuota`, `qrToken` |
| Konstanta | UPPER_SNAKE_CASE | `MAX_LOGIN_ATTEMPTS` |
| Tabel database | plural, snake_case | `event_committees`, `personal_access_tokens` |
| Kolom database | snake_case | `checked_in_at`, `cancelled_by` |
| Foreign key | `<entity>_id` | `event_id`, `registration_id` |
| Unique index | `uq_<tabel>_<kolom>` | `uq_users_nim` |
| Index biasa | `idx_<tabel>_<kolom>` | `idx_events_status_starts` |
| Foreign key constraint | `fk_<tabel>_<entity>` | `fk_registrations_event` |
| CHECK constraint | `chk_<tabel>_<aturan>` | `chk_events_cancelled` |
| Berkas PHP | PascalCase sesuai kelas | `CommitteeController.php` |
| Berkas HTML/JS | kebab-case | `admin-committees.js`, `check-in.html` |
| Variabel environment | UPPER_SNAKE_CASE | `SANCTUM_EXPIRATION` |
| Endpoint | plural, lowercase, tanda hubung, ber-versi | `/api/v1/events/{id}/check-ins` |
| Field JSON | snake_case | `qr_token`, `checked_in_at` |
| Class CSS kustom | kebab-case | `ticket-card` |
| `id` HTML | kebab-case | `qr-canvas` |
| `name` form | snake_case mengikuti field API | `qr_token` |

### 2.3 Prinsip Penulisan Kode

1. **KISS**: pilih solusi paling sederhana yang memenuhi requirement.
2. **DRY**: hindari duplikasi logika; ekstrak ke service, helper, atau komponen yang sesuai.
3. **Modularitas**: pisahkan kode berdasarkan tanggung jawab, bukan berdasarkan jenis file semata.
4. **Single Responsibility**: satu kelas atau fungsi memiliki satu alasan utama untuk berubah.
5. **Fungsi pendek**: fungsi menjaga satu tujuan; hindari fungsi panjang dengan banyak cabang.
6. **Nama eksplisit**: nama variabel, method, dan kelas harus menjelaskan maksud, bukan singkatan kabur.
7. **Konsistensi**: ikuti pola yang sudah ada pada dokumen arsitektur; jangan memperkenalkan pola baru tanpa persetujuan.

### 2.4 Aturan Lapisan Backend

1. **Controller** hanya menerima request, memanggil service, dan mengembalikan resource; tidak memuat transaksi panjang.
2. **Form Request** menangani validasi dan normalisasi input; tidak mengakses database untuk aturan bisnis kompleks.
3. **Service** menangani logika bisnis, transaksi, locking, dan orkestrasi; tidak menangani detail HTTP.
4. **Policy** menangani otorisasi tingkat objek; tidak mengubah data.
5. **Model** menangani relasi, scope, dan cast; tidak menjalankan transaksi lintas entitas.
6. **Resource** menentukan bentuk respons JSON; tidak memuat logika bisnis.
7. Query menggunakan Eloquent/Query Builder dengan **binding parameter**; konkatenasi SQL dilarang.

### 2.5 Aturan Frontend

1. Seluruh pemanggilan API melewati satu wrapper `api.js`.
2. Token autentikasi dibaca dari `sessionStorage` melalui wrapper; tidak ditulis ke DOM, URL, atau `console.log`.
3. Data dari server ditampilkan menggunakan `textContent` atau atribut aman; `innerHTML` dari data server dilarang.
4. Validasi frontend hanya untuk pengalaman pengguna; keputusan akhir tetap di backend.
5. Tidak ada perhitungan kuota, status tiket, atau hak akses yang dijadikan dasar keputusan di frontend.
6. Rendering QR dilakukan di frontend dari token yang diperoleh melalui endpoint ber-otorisasi.

---

## 3. Aturan Database

### 3.1 Ketentuan Umum

1. Seluruh tabel menggunakan engine **InnoDB**.
2. Seluruh tabel menggunakan `utf8mb4` dengan collation `utf8mb4_unicode_ci`.
3. Primary key menggunakan `BIGINT UNSIGNED AUTO_INCREMENT`.
4. Waktu disimpan sebagai `DATETIME` dengan acuan **WITA (UTC+8)**.
5. Penghapusan data bisnis tidak dilakukan secara fisik; event menggunakan soft delete (`deleted_at`).
6. Perubahan skema **wajib** melalui migration Laravel; perubahan manual di phpMyAdmin tidak diizinkan untuk hasil final.
7. Seeder hanya digunakan untuk data awal (akun admin/panitia dan data demonstrasi), bukan untuk mengakali constraint.

### 3.2 Constraint Wajib

| Constraint | Tujuan |
| --- | --- |
| Primary key | Identitas unik setiap baris. |
| Foreign key dengan `ON DELETE RESTRICT` | Menjaga integritas referensial dan mencegah penghapusan riwayat. |
| `uq_users_nim`, `uq_users_username` | Keunikan identitas login. |
| `uq_registrations_event_user` | Mencegah pendaftaran ganda. |
| `uq_committees_event_user` | Mencegah penugasan panitia ganda. |
| `uq_tickets_registration` | Menjamin tepat satu tiket per pendaftaran. |
| `uq_tickets_qr_token` | Menjamin token QR unik. |
| `chk_events_schedule` | Memastikan `ends_at > starts_at`. |
| `chk_events_remaining` | Memastikan `remaining_quota <= quota`. |
| `chk_events_quota_positive` | Memastikan `quota > 0`. |
| `chk_events_cancelled` | Memastikan pembatalan memiliki `cancelled_at` dan `cancelled_by`. |
| `chk_tickets_checkin_state` | Memastikan status check-in konsisten dengan timestamp dan petugas. |

### 3.3 Index

1. Seluruh foreign key memiliki index pendukung.
2. Index dibuat untuk query yang sering dipakai: daftar event, riwayat pendaftaran, daftar peserta, dan pencarian token QR.
3. Nama index mengikuti konvensi `idx_`, `uq_`, `fk_`, dan `chk_`.
4. Index tidak boleh dihapus hanya untuk mempercepat penulisan sementara tanpa persetujuan.

### 3.4 Larangan Terkait Constraint

1. **Dilarang menghapus, menonaktifkan, atau melemahkan constraint** hanya agar implementasi lebih mudah.
2. Apabila constraint menghalangi alur, perbaiki data atau logika aplikasi; jangan mengubah skema.
3. Apabila perubahan skema benar-benar diperlukan, ajukan persetujuan dan perbarui `ARCHITECTURE.md` terlebih dahulu.
4. Validasi backend bersifat pelengkap; constraint database tetap menjadi pertahanan terakhir.

### 3.5 Konsistensi Kuota

1. `remaining_quota` dikelola sebagai counter di dalam transaksi.
2. Nilai tersebut harus selalu memenuhi:

```text
remaining_quota = quota - COUNT(registrations WHERE event_id = event.id)
```

3. Query rekonsiliasi pada `ARCHITECTURE.md` Bagian 4.10 harus menghasilkan **nol baris** sebelum demonstrasi.
4. Kuota tidak boleh negatif dan tidak boleh melebihi `quota`.

---

## 4. Aturan Keamanan

### 4.1 Password

1. Password wajib di-hash menggunakan bcrypt atau Argon2 melalui `Hash` Laravel.
2. Password tidak boleh disimpan dalam bentuk teks biasa.
3. Password tidak boleh dikembalikan pada respons API, log, atau pesan kesalahan.
4. Perbandingan password menggunakan fungsi verifikasi bawaan, bukan perbandingan string.

### 4.2 Autentikasi dan Token

1. Autentikasi menggunakan **Laravel Sanctum**.
2. Login mahasiswa menggunakan **NIM**; admin dan panitia menggunakan **username**.
3. Token berlaku **8 jam** sejak diterbitkan (`expiration = 480` menit) dan tidak diperpanjang otomatis.
4. Logout mencabut token aktif; token lain milik pengguna tidak terpengaruh.
5. Token yang kedaluwarsa atau tidak valid menghasilkan `401 UNAUTHENTICATED`.
6. Token autentikasi disimpan di **`sessionStorage`**, bukan `localStorage` dan bukan cookie.
7. Respons 401 menghapus `sessionStorage` dan mengarahkan pengguna ke halaman login.
8. Token e-ticket tidak disimpan di `sessionStorage`; token tersebut hanya ditampilkan pada halaman tiket setelah diambil melalui endpoint ber-otorisasi.

### 4.3 Validasi dan Otorisasi

1. Seluruh validasi input dilakukan di backend (NFR-05).
2. Seluruh otorisasi dilakukan di backend melalui middleware peran dan policy objek.
3. Frontend tidak boleh menjadi satu-satunya tempat validasi atau pemeriksaan hak akses.
4. Mahasiswa hanya dapat mengakses data miliknya sendiri, termasuk e-ticket.
5. Admin dapat mengakses seluruh event; panitia hanya event yang ditugaskan.
6. Penolakan menggunakan status yang tepat: `401` untuk belum terautentikasi, `403` untuk peran/cakupan tidak berhak, `404` untuk resource yang tidak ditemukan atau bukan milik pengguna.

### 4.4 Hak Akses

| Kemampuan | Mahasiswa | Admin | Panitia |
| --- | --- | --- | --- |
| Registrasi akun mahasiswa | Ya | Tidak | Tidak |
| Login | Ya | Ya | Ya |
| Melihat daftar/detail event | Ya | Ya | Ya |
| Mendaftar event | Ya | Tidak | Tidak |
| Melihat e-ticket sendiri | Ya | Tidak | Tidak |
| Melihat daftar peserta | Tidak | Semua event | Hanya event yang ditugaskan |
| Check-in QR Code | Tidak | Semua event | Hanya event yang ditugaskan |
| Membuat/mengubah/menghapus/membatalkan event | Tidak | Ya | Tidak |
| Mengatur kuota | Tidak | Ya | Tidak |
| Menugaskan/mencabut panitia | Tidak | Ya | Tidak |

### 4.5 Cakupan Panitia

1. Penugasan panitia disimpan pada tabel `event_committees`.
2. Otorisasi panitia dihitung dari keberadaan baris `(event_id, user_id)` di database, bukan dari parameter klien.
3. Panitia yang tidak ditugaskan menerima `403 NOT_ASSIGNED`.
4. Panitia tidak boleh mengakses peserta atau check-in event lain, meskipun mengetahui `event_id`.
5. Admin tidak dicatat pada `event_committees` karena memiliki akses global.

### 4.6 Rate Limit

| Aksi | Batas | Kunci |
| --- | --- | --- |
| Login | 5 percobaan/menit | NIM/username + IP |
| Registrasi akun | 3 akun/jam | IP |
| Pendaftaran event | 10 permintaan/menit | `user_id` |
| Check-in | 60 permintaan/menit | `user_id` petugas |
| Endpoint baca | 120 permintaan/menit | `user_id` atau IP |

1. Permintaan berlebih menghasilkan `429 TOO_MANY_REQUESTS`.
2. Respons 429 menyertakan `Retry-After` bila relevan.
3. Angka di atas tidak boleh diubah tanpa persetujuan.

### 4.7 Perlindungan Tambahan

1. CORS hanya mengizinkan origin frontend yang dikonfigurasi; wildcard dilarang.
2. `APP_DEBUG=false` pada pengujian performa dan demonstrasi.
3. Kesalahan tidak boleh membocorkan stack trace, query SQL, atau detail internal.
4. Token QR tidak boleh dicatat pada log, URL, atau pesan kesalahan.
5. Rahasia (`APP_KEY`, kredensial database) hanya disimpan di `.env`; `.env` tidak masuk repositori.
6. HTTPS wajib pada deployment nyata; HTTP hanya untuk lingkungan lokal XAMPP.

---

## 5. Aturan Pendaftaran dan Pencegahan Overselling

### 5.1 Transaksi Wajib

1. Proses pendaftaran **wajib** dibungkus dalam satu transaksi database.
2. Pemeriksaan kuota, pengurangan kuota, insert pendaftaran, dan insert tiket berada dalam transaksi yang sama.
3. Tidak boleh ada panggilan HTTP, pengiriman email, atau pembuatan gambar di dalam transaksi.
4. Transaksi dijaga pendek dan selalu di-commit atau di-rollback.

### 5.2 Locking Wajib

1. Baris event wajib dikunci menggunakan:

```sql
SELECT id, status, starts_at, ends_at, quota, remaining_quota, deleted_at
FROM events
WHERE id = :event_id
FOR UPDATE;
```

2. `FOR UPDATE` hanya boleh dijalankan di dalam transaksi eksplisit.
3. Lock dilakukan pada baris event yang spesifik, bukan pada seluruh tabel.
4. Urutan lock wajib: `events` → (`event_committees` atau `registrations`) → `tickets`.
5. `SKIP LOCKED` dan `NOWAIT` **dilarang** karena tidak tersedia pada MariaDB 10.4.
6. Deadlock di-retry maksimal 3 kali; setelah gagal, kembalikan `503 SERVICE_UNAVAILABLE`.

### 5.3 Guarded Update Wajib

```sql
UPDATE events
SET remaining_quota = remaining_quota - 1
WHERE id = :event_id AND remaining_quota > 0;
```

1. Jumlah affected rows wajib diperiksa.
2. Jika affected rows bukan 1, rollback dan kembalikan `409 QUOTA_EXHAUSTED`.
3. Kuota tidak boleh dikurangi dengan cara lain di luar pola ini.

### 5.4 Validasi Pendaftaran

1. Event harus `status = 'aktif'` dan `deleted_at IS NULL`.
2. Pendaftaran hanya dibuka selama `NOW() < starts_at`.
3. Pendaftaran ditolak jika `remaining_quota <= 0`.
4. Pendaftaran duplikat ditolak melalui pemeriksaan aplikasi dan unique constraint.
5. Pendaftaran yang dikirim setelah `starts_at` ditolak meskipun kuota tersedia.

### 5.5 Unique Constraint Pendaftaran

1. `UNIQUE(event_id, user_id)` pada `registrations` **wajib dipertahankan**.
2. Unique constraint adalah pertahanan terakhir terhadap race condition.
3. Duplicate key dipetakan menjadi `409 ALREADY_REGISTERED`.
4. Constraint tidak boleh dihapus atau diganti dengan validasi aplikasi saja.

### 5.6 Tiket Hanya Dibuat Setelah Pendaftaran Berhasil

1. Tiket dibuat di dalam transaksi yang sama setelah insert pendaftaran berhasil.
2. `tickets.registration_id` bersifat `NOT NULL` dan `UNIQUE`.
3. Jika insert tiket gagal, seluruh transaksi di-rollback.
4. Jumlah tiket harus sama dengan jumlah pendaftaran berhasil.
5. Tidak boleh ada tiket tanpa pendaftaran.

### 5.7 Rollback

Seluruh kegagalan berikut wajib menyebabkan rollback tanpa data parsial:

| Kondisi | Status |
| --- | --- |
| Event tidak ditemukan atau terhapus | 404 |
| Event tidak aktif, dibatalkan, atau `starts_at` tercapai | 409 |
| Kuota habis | 409 |
| Pendaftaran duplikat | 409 |
| Kegagalan insert tiket | 500 |
| Deadlock/lock timeout setelah retry | 503 |
| Exception tak terduga | 500 |

### 5.8 Larangan pada Pendaftaran

1. **Dilarang** mengurangi kuota hanya melalui JavaScript atau frontend.
2. **Dilarang** mengandalkan pembacaan kuota di frontend untuk menentukan keberhasilan.
3. **Dilarang** membuat tiket sebelum pendaftaran berhasil.
4. **Dilarang** mengubah strategi locking tanpa persetujuan.
5. **Dilarang** menghapus atau melemahkan unique constraint pendaftaran.

### 5.9 Pembatalan Event

1. Pembatalan dilakukan oleh admin melalui `PATCH /api/v1/events/{id}` dengan `status = "dibatalkan"`.
2. Server wajib mengisi `cancelled_at` dan `cancelled_by`; nilai dari klien tidak dipercaya.
3. Pembatalan bersifat satu arah; event yang dibatalkan tidak dapat diaktifkan kembali.
4. Pembatalan **tidak** menghapus baris `registrations`, `tickets`, atau riwayat check-in.
5. Tiket pada event yang dibatalkan ditandai tidak berlaku secara turunan saat dibaca atau divalidasi.
6. Event yang dibatalkan tetap tampil di katalog publik dengan label **"Dibatalkan"**.
7. Check-in pada event yang dibatalkan ditolak dengan `409 TICKET_INVALIDATED`.

---

## 6. Aturan QR Code dan Check-in

### 6.1 Token QR

1. Token dibuat dari `random_bytes(32)` menggunakan CSPRNG PHP.
2. Token direpresentasikan sebagai hex 64 karakter dan disimpan pada `tickets.qr_token`.
3. Token wajib unik melalui `uq_tickets_qr_token`.
4. Token tidak boleh memuat NIM, user ID, event ID, atau data pribadi.
5. Token bukan URL dan tidak boleh dapat dipindai untuk mengakses pihak ketiga.
6. Token tidak di-hash karena e-ticket harus dapat ditampilkan ulang; perlindungan dilakukan melalui otorisasi ketat.
7. Token hanya dikembalikan kepada pemilik tiket melalui endpoint ber-otorisasi.

### 6.2 Rendering QR

1. QR dirender di **frontend** dari token menggunakan pustaka lokal di `frontend/assets/vendor/`.
2. CDN dan endpoint gambar QR di backend **dilarang**.
3. Token tidak boleh ditulis ke DOM sebagai atribut yang dapat dibaca skrip lain di luar kebutuhan rendering.

### 6.3 Validasi Check-in

1. Validasi token, event, status tiket, dan jendela waktu dilakukan di **backend**.
2. Event harus aktif dan belum dihapus.
3. Tiket harus terhubung dengan event yang divalidasi.
4. Tiket harus berstatus `aktif`.
5. Check-in hanya dibuka mulai **1 jam sebelum `starts_at`** sampai dengan **`ends_at`**.
6. Check-in sebelum jendela menghasilkan `409 CHECK_IN_NOT_OPEN`.
7. Check-in setelah `ends_at` menghasilkan `409 CHECK_IN_CLOSED`.
8. Event dibatalkan/dihapus menghasilkan `409 TICKET_INVALIDATED`.

### 6.4 Satu QR untuk Satu Check-in

1. Satu token hanya boleh berhasil check-in satu kali.
2. Pemeriksaan dilakukan setelah baris tiket dikunci.
3. Update wajib menggunakan kondisi status:

```sql
UPDATE tickets
SET status = 'sudah_check_in', checked_in_at = NOW(), checked_in_by = :actor_id
WHERE id = :ticket_id AND status = 'aktif';
```

4. Jika affected rows bukan 1, rollback dan kembalikan `409 TICKET_ALREADY_USED`.
5. `checked_in_at` dan `checked_in_by` diisi bersamaan.
6. Tidak ada endpoint untuk mereset status tiket atau membatalkan check-in.

### 6.5 Hak Check-in

1. **Admin** boleh check-in pada seluruh event.
2. **Panitia** hanya boleh check-in pada event yang tercatat di `event_committees`.
3. Panitia yang tidak ditugaskan menerima `403 NOT_ASSIGNED`.
4. Pemeriksaan cakupan dilakukan di backend, bukan berdasarkan input klien.
5. Check-in memakai shared lock pada baris event, lalu lock pada baris tiket, dengan urutan `events` → `tickets`.

### 6.6 Pengujian Check-in

1. Dua request check-in paralel dengan token yang sama harus menghasilkan tepat satu `200` dan satu `409`.
2. `checked_in_at` hanya boleh terisi satu kali.
3. Check-in pada event yang dibatalkan harus ditolak.
4. Check-in di luar jendela waktu harus ditolak.
5. Check-in oleh panitia yang tidak ditugaskan harus ditolak.

---

## 7. Aturan Pengujian

### 7.1 Kewajiban Pengujian

1. Setiap fitur wajib memiliki pengujian yang sesuai: unit, integrasi, feature/API, atau concurrency.
2. Pengujian tidak boleh dihapus atau dinonaktifkan hanya agar task dianggap selesai.
3. Seluruh pengujian wajib dijalankan pada MariaDB 10.4.32 dan PHP 8.5.5.
4. Hasil pengujian wajib dicatat dan dilaporkan.

### 7.2 Cakupan Wajib

| Area | Yang Diuji |
| --- | --- |
| Autentikasi | Registrasi, login NIM/username, logout, token kedaluwarsa 8 jam. |
| Otorisasi | 401, 403, akses data sendiri, cakupan panitia per event. |
| Kuota | Kuota habis, guarded update, kuota tidak negatif, kuota tidak terlampaui. |
| Pembatalan event | `cancelled_at`/`cancelled_by`, tiket tidak berlaku, riwayat tetap ada, label "Dibatalkan". |
| Check-in | Jendela waktu, QR sekali pakai, event mismatch, event dibatalkan, admin/panitia. |
| Rate limit | 429 pada login, registrasi, pendaftaran, check-in, dan endpoint baca. |
| Zona waktu | Timestamp konsisten pada WITA. |

### 7.3 Uji Konkurensi Wajib

1. Sediakan **100 mahasiswa** dan satu event berkuota **5 tiket** dengan `starts_at` di masa depan.
2. Kirim **100 permintaan pendaftaran paralel** menggunakan Guzzle `Pool` (tanpa `pcntl`, kompatibel dengan Windows/XAMPP).
3. Hasil wajib:
   - maksimal **5** pendaftaran berhasil;
   - tepat **5** respons sukses dan **95** respons `409 QUOTA_EXHAUSTED`;
   - `remaining_quota = 0` dan tidak pernah negatif;
   - `COUNT(registrations) = 5` dan `COUNT(tickets) = 5`;
   - tidak ada pasangan `(event_id, user_id)` ganda;
   - seluruh `qr_token` unik dan panjangnya 64 karakter;
   - tidak ada respons `5xx` maupun `429`;
   - total waktu ≤ 30 detik, pendaftaran p95 ≤ 2.000 ms dan p99 ≤ 5.000 ms;
   - query rekonsiliasi Bagian 4.10 tidak mengembalikan baris.
4. Uji diulang minimal 3 kali dengan data bersih.

### 7.4 Uji Rollback dan Check-in Bersamaan

1. Simulasikan kegagalan setelah penurunan kuota; pastikan kuota tidak berubah dan tidak ada baris pendaftaran/tiket.
2. Kirim dua check-in paralel untuk satu token; pastikan tepat satu berhasil.
3. Pastikan pembatalan event bersamaan dengan check-in menghasilkan serialisasi yang konsisten.

### 7.5 Kriteria Lulus

1. Seluruh pengujian feature/API lulus, termasuk kasus 401/403/404/409/422/429.
2. Seluruh constraint database terbukti menolak data tidak valid.
3. Skenario 100/5 lulus seluruh assertion.
4. Tidak ada endpoint atau tabel di luar cakupan dokumen.
5. Hasil pengujian dilaporkan bersama file yang dibuat/diubah.

---

## 8. Aturan Workflow OpenCode

1. **Baca dokumen sebelum bekerja**: `REQUIREMENTS.md`, `ARCHITECTURE.md`, dan `RULES.md`.
2. **Kerjakan task kecil dan terukur**: satu tujuan per langkah; hindari perubahan besar sekaligus.
3. **Jangan mengerjakan banyak fase sekaligus**: selesaikan dan verifikasi satu fase sebelum lanjut.
4. **Periksa hasil sebelum melanjutkan**: jalankan pengujian, tinjau diff, dan pastikan tidak ada regresi.
5. **Jangan mengubah keputusan arsitektur tanpa persetujuan**: jika menemukan konflik, berhenti dan laporkan.
6. **Jaga cakupan file**: hanya buat/ubah file yang diminta oleh task.
7. **Jangan menginstal dependency atau menginisialisasi proyek** di luar instruksi eksplisit.
8. **Laporkan hasil**: file yang dibuat/diubah, perintah yang dijalankan, hasil pengujian, dan pertanyaan yang belum terjawab.
9. **Jangan menimpa pekerjaan pengguna**: periksa file yang sudah ada sebelum mengubah atau menghapus.
10. **Gunakan bahasa dan istilah yang konsisten** dengan kedua dokumen acuan.

---

## 9. Aturan Larangan

1. **Dilarang** menggunakan React, Vue, Next.js, TypeScript, PostgreSQL, atau Prisma.
2. **Dilarang** membuat payment gateway, tiket berbayar, atau integrasi pembayaran.
3. **Dilarang** membuat fitur pembatalan pendaftaran oleh mahasiswa atau pengembalian kuota.
4. **Dilarang** mengabaikan atau melewati pengujian concurrency.
5. **Dilarang** menggunakan CDN untuk Tailwind atau pustaka QR.
6. **Dilarang** menyimpan token autentikasi di `localStorage`, cookie, DOM, URL, atau log.
7. **Dilarang** menaruh logika bisnis, validasi final, atau otorisasi di frontend.
8. **Dilarang** mengakses database langsung dari frontend.
9. **Dilarang** mengubah skema di luar migration Laravel.
10. **Dilarang** menghapus atau melemahkan constraint untuk mempermudah implementasi.
11. **Dilarang** mengubah strategi locking, transaksi, atau guarded update tanpa persetujuan.
12. **Dilarang** menghapus riwayat pendaftaran, tiket, atau check-in secara fisik.
13. **Dilarang** menambah fitur di luar MVP tanpa persetujuan dan pembaruan dokumen acuan.
14. **Dilarang** mengubah `REQUIREMENTS.md` atau `ARCHITECTURE.md` sebagai bagian dari implementasi tanpa keputusan yang disetujui.

---

## 10. Matriks Konsistensi dengan Dokumen Acuan

| Area RULES | Rujukan Utama |
| --- | --- |
| Teknologi dan arsitektur | `REQUIREMENTS.md` §2.2, §9; `ARCHITECTURE.md` §2, §3 |
| Struktur kode dan penamaan | `ARCHITECTURE.md` §2.2, §9, §9.1 |
| Database dan constraint | `REQUIREMENTS.md` NFR-06, NFR-07; `ARCHITECTURE.md` §4, §6.8 |
| Keamanan dan hak akses | `REQUIREMENTS.md` FR-04 s.d. FR-07, NFR-01 s.d. NFR-04, NFR-16; `ARCHITECTURE.md` §3.4, §8 |
| Pendaftaran dan overselling | `REQUIREMENTS.md` §6 (HP-01 s.d. HP-07), FR-12 s.d. FR-17; `ARCHITECTURE.md` §6 |
| Pembatalan event | `REQUIREMENTS.md` FR-32, BR-14, NFR-11; `ARCHITECTURE.md` §4.4, §5.4.5 |
| QR Code dan check-in | `REQUIREMENTS.md` FR-21, FR-24 s.d. FR-30, BR-16; `ARCHITECTURE.md` §7 |
| Pengujian | `REQUIREMENTS.md` §6.2 s.d. §6.4, NFR-08; `ARCHITECTURE.md` §10 |
| Larangan teknologi dan fitur | `REQUIREMENTS.md` §9, §10; `ARCHITECTURE.md` §3.1 |

---

## 11. Kepatuhan

1. Pelanggaran terhadap aturan pada dokumen ini membuat task **belum selesai**.
2. Perbaiki pelanggaran sebelum melanjutkan ke task berikutnya.
3. Jika aturan pada dokumen ini bertentangan dengan `REQUIREMENTS.md` atau `ARCHITECTURE.md`, hentikan pekerjaan dan laporkan konflik tersebut.
4. Perubahan terhadap `RULES.md` hanya dilakukan melalui persetujuan dan harus tetap konsisten dengan kedua dokumen acuan.
