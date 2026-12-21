# TeamFlow API

Base URL lokal: `http://localhost:8000/api` (dari `php artisan serve`).

Koleksi Postman lengkap, dengan contoh body dan response, ada di [`TeamFlow.postman_collection.json`](TeamFlow.postman_collection.json).

## Autentikasi

- Login atau register mengembalikan `access_token` (JWT) dan `refresh_token`.
- Kirim `Authorization: Bearer <access_token>` di semua endpoint selain register, login, dan refresh.
- Kirim juga `Accept: application/json` supaya error validasi kembali sebagai JSON.
- Refresh token dirotasi: setiap `POST /auth/refresh` mencabut token lama dan memberi pasangan baru.
- Register, login, dan refresh dibatasi 10 kali per menit per IP + email.

## Role di project

| Role   | Bisa                                                                 |
|--------|----------------------------------------------------------------------|
| owner  | Semua, termasuk ubah/hapus project, kelola anggota, kelola kolom     |
| member | Buat, ubah, pindah, hapus task; dependency; komentar                 |
| viewer | Hanya membaca                                                        |

## Endpoint

| Method | Path | Keterangan | Akses |
|--------|------|------------|-------|
| POST | `/auth/register` | Daftar dan langsung login | publik |
| POST | `/auth/login` | Login | publik |
| POST | `/auth/refresh` | Tukar refresh token | publik |
| GET | `/auth/me` | User yang login | login |
| POST | `/auth/logout` | Logout perangkat ini (`refresh_token` opsional) | login |
| POST | `/auth/logout-all` | Logout semua perangkat | login |
| GET | `/projects` | Project milik/diikuti user (`?status=active\|archived`) | login |
| POST | `/projects` | Buat project + 3 kolom default | login |
| GET | `/projects/{project}` | Detail + kolom | anggota |
| PATCH | `/projects/{project}` | Ubah project | owner |
| DELETE | `/projects/{project}` | Soft delete | owner |
| GET | `/projects/{project}/members` | Daftar anggota | anggota |
| POST | `/projects/{project}/members` | Tambah anggota via email (`member`/`viewer`) | owner |
| PATCH | `/projects/{project}/members/{user}` | Ubah role | owner |
| DELETE | `/projects/{project}/members/{user}` | Keluarkan anggota, atau keluar sendiri | owner / diri sendiri |
| GET | `/projects/{project}/columns` | Board: kolom + task | anggota |
| POST | `/projects/{project}/columns` | Tambah kolom | owner |
| PATCH | `/columns/{column}` | Ubah kolom | owner |
| DELETE | `/columns/{column}` | Hapus kolom kosong | owner |
| GET | `/projects/{project}/tasks` | Daftar task (`column_id`, `assignee_id`, `priority`, `search`) | anggota |
| POST | `/projects/{project}/tasks` | Buat task | owner, member |
| GET | `/tasks/{task}` | Detail task | anggota |
| PATCH | `/tasks/{task}` | Ubah task | owner, member |
| PATCH | `/tasks/{task}/move` | Pindah kolom/posisi | owner, member |
| DELETE | `/tasks/{task}` | Soft delete | owner, pembuat task |
| GET | `/tasks/{task}/dependencies` | Dependency, dependent, status blokir | anggota |
| POST | `/tasks/{task}/dependencies` | Tambah dependency | owner, member |
| DELETE | `/tasks/{task}/dependencies/{dependsOn}` | Hapus dependency | owner, member |
| GET | `/tasks/{task}/comments` | Komentar (50 per halaman) | anggota |
| POST | `/tasks/{task}/comments` | Tambah komentar/balasan | owner, member |
| PATCH | `/comments/{comment}` | Edit komentar | penulis |
| DELETE | `/comments/{comment}` | Hapus komentar | penulis, owner |
| GET | `/projects/{project}/activities` | Activity log (`action`, `user_id`, `subject_type`, `subject_id`, `per_page`) | anggota |
| GET | `/projects/{project}/contributions` | Laporan kontribusi (`from`, `to`) | anggota |

## Aturan alur task

- Keluar dari kolom pertama mengisi `started_at`; masuk kolom dengan `is_done_column = true` mengisi `completed_at`.
- Kedua perpindahan itu ditolak dengan 422 (berisi `blocking_tasks`) kalau masih ada dependency yang belum selesai.
- Dependency harus dalam satu project, tidak ke diri sendiri, tidak duplikat, dan tidak membentuk loop.

## Format error

| Kode | Arti | Contoh body |
|------|------|-------------|
| 401 | Token tidak ada/tidak valid | `{"message": "Unauthenticated."}` |
| 403 | Anggota, tapi role tidak cukup | `{"message": "Only the project owner can do this."}` |
| 404 | Data tidak ada, atau user bukan anggota project | `{"message": "Not Found"}` |
| 422 | Validasi gagal | `{"message": "...", "errors": {"field": ["..."]}}` |
| 429 | Terlalu banyak percobaan | `{"message": "Too Many Attempts."}` |
