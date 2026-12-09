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
| Backend | PHP 8.2+, Laravel (REST API), JWT |
| Frontend | React, Vite |
| Database | MySQL |
| Dokumentasi API | Postman |
| Deployment | Vercel (frontend), hosting terpisah untuk backend |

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

Yang perlu terpasang: PHP 8.2+, Composer, Node.js 20+, dan MySQL.

### Backend

```bash
cd backend
composer install
cp .env.example .env
php artisan key:generate
```

Buat database kosong, isi kredensialnya di `.env`, lalu:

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

## Status

- [ ] **Milestone 1:** perencanaan, ERD, dan setup repositori
- [ ] **Milestone 2:** API backend, JWT, sanitasi input, dokumentasi Postman
- [ ] **Milestone 3:** antarmuka React yang terhubung ke API
- [ ] **Milestone 4:** deployment dan video demo

## Tim

| Peran | Anggota |
|---|---|
| Project Manager | (nama - NIM) |
| Project Manager | (nama - NIM) |
| Backend | (nama - NIM) |
| Backend | (nama - NIM) |
| Frontend | (nama - NIM) |
| Frontend | (nama - NIM) |

## Cara berkontribusi

- Jangan commit langsung ke `main`. Buat branch dari `main` dengan nama seperti `feat/task-crud` atau `fix/login-error`, lalu buka Pull Request.
- Setiap Pull Request perlu di-review minimal satu anggota lain sebelum di-merge.
- Pesan commit mengikuti pola `jenis(area): isi singkat`, misalnya `feat(auth): tambah middleware jwt`.
- Tugas dicatat sebagai Issue, dan Pull Request menyebut Issue yang ditutupnya.

Detail lengkapnya ada di `docs/CONTRIBUTING.md`.

## Lisensi

Dibuat untuk keperluan perkuliahan.
