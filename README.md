# FlipPlay API demo (Modul 4 dan 5)

API Laravel 12 untuk katalog media, koleksi pengguna, autentikasi JWT, role `user`/`creator`, Creator Studio, dan upload thumbnail.

## Persyaratan

- PHP 8.3+ dengan ekstensi PDO SQLite (atau PDO MySQL), Fileinfo, OpenSSL, Mbstring, Tokenizer, XML, Ctype, JSON, dan BCMath.
- Composer 2.

## Menjalankan demo

Di terminal pada folder proyek:

```powershell
Copy-Item .env.example .env
composer install
if (-not (Test-Path database\database.sqlite)) { New-Item -ItemType File -Path database\database.sqlite }
php artisan key:generate
php artisan jwt:secret
```

Isi `CREATOR_EMAIL` serta `CREATOR_PASSWORD` di `.env` (minimal 12 karakter). Jangan gunakan kredensial demo ini di produksi.

```powershell
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

API tersedia di `http://127.0.0.1:8000/api`. Jalankan pengujian dengan `php artisan test`.

## Endpoint demo

Semua body request dan response menggunakan JSON, kecuali upload thumbnail yang memakai `multipart/form-data`. Kirim token pada endpoint terlindungi sebagai `Authorization: Bearer <access_token>`.

| Method | Endpoint | Akses | Kegunaan |
|---|---|---|---|
| POST | `/api/auth/register` | Publik | Daftar sebagai `user` (field role diabaikan) |
| POST | `/api/auth/login` | Publik | Login dan memperoleh JWT |
| POST | `/api/auth/logout` | JWT | Logout dan blacklist token |
| GET | `/api/auth/me` | JWT | Profil pengguna aktif |
| GET | `/api/media` | Publik | Daftar media dengan pagination |
| GET | `/api/media/{id}` | Publik | Detail media |
| GET/POST | `/api/collections` | JWT | Daftar / buat koleksi milik sendiri |
| GET | `/api/collections/{id}` | JWT | Detail koleksi milik sendiri |
| POST | `/api/collections/{collectionId}/media/{mediaId}` | JWT | Tambahkan media ke koleksi |
| DELETE | `/api/collections/{collectionId}/media/{mediaId}` | JWT | Hapus media dari koleksi |
| GET/POST | `/api/creator/media` | Creator JWT | Daftar / tambah media milik creator |
| GET/PUT/PATCH/DELETE | `/api/creator/media/{id}` | Creator JWT | Baca / ubah / hapus media milik creator |

Saat membuat atau mengubah media, `thumbnail` opsional menerima JPG, PNG, atau WebP hingga 2 MB. `thumbnail_url` pada resource menunjuk ke file di disk `public`. Untuk upload multipart saat update, gunakan POST dengan field `_method=PUT`.

## Skenario Postman

1. **Register sukses:** POST `/api/auth/register` dengan `name`, `email`, `password`, dan `password_confirmation`; pastikan role tetap `user`.
2. **Register gagal:** email duplikat atau password tidak sama dengan konfirmasi; harapkan 422.
3. **Login sukses/gagal:** kredensial benar mengembalikan token; kata sandi keliru mengembalikan 401.
4. **Auth protected:** GET `/api/auth/me` tanpa token mengembalikan 401, dengan token mengembalikan profil; POST `/api/auth/logout`, lalu gunakan token lama lagi dan pastikan ditolak.
5. **Koleksi:** login sebagai user, buat koleksi, lalu tambah/hapus media. Coba koleksi milik user lain dan pastikan tidak dapat diakses.
6. **Creator Studio:** login memakai kredensial creator dari `.env`; CRUD `/api/creator/media` harus berhasil. Login sebagai user biasa dan pastikan endpoint Creator Studio mengembalikan 403.
7. **Upload:** unggah thumbnail JPG/PNG/WebP di bawah batas ukuran melalui multipart; periksa `thumbnail_url`. File bukan gambar atau lebih dari 2 MB harus mendapat 422.
8. **CRUD gagal:** periksa 404 untuk ID media yang tidak ada serta ID media milik creator lain.

## Cakupan data

- `users` menyimpan pengguna dan role. Registrasi publik menetapkan role `user`; seeder creator menerima kredensial dari environment.
- `media` dimiliki creator melalui relasi one-to-many.
- `collections` dimiliki user dan terhubung ke `media` melalui tabel pivot `collection_media` (many-to-many).
- Resource hanya menyertakan relasi creator/media saat relasi tersebut sudah dimuat.
