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
| `DB_URL` | Connection string dari Neon (tombol Connect), bentuk `postgresql://user:password@host/dbname?sslmode=require`. Jika diisi, nilai `DB_HOST`, `DB_DATABASE`, dan seterusnya diabaikan. Pakai host tanpa `-pooler` |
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

Tes memakai SQLite in-memory dan `JWT_SECRET` dari `phpunit.xml`, jadi tidak menyentuh database Neon dan tidak membutuhkan `.env`. Berkasnya ada di `tests/Feature` (auth dan request tanpa token, project, peran, papan dan task, penanggung jawab task, dependensi, komentar dan log aktivitas, laporan kontribusi, keamanan).

## Menguji dengan Postman

Koleksi dan environment ada di folder [`postman/`](../postman):

- [`teamflow-api-qa.postman_collection.json`](../postman/teamflow-api-qa.postman_collection.json): jalur sukses dan skenario error 4xx beserta assert status dan body.
- [`teamflow.postman_environment.json`](../postman/teamflow.postman_environment.json): variabel `baseUrl` (bawaan `http://127.0.0.1:8765/api`). Tidak berisi token atau rahasia.

Langkah singkat:

1. Jalankan backend dengan database uji, misalnya `php artisan serve --port=8765`.
2. Impor kedua berkas ke Postman, pilih environment **TeamFlow - lokal**, lalu jalankan koleksi lewat **Run collection** (berurutan).
3. Atau lewat terminal: `npx newman run postman/teamflow-api-qa.postman_collection.json -e postman/teamflow.postman_environment.json`.

Rate limit tetap aktif. Beri jeda sekitar satu menit antar-run, karena register dibatasi 10 per menit. Daftar skenario per kode status dan hasil run ada di [docs/API-TESTING.md](../docs/API-TESTING.md).

## Ringkasan endpoint

Prefix `/api`. Kirim header `Accept: application/json` pada setiap request. Semua rute `api/*` tetap membalas JSON tanpa header itu (termasuk 401 untuk request tanpa token). Endpoint selain `auth/register`, `auth/login`, dan `auth/refresh` memerlukan header `Authorization: Bearer <access_token>`.

