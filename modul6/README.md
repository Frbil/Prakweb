# FlipPlay — Demo Modul 6

Frontend JavaScript murni ini melanjutkan API Laravel dari Demo Modul 5. Pengunjung dapat menjelajahi konten publik, mendaftar dan masuk dengan JWT, sedangkan akun `creator` dapat mengunggah konten beserta sampul, melihat karya sendiri, dan menghapusnya di Creator Studio.

## Teknologi

- Backend: Laravel 12, PHP 8.3+ dari XAMPP, MySQL/MariaDB, JWT (`php-open-source-saver/jwt-auth`).
- Frontend: HTML, CSS, JavaScript murni, Fetch API, dan FormData.
- Pengujian endpoint: Postman Collection di `postman/FlipPlay-Modul-6.postman_collection.json`.

## Menjalankan secara lokal

### Backend dan database XAMPP

1. Buka XAMPP Control Panel, jalankan **MySQL** (Apache juga boleh dijalankan untuk membuka phpMyAdmin), lalu buka `http://localhost/phpmyadmin`.
2. Di phpMyAdmin pilih **New**, buat database bernama `flipplay` dengan collation `utf8mb4_unicode_ci`.
3. File `backend/.env` sudah disetel untuk XAMPP lokal bawaan: `DB_HOST=127.0.0.1`, `DB_PORT=3306`, `DB_DATABASE=flipplay`, `DB_USERNAME=root`, `DB_PASSWORD=` (kosong). Jika MySQL-mu memakai port atau password berbeda, ubah nilai di `backend/.env` saja. `.env.example` adalah template; jangan isi dengan password pribadi.
4. Buka terminal di folder `backend`, lalu jalankan:

```powershell
composer install
php artisan key:generate
php artisan jwt:secret
php artisan migrate
php scripts\import-sqlite-to-mysql.php
php artisan storage:link
php artisan serve
```

`backend/database/database.sqlite` adalah salinan database Modul 5 yang dipertahankan sebagai sumber import. Skrip import memindahkan akun, konten, koleksi, dan relasinya, termasuk ID, ke tabel MySQL; file SQLite tidak dihapus atau diubah. Jalankan `migrate` dahulu agar skema MySQL terbentuk. Import berjalan dalam transaksi dan berhenti jika tabel tujuan sudah berisi data, supaya tidak menimpa konten yang sudah ada. Jika database SQLite sumber tidak ada pada salinan project-mu, lewati perintah import.

Setelah import database demo, jalankan `php scripts\set-demo-passwords.php` untuk menetapkan password akun demo yang emailnya tercantum di bawah. Skrip ini memerlukan kedua akun tersebut sudah ada di database. Jika tidak memakai database demo, pengguna biasa dapat mendaftar melalui halaman Daftar; untuk membuat akun Creator, isi `CREATOR_EMAIL` dan `CREATOR_PASSWORD` lokal di `.env` (minimal 12 karakter), lalu jalankan `php artisan db:seed`. Jangan jalankan seeder sebelum import karena import hanya menerima tabel tujuan yang kosong.

API lokal tersedia di `http://127.0.0.1:8000/api`. Backend Laravel Modul 5 beserta manifest Composer dan lockfile berada di `backend`; jalankan `composer install` untuk memasang dependency. Jangan membagikan file `.env`.

### Frontend

Pastikan backend berjalan. Periksa `frontend/config.js`; nilai `API_BASE_URL` harus mengarah ke base URL API, termasuk `/api`. Buka folder `frontend` di VS Code lalu jalankan `index.html` dengan Live Server pada port 5500 (atau gunakan server statis lain). Browser langsung tidak disarankan karena origin `file://` tidak cocok dengan konfigurasi CORS.

Alamat Live Server umum (`http://127.0.0.1:5500`, `http://localhost:5500`) dan Vite (`http://localhost:5173`) diizinkan secara default. Tambahkan origin frontend lain ke `FRONTEND_URLS` di `backend/.env`, pisahkan dengan koma, lalu bersihkan config bila perlu:

```powershell
php artisan config:clear
```

### Akun demo

- **User:** `user.demo@flipplay.test` / `UserDemoPass2026!`
- **Creator:** `farabil@flipplay.test` / `CreatorDemo2026!`

Akun dan password tersebut memang dicantumkan untuk demo lokal dan hanya boleh digunakan di lingkungan lokal; jangan gunakan ulang atau pakai di production. Akun `user` dan `creator` harus diuji terpisah.

## Fitur demo Modul 6

- Login/register, penyimpanan `access_token` dan role, pengiriman Bearer token, logout, dan penanganan sesi 401.
- Navigasi menyesuaikan role dan route guard Creator Studio.
- Daftar media publik dari API dengan loading state dan pagination.
- Upload konten dan gambar sampul lewat FormData, pesan validasi 422 per field, dan URL gambar dari API.
- Hapus konten milik creator dengan konfirmasi; error 403 dan kegagalan API ditampilkan tanpa membuat halaman crash.
- Semua request menggunakan satu `apiFetch` dan satu konfigurasi base URL terpusat di `frontend/config.js`.

## Endpoint dan Postman

Daftar endpoint, autentikasi, role, format respons, serta ketentuan upload tersedia di [API.md](./API.md). Import Postman Collection dari `postman/FlipPlay-Modul-6.postman_collection.json`; ubah `baseUrl` bila perlu. Request Login secara default memakai akun User demo melalui collection variables `loginEmail` dan `loginPassword`. Request Register memakai email dan password terpisah di body-nya; untuk login dengan akun hasil Register, ubah kedua collection variables agar cocok dengan akun tersebut. Setelah login sukses, request akan menyimpan token ke collection variable `accessToken`.

## Tes

Pada folder `backend`, jalankan:

```powershell
php artisan test
```

## Deploy readiness

Sebelum production:

1. Jangan deploy `.env`; set `APP_ENV=production`, `APP_DEBUG=false`, `APP_KEY`, `JWT_SECRET`, koneksi database, dan `FRONTEND_URLS` sebagai environment variable server.
2. Jalankan migration di backend production (`php artisan migrate --force`) dan `php artisan storage:link`. Atur persistent storage untuk `storage/app/public` agar thumbnail tidak hilang saat redeploy.
3. Ubah `frontend/config.js` ke URL publik API production (termasuk `/api`) dan isi `FRONTEND_URLS` backend dengan origin frontend production secara spesifik.
4. Untuk Railway/Vercel pada satu repository, pilih root directory `backend` untuk service Laravel dan `frontend` untuk situs statis Vercel. Frontend statis ini tidak memerlukan build command.
5. Jangan gunakan akun demo lokal, `APP_DEBUG=true`, atau secret development di deployment publik.

Catatan: `frontend/config.js` adalah konfigurasi runtime statis, bukan berkas `.env` yang dibaca browser. Perbarui nilai API-nya sebelum deploy frontend.
