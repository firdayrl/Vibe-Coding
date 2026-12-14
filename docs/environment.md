# CampusEvent — Laporan Verifikasi Lingkungan

**Windows, XAMPP, PHP 8.5.5, dan Apache**

| Atribut | Keterangan |
| --- | --- |
| Task | TASK-001, TASK-002, TASK-003, dan TASK-005 |
| Tanggal pemeriksaan | TASK-001: 11 Desember 2026, 12:25 WITA (UTC+8); TASK-002: 11 Desember 2026, 12:29–12:30 WITA (UTC+8); TASK-003: 11 Desember 2026, 12:36–12:39 WITA (UTC+8); pemeriksaan ulang: 11 Desember 2026, 23:41 WITA (UTC+8); penanganan lanjutan: 12 Desember 2026, 00:02 WITA (UTC+8); TASK-005: 12 Desember 2026, 02:42 WITA (UTC+8) |
| Komputer | `FIRDAAAAAAA` |
| Sistem operasi | Microsoft Windows 11 Home Single Language, versi 26H2, build 26300.10075, 64-bit |
| Lokasi XAMPP | `C:\xampp` |
| PHP yang aktif pada `PATH` | `C:\xampp\htdocs\php-8.5.5-Win32-vs17-x64\php.exe` |
| Versi PHP | PHP 8.5.5 (ZTS, Visual C++ 2022 x64) |
| Apache | Apache 2.4.58 (Win64), `C:\xampp\apache\bin\httpd.exe` |
| Status TASK-001 | **PASS** |
| Status TASK-002 | **PASS** |
| Status TASK-003 | **BLOCKED** — database dan akun aplikasi tercipta, tetapi grant/konfigurasi akun tidak dapat diverifikasi karena tabel privilege `mysql.db` korup |
| Status TASK-005 | **Buktinya sebagian lengkap** — Windows, PHP CLI, dan MariaDB UTC+8 terbukti; konfigurasi Laravel aktif belum tersedia |

---

## 1. Ringkasan Hasil

| No | Pemeriksaan | Perintah / Cara | Hasil | Status |
| --- | --- | --- | --- | --- |
| 1 | Versi Windows | `Get-CimInstance Win32_OperatingSystem` | Windows 11 Home Single Language, versi 10.0.26300, build 26300, 64-bit | PASS |
| 2 | Lokasi XAMPP | `Test-Path C:\xampp` dan pembacaan `readme_en.txt` | Folder ada; XAMPP 8.2.12 | PASS |
| 3 | Versi PHP pada `PATH` | `php -v` | PHP 8.5.5 (cli), ZTS Visual C++ 2022 x64 | PASS |
| 4 | Berkas PHP yang dipakai | `php -r "echo PHP_BINARY;"` | `C:\xampp\htdocs\php-8.5.5-Win32-vs17-x64\php.exe` | PASS |
| 5 | Ekstensi `ctype` | `php -m` | LOADED | PASS |
| 6 | Ekstensi `filter` | `php -m` | LOADED | PASS |
| 7 | Ekstensi `hash` | `php -m` | LOADED | PASS |
| 8 | Ekstensi `mbstring` | `php -m` | LOADED | PASS |
| 9 | Ekstensi `openssl` | `php -m` | LOADED | PASS |
| 10 | Ekstensi `session` | `php -m` | LOADED | PASS |
| 11 | Ekstensi `tokenizer` | `php -m` | LOADED | PASS |
| 12 | Ekstensi `pdo_mysql` | `php -m` dan `extension_loaded()` | LOADED; driver PDO `mysql` tersedia | PASS |
| 13 | Berkas laporan | `docs/environment.md` | Berkas ini dibuat | PASS |

---

## 2. Detail Sistem Operasi

| Item | Nilai |
| --- | --- |
| Nama terdeteksi | Microsoft Windows 11 Home Single Language |
| Versi | 10.0.26300 |
| Build | 26300.10075 |
| Display version | 26H2 |
| Edisi | CoreSingleLanguage |
| Arsitektur | 64-bit |
| PowerShell | 5.1.26100.10068 |

Catatan: registry `HKLM\SOFTWARE\Microsoft\Windows NT\CurrentVersion` masih melaporkan `ProductName` sebagai "Windows 10 Home Single Language". Nilai tersebut adalah perilaku kompatibilitas Windows; `Win32_OperatingSystem.Caption` dan build 26300 menunjukkan Windows 11. Tidak ada perubahan konfigurasi yang dilakukan.

---

## 3. Detail XAMPP

| Item | Nilai |
| --- | --- |
| Lokasi instalasi | `C:\xampp` |
| Versi XAMPP (readme) | 8.2.12 |
| Apache (readme) | 2.4.58 |
| MariaDB (readme) | 10.4.32 |
| PHP bawaan XAMPP | 8.2.12 |
| `C:\xampp\php\php.exe` | Ada, versi 8.2.12 |
| `C:\xampp\apache\bin\httpd.exe` | Ada |
| `C:\xampp\mysql\bin\mysqld.exe` | Ada |

Catatan penting:

