# CampusEvent — Dokumen Kebutuhan Perangkat Lunak (SRS)

**Sistem Pendaftaran Event dan Tiket Kampus**

| Atribut | Keterangan |
| --- | --- |
| Nama Proyek | CampusEvent |
| Jenis Dokumen | Software Requirements Specification (SRS) |
| Mata Kuliah | Rekayasa Perangkat Lunak |
| Pendekatan | Requirement Engineering dan Vibe Coding |
| Versi Dokumen | 1.1 |
| Status | Disetujui; disinkronkan dengan keputusan Q-01 s.d. Q-22 |
| Tanggal | 11 Desember 2026 |

---

## 1. Pendahuluan

### 1.1 Tujuan Dokumen

Dokumen ini mendefinisikan kebutuhan perangkat lunak CampusEvent secara terstruktur dan dapat diverifikasi. Dokumen ini menjadi acuan bersama bagi seluruh pemangku kepentingan — mahasiswa sebagai pengguna, admin dan panitia sebagai pengelola, serta tim pengembang — dalam merancang, mengimplementasikan, dan menguji sistem.

### 1.2 Ruang Lingkup Produk

CampusEvent adalah aplikasi berbasis web untuk pendaftaran event kampus dan pengelolaan e-ticket. Sistem memungkinkan mahasiswa menemukan event, mendaftar secara mandiri, dan memperoleh e-ticket berisi QR Code. Admin mengelola data event beserta kuotanya, menugaskan panitia per event, dan dapat memvalidasi QR Code peserta. Panitia memvalidasi QR Code peserta hanya pada event yang ditugaskan kepadanya.

Ruang lingkup dokumen ini mencakup kebutuhan fungsional, aturan bisnis, kebutuhan non-fungsional, dan kriteria penerimaan untuk **Minimum Viable Product (MVP)**. Kebutuhan di luar MVP dijelaskan pada Bagian 10.

### 1.3 Definisi dan Singkatan

| Istilah | Definisi |
| --- | --- |
| SRS | Software Requirements Specification, dokumen spesifikasi kebutuhan perangkat lunak. |
| MVP | Minimum Viable Product, versi produk paling minimal yang tetap bernilai bagi pengguna. |
| NIM | Nomor Induk Mahasiswa, identitas unik mahasiswa. |
| E-ticket | Tiket elektronik yang diterbitkan setelah pendaftaran berhasil dan memuat QR Code. |
| QR Code | Kode dua dimensi yang merepresentasikan token unik sebuah e-ticket. |
| Check-in | Proses validasi kehadiran peserta di lokasi event dengan memindai QR Code. |
| Overselling | Kondisi ketika jumlah pendaftaran berhasil melebihi kuota event. |
| ACID | Atomicity, Consistency, Isolation, Durability — properti transaksi basis data. |
| NFR | Kebutuhan Non-Fungsional (Non-Functional Requirement). |

### 1.4 Referensi

1. Materi kuliah Rekayasa Perangkat Lunak mengenai Requirement Engineering.
2. Dokumentasi resmi Laravel, MariaDB, dan Tailwind CSS.
3. Prinsip desain REST dan properti transaksi ACID.

---

## 2. Identitas dan Teknologi Proyek

### 2.1 Identitas

| Atribut | Nilai |
| --- | --- |
| Nama Sistem | CampusEvent |
| Tujuan | Sistem pendaftaran event kampus dan pengelolaan e-ticket |
| Pengguna Utama | Mahasiswa, Admin, Panitia |

### 2.2 Teknologi

| Lapisan | Teknologi | Keterangan |
| --- | --- | --- |
| Presentasi (Frontend) | HTML5, Tailwind CSS v4, Vanilla JavaScript | Antarmuka pengguna berbasis browser tanpa framework JavaScript; CSS dibangun dengan Tailwind v4 CLI. |
| Logika Bisnis (Backend) | Laravel 13 REST API (PHP 8.5.5) | Menyediakan endpoint REST dan menangani seluruh logika bisnis serta validasi. |
| Data (Database) | MariaDB 10.4.32 melalui XAMPP | Penyimpanan data persisten. |
| Arsitektur | Three-Tier Architecture | Pemisahan lapisan presentasi, logika bisnis, dan data. |
| Komunikasi | REST API dengan format JSON | Frontend dan backend berkomunikasi melalui HTTP dengan payload JSON. |

