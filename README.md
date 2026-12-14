# CampusEvent

CampusEvent adalah aplikasi pengelolaan event dan tiket kampus berbasis Laravel 13 REST API dengan antarmuka Blade, Tailwind CSS, dan JavaScript Vanilla. Sistem mendukung pendaftaran mahasiswa, tiket digital QR 64 karakter, check-in panitia, pengelolaan event admin, serta simulasi pencegahan overselling.

## Fitur yang tersedia

### Mahasiswa
- Registrasi akun dengan NIM, nama, dan password.
- Login dengan NIM.
- Melihat katalog dan detail event.
- Melihat kuota serta status event.
- Mendaftar event dengan validasi kuota, status, waktu, dan duplikasi pendaftaran.
- Melihat riwayat pendaftaran dan tiket.
- Membuka tiket digital dengan QR Code dari token asli.
- Menyalin kode tiket dari halaman tiket.

### Admin
- Login dengan username.
- Membuat, mengedit, membatalkan, dan menghapus event sesuai aturan yang tersedia.
- Event tanpa pendaftaran dapat di-soft-delete.
- Event yang memiliki pendaftaran harus dibatalkan, bukan dihapus permanen.
- Melihat daftar peserta seluruh event.
- Menugaskan dan mencabut panitia.
- Melakukan check-in pada semua event.
- Menjalankan demonstrasi overselling dengan fixture terpisah dan cleanup berbasis Run ID.

### Panitia
- Login dengan username.
- Melihat hanya event yang ditugaskan.
- Melihat daftar peserta event yang ditugaskan.
- Memeriksa token QR sebelum konfirmasi.
- Melakukan check-in pada event yang ditugaskan.
- Token tidak dapat dipakai dua kali.

## Stack

| Lapisan | Teknologi |
| --- | --- |
| Backend | Laravel 13, PHP 8.3+ / PHP 8.5.5 pada lingkungan XAMPP |
| Autentikasi | Laravel Sanctum |
| Database | MariaDB 10.4.32 / SQLite untuk pengujian |
| Frontend | Blade, Tailwind CSS v4, Vite, JavaScript Vanilla |
| QR | Paket `qrcode` untuk rendering QR dari `qr_token` database |
| Waktu | `Asia/Makassar` (WITA, UTC+8) |

## Struktur

```text
CampusEventt/
├── backend/
│   ├── app/
│   ├── database/
│   ├── resources/
│   ├── routes/
│   └── tests/
├── frontend/
├── docs/
├── ARCHITECTURE.md
├── REQUIREMENTS.md
├── RULES.md
└── TASKS.md
```

## Instalasi cepat

Untuk instalasi lokal XAMPP, ikuti [docs/installation.md](docs/installation.md).

Ringkasan:

```powershell
Set-Location C:\xampp1\htdocs\CampusEventt\backend
composer install
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
}
npm ci
npm run build
php artisan test
```

Konfigurasi database dan migrasi hanya boleh dijalankan setelah pemeriksaan `.env`. Jangan menjalankan `migrate:fresh` atau menghapus database produksi.

## Pengujian

```powershell
Set-Location C:\xampp1\htdocs\CampusEventt\backend
php artisan test
npm run build
node --check resources/js/app.js
```

Pengujian fitur menggunakan SQLite in-memory seperti yang dikonfigurasi pada `phpunit.xml`. Perintah test suite saat ini mencakup 31 test dan 271 assertion pada environment lokal; hasil CI tetap perlu diperiksa pada setiap perubahan.

## Dokumentasi

- [Arsitektur](ARCHITECTURE.md)
- [Aturan proyek](RULES.md)
- [Rencana dan status tugas](TASKS.md)
- [Panduan instalasi XAMPP](docs/installation.md)
- [Lingkungan XAMPP](docs/environment.md)
- [Simulasi concurrency](docs/concurrency-demo.md)

## Repository

- Repository GitHub: https://github.com/firdayrl/Vibe-Coding
- Branch utama: `main`