1. PHP bawaan XAMPP adalah **8.2.12**, bukan 8.5.5. Ini berbeda dari versi stack yang ditetapkan.
2. PHP 8.5.5 tersedia sebagai instalasi terpisah di `C:\xampp\htdocs\php-8.5.5-Win32-vs17-x64\` dan juga di `C:\php\`.
3. `PATH` sistem mengarah ke PHP 8.5.5 di dalam folder `htdocs`, sehingga perintah `php` menjalankan versi yang benar.
4. Apache belum diuji memakai PHP 8.5.5. Integrasi Apache dengan PHP 8.5.5 termasuk lingkup **TASK-002** dan belum dinyatakan lulus.
5. Saat `C:\xampp\php\php.exe` (PHP 8.2.12) dijalankan, muncul peringatan `Module "mysqli" is already loaded` dan `Module "openssl" is already loaded`. Peringatan ini berasal dari konfigurasi PHP 8.2.12 bawaan dan tidak muncul pada PHP 8.5.5 yang aktif di `PATH`. Tidak ada konfigurasi yang diubah.

---

## 4. Detail PHP 8.5.5

| Item | Nilai |
| --- | --- |
| Versi | PHP 8.5.5 (cli) |
| Build | 7 April 2026, 19:23:32 |
| Thread safety | ZTS (thread-safe) |
| Compiler | Visual C++ 2022 x64 |
| Zend Engine | 4.5.5 |
| OPcache | 8.5.5 |
| `PHP_BINARY` | `C:\xampp\htdocs\php-8.5.5-Win32-vs17-x64\php.exe` |
| `php.ini` yang dimuat | `C:\xampp\htdocs\php-8.5.5-Win32-vs17-x64\php.ini` |
| `extension_dir` | `C:\php\ext` |
| PDO drivers | `mysql`, `sqlite` |

Keluaran `php -v`:

```text
PHP 8.5.5 (cli) (built: Apr  7 2026 19:23:32) (ZTS Visual C++ 2022 x64)
Copyright (c) The PHP Group
Built by The PHP Group
Zend Engine v4.5.5, Copyright (c) Zend Technologies
    with Zend OPcache v8.5.5, Copyright (c), by Zend Technologies
```

Kode keluar `php -v`: `0`.

Catatan: `php.ini` berada di folder PHP 8.5.5, sedangkan `extension_dir` menunjuk ke `C:\php\ext`. DLL ekstensi yang dibutuhkan tersedia di lokasi tersebut dan seluruh ekstensi berhasil dimuat. Konfigurasi ini tidak diubah.

---

## 5. Ekstensi Wajib

| Ekstensi | Status | Bukti |
| --- | --- | --- |
| `ctype` | LOADED | `php -m` |
| `filter` | LOADED | `php -m` |
| `hash` | LOADED | `php -m` |
| `mbstring` | LOADED | `php -m` |
| `openssl` | LOADED | `php -m` |
| `session` | LOADED | `php -m` |
| `tokenizer` | LOADED | `php -m` |
| `pdo_mysql` | LOADED | `php -m`; `extension_loaded('pdo_mysql')` = `true` |

Driver PDO yang tersedia: `mysql,sqlite`. Driver `mysql` diperlukan untuk koneksi Laravel ke MariaDB.

---

## 6. Perintah yang Dijalankan

```powershell
Get-CimInstance Win32_OperatingSystem
Get-ItemProperty 'HKLM:\SOFTWARE\Microsoft\Windows NT\CurrentVersion'

Test-Path 'C:\xampp'
Test-Path 'C:\xampp\php\php.exe'
Test-Path 'C:\xampp\apache\bin\httpd.exe'
Test-Path 'C:\xampp\mysql\bin\mysqld.exe'
Get-Content 'C:\xampp\readme_en.txt' -TotalCount 12

Get-Command php
where.exe php
php -v
php --ini
php -m
php -r "echo PHP_BINARY, PHP_EOL, php_ini_loaded_file(), PHP_EOL, ini_get('extension_dir'), PHP_EOL, PHP_VERSION, PHP_EOL;"
php -r "echo implode(',', PDO::getAvailableDrivers());"