### 2.3 Karakteristik Arsitektur

1. Frontend tidak mengakses basis data secara langsung; seluruh akses data dilakukan melalui REST API.
2. Backend menjadi satu-satunya pihak yang berwenang menegakkan aturan bisnis, validasi, dan otorisasi.
3. Setiap respons API menggunakan format JSON yang konsisten, termasuk struktur pesan kesalahan.
4. Autentikasi menggunakan token; frontend menyertakan token pada setiap permintaan yang dilindungi.
5. Token autentikasi berlaku selama 8 jam sejak diterbitkan dan disimpan di `sessionStorage` pada peramban.
6. Seluruh pencatatan dan tampilan waktu menggunakan zona waktu **WITA (Asia/Makassar, UTC+8)**.
7. Tailwind CSS v4 dibangun melalui CLI lokal; CDN tidak digunakan.

---

## 3. Aktor Sistem dan Hak Akses

### 3.1 Daftar Aktor

| Aktor | Deskripsi |
| --- | --- |
| Mahasiswa | Pengguna yang membuat akun, melihat event, mendaftar, dan mengakses e-ticket. |
| Admin | Pengguna yang mengelola data event dan kuota, menugaskan panitia per event, serta dapat melakukan check-in pada seluruh event. |
| Panitia | Pengguna yang ditugaskan pada event tertentu untuk melihat daftar peserta dan melakukan check-in menggunakan QR Code. |

### 3.2 Matriks Hak Akses

| Kemampuan | Mahasiswa | Admin | Panitia |
| --- | --- | --- | --- |
| Registrasi akun mahasiswa | Ya | Tidak | Tidak |
| Login | Ya | Ya | Ya |
| Melihat daftar dan detail event | Ya | Ya | Ya |
| Mendaftar event | Ya | Tidak | Tidak |
| Melihat e-ticket milik sendiri | Ya | Tidak | Tidak |
| Melihat daftar peserta event | Tidak | Ya (semua event) | Ya (event yang ditugaskan) |
| Melakukan check-in QR Code | Tidak | Ya (semua event) | Ya (event yang ditugaskan) |
| Membuat, mengubah, menghapus, dan membatalkan event | Tidak | Ya | Tidak |
| Mengatur kuota event | Tidak | Ya | Tidak |
| Menugaskan dan mencabut panitia pada event | Tidak | Ya | Tidak |

### 3.3 Ketentuan Otorisasi

1. Setiap endpoint yang dilindungi wajib memverifikasi identitas pengguna dan perannya.
2. Mahasiswa hanya dapat mengakses data miliknya sendiri, termasuk e-ticket.
3. Admin dan panitia tidak dapat mengakses fungsi yang bukan hak perannya.
4. Percobaan akses tanpa hak harus ditolak dengan pesan kesalahan yang tidak membocorkan informasi sensitif.
5. Admin dapat melakukan check-in pada seluruh event; panitia hanya pada event yang ditugaskan kepadanya.
6. Penugasan panitia per event ditetapkan oleh admin dan disimpan sebagai data otorisasi yang diperiksa di backend.

---

## 4. Kebutuhan Fungsional

Kebutuhan fungsional diberi pengenal `FR-xx` agar dapat ditelusuri pada tahap desain dan pengujian.

### 4.1 Registrasi dan Autentikasi

| ID | Kebutuhan |
| --- | --- |
| FR-01 | Sistem menyediakan formulir registrasi bagi mahasiswa dengan data minimal NIM, nama, dan password. |
| FR-02 | Sistem wajib memastikan NIM bersifat unik; registrasi dengan NIM yang sudah terdaftar harus ditolak. |
| FR-03 | Sistem wajib memvalidasi format dan kelengkapan data registrasi sebelum menyimpan akun. |
| FR-04 | Sistem menyediakan fitur login menggunakan NIM dan password untuk mahasiswa, serta username dan password untuk admin dan panitia. |
| FR-05 | Sistem menolak login apabila identitas tidak ditemukan atau password tidak sesuai, tanpa mengungkapkan bagian mana yang salah. |
| FR-06 | Sistem menerbitkan token autentikasi setelah login berhasil dan menggunakannya untuk mengakses endpoint yang dilindungi. Token berlaku selama 8 jam sejak diterbitkan. |
| FR-07 | Pengguna dapat mengakhiri sesi melalui fitur logout, dan token yang digunakan tidak lagi berlaku. |

