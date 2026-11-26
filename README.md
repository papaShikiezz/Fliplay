# FlipPlay API - Modul 4 Demo

REST API FlipPlay yang dibangun dengan **Laravel 12**. Project ini merupakan lanjutan dari
simulasi OOP berbasis terminal pada Modul 3: logika `Media`, `Movie`, `Anime`, `User`, dan
`CollectionItem` dipertahankan, lalu dipindahkan ke database melalui Model Eloquent,
Migration, Controller, Form Request Validation, dan API Resource.

## Ringkasan Fitur

- CRUD Media lengkap (`index`, `show`, `store`, `update`, `destroy`).
- Relasi many-to-many antara `User` dan `Media` melalui pivot `collection_items`
  (status tontonan, progres, rating, waktu ditambahkan).
- Pencarian judul dan filter genre/tipe pada endpoint daftar media.
- Detail media menampilkan pengguna yang memasukkan media tersebut ke koleksi.
- Custom action: tambah media ke koleksi, ubah progres/status/rating, hapus dari koleksi.
- Rekomendasi media berdasarkan genre favorit pengguna (lanjutan `RecommendationEngine` Modul 3).
- Response JSON konsisten memakai API Resource, termasuk `whenLoaded` dan `whenCounted`.
- Validasi input memakai Form Request, termasuk judul wajib/unique dan anti-duplikat koleksi.

## Kesesuaian dengan Ketentuan Demo

| Ketentuan | Implementasi |
| --- | --- |
| Repositori GitHub + project Laravel | Git sudah diinisialisasi di folder ini; lihat bagian Publikasi ke GitHub |
| Minimal dua entitas dengan relasi Eloquent | `User` dan `Media`, relasi `belongsToMany` lewat `collection_items` |
| Migration dengan foreign key/pivot | `users`, `media`, `collection_items` (FK user_id, media_id, unique gabungan) |
| CRUD standar untuk Media | `app/Http/Controllers/Api/MediaController.php` |
| Form Request Validation | `StoreMediaRequest`, `UpdateMediaRequest`, `StoreCollectionItemRequest`, `UpdateCollectionItemRequest` |
| API Resource + whenLoaded | `MediaResource`, `UserResource`, `CollectionItemResource` |
| Route di `routes/api.php` | 13 route, dapat dicek dengan `php artisan route:list --path=api` |
| Custom action perubahan relasi | `CollectionController` (tambah/ubah/hapus koleksi) dan `RecommendationController` |

## Relasi Database

```text
users 1 ──────< collection_items >────── 1 media
```

- `users`: `id`, `name`, `email` (unique), timestamps.
- `media`: `id`, `title` (unique), `type` (`movie`/`anime`), `genres` (JSON), `score`,
  `release_year`, `synopsis`, `episodes`, `episode_duration`, `duration_minutes`, timestamps.
- `collection_items`: `id`, `user_id` (FK), `media_id` (FK), `status`, `progress`, `rating`,
  timestamps, unique `(user_id, media_id)`.

## Struktur Penting

```text
app/
  Enums/MediaType.php
  Enums/WatchStatus.php
  Http/Controllers/Api/MediaController.php
  Http/Controllers/Api/UserController.php
  Http/Controllers/Api/CollectionController.php
  Http/Controllers/Api/RecommendationController.php
  Http/Middleware/ForceJsonResponse.php
  Http/Requests/...
  Http/Resources/...
  Models/Media.php
  Models/User.php
  Models/CollectionItem.php
database/
  migrations/...
  seeders/DatabaseSeeder.php
routes/api.php
postman/FlipPlay-API.postman_collection.json
postman/FlipPlay-API.postman_environment.json
tests/Feature/MediaApiTest.php
tests/Feature/CollectionApiTest.php
```

## Instalasi

Prasyarat: PHP >= 8.2 dan Composer.

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

Di Windows, gunakan `copy .env.example .env`. Jika `database/database.sqlite` belum ada,
buat file kosong terlebih dahulu:

```powershell
New-Item -ItemType File -Path database/database.sqlite -Force
```

Default project memakai SQLite. Untuk memakai MySQL, ubah `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=flipplay_api
DB_USERNAME=root
DB_PASSWORD=
```

Lalu jalankan:

```bash
php artisan migrate:fresh --seed
```

## Endpoint API

Base URL: `http://127.0.0.1:8000/api`

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| GET | `/media` | Daftar media (pagination) |
| POST | `/media` | Tambah media |
| GET | `/media/{media}` | Detail media + daftar kolektor |
| PATCH/PUT | `/media/{media}` | Ubah media |
| DELETE | `/media/{media}` | Hapus media |
| GET | `/users` | Daftar pengguna |
| GET | `/users/{user}` | Detail pengguna + koleksi |
| GET | `/users/{user}/collection` | Koleksi pengguna + statistik |
| POST | `/users/{user}/collection` | Tambah media ke koleksi (custom action) |
| PATCH | `/users/{user}/collection/{media}` | Ubah status/progres/rating koleksi |
| DELETE | `/users/{user}/collection/{media}` | Hapus media dari koleksi |
| GET | `/users/{user}/recommendations` | Rekomendasi media untuk pengguna |

