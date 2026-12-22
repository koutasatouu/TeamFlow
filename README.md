# TeamFlow

Aplikasi web untuk mengatur tugas kelompok, dengan satu fitur yang jarang ada di aplikasi sejenis: kelihatan siapa yang benar-benar mengerjakan apa.

Proyek akhir mata kuliah Pemrograman Web Dinamis 2026.

## Kenapa dibuat

Hampir semua orang pernah kerja kelompok yang pembagian tugasnya cuma ada di grup chat. Tugas tenggelam di antara stiker, tidak jelas siapa yang pegang apa, dan di akhir semester sulit membuktikan siapa yang sebenarnya kerja.

TeamFlow mencoba menyelesaikan itu dengan papan kanban biasa, ditambah dua hal:

- **Dependensi antar task.** Task B baru bisa dikerjakan setelah task A selesai, jadi urutan kerja tidak bergantung pada ingatan masing-masing orang.
- **Laporan kontribusi.** Tiap anggota punya rekap task yang diselesaikan, ketepatan waktu, dan aktivitasnya di project. Hasilnya bisa dipakai sebagai bahan evaluasi kelompok.

## Fitur

- Daftar, login, dan logout dengan autentikasi JWT
- Project dengan beberapa anggota dan tiga peran: owner, member, viewer
- Papan kanban (To Do, In Progress, Done) dengan task yang bisa dipindah
- Komentar pada task
- Dependensi antar task
- Laporan kontribusi per anggota
- Riwayat aktivitas project

Fitur ditambahkan bertahap sesuai milestone. Lihat bagian [Status](#status).

## Teknologi

| Bagian | Yang dipakai |
|---|---|
| Backend | PHP 8.4+, Laravel 13 (REST API), JWT |
| Frontend | React, Vite, Tailwind CSS, DaisyUI |
| Database | PostgreSQL di [Neon](https://neon.tech) |
| Dokumentasi API | Postman |
| Deployment | Vercel (frontend), Render (backend) |

## Struktur repositori

```
TeamFlow/
├── backend/     # Laravel, API di prefix /api
├── frontend/    # React + Vite
├── docs/        # ERD, dokumen perencanaan, aturan kontribusi
├── postman/     # Koleksi request dan skenario error
└── README.md
```

## Menjalankan di lokal

Yang perlu terpasang: PHP 8.4+ (versi minimum menyesuaikan Laravel 13, dengan ekstensi `pdo_pgsql`), Composer, dan Node.js 20+. Database tidak perlu dipasang lokal karena memakai Neon, cukup punya akun dan project di sana.

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Ambil connection string dari dashboard Neon (tombol Connect) dan isi di `.env`:

```env
DB_CONNECTION=pgsql
DB_URL=postgresql://user:password@host/dbname?sslmode=require
```

Untuk aplikasi maupun migrasi, pakai connection string **langsung** (host tanpa `-pooler`; matikan pilihan *Connection pooling* di tombol Connect). Lewat pooler, register dan login dibalas 500 dengan galat `current transaction is aborted`.

Satu project Neon bisa dipakai bersama, tapi sebaiknya tiap orang membuat branch database sendiri di Neon agar migrasi dan data uji tidak saling menimpa. Jangan commit isi `.env`.

Lalu jalankan:

```bash
php artisan migrate --seed
php artisan serve
```

API berjalan di `http://localhost:8000/api`.

### Frontend

```bash
cd frontend
npm install
cp .env.example .env
npm run dev
```

Pastikan `VITE_API_URL` di `.env` mengarah ke alamat backend. Aplikasi terbuka di `http://localhost:5173`.

## Environment variable

Jangan pernah commit file `.env`. Yang masuk repo hanya `.env.example` berisi nama variabel tanpa nilai asli.

**Backend (`backend/.env`)**

| Variabel | Fungsi |
|---|---|
| `APP_ENV`, `APP_DEBUG` | Di produksi isi `production` dan `false` |
| `APP_KEY` | Dibuat dengan `php artisan key:generate` |
| `APP_URL` | Alamat backend |
| `DB_CONNECTION`, `DB_URL` | Koneksi ke Neon |
| `JWT_SECRET` | Kunci penanda token. Panjang dan acak, beda untuk lokal dan produksi |
| `JWT_TTL_MINUTES` | Masa berlaku access token (menit) |
| `JWT_REFRESH_TTL_DAYS` | Masa berlaku refresh token (hari) |
| `FRONTEND_URL` | Alamat frontend yang diizinkan lewat CORS |

**Frontend (`frontend/.env`)**

| Variabel | Fungsi |
|---|---|
| `VITE_API_URL` | Alamat backend. Semua variabel `VITE_` ikut terlihat di browser, jadi jangan isi rahasia |

## Deployment

Alurnya: database di Neon, backend di Render, frontend di Vercel. Deploy dalam urutan itu.

**Database (Neon)**
- Pakai connection string langsung (tanpa `-pooler`) untuk aplikasi dan migrasi.
- Pakai branch terpisah untuk produksi dan pengembangan.

**Backend (Render)**
- Dibuat sebagai Web Service dengan Docker, root directory `backend`. Render tidak punya runtime PHP bawaan, jadi `backend/Dockerfile` diperlukan.
- Isi semua variabel backend di atas lewat menu Environment di Render, bukan di repo.
- Migrasi produksi dengan `php artisan migrate --force`. Jangan menjalankan `--seed` di produksi.
- Paket gratis Render tidur setelah tidak dipakai, jadi request pertama bisa lambat sampai satu menit. Buka dulu sebelum demo.

**Frontend (Vercel)**
- Root directory `frontend`, build command `npm run build`, output `dist`.
- Isi `VITE_API_URL` dengan alamat backend di Render.
- Tambahkan `frontend/vercel.json` agar rute React Router tidak 404 saat halaman di-refresh.
- Setelah URL Vercel jadi, isi `FRONTEND_URL` di Render supaya CORS mengizinkannya.

## Status

- [x] **Milestone 1:** perencanaan, ERD, dan setup repositori
- [ ] **Milestone 2:** API backend, JWT, sanitasi input, dokumentasi Postman
- [ ] **Milestone 3:** antarmuka React yang terhubung ke API
- [ ] **Milestone 4:** deployment dan video demo

## Tim

| Peran | Anggota |
|---|---|
| Project Manager | Raditya Abib Shanau - 2400018051 |
| Backend | Raihan Rafi Samudra - 2400018041 |
| Frontend | Muhammad Miko Ardiyansyah - 2400018057 |
| Frontend | Rafi Ardan Fathiy Story - 2400018050 |

## Cara berkontribusi

- Jangan commit langsung ke `main`. Buat branch dari `main` dengan nama seperti `feat/task-crud` atau `fix/login-error`, lalu buka Pull Request.
- Setiap Pull Request perlu di-review minimal satu anggota lain sebelum di-merge.
- Pesan commit mengikuti pola `jenis(area): isi singkat`, misalnya `feat(auth): tambah middleware jwt`.
- Tugas dicatat sebagai Issue, dan Pull Request menyebut Issue yang ditutupnya.

Detail lengkapnya ada di `docs/CONTRIBUTING.md`.

## Lisensi

Dibuat untuk keperluan perkuliahan.