### 4.2 Penjelajahan Event

| ID | Kebutuhan |
| --- | --- |
| FR-08 | Sistem menampilkan daftar event yang tersedia beserta informasi ringkas: nama, penyelenggara, tanggal, lokasi, dan status kuota. |
| FR-09 | Sistem menampilkan halaman detail event yang memuat deskripsi, jadwal, lokasi, kuota, dan sisa kuota. |
| FR-10 | Sistem menandai event sebagai "Kuota Penuh" apabila sisa kuota bernilai nol. |
| FR-11 | Sistem menandai event sebagai "Tidak Aktif" apabila event telah berakhir, dan sebagai "Dibatalkan" apabila event dibatalkan. Event yang dibatalkan tetap ditampilkan pada katalog publik dengan label "Dibatalkan". |

### 4.3 Pendaftaran Event

| ID | Kebutuhan |
| --- | --- |
| FR-12 | Mahasiswa yang telah login dapat mendaftar pada event yang aktif, belum dimulai, dan masih memiliki sisa kuota. |
| FR-13 | Pendaftaran langsung dinyatakan berhasil apabila kuota tersedia, tanpa memerlukan persetujuan admin. |
| FR-14 | Sistem menolak pendaftaran apabila kuota event telah habis. |
| FR-15 | Sistem menolak pendaftaran duplikat apabila mahasiswa yang sama telah memiliki pendaftaran aktif pada event yang sama. |
| FR-16 | Sistem menolak pendaftaran apabila event tidak aktif, telah dibatalkan, telah dihapus, atau `starts_at` telah tercapai. |
| FR-17 | Setelah pendaftaran berhasil, sistem mengurangi sisa kuota secara atomik dan menerbitkan e-ticket. |
| FR-18 | Mahasiswa tidak dapat membatalkan pendaftaran yang telah berhasil. |
| FR-19 | Sistem menampilkan riwayat pendaftaran milik mahasiswa beserta status masing-masing. |

### 4.4 E-ticket dan QR Code

| ID | Kebutuhan |
| --- | --- |
| FR-20 | Sistem menerbitkan tepat satu e-ticket untuk setiap pendaftaran yang berhasil. |
| FR-21 | Setiap e-ticket memiliki QR Code yang memuat token unik dan tidak dapat ditebak. |
| FR-22 | E-ticket hanya dapat dilihat oleh mahasiswa pemiliknya. |
| FR-23 | E-ticket menampilkan informasi event, identitas peserta, status tiket, dan QR Code. |
| FR-24 | Status e-ticket minimal mencakup "Aktif" dan "Sudah Check-in". E-ticket pada event yang dibatalkan atau dihapus ditandai "Tidak Berlaku" tanpa menghapus riwayat pendaftaran dan check-in. |

### 4.5 Check-in oleh Admin dan Panitia

| ID | Kebutuhan |
| --- | --- |
| FR-25 | Admin dan panitia yang ditugaskan dapat memindai atau memasukkan token QR Code peserta untuk melakukan validasi. |
| FR-26 | Sistem memverifikasi bahwa QR Code valid, terkait dengan event yang dikelola, berstatus aktif, dan waktu check-in berada dalam jendela yang diizinkan, yaitu mulai 1 jam sebelum `starts_at` sampai dengan `ends_at`. |
| FR-27 | Sistem menolak check-in apabila QR Code telah digunakan sebelumnya. |
| FR-28 | Sistem menolak check-in apabila QR Code tidak valid, bukan milik event yang bersangkutan, atau dilakukan oleh petugas yang tidak berhak. |
| FR-29 | Setelah check-in berhasil, sistem mengubah status tiket menjadi "Sudah Check-in" dan mencatat waktu check-in. |
| FR-30 | Admin dan panitia yang ditugaskan dapat melihat daftar peserta event beserta status kehadirannya. |