Query filter pada `GET /media`:

- `search` - cari berdasarkan judul (contoh: `?search=frieren`)
- `genre` - filter genre (contoh: `?genre=Drama`)
- `type` - `movie` atau `anime`
- `sort` - `title`, `score`, `release_year`, `created_at`; beri prefix `-` untuk descending
- `per_page` - jumlah data per halaman (1-50)

## Contoh Request

### Tambah media

```bash
curl -X POST http://127.0.0.1:8000/api/media \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "title": "Postman Test Anime",
    "type": "anime",
    "genres": ["Action", "Fantasy"],
    "score": 8.5,
    "release_year": 2024,
    "synopsis": "Media uji coba dari Postman.",
    "episodes": 12,
    "episode_duration": 24
  }'
```

### Cari media berdasarkan judul

```bash
curl "http://127.0.0.1:8000/api/media?search=frieren" \
  -H "Accept: application/json"
```

### Tambah media ke koleksi pengguna

```bash
curl -X POST http://127.0.0.1:8000/api/users/1/collection \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{
    "media_id": 1,
    "status": "watching",
    "progress": 12,
    "rating": 9
  }'
```

### Ubah progres koleksi

```bash
curl -X PATCH http://127.0.0.1:8000/api/users/1/collection/1 \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"progress": 20}'
```

### Hapus media dari koleksi

```bash
curl -X DELETE http://127.0.0.1:8000/api/users/1/collection/1 \
  -H "Accept: application/json"
```

## Aturan Validasi Utama

- `title`: wajib, maksimal 255 karakter, dan unique.
- `type`: wajib, hanya `movie` atau `anime`.
- `genres`: minimal satu genre, tidak boleh duplikat.
- `score`: 0-10.
- `release_year`: 1900 sampai tahun berjalan + 5.
- `episodes`: wajib untuk anime.
- `duration_minutes`: wajib untuk movie.
- `media_id` pada koleksi: harus ada dan unik per pengguna (media yang sama tidak bisa
  ditambahkan dua kali ke koleksi pengguna yang sama).
- `status`: `planned`, `watching`, `completed`, atau `dropped`.
- `progress`: 0 sampai jumlah episode media.
- `rating`: 1-10 atau `null`.

Contoh response validasi gagal:

```json
{
  "message": "Judul media wajib diisi.",
  "errors": {
    "title": [
      "Judul media wajib diisi."
    ]
  }
}
```

## Data Seeder

Seeder membuat 8 media dari katalog Modul 3 dan 3 pengguna:

- User 1: Raka Pratama (`raka@flipplay.test`)
- User 2: Salsabila Putri (`salsabila@flipplay.test`)
- User 3: Bagas Nugraha (`bagas@flipplay.test`)

## Pengujian

### Test otomatis

```bash
php artisan test
```

Hasil saat ini: **15 test lulus, 76 assertion**, mencakup happy path dan skenario gagal
(judul kosong, judul duplikat, duplikat koleksi, rating/progres tidak valid, 404, dan cascade
hapus media).

### Postman

1. Jalankan `php artisan serve`.
2. Import `postman/FlipPlay-API.postman_collection.json` dan
   `postman/FlipPlay-API.postman_environment.json` ke Postman.
3. Pilih environment **FlipPlay API - Local**.
4. Jalankan seluruh collection. Urutan folder sudah disusun: **Media** -> **Users** ->
   **Koleksi (Custom Action)** -> **Error Handling** -> **Cleanup**.
5. Request "Tambah Media (valid)" menyimpan `created_media_id`; folder **Cleanup** menghapus
   media tersebut di akhir agar data demo tetap bersih.
6. Collection berisi 22 request dan 40 assertion, mencakup happy path serta request gagal
   (judul kosong, judul duplikat, duplikat koleksi, rating tidak valid, media tidak ditemukan).

Verifikasi otomatis dengan Newman:

```bash
npx -y newman run postman/FlipPlay-API.postman_collection.json \
  -e postman/FlipPlay-API.postman_environment.json
```

### Cek route

```bash
php artisan route:list --path=api
```

## Publikasi ke GitHub

Repositori lokal sudah diinisialisasi dengan branch `main`. Buat repositori kosong di GitHub,
lalu hubungkan dan push:

```bash
git remote add origin https://github.com/<username>/flipplay-api.git
git push -u origin main
```

## Catatan

- API ini tidak memakai autentikasi karena fokus demo ada pada Eloquent, validasi, dan resource.
- `ForceJsonResponse` memastikan seluruh request `/api/*` selalu mendapat response JSON.
- Untuk produksi, set `APP_DEBUG=false` dan gunakan kredensial database yang aman.
