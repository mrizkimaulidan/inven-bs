# Inven BS

Aplikasi inventaris barang sekolah berbasis Laravel dan Livewire. Aplikasi ini membantu pengelolaan barang, data referensi, pengguna, serta hak akses.

## Showcase

<p align="center">
  <img src="public/img/showcase.jpeg" alt="Tampilan Inven BS dalam mode terang dan gelap" width="900">
</p>

## Fitur

- Beranda dengan ringkasan, grafik, filter, dan barang terbaru.
- Pengelolaan Data Barang, termasuk unggah foto, pencarian, filter, dan ubah massal.
- Kode QR untuk melihat informasi dan memverifikasi barang.
- Cetak daftar dan dokumen barang individual dalam PDF.
- Impor dan ekspor data barang serta data referensi melalui template spreadsheet.
- Pengelolaan Data Perolehan, Data Ruangan, Data Merek, dan Data Bahan.
- Pengelolaan Data Pengguna, Peran & Hak Akses, dan Log Aktivitas.
- Pengaturan Profil pengguna.
- Hak akses berdasarkan peran.

## Struktur menu

- **Beranda**
- **Manajemen**
  - Data Barang
  - Data Perolehan
  - Data Ruangan
  - Data Merek
  - Data Bahan
  - Data Pengguna
- **Pengaturan**
  - Pengaturan Profil
  - Peran & Hak Akses
  - Log Aktivitas

## Teknologi

- PHP `^8.3`
- Laravel `^13.17`
- Livewire `^4.4`
- MySQL/MariaDB atau SQLite
- Node.js dan npm untuk membangun aset frontend

## Instalasi

### Prasyarat

- PHP 8.3 atau lebih baru yang memenuhi constraint `^8.3`.
- Composer.
- Node.js `^20.19` atau `>=22.12` dan npm.
- MySQL/MariaDB atau SQLite.

XAMPP dapat digunakan untuk menyediakan PHP dan MySQL/MariaDB di lingkungan lokal.

### Langkah setup

1. Clone repository dan masuk ke direktori proyek:

   ```bash
   git clone https://github.com/mrizkimaulidan/inven-bs.git
   cd inven-bs
   ```

2. Pasang dependensi PHP dan siapkan konfigurasi:

   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

   Pada Windows PowerShell, gunakan `Copy-Item .env.example .env` sebagai pengganti `cp`.

3. Siapkan database melalui `.env`. Konfigurasi contoh sudah menggunakan SQLite. Pastikan `database/database.sqlite` tersedia; buat file kosong jika belum ada:

   ```bash
   touch database/database.sqlite
   ```

   Di Windows PowerShell:

   ```powershell
   if (!(Test-Path database/database.sqlite)) { New-Item database/database.sqlite -ItemType File }
   ```

   Jika menggunakan MySQL/MariaDB, buat database terlebih dahulu lalu sesuaikan konfigurasi berikut:

   ```dotenv
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=inven_bs
   DB_USERNAME=root
   DB_PASSWORD=
   ```

4. Pasang dependensi frontend dan bangun aset:

   ```bash
   npm ci
   npm run build
   ```

5. Buat symbolic link untuk foto barang, lalu jalankan migrasi dan data awal:

   ```bash
   php artisan storage:link
   php artisan migrate --seed
   ```

6. Jalankan server lokal:

   ```bash
   php artisan serve
   ```

   Buka `http://127.0.0.1:8000`. Halaman `/` akan mengarahkan pengguna yang belum login ke halaman login; setelah login, pengguna diarahkan ke `/beranda`.

### Akun demo

Seeder menyediakan akun berikut:

| Peran | Email | Kata sandi |
|---|---|---|
| Administrator | `admin@mail.com` | `secret` |
| Staff TU | `stafftu@mail.com` | `secret` |

Seeder juga membuat data contoh, termasuk 100 barang dan 10 pengguna tambahan. Gunakan akun demo hanya untuk pengembangan lokal; ganti kredensial dan jangan gunakan data seeder di produksi.

## Pengembangan dan pengujian

Untuk menjalankan Vite dalam mode pengembangan:

```bash
npm run dev
```

Jalankan pengujian aplikasi dengan:

```bash
php artisan test
```

## Catatan

- Nama aplikasi pada antarmuka dapat diatur melalui `APP_NAME` di `.env`.
- Atur `APP_URL` sesuai alamat aplikasi agar tautan verifikasi pada kode QR mengarah ke host yang benar.
- Untuk impor barang, kolom Merek, Bahan, Ruangan, dan Sumber Perolehan harus berisi nama data referensi yang sudah terdaftar. Pencocokan nama tidak peka huruf besar/kecil; impor gagal jika nama kosong atau tidak ditemukan.
- Foto yang diunggah disimpan pada disk publik Laravel; jalankan `php artisan storage:link` agar dapat diakses dari browser.
- Sebelum deployment, gunakan konfigurasi produksi yang aman dan jangan aktifkan `APP_DEBUG`.