### 4.6 Pengelolaan Event oleh Admin

| ID | Kebutuhan |
| --- | --- |
| FR-31 | Admin dapat membuat event baru dengan data minimal nama, deskripsi, tanggal, lokasi, dan kuota. |
| FR-32 | Admin dapat mengubah data event yang belum berakhir, termasuk membatalkannya. Pembatalan mencatat waktu pembatalan (`cancelled_at`) dan admin yang membatalkan (`cancelled_by`). |
| FR-33 | Admin dapat menghapus event. Penghapusan event yang telah memiliki pendaftaran harus ditangani secara aman sesuai aturan bisnis; riwayat pendaftaran dan e-ticket tidak boleh hilang. |
| FR-34 | Admin dapat mengatur dan mengubah kuota event dengan ketentuan kuota tidak boleh lebih kecil dari jumlah pendaftaran yang sudah berhasil. |
| FR-35 | Sistem memvalidasi seluruh input pengelolaan event di backend dan menolak data yang tidak valid. |
| FR-36 | Admin dapat menugaskan satu atau lebih panitia pada suatu event dan mencabut penugasannya. |
| FR-37 | Sistem membatasi akses panitia terhadap daftar peserta dan check-in hanya pada event tempat panitia tersebut ditugaskan. |

---

## 5. Aturan Bisnis

| ID | Aturan |
| --- | --- |
| BR-01 | NIM bersifat unik dan menjadi identitas login mahasiswa. |
| BR-02 | Setiap event hanya memiliki satu jenis tiket dan satu kuota. |
| BR-03 | Seluruh event dalam MVP bersifat gratis; tidak ada proses pembayaran. |
| BR-04 | Satu mahasiswa hanya boleh memiliki satu pendaftaran aktif pada satu event yang sama. |
| BR-05 | Pendaftaran bersifat final: tidak ada pembatalan setelah pendaftaran berhasil. |
| BR-06 | E-ticket diterbitkan hanya setelah pendaftaran berhasil dan bersifat unik per pendaftaran. |
| BR-07 | Satu QR Code hanya dapat digunakan untuk satu kali check-in. |
| BR-08 | Kuota event tidak boleh bernilai negatif dan tidak boleh terlampaui. |
| BR-09 | Jumlah pendaftaran berhasil tidak boleh melebihi kuota event pada kondisi apa pun. |
| BR-10 | Admin tidak dapat menetapkan kuota lebih kecil daripada jumlah pendaftaran yang sudah berhasil. |
| BR-11 | Hak akses ditentukan oleh peran pengguna dan ditegakkan di backend. |
| BR-12 | Data yang telah dihapus tidak boleh menyebabkan inkonsistensi pada data pendaftaran dan e-ticket. |
| BR-13 | Hak check-in dimiliki admin untuk seluruh event dan panitia hanya untuk event yang ditugaskan. |
| BR-14 | Pembatalan event mencatat waktu dan aktor pembatalan; event yang dibatalkan tetap tampil di katalog publik dengan label "Dibatalkan". |
| BR-15 | Pendaftaran ditutup ketika kuota habis atau `starts_at` tercapai. |
| BR-16 | Check-in hanya dibuka mulai 1 jam sebelum `starts_at` sampai dengan `ends_at`. |
| BR-17 | Token autentikasi berlaku maksimal 8 jam sejak diterbitkan. |
| BR-18 | Penugasan panitia bersifat per event dan wajib diperiksa di backend sebelum akses diberikan. |

---

## 6. Hard Problem: Pencegahan Overselling

### 6.1 Pernyataan Masalah

Pendaftaran event bersifat kompetitif: banyak mahasiswa dapat mengirim permintaan pendaftaran pada waktu yang hampir bersamaan. Tanpa penanganan konkurensi yang benar, dua permintaan atau lebih dapat membaca sisa kuota yang sama dan sama-sama berhasil, sehingga jumlah pendaftaran melebihi kuota. Kebutuhan ini merupakan **kebutuhan paling penting** dalam proyek dan wajib dipenuhi sebelum MVP dinyatakan selesai.

### 6.2 Skenario Pengujian Wajib