C:\xampp\php\php.exe -v
C:\php\php.exe -v
```

---

## 7. Kendala dan Batasan

| No | Kendala | Dampak | Tindakan |
| --- | --- | --- | --- |
| 1 | PHP bawaan XAMPP adalah 8.2.12, bukan 8.5.5 | Apache berpotensi memakai PHP yang salah bila dikonfigurasi dengan bawaan XAMPP | Diverifikasi pada TASK-002; gunakan PHP 8.5.5 standalone yang sudah tersedia bila diperlukan |
| 2 | `extension_dir` menunjuk `C:\php\ext`, bukan folder `ext` di dalam folder PHP 8.5.5 | Tidak ada; seluruh ekstensi berhasil dimuat | Tidak ada perubahan; dicatat untuk troubleshooting |
| 3 | Peringatan modul ganda pada PHP 8.2.12 bawaan XAMPP | Tidak memengaruhi PHP 8.5.5 yang aktif | Tidak ada perubahan; jangan memakai PHP 8.2.12 untuk proyek |
| 4 | `composer check-platform-reqs` belum dapat dijalankan | Belum ada `composer.json` proyek | Dijalankan setelah TASK-010 (instalasi Laravel 13) |
| 5 | Pengujian PHP CLI dan MariaDB WITA telah dilaksanakan, tetapi konfigurasi Laravel aktif belum tersedia | Perbandingan lintas PHP/MariaDB terbukti; koneksi Laravel–MariaDB belum dapat diuji | TASK-005 mencatat bukti lingkungan; TASK-011 menguji konfigurasi Laravel |
| 6 | Apache memuat PHP 8.2.12, bukan PHP 8.5.5 | Laravel 13 membutuhkan PHP >= 8.3; integrasi Apache dengan PHP 8.5.5 belum diuji | Ganti modul PHP Apache pada TASK-015 atau task konfigurasi terpisah setelah disetujui; jangan mengklaim integrasi sebelum diuji |
| 7 | `collation_server` MariaDB adalah `utf8mb4_general_ci`, bukan `utf8mb4_unicode_ci` | Tabel dapat memakai collation yang salah bila tidak ditulis eksplisit | Tetapkan `utf8mb4_unicode_ci` pada `CREATE DATABASE` dan konfigurasi Laravel; detail di Bagian 10.4 |

---

## 8. Kesimpulan TASK-001

| Kriteria selesai TASK-001 | Bukti | Status |
| --- | --- | --- |
| `php -v` menunjukkan PHP 8.5.5 dan hasilnya tercatat | Keluaran PHP 8.5.5 pada Bagian 4 | PASS |
| Seluruh ekstensi wajib terdaftar sebagai aktif | Tabel Bagian 5; delapan ekstensi LOADED | PASS |
| `docs/environment.md` memuat versi Windows, path XAMPP, dan versi PHP | Berkas ini, Bagian 1–4 | PASS |

**Hasil:** seluruh kriteria selesai TASK-001 terpenuhi. TASK-001 dapat ditandai `DONE`.

**Verifikasi lanjutan:** Apache dan `mod_rewrite` dibahas pada Bagian 9 (TASK-002); MariaDB 10.4.32 dan CHECK constraint pada Bagian 10 (TASK-003); Composer/Node.js pada TASK-004; konsistensi WITA pada TASK-005.

---

## 9. Verifikasi Apache (TASK-002)

| Atribut | Keterangan |
| --- | --- |
| Task | TASK-002 — Verifikasi Apache, Port, dan Modul Rewrite |
| Tanggal dan waktu | 11 Desember 2026, 12:29–12:30 WITA (UTC+8) |
| Status | **PASS** |

### 9.1 Ringkasan Pemeriksaan

| No | Pemeriksaan | Perintah / Cara | Hasil aktual | Status |
| --- | --- | --- | --- | --- |
| 1 | Status proses Apache | `Get-Process httpd` | Tidak ada proses pada awal pemeriksaan | FAIL (awal) |
| 2 | Layanan Windows Apache | `Get-CimInstance Win32_Service` | Tidak ada layanan Apache terdaftar | INFO |
| 3 | Apache dinyalakan untuk pengujian | `Start-Process C:\xampp\apache\bin\httpd.exe` | Parent PID 17040 dan child PID 3124 berjalan | PASS |
| 4 | Versi Apache | `httpd.exe -v` | Apache/2.4.58 (Win64), Apache Lounge VS17, build 18 Oktober 2023 | PASS |
| 5 | Validasi konfigurasi | `httpd.exe -t` | `Syntax OK` (exit code 0) | PASS |
| 6 | Port HTTP | `Listen 80`; `Get-NetTCPConnection` | Listening pada `0.0.0.0:80` dan `[::]:80`, PID 17040 | PASS |
| 7 | Port HTTPS | `Listen 443`; `Get-NetTCPConnection` | Listening pada `0.0.0.0:443` dan `[::]:443`, PID 17040 | PASS |
| 8 | Halaman uji HTTP | `Invoke-WebRequest http://localhost/` | 302 ke `/dashboard/`, lalu 200; panjang 5.187 byte; judul "Welcome to XAMPP" | PASS |
| 9 | Halaman uji HTTPS | `curl.exe -k -I https://localhost/` | 302 ke `https://localhost/dashboard/` | PASS |
| 10 | Modul `mod_rewrite` | `httpd.exe -M` | `rewrite_module (shared)` aktif | PASS |
| 11 | `AllowOverride` direktori utama | `httpd.conf` baris 273 | `AllowOverride All` | PASS |
| 12 | DocumentRoot aktual | `httpd.exe -S`; `httpd.conf` baris 252 | `C:/xampp/htdocs` | PASS |
| 13 | Mekanisme virtual host | `httpd.conf` baris 521; `httpd-vhosts.conf` | Include aktif; belum ada VirtualHost proyek; file konfigurasi tidak read-only | PASS |
| 14 | Rencana document root | Pencatatan pada Bagian 9.3 | Port 8080 dan 8081 bebas; rencana tercatat | PASS |

Catatan status awal: Apache **tidak berjalan** saat pemeriksaan dimulai dan tidak terdaftar sebagai layanan Windows. Untuk memenuhi kriteria TASK-002, Apache dinyalakan secara manual melalui `httpd.exe` tanpa mengubah konfigurasi. Apache tetap berjalan saat laporan ini dibuat. Karena bukan layanan, Apache tidak otomatis berjalan setelah Windows dinyalakan ulang.

### 9.2 Konfigurasi Apache yang Terbaca

| Item | Nilai | Bukti |
| --- | --- | --- |
| Versi | Apache/2.4.58 (Win64) | `httpd.exe -v` |
| Build | Apache Lounge VS17, 18 Oktober 2023 13:03:18 | `httpd.exe -v` |
| MPM | `WinNT`, 64-bit, threaded | `httpd.exe -V` |
| APR / APR-UTIL / PCRE | 1.7.4 / 1.6.3 / 10.42 | `httpd.exe -V` |
| Berkas konfigurasi | `C:/xampp/apache/conf/httpd.conf` | `httpd.exe -V` |
| `Listen` HTTP | 80 | `httpd.conf` baris 60 |
| `Listen` HTTPS | 443 | `httpd-ssl.conf` baris 36 |
| `ServerName` | `localhost:80` | `httpd.conf` baris 228 |
| `DocumentRoot` | `C:/xampp/htdocs` | `httpd.conf` baris 252 |
| `AllowOverride` | `All` untuk `C:/xampp/htdocs` | `httpd.conf` baris 273 |
| `mod_rewrite` | `LoadModule rewrite_module modules/mod_rewrite.so` (aktif) | `httpd.conf` baris 163; `httpd.exe -M` |
| Include virtual host | `conf/extra/httpd-vhosts.conf` | `httpd.conf` baris 521 |
| Include SSL | `conf/extra/httpd-ssl.conf` | `httpd.conf` baris 545 |
| VirtualHost aktif | Hanya `*:443` untuk `www.example.com` dari konfigurasi SSL bawaan | `httpd.exe -S` |

Header respons HTTP:

```text
HTTP/1.1 302 Found
Server: Apache/2.4.58 (Win64) OpenSSL/3.1.3 PHP/8.2.12
Location: http://localhost/dashboard/
```

Catatan: sertifikat SSL bawaan XAMPP memicu peringatan `AH01909` karena nama sertifikat tidak cocok dengan `www.example.com`. Pengujian HTTPS memakai `curl -k` hanya untuk memastikan port 443 melayani permintaan; sertifikat tersebut tidak layak dipakai untuk produksi.

### 9.3 Rencana Konfigurasi Document Root

