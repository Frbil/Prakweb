# FlipPlay API

Base URL lokal: `http://127.0.0.1:8000/api`. Semua endpoint mengembalikan JSON; request autentikasi dan data biasa menggunakan `application/json`, sedangkan upload thumbnail menggunakan `multipart/form-data`. Endpoint bertanda Bearer memerlukan header `Authorization: Bearer <access_token>`.

| Method | Endpoint | Auth | Role | Deskripsi |
|---|---|---|---|---|
| POST | `/auth/register` | Tidak | Publik | Daftar akun baru; role selalu `user`. |
| POST | `/auth/login` | Tidak | Publik | Login dan menerima JWT di `access_token`. |
| POST | `/auth/logout` | Bearer | User / Creator | Logout dan mencabut token aktif. |
| GET | `/auth/me` | Bearer | User / Creator | Melihat profil akun aktif. |
| GET | `/media` | Tidak | Publik | Daftar konten dengan pagination (`?page=1`). |
| GET | `/media/{id}` | Tidak | Publik | Detail konten. |
| GET | `/collections` | Bearer | User / Creator | Daftar koleksi milik sendiri. |
| POST | `/collections` | Bearer | User / Creator | Membuat koleksi (`name`). |
| GET | `/collections/{id}` | Bearer | Pemilik koleksi | Detail koleksi dan kontennya. |
| POST | `/collections/{collectionId}/media/{mediaId}` | Bearer | Pemilik koleksi | Menambahkan konten ke koleksi. |
| DELETE | `/collections/{collectionId}/media/{mediaId}` | Bearer | Pemilik koleksi | Menghapus konten dari koleksi. |
| GET | `/creator/media` | Bearer | Creator | Daftar konten milik creator, dengan pagination. |
| POST | `/creator/media` | Bearer | Creator | Membuat konten (`title`, `description` opsional, `thumbnail` opsional). |
| GET | `/creator/media/{id}` | Bearer | Pemilik konten (Creator) | Melihat detail konten sendiri. |
| PUT / PATCH | `/creator/media/{id}` | Bearer | Pemilik konten (Creator) | Mengubah konten; thumbnail baru opsional. |
| DELETE | `/creator/media/{id}` | Bearer | Pemilik konten (Creator) | Menghapus konten dan thumbnail-nya. |

Respons konten memakai API Resource Laravel: data satu konten berada di `data`, sedangkan daftar konten berisi `data`, `links`, dan `meta`. Properti konten mencakup `id`, `title`, `description`, `thumbnail_url`, `creator`, `created_at`, dan `updated_at`. Response login/register langsung menyediakan `access_token` dan `user`.

## Validasi dan unggahan

- Registrasi memerlukan `name`, `email`, `password` (minimal 8 karakter), dan `password_confirmation`.
- Konten memerlukan `title` (maksimal 180 karakter); `description` opsional (maksimal 5000 karakter).
- Thumbnail menerima JPG, PNG, atau WebP hingga 2 MB. Frontend mengirimnya sebagai `FormData` dan tidak menetapkan `Content-Type` sendiri.
- Untuk update multipart pada PHP, kirim `POST /creator/media/{id}` dengan field `_method=PUT`; tanpa file baru, thumbnail lama tetap digunakan.
- Error validasi menggunakan HTTP 422 dan object `errors` per field. Token yang tidak valid/kedaluwarsa menghasilkan 401; role selain creator pada Creator Studio menghasilkan 403.

Contoh body login:

```json
{
  "email": "creator@example.test",
  "password": "isi-dengan-kredensial-lokal"
}
```

Jangan memasukkan token, password, atau kredensial lokal ke dokumentasi yang dibagikan.

## Tambahan penyelarasan dengan Modul 4

- Media: `type` (anime, drama, manga, light_novel), `genre`, `year` (wajib saat membuat), `is_available`.
- `GET /api/media?search=&genre=&available=`
- `GET /api/users/{user}/collection`, `POST` dan `DELETE /api/users/{user}/collection/{media}` (JWT, hanya milik sendiri).
- Menambah media yang tidak tersedia atau sudah ada di koleksi mengembalikan 409.
- Database lama: jalankan `php artisan migrate` (bukan `migrate:fresh`).