1. Disediakan satu event dengan kuota **5 tiket**.
2. Sebanyak **100 mahasiswa** mengirim permintaan pendaftaran secara hampir bersamaan.
3. Sistem **hanya boleh** menghasilkan maksimal **5 pendaftaran berhasil**.
4. Sisa kuota akhir harus **0**, tidak boleh negatif.
5. Tidak boleh terdapat dua pendaftaran aktif untuk mahasiswa yang sama pada event yang sama.
6. Setiap pendaftaran yang berhasil harus memperoleh tepat satu e-ticket dengan QR Code unik.
7. Permintaan yang ditolak harus menerima respons kesalahan yang jelas dan tidak meninggalkan data parsial.
8. Pendaftaran yang dikirim setelah `starts_at` tercapai harus ditolak meskipun kuota masih tersedia.

### 6.3 Ketentuan Teknis Wajib

| ID | Ketentuan |
| --- | --- |
| HP-01 | Proses pendaftaran wajib dibungkus dalam **transaksi basis data**. |
| HP-02 | Pemeriksaan sisa kuota dan pengurangan kuota wajib dilakukan dalam transaksi yang sama. |
| HP-03 | Sistem wajib menggunakan mekanisme **locking** yang tepat (misalnya row-level locking) untuk mencegah pembacaan kuota yang usang. |
| HP-04 | Penerbitan e-ticket dan QR Code wajib berada dalam transaksi yang sama dengan pendaftaran. |
| HP-05 | Apabila salah satu langkah gagal, seluruh perubahan data wajib di-**rollback**. |
| HP-06 | Konsistensi data wajib dijaga sesuai prinsip **ACID**. |
| HP-07 | Basis data wajib memiliki batasan (constraint) yang mendukung keunikan NIM dan pencegahan pendaftaran ganda. |

### 6.4 Kriteria Penerimaan Hard Problem

| ID | Kriteria | Metode Verifikasi |
| --- | --- | --- |
| AC-HP-01 | Jumlah pendaftaran berhasil ≤ kuota pada seluruh skenario uji konkuren. | Uji beban dengan 100 permintaan paralel. |
| AC-HP-02 | Sisa kuota tidak pernah bernilai negatif. | Pemeriksaan data setelah uji. |
| AC-HP-03 | Tidak ada pendaftaran ganda untuk mahasiswa dan event yang sama. | Pemeriksaan constraint dan query duplikasi. |
| AC-HP-04 | Jumlah e-ticket sama dengan jumlah pendaftaran berhasil. | Pencocokan jumlah record. |
| AC-HP-05 | Tidak ada data parsial setelah kegagalan. | Uji simulasi kegagalan dan pemeriksaan rollback. |
| AC-HP-06 | Seluruh transaksi mematuhi ACID. | Tinjauan kode dan pengujian integritas. |

---

## 7. Kebutuhan Non-Fungsional

