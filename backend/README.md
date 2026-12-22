# TeamFlow Backend

REST API untuk TeamFlow, dibangun dengan Laravel 13 dan autentikasi JWT (HS256). Database memakai PostgreSQL di Neon; tes memakai SQLite in-memory. Semua endpoint ada di prefix `/api` dan selalu membalas JSON.

Gambaran proyek ada di [README utama](../README.md), rancangan tabel di [docs/ERD.md](../docs/ERD.md).

## Prasyarat

- PHP 8.4 (`composer.lock` memerlukan 8.4; `composer.json` hanya menulis `^8.3`)
- Ekstensi PHP `pdo_pgsql` (koneksi ke Neon). Untuk tes cukup `pdo_sqlite`
- [Composer](https://getcomposer.org) 2
- Akun dan database PostgreSQL di [Neon](https://neon.tech)

Cek versi dan ekstensi:

```bash
php -v
php -m | grep -i pdo
```

## Instalasi

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Lalu isi `.env` seperti bagian berikut.

## Konfigurasi `.env`

Jangan commit `.env`. Isi nilai asli hanya di berkas lokal.

| Variabel | Fungsi |
|---|---|
| `APP_KEY` | Diisi otomatis oleh `php artisan key:generate` |
| `APP_URL` | Alamat backend, contoh `http://localhost:8000`. Dipakai juga sebagai `issuer` JWT |
| `FRONTEND_URL` | Alamat frontend yang diizinkan CORS, contoh `http://localhost:5173` |
| `DB_CONNECTION` | `pgsql` |
| `DB_URL` | Connection string dari Neon (tombol Connect), bentuk `postgresql://user:password@host/dbname?sslmode=require`. Jika diisi, nilai `DB_HOST`, `DB_DATABASE`, dan seterusnya diabaikan |
| `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`, `DB_SSLMODE` | Alternatif dari `DB_URL`. `DB_SSLMODE` bawaannya `require` |
| `JWT_SECRET` | Kunci penanda token. Wajib, minimal 32 karakter acak |
| `JWT_TTL_MINUTES` | Masa berlaku access token dalam menit (bawaan 15) |
| `JWT_REFRESH_TTL_DAYS` | Masa berlaku refresh token dalam hari (bawaan 14) |

### JWT_SECRET

Buat string acak dan tempel ke `.env`:

```bash
php -r "echo bin2hex(random_bytes(32));"
```

```env
JWT_SECRET=<hasil perintah di atas>
```

Pakai nilai yang berbeda untuk lokal dan produksi.

## Migrasi dan data contoh

```bash
php artisan migrate --seed
```

Perintah ini membuat tabel dan mengisi data contoh dari `database/seeders/DatabaseSeeder.php`: satu project ("Proyek Akhir PWD") dengan tiga kolom (To Do, In Progress, Done), empat task, dan satu komentar.

Akun untuk uji, semuanya berpassword `password`:

| Email | Nama | Peran di project contoh |
|---|---|---|
| `owner@teamflow.test` | Budi Owner | owner |
| `member@teamflow.test` | Siti Member | member |
| `viewer@teamflow.test` | Andi Viewer | viewer |

Seeder hanya untuk lokal. Jangan jalankan `--seed` di produksi; di sana cukup `php artisan migrate --force`.

## Menjalankan server

```bash
php artisan serve
```

API tersedia di `http://localhost:8000/api`. Pemeriksaan sederhana: `GET http://localhost:8000/up`.

## Menjalankan tes

```bash
php artisan test
```

Tes memakai SQLite in-memory dan `JWT_SECRET` dari `phpunit.xml`, jadi tidak menyentuh database Neon dan tidak membutuhkan `.env`. Berkasnya ada di `tests/Feature` (auth, project, peran, papan dan task, komentar dan log aktivitas, keamanan).

## Ringkasan endpoint

Prefix `/api`. Kirim header `Accept: application/json` pada setiap request (di Postman tambahkan manual); tanpa header itu, endpoint terlindungi yang diakses tanpa token saat ini membalas 500, bukan 401. Endpoint selain `auth/register`, `auth/login`, dan `auth/refresh` memerlukan header `Authorization: Bearer <access_token>`.

Peran project bersifat berjenjang: `viewer` < `member` < `owner`. Kolom "Peran" adalah peran minimum yang diperlukan.

### Autentikasi

| Method | Path | Fungsi | Sukses | Galat umum |
|---|---|---|---|---|
| POST | `/auth/register` | Daftar. Body: `name`, `email`, `password`, `password_confirmation` (min. 8, huruf dan angka) | 201 | 422, 429 |
| POST | `/auth/login` | Masuk. Body: `email`, `password` | 200 | 401, 422, 429 |
| POST | `/auth/refresh` | Tukar `refresh_token` dengan pasangan token baru | 200 | 401, 422 |
| POST | `/auth/logout` | Keluar, mencabut sesi | 200 | 401 |
| GET | `/auth/me` | Data pengguna yang sedang masuk | 200 | 401 |

Login dibatasi 5 percobaan per menit per kombinasi email dan IP; register 10 per menit; refresh 30 per menit.

### Project dan anggota

| Method | Path | Peran | Fungsi | Sukses |
|---|---|---|---|---|
| GET | `/projects` | login | Daftar project milik atau diikuti pengguna (paginasi, `per_page` 1-100) | 200 |
| POST | `/projects` | login | Buat project | 201 |
| GET | `/projects/{project}` | viewer | Detail project | 200 |
| PUT/PATCH | `/projects/{project}` | owner | Ubah project | 200 |
| DELETE | `/projects/{project}` | owner | Hapus project | 204 |
| GET | `/projects/{project}/members` | viewer | Daftar anggota | 200 |
| POST | `/projects/{project}/members` | owner | Tambah anggota berdasarkan email yang sudah terdaftar | 201 |
| PATCH | `/projects/{project}/members/{user}` | owner | Ubah peran anggota | 200 |
| DELETE | `/projects/{project}/members/{user}` | viewer | Keluarkan anggota (viewer hanya boleh dirinya sendiri; pemeriksaan lanjutan di controller) | 204 |

Galat khusus: 404 email belum terdaftar, 409 pengguna sudah anggota, 409 peran atau keanggotaan owner tidak boleh diubah atau dikeluarkan.

### Kolom papan

| Method | Path | Peran | Fungsi | Sukses |
|---|---|---|---|---|
| GET | `/projects/{project}/columns` | viewer | Daftar kolom | 200 |
| POST | `/projects/{project}/columns` | owner | Tambah kolom | 201 |
| PUT/PATCH | `/projects/{project}/columns/{column}` | owner | Ubah kolom | 200 |
| DELETE | `/projects/{project}/columns/{column}` | owner | Hapus kolom | 204 |

Menghapus kolom yang masih berisi task membalas 409.

### Task

| Method | Path | Peran | Fungsi | Sukses |
|---|---|---|---|---|
| GET | `/projects/{project}/tasks` | viewer | Daftar task. Query: `column_id`, `priority`, `q`, `per_page` | 200 |
| POST | `/projects/{project}/tasks` | member | Buat task | 201 |
| GET | `/projects/{project}/tasks/{task}` | viewer | Detail task | 200 |
| PUT/PATCH | `/projects/{project}/tasks/{task}` | member | Ubah task (bukan kolomnya) | 200 |
| DELETE | `/projects/{project}/tasks/{task}` | member | Hapus task | 204 |
| POST | `/projects/{project}/tasks/{task}/move` | member | Pindah kolom dan urutan. Body: `column_id`, `position` (opsional) | 200 |

Mengirim `column_id` lewat PUT/PATCH membalas 422; gunakan `/move`.

### Komentar dan aktivitas

| Method | Path | Peran | Fungsi | Sukses |
|---|---|---|---|---|
| GET | `/projects/{project}/tasks/{task}/comments` | viewer | Daftar komentar (paginasi) | 200 |
| POST | `/projects/{project}/tasks/{task}/comments` | member | Tambah komentar | 201 |
| PUT/PATCH | `/projects/{project}/comments/{comment}` | member | Ubah komentar (hanya penulis, selain itu 403) | 200 |
| DELETE | `/projects/{project}/comments/{comment}` | member | Hapus komentar (penulis atau owner, selain itu 403) | 204 |
| GET | `/projects/{project}/activity` | viewer | Log aktivitas. Query: `subject_type`, `action`, `per_page` | 200 |

### Dependensi task

| Method | Path | Peran | Fungsi | Sukses |
|---|---|---|---|---|
| GET | `/projects/{project}/tasks/{task}/dependencies` | viewer | Prasyarat (`dependencies`), task yang menunggu (`dependents`), `is_blocked`, `blocking_task_ids` | 200 |
| POST | `/projects/{project}/tasks/{task}/dependencies` | member | Tambah prasyarat. Body: `depends_on_task_id` | 201 |
| DELETE | `/projects/{project}/tasks/{task}/dependencies/{dependsOn}` | member | Hapus prasyarat (404 bila tidak ada) | 204 |

Menambah dependensi ke diri sendiri, ke task project lain, duplikat, atau yang membentuk siklus membalas 422. Memindahkan task ke kolom selesai lewat `/move` membalas 422 (dengan `blocking_tasks`) selama prasyaratnya belum selesai. Prasyarat yang sudah dihapus tidak dihitung.

### Laporan kontribusi

| Method | Path | Peran | Fungsi | Sukses |
|---|---|---|---|---|
| GET | `/projects/{project}/contributions` | viewer | Laporan per anggota. Query opsional: `from`, `to` (format `YYYY-MM-DD`, inklusif) | 200 |

Isi `data`: `period`, `summary` (jumlah task, selesai, terlambat, bobot), dan `members`. Tiap anggota punya `tasks_completed`, `weight_completed`, `weight_share_percent`, `on_time`, `late`, `without_due_date`, `on_time_rate_percent`, `comments`, `activities`. Task selesai dikreditkan ke assignee-nya (bobot dibagi rata), atau ke yang menyelesaikannya bila tidak ada assignee. `to` sebelum `from` atau format salah membalas 422.

### Kode status umum

| Kode | Arti |
|---|---|
| 401 | Token tidak ada, tidak valid, atau kedaluwarsa; atau email/password salah |
| 403 | Bukan anggota project, atau peran tidak cukup |
| 404 | Project, task, atau data lain tidak ditemukan |
| 409 | Konflik aturan bisnis (anggota ganda, kolom tidak kosong, perubahan owner) |
| 422 | Validasi gagal |
| 429 | Terlalu banyak permintaan (rate limit) |

Endpoint di luar prefix `auth` dibatasi 120 permintaan per menit per pengguna.

Endpoint untuk penugasan task belum ada di `routes/api.php`.