Konfigurasi berikut **belum diterapkan**. Penerapannya termasuk TASK-015 setelah folder proyek dan Laravel tersedia.

| Komponen | URL lokal | DocumentRoot yang direncanakan | Keterangan |
| --- | --- | --- | --- |
| Backend API | `http://localhost:8080` | `C:/Users/jayan/Documents/CampusEventt/backend/public` | VirtualHost Apache, `AllowOverride All`, `mod_rewrite` aktif |
| Frontend statis | `http://localhost:8081` | `C:/Users/jayan/Documents/CampusEventt/frontend` | Disajikan sebagai situs statis; origin CORS `http://localhost:8081` |
| Halaman uji XAMPP | `http://localhost` (port 80) | `C:/xampp/htdocs` | Tetap tersedia sebagai halaman uji, tidak dipakai aplikasi |

Hasil pemeriksaan pendukung:

- Port 8080 dan 8081 bebas pada saat pemeriksaan.
- `C:\xampp\apache\conf\httpd.conf` dan `httpd-vhosts.conf` tidak bersifat read-only, sehingga dapat diubah pada task konfigurasi berikutnya.
- `httpd.exe -S` dan `httpd.exe -t` berhasil, sehingga mekanisme VirtualHost dapat dipakai.
- Folder `backend/` dan `frontend/` belum dibuat; pembuatannya termasuk TASK-006.
- Tidak ada perubahan konfigurasi yang dilakukan pada TASK-002.

### 9.4 Catatan Integrasi PHP Apache

Apache saat ini memuat modul PHP dari konfigurasi bawaan XAMPP:

```text
LoadFile "C:/xampp/php/php8ts.dll"
LoadModule php_module "C:/xampp/php/php8apache2_4.dll"
PHPINIDir "C:/xampp/php"
```

Header respons menunjukkan `PHP/8.2.12`, bukan PHP 8.5.5. Integrasi Apache dengan PHP 8.5.5 **tidak termasuk kriteria TASK-002** dan **belum diuji**. Laravel 13 membutuhkan PHP >= 8.3, sehingga modul PHP Apache harus diarahkan ke PHP 8.5.5 sebelum Laravel dijalankan. Perubahan tersebut belum dilakukan dan memerlukan task konfigurasi terpisah (TASK-015 atau task konfigurasi Apache/PHP tersendiri).

Log Apache juga memuat peringatan berulang dari PHP 8.2.12:

```text
PHP Warning:  Module "mysqli" is already loaded in Unknown on line 0
PHP Warning:  Module "openssl" is already loaded in Unknown on line 0
```

Peringatan tersebut tidak menghentikan Apache, tetapi menjadi alasan tambahan untuk tidak memakai PHP 8.2.12 pada proyek.

### 9.5 Perintah yang Dijalankan

```powershell
Get-Process httpd
Get-CimInstance Win32_Service

C:\xampp\apache\bin\httpd.exe -v
C:\xampp\apache\bin\httpd.exe -V
C:\xampp\apache\bin\httpd.exe -t
C:\xampp\apache\bin\httpd.exe -M
C:\xampp\apache\bin\httpd.exe -S

Select-String -Path 'C:\xampp\apache\conf\httpd.conf' -Pattern 'Listen|ServerName|DocumentRoot|AllowOverride|LoadModule rewrite_module|Include'
Select-String -Path 'C:\xampp\apache\conf\extra\httpd-ssl.conf' -Pattern 'Listen|DocumentRoot|ServerName'
Select-String -Path 'C:\xampp\apache\conf\extra\httpd-xampp.conf' -Pattern 'php_module|PHPIniDir|LoadFile'

Start-Process -FilePath 'C:\xampp\apache\bin\httpd.exe' -WorkingDirectory 'C:\xampp\apache' -WindowStyle Hidden
Get-NetTCPConnection -State Listen
Invoke-WebRequest -Uri 'http://localhost/' -UseBasicParsing
curl.exe -sS -k -I https://localhost/
```

### 9.6 Kendala

| No | Kendala | Dampak | Tindakan |
| --- | --- | --- | --- |
| 1 | Apache tidak berjalan dan tidak terdaftar sebagai layanan Windows saat pemeriksaan dimulai | Apache harus dinyalakan manual setiap kali pengujian | Nyalakan melalui XAMPP Control Panel atau `httpd.exe` sebelum pengujian; jangan mengubah konfigurasi pada TASK-002 |
| 2 | Apache memuat PHP 8.2.12 | Laravel 13 belum dapat dijalankan pada Apache dengan modul ini | Arahkan modul PHP ke PHP 8.5.5 pada TASK-015 atau task konfigurasi terpisah setelah disetujui |
| 3 | Sertifikat SSL bawaan tidak cocok dengan `www.example.com` | Peringatan `AH01909`; HTTPS lokal tidak dapat dipercaya tanpa pengecualian | Tidak dipakai untuk produksi; pengujian lokal memakai `-k` |
| 4 | VirtualHost proyek belum ada | `http://localhost` masih menampilkan dashboard XAMPP | Terapkan rencana Bagian 9.3 pada TASK-015 |
| 5 | Folder `backend/` dan `frontend/` belum ada | DocumentRoot tujuan belum dapat diuji | Dibuat pada TASK-006; konfigurasi diterapkan setelahnya |

### 9.7 Kriteria Selesai TASK-002

| Kriteria selesai TASK-002 | Bukti | Status |
| --- | --- | --- |
| Apache berjalan dan halaman uji dapat diakses melalui `http://localhost` | PID 17040/3124; HTTP 302 ke `/dashboard/` lalu 200; panjang 5.187 byte | PASS |
| `mod_rewrite` aktif dan tercatat | `rewrite_module (shared)`; `httpd.conf` baris 163; `AllowOverride All` baris 273 | PASS |
| Port dan rencana document root tercatat di `docs/environment.md` | Bagian 9.2 dan 9.3 | PASS |