| ID | Kategori | Kebutuhan |
| --- | --- | --- |
| NFR-01 | Keamanan Autentikasi | Sistem wajib mengautentikasi pengguna sebelum mengakses endpoint yang dilindungi dan membatasi masa berlaku token autentikasi maksimal 8 jam. |
| NFR-02 | Keamanan Password | Password wajib disimpan menggunakan fungsi hashing yang kuat (misalnya bcrypt atau Argon2); password tidak boleh disimpan dalam bentuk teks biasa. |
| NFR-03 | Otorisasi | Sistem wajib menerapkan kontrol akses berbasis peran pada setiap endpoint, termasuk pembatasan panitia pada event yang ditugaskan. |
| NFR-04 | Pencegahan Akses Tanpa Izin | Permintaan tanpa token yang sah atau dengan peran yang tidak sesuai wajib ditolak dengan status kesalahan yang tepat. |
| NFR-05 | Validasi Input | Seluruh input wajib divalidasi di backend, termasuk tipe data, panjang, format, dan kelengkapan. |
| NFR-06 | Integritas Data | Basis data wajib menerapkan constraint, foreign key, dan transaksi untuk menjaga integritas data. |
| NFR-07 | Konsistensi Data | Sistem wajib menjaga konsistensi data pada seluruh operasi yang melibatkan lebih dari satu tabel. |
| NFR-08 | Kinerja | Pada lingkungan lokal XAMPP, sistem wajib memenuhi target waktu respons berikut: (a) membaca daftar/detail event p95 ≤ 1.000 ms; (b) pendaftaran (transaksi dan locking) p95 ≤ 2.000 ms dan p99 ≤ 5.000 ms; (c) check-in QR Code p95 ≤ 1.000 ms; (d) login p95 ≤ 1.500 ms. Pada pengujian 100 permintaan pendaftaran bersamaan untuk event berkuota 5 tiket, seluruh permintaan wajib selesai ≤ 30 detik dengan kriteria: (1) maksimal 5 pendaftaran berhasil; (2) sisa kuota tepat 0; (3) kuota tidak boleh negatif; (4) tidak ada respons error server HTTP 5xx; dan (5) data pendaftaran dan tiket konsisten, yaitu jumlah tiket sama dengan jumlah pendaftaran berhasil. |
| NFR-09 | Ketahanan Konkurensi | Sistem wajib tetap konsisten ketika banyak pengguna mengakses dan mendaftar secara bersamaan. |
| NFR-10 | Kejelasan Pesan Kesalahan | Sistem wajib memberikan pesan kesalahan yang jelas, konsisten, dan tidak membocorkan detail internal atau informasi sensitif. |
| NFR-11 | Auditabilitas | Sistem wajib mencatat waktu pembuatan pendaftaran, waktu check-in, serta waktu dan aktor pembatalan event untuk keperluan penelusuran. |
| NFR-12 | Pemeliharaan | Kode wajib terstruktur, konsisten, dan mudah dipelihara sesuai konvensi Laravel serta pemisahan three-tier. |
| NFR-13 | Kompatibilitas | Frontend wajib berfungsi pada peramban modern yang mendukung HTML5 dan JavaScript. |
| NFR-14 | Portabilitas Data | Sistem wajib menggunakan MariaDB 10.4.32 melalui XAMPP sesuai lingkungan yang ditetapkan. |
| NFR-15 | Konsistensi Waktu | Sistem dan basis data wajib menggunakan zona waktu WITA (Asia/Makassar, UTC+8) secara konsisten untuk seluruh pencatatan dan tampilan waktu. |
| NFR-16 | Rate Limiting | Sistem wajib membatasi laju permintaan: login 5 percobaan/menit per identitas dan IP, registrasi akun 3 akun/jam per IP, pendaftaran event 10 permintaan/menit per pengguna, check-in 60 permintaan/menit per petugas, dan endpoint baca 120 permintaan/menit per pengguna atau IP. Permintaan yang melebihi batas ditolak dengan HTTP 429. |

---

## 8. Asumsi dan Ketergantungan

1. Setiap mahasiswa memiliki NIM yang valid dan unik di lingkungan kampus.
2. Admin dan panitia memperoleh akun melalui mekanisme yang ditetapkan oleh pengelola sistem, bukan melalui registrasi mandiri.
3. Perangkat yang digunakan panitia untuk memindai QR Code memiliki kamera dan koneksi internet yang memadai.
4. Server backend dan basis data berjalan pada lingkungan XAMPP yang telah dikonfigurasi.
5. Seluruh event pada MVP bersifat gratis sehingga tidak diperlukan integrasi pembayaran.
6. Waktu sistem server dianggap sinkron dan menjadi acuan pencatatan waktu pendaftaran serta check-in.
7. Zona waktu sistem dan server menggunakan WITA (Asia/Makassar, UTC+8).
8. Admin bertanggung jawab menetapkan penugasan panitia sebelum event berlangsung.

---

## 9. Batasan Perancangan

1. Frontend menggunakan HTML5, Tailwind CSS v4 yang dibangun melalui CLI, dan Vanilla JavaScript tanpa framework JavaScript tambahan.
2. Backend menggunakan Laravel 13 dengan PHP 8.5.5 sebagai penyedia REST API.
3. Basis data menggunakan MariaDB 10.4.32 melalui XAMPP.
4. Arsitektur wajib mengikuti pola three-tier dengan pemisahan presentasi, logika bisnis, dan data.
5. Komunikasi data antara frontend dan backend hanya melalui REST API berformat JSON.