Peran project bersifat berjenjang: `viewer` < `member` < `owner`. Kolom "Peran" adalah peran minimum yang diperlukan. Kolom "Galat" mendaftar kode yang bisa muncul selain 429, yang berlaku untuk semua endpoint (lihat [Kode status](#kode-status)).

### Autentikasi

| Method | Path | Fungsi | Sukses | Galat umum |
|---|---|---|---|---|
| POST | `/auth/register` | Daftar. Body: `name`, `email`, `password`, `password_confirmation` (min. 8, huruf dan angka) | 201 | 422, 429 |
| POST | `/auth/login` | Masuk. Body: `email`, `password` | 200 | 401, 422, 429 |
| POST | `/auth/refresh` | Tukar `refresh_token` dengan pasangan token baru. Refresh token yang sudah dipakai lalu dipakai lagi membalas 401 dan mencabut semua sesi akun itu | 200 | 401, 422, 429 |
| POST | `/auth/logout` | Keluar, mencabut sesi | 200 | 401 |
| GET | `/auth/me` | Data pengguna yang sedang masuk | 200 | 401 |

Login dibatasi 5 percobaan per menit per kombinasi email dan IP; register 10 per menit (per IP); refresh 30 per menit. `logout` dan `me` tidak punya batas khusus.

### Project dan anggota

| Method | Path | Peran | Fungsi | Sukses | Galat |
|---|---|---|---|---|---|
| GET | `/projects` | login | Daftar project milik atau diikuti pengguna (paginasi, `per_page` 1-100) | 200 | 401, 422 |
| POST | `/projects` | login | Buat project (pembuatnya jadi owner; tiga kolom bawaan dibuat) | 201 | 401, 422 |
| GET | `/projects/{project}` | viewer | Detail project | 200 | 401, 403, 404 |
| PUT/PATCH | `/projects/{project}` | owner | Ubah project | 200 | 401, 403, 404, 422 |
| DELETE | `/projects/{project}` | owner | Hapus project | 204 | 401, 403, 404 |
| GET | `/projects/{project}/members` | viewer | Daftar anggota | 200 | 401, 403, 404 |
| POST | `/projects/{project}/members` | owner | Tambah anggota berdasarkan email yang sudah terdaftar. Body: `email`, `role` (`member` atau `viewer`) | 201 | 401, 403, 404, 409, 422 |
| PATCH | `/projects/{project}/members/{user}` | owner | Ubah peran anggota. Body: `role` (`member` atau `viewer`) | 200 | 401, 403, 404, 409, 422 |
| DELETE | `/projects/{project}/members/{user}` | viewer | Keluarkan anggota. Owner boleh mengeluarkan siapa saja; peran lain hanya dirinya sendiri (selain itu 403) | 204 | 401, 403, 404, 409 |

Galat khusus: 404 bila email belum terdaftar atau anggota tidak ditemukan; 409 bila pengguna sudah menjadi anggota; 409 bila peran owner diubah atau owner dikeluarkan.

### Kolom papan

| Method | Path | Peran | Fungsi | Sukses | Galat |
|---|---|---|---|---|---|
| GET | `/projects/{project}/columns` | viewer | Papan: kolom beserta task di dalamnya | 200 | 401, 403, 404 |
| POST | `/projects/{project}/columns` | owner | Tambah kolom. Body: `name`, `position`, `is_done_column` | 201 | 401, 403, 404, 422 |
| PUT/PATCH | `/projects/{project}/columns/{column}` | owner | Ubah kolom | 200 | 401, 403, 404, 422 |
| DELETE | `/projects/{project}/columns/{column}` | owner | Hapus kolom | 204 | 401, 403, 404, 409 |

Menghapus kolom yang masih berisi task membalas 409.

### Task

| Method | Path | Peran | Fungsi | Sukses | Galat |
|---|---|---|---|---|---|
| GET | `/projects/{project}/tasks` | viewer | Daftar task. Query: `column_id`, `priority`, `q`, `per_page` | 200 | 401, 403, 404, 422 |
| POST | `/projects/{project}/tasks` | member | Buat task. Body: `title`, `column_id`, `description`, `priority` (`low`, `medium`, `high`, `urgent`), `weight` (1-5), `due_date` (`YYYY-MM-DD`) | 201 | 401, 403, 404, 422 |
| GET | `/projects/{project}/tasks/{task}` | viewer | Detail task | 200 | 401, 403, 404 |
| PUT/PATCH | `/projects/{project}/tasks/{task}` | member | Ubah task (bukan kolomnya) | 200 | 401, 403, 404, 422 |
| DELETE | `/projects/{project}/tasks/{task}` | member | Hapus task | 204 | 401, 403, 404 |
| POST | `/projects/{project}/tasks/{task}/move` | member | Pindah kolom dan urutan. Body: `column_id`, `position` (opsional) | 200 | 401, 403, 404, 422 |

Mengirim `column_id` yang berbeda lewat PUT/PATCH membalas 422; gunakan `/move`. `column_id` harus milik project yang sama (422 bila tidak). Task, kolom, atau komentar milik project lain yang diakses lewat project ini membalas 404.

Daftar task, detail task, task di papan (`/columns`), dan balasan buat, ubah, serta pindah task menyertakan `assignees`: daftar `{ id, name }` penanggung jawab, atau `[]` bila belum ada.

### Penanggung jawab task

| Method | Path | Peran | Fungsi | Sukses | Galat |
|---|---|---|---|---|---|
| POST | `/projects/{project}/tasks/{task}/assignees` | member | Tunjuk penanggung jawab. Body: `user_id`. Balasannya task beserta `assignees` | 201 | 401, 403, 404, 409, 422 |
| DELETE | `/projects/{project}/tasks/{task}/assignees/{user}` | member | Lepas penanggung jawab (404 bila orang itu bukan penanggung jawabnya) | 204 | 401, 403, 404 |

Satu task bisa punya beberapa penanggung jawab. Hanya anggota project (peran apa pun) yang bisa ditunjuk, selain itu 422; menunjuk orang yang sama dua kali membalas 409. Viewer tidak bisa menunjuk atau melepas (403).

### Komentar dan aktivitas

| Method | Path | Peran | Fungsi | Sukses | Galat |
|---|---|---|---|---|---|
| GET | `/projects/{project}/tasks/{task}/comments` | viewer | Daftar komentar (paginasi) | 200 | 401, 403, 404, 422 |
| POST | `/projects/{project}/tasks/{task}/comments` | member | Tambah komentar. Body: `body`, `parent_id` (opsional) | 201 | 401, 403, 404, 422 |
| PUT/PATCH | `/projects/{project}/comments/{comment}` | member | Ubah komentar (hanya penulis, selain itu 403) | 200 | 401, 403, 404, 422 |
| DELETE | `/projects/{project}/comments/{comment}` | member | Hapus komentar (penulis atau owner, selain itu 403) | 204 | 401, 403, 404 |
| GET | `/projects/{project}/activity` | viewer | Log aktivitas. Query: `subject_type`, `action`, `per_page` | 200 | 401, 403, 404, 422 |

### Dependensi task

| Method | Path | Peran | Fungsi | Sukses | Galat |
|---|---|---|---|---|---|
| GET | `/projects/{project}/tasks/{task}/dependencies` | viewer | Prasyarat (`dependencies`), task yang menunggu (`dependents`), `is_blocked`, `blocking_task_ids` | 200 | 401, 403, 404 |
| POST | `/projects/{project}/tasks/{task}/dependencies` | member | Tambah prasyarat. Body: `depends_on_task_id` | 201 | 401, 403, 404, 422 |
| DELETE | `/projects/{project}/tasks/{task}/dependencies/{dependsOn}` | member | Hapus prasyarat (404 bila dependensinya tidak ada) | 204 | 401, 403, 404 |

Menambah dependensi ke diri sendiri, ke task project lain, duplikat, atau yang membentuk siklus membalas 422. Memindahkan task ke kolom selesai lewat `/move` membalas 422 (dengan `blocking_tasks`) selama prasyaratnya belum selesai. Prasyarat yang sudah dihapus tidak dihitung.

### Laporan kontribusi

| Method | Path | Peran | Fungsi | Sukses | Galat |
|---|---|---|---|---|---|
| GET | `/projects/{project}/contributions` | viewer | Laporan per anggota. Query opsional: `from`, `to` (format `YYYY-MM-DD`, inklusif) | 200 | 401, 403, 404, 422 |

Isi `data`: `period`, `summary` (jumlah task, selesai, terlambat, bobot), dan `members`. Tiap anggota punya `tasks_completed`, `weight_completed`, `weight_share_percent`, `on_time`, `late`, `without_due_date`, `on_time_rate_percent`, `comments`, `activities`. Task selesai dikreditkan ke assignee-nya (bobot dibagi rata), atau ke yang menyelesaikannya bila tidak ada assignee. `to` sebelum `from` atau format salah membalas 422.

### Kode status

Semua galat membalas JSON dengan field `message`; galat validasi menambah `errors` berisi daftar pesan per field.

| Kode | Kapan muncul | Contoh |
|---|---|---|
| 200 OK | Permintaan berhasil dan ada isi balasan: baca, ubah, pindah task, login, refresh, logout | `GET /projects/{project}`, `POST /auth/login` |
| 201 Created | Data baru berhasil dibuat | `POST /projects`, `POST /auth/register`, `POST .../tasks` |
| 204 No Content | Berhasil dan tanpa isi balasan; dipakai semua `DELETE` pada project, kolom, task, komentar, anggota, dependensi, dan penanggung jawab | `DELETE /projects/{project}` |
| 400 Bad Request | Tidak dipakai. Body JSON yang rusak dibaca sebagai input kosong sehingga hasilnya 422 | `POST /projects` dengan body `{"name":` membalas 422 |
| 401 Unauthorized | Token tidak ada, rusak, atau kedaluwarsa; refresh token tidak dikenal, dicabut, atau kedaluwarsa; email atau password login salah. Berlaku juga tanpa header `Accept` | `GET /auth/me` tanpa token |
| 403 Forbidden | Pengguna login tetapi bukan anggota project itu, atau perannya kurang dari yang diminta rute; mengubah komentar orang lain; non-owner mengeluarkan anggota lain | viewer `POST .../tasks`; member `DELETE /projects/{project}` |
| 404 Not Found | Project (id tidak ada), task, kolom, komentar, anggota, dependensi, atau penanggung jawab tidak ditemukan; data milik project lain diakses lewat project ini; email anggota belum terdaftar; id bukan angka pada rute bernomor; rute tidak ada. Bukan anggota dari project yang ada membalas 403, bukan 404 | `GET /projects/999999` |
| 405 Method Not Allowed | Method tidak didukung oleh rute | `DELETE /projects` |
| 409 Conflict | Bertabrakan dengan keadaan data: anggota atau penanggung jawab sudah ada, mengubah atau mengeluarkan owner, menghapus kolom yang masih berisi task | `DELETE .../columns/{column}` yang berisi task |
| 422 Unprocessable Entity | Validasi gagal (field wajib, tipe, panjang, format tanggal, nilai di luar daftar, `weight` di luar 1-5, kolom milik project lain), atau aturan bisnis tidak terpenuhi: menunjuk penanggung jawab yang bukan anggota project; dependensi ke diri sendiri, ganda, atau siklus; memindah task ke kolom selesai selagi prasyaratnya belum selesai; mengganti kolom lewat PUT/PATCH; body JSON rusak | `POST .../tasks` dengan `weight: 9` |
| 429 Too Many Requests | Melebihi rate limit: login 5 per menit per kombinasi email dan IP, register 10 per menit, refresh 30 per menit, endpoint lain 120 per menit per pengguna. Header `Retry-After` berisi detik tunggu | percobaan login ke-6 dalam semenit |
| 500 Internal Server Error | Kesalahan tak terduga di server. Tidak ada endpoint yang sengaja membalas 500. Saat `APP_DEBUG=false` balasannya berisi pesan generik tanpa stack trace, path berkas, atau SQL; jangan menyalakan `APP_DEBUG=true` di produksi | |