**Hasil:** seluruh kriteria selesai TASK-002 terpenuhi. TASK-002 dapat ditandai `DONE`.

**Belum termasuk TASK-002:** integrasi Apache dengan PHP 8.5.5, penerapan VirtualHost proyek, MariaDB (TASK-003), Composer/Node.js (TASK-004), dan WITA (TASK-005).

---

## 10. Verifikasi MariaDB (TASK-003)

| Atribut | Keterangan |
| --- | --- |
| Task | TASK-003 — Verifikasi MariaDB 10.4.32, InnoDB, dan CHECK Constraint |
| Tanggal dan waktu | 11 Desember 2026, 12:36–12:39 WITA (UTC+8); pemeriksaan ulang 23:41 WITA (UTC+8); penanganan lanjutan 12 Desember 2026, 00:02 WITA (UTC+8) |
| Status | **BLOCKED** — database dan akun aplikasi tercipta, tetapi hak akses dan koneksi aplikasi belum dapat diverifikasi karena tabel privilege `mysql.db` korup |

### 10.1 Ringkasan Pemeriksaan

| No | Pemeriksaan | Perintah / Cara | Hasil aktual | Status |
| --- | --- | --- | --- | --- |
| 1 | Proses MariaDB saat pemeriksaan ulang | `Get-Process mysqld,mariadbd` | `mysqld`, PID 11432, aktif; jalur `C:\xampp\mysql\bin\mysqld.exe` | PASS |
| 2 | Layanan Windows MariaDB | `Get-CimInstance Win32_Service` | Tidak ada layanan MySQL/MariaDB terdaftar | INFO |
| 3 | Port 3306 saat mulai | `Get-NetTCPConnection -LocalPort 3306` | Tidak ada listener; server belum berjalan | INFO (kondisi awal) |
| 4 | Berkas server | `Test-Path` pada `mysqld.exe`, `mysql.exe`, `mysqladmin.exe`, `my.ini`, `data` | Semua berkas ada | PASS |
| 5 | Server dinyalakan untuk pengujian | `Start-Process mysqld.exe --defaults-file=... --standalone` | PID 11432 berjalan | PASS |
| 6 | Port MariaDB | `Get-NetTCPConnection`; `@@port` | Listening pada `[::]:3306`, PID 11432; `port` = 3306 | PASS |
| 7 | Koneksi TCP | `mysqladmin --protocol=TCP -h 127.0.0.1 ping` | `mysqld is alive`, exit code 0 | PASS |
| 8 | Versi server | `SELECT VERSION()` | `10.4.32-MariaDB` (mariadb.org binary distribution) | PASS |
| 9 | `innodb_version` | `SHOW VARIABLES LIKE 'innodb_version'` | `10.4.32` | PASS |
| 10 | Status InnoDB | `SHOW ENGINES` | `InnoDB` = `DEFAULT`, mendukung transaksi, row-level locking, foreign key, XA, savepoint | PASS |
| 11 | Storage engine default | `@@default_storage_engine` | `InnoDB` | PASS |
| 12 | Karakter set server | `@@character_set_server`, `@@collation_server` | `utf8mb4`, `utf8mb4_general_ci` | INFO (lihat 10.4) |
| 13 | Mode SQL | `@@sql_mode` | `NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION` | PASS |
| 14 | Isolasi transaksi | `@@tx_isolation` | `REPEATABLE-READ` | PASS |
| 15 | `innodb_lock_wait_timeout` | `@@innodb_lock_wait_timeout` | `50` (dapat diturunkan per sesi) | PASS |
| 16 | `innodb_flush_log_at_trx_commit` | variabel server | `1` (durabilitas penuh) | PASS |
| 17 | `innodb_strict_mode` | variabel server | `ON` | PASS |
| 18 | `innodb_file_per_table` | variabel server | `ON` | PASS |
| 19 | `lower_case_table_names` | variabel server | `1` (perilaku bawaan Windows) | INFO |
| 20 | Uji CHECK menolak data tidak valid | Tabel sementara + `CHECK (quota > 0)`, `INSERT (1, 0)` | `ERROR 4025 (23000): CONSTRAINT chk_task003_quota failed` | PASS |
| 21 | Uji CHECK menerima data valid | `INSERT (1, 5)` | 1 baris tersimpan, terbaca `id=1`, `quota=5` | PASS |
| 22 | Uji UNIQUE | Tabel sementara + `UNIQUE (code)`, dua nilai `A` | `ERROR 1062 (23000): Duplicate entry 'A'` | PASS |
| 23 | Uji rollback transaksi | `START TRANSACTION`, `INSERT`, `SELECT ... FOR UPDATE`, `ROLLBACK` | Jumlah baris 1 sebelum rollback, 0 sesudah rollback | PASS |
| 24 | Uji foreign key | Tabel probe permanen terisolasi pada database `test`, `ON DELETE RESTRICT`, lalu dibersihkan | Insert ke parent yang tidak ada ditolak `ERROR 1452`; delete parent yang dirujuk ditolak `ERROR 1451` | PASS |
| 25 | Database `campusevent` | `SHOW DATABASES LIKE 'campusevent'`; query `information_schema.SCHEMATA` | Ada; `utf8mb4` / `utf8mb4_unicode_ci`; 0 tabel aplikasi | PASS |
| 26 | User aplikasi | `SELECT User,Host FROM mysql.user WHERE User='campusevent_app'` | Ada untuk `localhost` dan `127.0.0.1`; password/grant belum dapat diset dan diverifikasi | BLOCKED |
| 27 | Kebersihan setelah pengujian | `SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='test'` | 0 tabel probe; tidak ada tabel aplikasi yang dibuat | PASS |

### 10.2 Konfigurasi MariaDB yang Terbaca

