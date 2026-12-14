# Instalasi CampusEvent dengan XAMPP

Dokumen ini menjelaskan instalasi lokal proyek pada Windows XAMPP. Lokasi referensi proyek adalah `C:\xampp1\htdocs\CampusEventt`.

## Prasyarat

- Windows.
- XAMPP 1 dengan Apache dan MariaDB.
- PHP minimal 8.3; lingkungan pengembangan dapat memakai PHP 8.5.5 terpisah.
- Composer.
- Node.js dan npm.
- Database MySQL/MariaDB `campusevent` yang sudah diverifikasi.

Jangan memakai `migrate:fresh`, `db:wipe`, atau perintah reset pada database yang berisi data peserta.

## 1. Masuk ke direktori backend

```powershell
Set-Location C:\xampp1\htdocs\CampusEventt\backend
```

Pastikan perintah `php` yang aktif memiliki PHP 8.3 atau lebih baru:

```powershell
php -v
php -m
```

Ekstensi Laravel yang diperlukan minimal meliputi `ctype`, `filter`, `hash`, `mbstring`, `openssl`, `session`, `tokenizer`, dan `pdo_mysql`.

## 2. Pasang PHP dependency

```powershell
composer install
```

Jangan jalankan `composer create-project` atau menginstal ulang Laravel. Gunakan lockfile yang sudah ada.

## 3. Siapkan environment lokal

Salin contoh environment:

```powershell
if (-not (Test-Path .env)) {
    Copy-Item .env.example .env
    php artisan key:generate
} else {
    Write-Output ".env sudah ada dan tidak ditimpa."
}
```

Isi `.env` hanya di mesin lokal dan jangan mengunggahnya ke Git. Pastikan minimal memiliki:

```dotenv
APP_NAME=CampusEvent
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost
APP_TIMEZONE=Asia/Makassar

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=campusevent
DB_USERNAME=<user_lokal>
DB_PASSWORD=<password_lokal>

SANCTUM_EXPIRATION=480
```

Konfigurasi Apache dan database tidak perlu diubah untuk sekadar menjalankan build atau pengujian.

## 4. Verifikasi koneksi database

```powershell
php artisan about
php artisan migrate:status
```

Gunakan kredensial database yang sah. Jangan menjalankan migration apabila status dan perubahan skema belum diperiksa.

Untuk instalasi database lokal baru yang memang belum memiliki tabel, jalankan migration hanya setelah memeriksa koneksi dan target database:

```powershell
php artisan migrate
```

Seeder default dapat membuat akun admin demonstrasi; baca `backend/database/seeders/DatabaseSeeder.php` sebelum menjalankannya dan jangan jalankan pada database produksi. Pada proyek yang sudah berjalan dan migration telah sukses, jangan ulangi perubahan skema atau menjalankan perintah reset.

## 5. Pasang dan build frontend

```powershell
npm ci
npm run build
```

Build menghasilkan aset Vite di `backend/public/build`. Berkas ini generated dan tidak perlu diambil langsung dari source control.

Untuk memvalidasi target build Tailwind CLI terpisah di root (bukan runtime Blade):

```powershell
Set-Location C:\xampp1\htdocs\CampusEventt
npm ci
npm run build
```

## 6. Jalankan aplikasi melalui Apache

Pastikan Apache menyajikan `C:\xampp1\htdocs\CampusEventt\backend\public` sebagai document root VirtualHost atau melalui struktur folder yang mengarah ke folder tersebut.

Contoh rute pengujian:

- Landing: `http://localhost/CampusEventt/backend/public/`
- Katalog: `http://localhost/CampusEventt/backend/public/events`
- Login: `http://localhost/CampusEventt/backend/public/login`
- API: `http://localhost/CampusEventt/backend/public/api/v1/events`

Aktifkan `mod_rewrite` dan `AllowOverride` hanya jika VirtualHost belum melayani route Blade dan API dengan benar.

Apache harus memakai PHP yang memenuhi minimum Laravel. Jangan mengganti versi PHP atau Apache tanpa verifikasi environment dan tanpa persetujuan.

## 7. Pengujian

```powershell
Set-Location C:\xampp1\htdocs\CampusEventt\backend
php artisan test
php -l app\Http\Controllers\Api\EventController.php
node --check resources/js/app.js
npm run build
```

Pengujian Laravel menggunakan SQLite in-memory melalui `phpunit.xml`, sehingga tidak mengubah database MariaDB aplikasi.

## 8. Masalah umum

### Login atau API menerima 401
- Pastikan `sessionStorage` browser berisi token Sanctum yang masih valid.
- Token berlaku maksimal 480 menit.
- Periksa bahwa API menggunakan Bearer token pada endpoint terlindungi.

### Apache menjalankan PHP lama
- Pastikan Apache memakai modul dan binary PHP 8.3+.
- Tidak perlu mengubah project; perbaiki konfigurasi runtime XAMPP.

### Koneksi database gagal
- Pastikan MariaDB berjalan pada port 3306.
- Cek `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD`.
- Jangan menulis password nyata ke `.env.example` atau commit.

### Waktu bergeser
- Pastikan `APP_TIMEZONE=Asia/Makassar`.
- Kirim `datetime-local` sebagai waktu lokal WITA tanpa `toISOString()`.
- `DATETIME` database menyimpan waktu dinding WITA tanpa nama zona.