---

## 10. Di Luar Ruang Lingkup MVP

1. Pembayaran, tiket berbayar, dan integrasi payment gateway.
2. Berbagai jenis tiket dalam satu event.
3. Pembatalan pendaftaran dan pengembalian kuota.
4. Persetujuan pendaftaran oleh admin.
5. Notifikasi melalui email, SMS, atau push notification.
6. Aplikasi mobile native.
7. Analitik lanjutan dan laporan statistik mendalam.
8. Integrasi dengan sistem akademik kampus.
9. Penjadwalan penugasan panitia otomatis dan pengelolaan shift panitia.

---

## 11. Kriteria Penerimaan MVP

MVP dinyatakan selesai apabila seluruh kriteria berikut terpenuhi:

1. Mahasiswa dapat registrasi dengan NIM unik, login, dan logout.
2. Mahasiswa dapat melihat daftar dan detail event.
3. Mahasiswa dapat mendaftar event dan langsung memperoleh e-ticket berisi QR Code.
4. Pendaftaran ditolak ketika kuota habis, ketika terjadi pendaftaran ganda, atau ketika `starts_at` telah tercapai.
5. Admin dapat membuat, mengubah, membatalkan, dan menghapus event serta mengatur kuota.
6. Admin dapat menugaskan dan mencabut panitia pada event.
7. Admin dan panitia yang ditugaskan dapat melihat peserta dan melakukan check-in QR Code; panitia lain ditolak.
8. QR Code hanya dapat digunakan satu kali.
9. Skenario 100 mahasiswa dan kuota 5 menghasilkan maksimal 5 pendaftaran berhasil.
10. Tidak ditemukan overselling, kuota negatif, maupun data parsial pada pengujian konkurensi.
11. Seluruh endpoint yang dilindungi menerapkan autentikasi dan otorisasi berbasis peran.
12. Pembatalan event mencatat `cancelled_at` dan `cancelled_by`, dan event yang dibatalkan tetap tampil di katalog publik dengan label "Dibatalkan".
13. Check-in hanya dapat dilakukan mulai 1 jam sebelum `starts_at` sampai dengan `ends_at`.
14. Token autentikasi tidak lagi berlaku setelah 8 jam.

---

## 12. Matriks Ketertelusuran Aktor terhadap Kebutuhan

| Aktor | Kebutuhan Terkait |
| --- | --- |
| Mahasiswa | FR-01 s.d. FR-07, FR-08 s.d. FR-11, FR-12 s.d. FR-19, FR-20 s.d. FR-24 |
| Admin | FR-07, FR-08 s.d. FR-11, FR-25 s.d. FR-30, FR-31 s.d. FR-37 |
| Panitia | FR-07, FR-08 s.d. FR-11, FR-25 s.d. FR-30 |
| Sistem | FR-02, FR-03, FR-05, FR-13 s.d. FR-17, FR-21, FR-26 s.d. FR-29, FR-37, HP-01 s.d. HP-07, NFR-01 s.d. NFR-16 |

---

## 13. Glosarium

| Istilah | Definisi |
| --- | --- |
| Aktor | Entitas yang berinteraksi dengan sistem dan memiliki peran tertentu. |
| Atomik | Sifat operasi yang berhasil seluruhnya atau gagal seluruhnya. |
| Konkurensi | Kondisi ketika beberapa proses mengakses data yang sama pada waktu bersamaan. |
| Locking | Mekanisme penguncian data untuk mencegah konflik pada akses bersamaan. |
| Rollback | Pembatalan seluruh perubahan dalam sebuah transaksi. |
| Token | Nilai unik yang merepresentasikan sesi autentikasi atau identitas e-ticket. |
| Row-level locking | Penguncian pada tingkat baris data untuk menjaga konsistensi saat transaksi bersamaan. |
| Penugasan panitia | Pencatatan hubungan antara panitia dan event yang memberi hak akses terbatas pada event tersebut. |
| sessionStorage | Penyimpanan sisi peramban yang berlaku selama tab aktif dan digunakan untuk menyimpan token autentikasi. |
| WITA | Waktu Indonesia Tengah (UTC+8), zona waktu acuan sistem. |