| Item | Nilai | Bukti |
| --- | --- | --- |
| Versi | `10.4.32-MariaDB` | `SELECT VERSION()` |
| Distribusi | mariadb.org binary distribution | `@@version_comment` |
| Lokasi server | `C:\xampp\mysql\bin\mysqld.exe` | `Get-Process` |
| Berkas konfigurasi | `C:\xampp\mysql\bin\my.ini` | pembacaan `my.ini` |
| Port | 3306 (`my.ini` baris 20 dan 29) | `@@port`; `Get-NetTCPConnection` |
| `datadir` | `C:/xampp/mysql/data` | `@@datadir`; `my.ini` baris 33 |
| `default_storage_engine` | `InnoDB` | `@@default_storage_engine` |
| `innodb_version` | `10.4.32` | `SHOW VARIABLES` |
| `innodb_data_file_path` | `ibdata1:10M:autoextend` | `my.ini` baris 139 |
| `innodb_buffer_pool_size` | 16 MB | `my.ini` baris 144 |
| `innodb_flush_log_at_trx_commit` | 1 | variabel server; `my.ini` baris 148 |
| `innodb_lock_wait_timeout` | 50 | `@@innodb_lock_wait_timeout`; `my.ini` baris 149 |
| `sql_mode` | `NO_ZERO_IN_DATE,NO_ZERO_DATE,NO_ENGINE_SUBSTITUTION` | `@@sql_mode`; `my.ini` baris 157 |
| `character_set_server` | `utf8mb4` | `@@character_set_server`; `my.ini` baris 160 |
| `collation_server` | `utf8mb4_general_ci` | `@@collation_server`; `my.ini` baris 161 |
| Isolasi default | `REPEATABLE-READ` | `@@tx_isolation` |
| `max_connections` | 151 | `@@max_connections` |

Keluaran `SHOW ENGINES` (ringkas):

```text
InnoDB    DEFAULT  Supports transactions, row-level locking, foreign keys and encryption for tables  YES YES YES
```

Catatan: MariaDB 10.4 **tidak** menyediakan `SKIP LOCKED`/`NOWAIT`; hal ini sudah sesuai dengan `ARCHITECTURE.md` §6.8 yang melarang penggunaannya. Pemeriksaan ini tidak menguji konkurensi multi-koneksi; pengujian tersebut termasuk TASK-067.

### 10.3 Uji CHECK Constraint dan Transaksi

Uji dilakukan memakai **tabel sementara** (`CREATE TEMPORARY TABLE`) di database `test` agar tidak meninggalkan objek permanen dan tidak mengubah skema final.

```sql
CREATE TEMPORARY TABLE test._task003_check_probe (
  id INT NOT NULL PRIMARY KEY,
  quota INT NOT NULL,
  CONSTRAINT chk_task003_quota CHECK (quota > 0)
) ENGINE=InnoDB;

INSERT INTO test._task003_check_probe (id, quota) VALUES (1, 0);
-- ERROR 4025 (23000): CONSTRAINT `chk_task003_quota` failed for `test`.`_task003_check_probe`

INSERT INTO test._task003_check_probe (id, quota) VALUES (1, 5);
-- Query OK, 1 row affected
```

Hasil: CHECK constraint **ditegakkan** oleh MariaDB 10.4.32 dan menolak data tidak valid dengan error 4025. Data valid diterima. UNIQUE juga menolak duplikat (error 1062).

Uji transaksi:

```sql
CREATE TEMPORARY TABLE test._task003_tx_probe (id INT NOT NULL PRIMARY KEY) ENGINE=InnoDB;
START TRANSACTION;
INSERT INTO test._task003_tx_probe (id) VALUES (1);
SELECT COUNT(*) AS before_rollback FROM test._task003_tx_probe;   -- 1
SELECT id FROM test._task003_tx_probe FOR UPDATE;                 -- id 1
ROLLBACK;
SELECT COUNT(*) AS after_rollback FROM test._task003_tx_probe;    -- 0
```

Hasil: `ROLLBACK` membatalkan insert dan `SELECT ... FOR UPDATE` dapat dijalankan. Karena hanya satu sesi, uji ini membuktikan transaksi dan perintah lock dapat dieksekusi, tetapi belum membuktikan perilaku antrean/blocking antar-sesi; itu bagian TASK-067.

Uji foreign key dilakukan pada dua tabel probe terisolasi di database `test`, dengan nama `_task003_fk_parent` dan `_task003_fk_child`, lalu dibersihkan setelah pengujian:

```text
CREATE TABLE test._task003_fk_parent (id INT NOT NULL PRIMARY KEY) ENGINE=InnoDB;
CREATE TABLE test._task003_fk_child (
  id INT NOT NULL PRIMARY KEY,
  parent_id INT NOT NULL,
  CONSTRAINT fk_task003_child_parent
    FOREIGN KEY (parent_id) REFERENCES test._task003_fk_parent(id)
    ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO test._task003_fk_child VALUES (2,99);
-- ERROR 1452 (23000): Cannot add or update a child row:
-- a foreign key constraint fails

DELETE FROM test._task003_fk_parent WHERE id=1;
-- ERROR 1451 (23000): Cannot delete or update a parent row:
-- a foreign key constraint fails
```

Hasil: foreign key ditegakkan untuk insert referensi invalid dan `ON DELETE RESTRICT` menolak penghapusan parent yang dirujuk. Kedua tabel probe sudah tidak ada setelah pengujian.

### 10.4 Temuan Konfigurasi

1. **Collation server bukan `utf8mb4_unicode_ci`.** `collation_server` bernilai `utf8mb4_general_ci`, sedangkan `RULES.md` §3.1 dan `ARCHITECTURE.md` §4.1 mewajibkan `utf8mb4_unicode_ci` untuk seluruh tabel. Collation `utf8mb4_unicode_ci` tersedia di server (diperiksa melalui `information_schema.COLLATIONS`), sehingga kewajiban tersebut dapat dipenuhi dengan menetapkan collation secara eksplisit pada migration/konfigurasi Laravel (`DB_COLLATION=utf8mb4_unicode_ci`). Tidak ada perubahan konfigurasi yang dilakukan pada TASK-003.
2. **`lower_case_table_names = 1`.** Perilaku bawaan Windows; nama tabel tidak peka huruf besar/kecil. Tidak bertentangan dengan rancangan, tetapi perlu konsistensi penamaan pada migration.
3. **`utf8mb4_general_ci` sebagai default** juga memengaruhi database baru bila `CHARACTER SET`/`COLLATE` tidak ditulis eksplisit saat `CREATE DATABASE`. Karena itu, perintah pembuatan database pada 10.6 sudah mencantumkan `COLLATE utf8mb4_unicode_ci`.
4. **`innodb_buffer_pool_size` hanya 16 MB.** Memadai untuk pengembangan lokal, tetapi pengujian performa pada TASK-066/TASK-067 perlu memperhitungkan nilai ini. Tidak diubah.
5. **MariaDB 10.4 sudah melewati masa pemeliharaan reguler** (tercatat juga di `ARCHITECTURE.md` §3.3). Tidak ada patch keamanan baru; risiko diterima untuk lingkungan lokal.
6. **Server dinyalakan manual.** Seperti Apache, MariaDB tidak berjalan saat pemeriksaan dimulai dan tidak terdaftar sebagai layanan Windows. Server dinyalakan melalui `mysqld.exe --defaults-file=... --standalone` dan tetap berjalan (PID 11432) saat laporan ini dibuat. Tidak ada konfigurasi yang diubah.

### 10.5 Kendala: Tabel Privilege `mysql.db` Korup

Pembuatan database dan akun aplikasi sudah dijalankan setelah persetujuan. Hasilnya:

```text
Database: campusevent
Charset: utf8mb4
Collation: utf8mb4_unicode_ci
Tabel aplikasi: 0
Akun: campusevent_app@localhost
Akun: campusevent_app@127.0.0.1
```

Namun saat menetapkan password baru dan grant, MariaDB menolak operasi dengan:

```text
ERROR 1034 (HY000): Index for table 'db' is corrupt; try to repair it
```

Pemeriksaan `CHECK TABLE mysql.db` mengonfirmasi kondisi berikut:

```text
mysql.db is marked as crashed
Wrong base information on indexpage at page: 1
Corrupt
```

Tidak ada perubahan konfigurasi MariaDB, repair, atau pemulihan privilege yang dilakukan. Password tidak ditulis ke chat atau dokumen. Grant `SELECT, INSERT, UPDATE, DELETE` belum dapat diset dengan aman dan koneksi memakai user aplikasi belum dapat diverifikasi. Karena itu kriteria ketiga belum terpenuhi dan TASK-003 tetap `BLOCKED`.

### 10.6 Perintah yang Dijalankan

```powershell
Get-Process mysqld,mariadbd
Get-CimInstance Win32_Service
Get-NetTCPConnection -State Listen -LocalPort 3306

C:\xampp\mysql\bin\mysqld.exe --defaults-file=C:\xampp\mysql\bin\my.ini --standalone
C:\xampp\mysql\bin\mysqladmin.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root ping

C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root -e "SELECT VERSION(), @@version_comment, @@port, @@datadir, @@default_storage_engine, @@sql_mode, @@character_set_server, @@collation_server;"
C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root -e "SHOW ENGINES; SHOW VARIABLES LIKE 'innodb_version'; SELECT @@tx_isolation, @@innodb_lock_wait_timeout, @@autocommit, @@max_connections;"
C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root -e "SHOW DATABASES; SELECT User, Host FROM mysql.user ORDER BY User, Host;"
C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root -e "SELECT COLLATION_NAME, IS_DEFAULT FROM information_schema.COLLATIONS WHERE COLLATION_NAME IN ('utf8mb4_unicode_ci','utf8mb4_general_ci'); SHOW VARIABLES LIKE 'innodb_strict_mode'; SHOW VARIABLES LIKE 'innodb_file_per_table'; SHOW VARIABLES LIKE 'lower_case_table_names';"

# Pemeriksaan ulang pada 11 Desember 2026, 23:41 WITA
C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root --table -e "CREATE TEMPORARY TABLE test._task003_check_bad (...) ENGINE=InnoDB; INSERT ... (1,0);"
C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root --table -e "CREATE TEMPORARY TABLE test._task003_check_probe (...) ENGINE=InnoDB; INSERT ... (1,5);"
C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root --table -e "CREATE TEMPORARY TABLE test._task003_unique_probe (...) ENGINE=InnoDB; INSERT ... 'A'; INSERT ... 'A';"
C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root --table -e "START TRANSACTION; INSERT INTO test._task003_tx_probe ...; SELECT ... FOR UPDATE; ROLLBACK;"
C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root --table -e "CREATE TABLE test._task003_fk_parent ...; CREATE TABLE test._task003_fk_child ...; INSERT invalid; DELETE parent; DROP TABLE probe;"
C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root --table -e "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='test' AND TABLE_NAME LIKE '_task003_%';"

# Pembuatan database dan akun aplikasi pada 12 Desember 2026
C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root --batch --raw -e "CREATE DATABASE IF NOT EXISTS campusevent CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; CREATE USER IF NOT EXISTS ...; ALTER USER ...; GRANT SELECT, INSERT, UPDATE, DELETE ON campusevent.* ...; FLUSH PRIVILEGES;"
C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root --table -e "SELECT DEFAULT_CHARACTER_SET_NAME,DEFAULT_COLLATION_NAME FROM information_schema.SCHEMATA WHERE SCHEMA_NAME='campusevent'; SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA='campusevent'; SELECT User,Host FROM mysql.user WHERE User='campusevent_app';"
C:\xampp\mysql\bin\mysql.exe --protocol=TCP -h 127.0.0.1 -P 3306 -u root --table -e "CHECK TABLE mysql.db;"
```

### 10.7 Kriteria Selesai TASK-003

| Kriteria selesai TASK-003 | Bukti | Status |
| --- | --- | --- |
| Versi server terbaca 10.4.32 dan InnoDB aktif | `10.4.32-MariaDB`; `innodb_version` 10.4.32; `InnoDB` = `DEFAULT` | PASS |
| Uji CHECK constraint menolak data tidak valid | `ERROR 4025` pada `INSERT (1, 0)`; data valid diterima | PASS |
| Uji UNIQUE, transaksi/rollback, `FOR UPDATE`, dan foreign key | Duplicate ditolak `ERROR 1062`; rollback membatalkan insert; insert FK invalid ditolak `ERROR 1452`; delete RESTRICT ditolak `ERROR 1451` | PASS |
| Database `campusevent` dan user aplikasi dapat diakses dengan hak yang diperlukan | Database ada, 0 tabel aplikasi, akun ada untuk `localhost` dan `127.0.0.1`; password/grant belum diverifikasi karena `mysql.db` korup | BLOCKED |

**Hasil:** database dan akun user tercipta, tetapi hak akses dan koneksi aplikasi belum benar-benar diverifikasi. TASK-003 tetap `BLOCKED`, bukan `DONE`.

**Yang diperlukan untuk melanjutkan:** keputusan untuk memperbaiki/merestorasi tabel privilege MariaDB atau penanganan kendala pada tahap operasi database terpisah. Tidak ada repair yang dijalankan pada TASK-003.

**Belum termasuk TASK-003:** uji konkurensi multi-sesi, migration Laravel, dan pengujian performa; semuanya termasuk task implementasi/pengujian berikutnya.

---

## 11. Verifikasi Konsistensi WITA (TASK-005)

| Atribut | Keterangan |
| --- | --- |
| Task | TASK-005 — Verifikasi Konsistensi WITA (UTC+8) |
| Tanggal pemeriksaan | 12 Desember 2026, 02:42 WITA (UTC+8) |
| Status bukti saat ini | Sebagian terverifikasi; pengujian Laravel aktif belum tersedia |

### 11.1 Pemeriksaan Windows

| Pemeriksaan | Hasil aktual | Status |
| --- | --- | --- |
| Zona waktu Windows | `Singapore Standard Time` | PASS |
| Offset Windows | `UTC+08:00` / `+08:00` | PASS |

Hasil waktu Windows pada pemeriksaan:

```text
Singapore Standard Time
UTC+08:00
2026-12-12 02:42:39 +08:00
```

### 11.2 Pemeriksaan PHP CLI 8.5.5

PHP CLI yang aktif pada `PATH` adalah:

```text
C:\xampp\htdocs\php-8.5.5-Win32-vs17-x64\php.exe
```

`php --ini` menunjukkan bahwa PHP memuat:

```text
C:\xampp\htdocs\php-8.5.5-Win32-vs17-x64\php.ini
```

Pengaturan aktual pada `[Date]` adalah:

```ini
date.timezone = Asia/Makassar
```

Hasil pemeriksaan runtime:

```text
timezone=Asia/Makassar
ini=Asia/Makassar
now=2026-12-12 02:42:38 +08:00
```

PHP CLI 8.5.5 karena itu terbukti menggunakan **UTC+8**.

### 11.3 Pemeriksaan MariaDB

Perintah yang dijalankan:

```sql
SELECT NOW() AS server_now,
       UTC_TIMESTAMP() AS utc_now,
       TIMEDIFF(NOW(), UTC_TIMESTAMP()) AS utc_offset,
       @@session.time_zone AS session_tz,
       @@global.time_zone AS global_tz;
```

Hasil aktual:

```text
server_now   = 2026-12-12 02:42:37
utc_now      = 2026-12-11 18:42:37
utc_offset   = 08:00:00
session_tz   = SYSTEM
global_tz    = SYSTEM
```

Karena `TIMEDIFF(NOW(), UTC_TIMESTAMP())` menghasilkan `08:00:00`, koneksi dan variabel server MariaDB terbukti mempresentasikan waktu pada **UTC+8**. MariaDB memakai `SYSTEM` untuk session dan global timezone.

### 11.4 Rancangan Laravel

Rancangan proyek menetapkan konfigurasi berikut untuk tahap Laravel:

```text
APP_TIMEZONE=Asia/Makassar
```

Konfigurasi ini harus diterapkan pada aplikasi Laravel dan koneksi database pada TASK-011. Nilai tersebut belum berarti bahwa konfigurasi Laravel aktif pada saat pemeriksaan ini.

Backend Laravel belum tersedia pada workspace:

- Tidak ada `backend/artisan`.
- Tidak ada `backend/.env`.
- Tidak ada `backend/composer.json`.
- Tidak ada proses pengujian Laravel yang dapat dijalankan.

Karena itu, pengujian runtime `APP_TIMEZONE` Laravel, `php artisan about`, dan offset koneksi Laravel–MariaDB **belum diuji**. Hasil tersebut tidak diklaim pada laporan ini.

### 11.5 Kriteria Selesai TASK-005

| Kriteria selesai TASK-005 | Bukti | Status |
| --- | --- | --- |
| Selisih waktu PHP dan MariaDB terhadap UTC+8 terbukti nol | Windows UTC+8; PHP `Asia/Makassar` menghasilkan `+08:00`; MariaDB `TIMEDIFF` menghasilkan `08:00:00` | PASS |
| Konfigurasi timezone Laravel dan koneksi database tercatat | Rancangan mencatat `APP_TIMEZONE=Asia/Makassar`; backend aktif belum tersedia | SEBAGIAN |
| Tidak ada rencana penggunaan `+07:00` atau zona lain | Dokumentasi hanya menyebutkan WITA `Asia/Makassar`/UTC+8 | PASS |

**Kesimpulan:** bukti sistem Windows, PHP CLI, dan MariaDB UTC+8 sudah dicatat. Pengujian Laravel aktif belum dapat dilakukan sampai backend dan `.env` tersedia pada task implementasi berikutnya. TASK-005 tidak ditandai DONE pada dokumen ini melalui perubahan saat ini; status final tetap harus diputuskan berdasarkan TASKS.md.
