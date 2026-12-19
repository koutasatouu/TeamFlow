# Dokumen Perencanaan dan Desain Sistem (Milestone 1)

**Mata Kuliah:** Pemrograman Web Dinamis 2026

**Nama Kelompok:** TechTree

**Topik Proyek:** TeamFlow (Sistem Manajemen Tugas Kelompok Berbasis Web dengan Pelacakan Kontribusi Anggota)

## 1. Identitas Kelompok

| Peran                        | Nama                      | NIM        | GitHub      |
| ---------------------------- | ------------------------- | ---------- | ----------- |
| Ketua / Project Manager      | Raditya Abib Shanau       | 2400018051 | koutasatouu |
| Backend (Laravel)            | Raihan Rafi Samudra       | 2400018041 | raihan1945  |
| Frontend: Setup dan Fondasi  | Muhammad Miko Ardiyansyah | 2400018057 | Miko-Ard    |
| Frontend: Desain dan Halaman | Rafi Ardan Fathiy Story   | 2400018050 | rafiardan22 |

## 2. Rancangan Aplikasi Web

**Judul Aplikasi:** TeamFlow

**Deskripsi Singkat:** TeamFlow adalah aplikasi web untuk mengatur tugas kelompok mahasiswa. Pengguna membuat project, mengundang anggota dengan peran tertentu, mengelola tugas pada papan kanban, dan berdiskusi lewat komentar. Berbeda dari aplikasi manajemen tugas pada umumnya, TeamFlow mencatat kontribusi tiap anggota sehingga pembagian kerja bisa dilihat dengan jelas.

**Latar Belakang:** Tugas kelompok sering diatur lewat grup chat. Pembagian tugas tercecer di antara obrolan, tenggat terlewat, dan sulit memastikan siapa yang benar-benar mengerjakan.

**Fitur Utama:**

- Registrasi dan login dengan autentikasi JWT
- Project dengan tiga peran anggota: owner, member, viewer
- Papan kanban dengan kolom yang bisa diatur
- Tugas dengan prioritas, bobot, tenggat, dan penanggung jawab
- Komentar pada tugas
- Riwayat aktivitas project

**Inovasi:**

1. **Dependensi antar tugas:** tugas tidak bisa diselesaikan sebelum prasyaratnya selesai.
2. **Laporan kontribusi:** rekap tugas selesai, bobot pekerjaan, dan ketepatan waktu tiap anggota.

**Stack Teknologi:**

| Bagian     | Teknologi                                       |
| ---------- | ----------------------------------------------- |
| Backend    | PHP 8.4, Laravel 13 (REST API), autentikasi JWT |
| Frontend   | React 19, Vite 6, Tailwind CSS 4, DaisyUI 5     |
| Basis Data | PostgreSQL (Neon)                               |
| Deployment | Vercel (frontend), Render (backend)             |

Backend dan frontend dipisah dan berkomunikasi lewat REST API.

## 3. Desain Basis Data (ERD)

Basis data relasional PostgreSQL dengan 16 tabel. Diagram lengkapnya ada di halaman berikut.

![ERD TeamFlow](img/erd.png)

### Relasi utama

- Satu **user** bisa bergabung di banyak **project**, dan satu project punya banyak user (lewat `project_members`).
- Satu **project** memiliki banyak **kolom papan**, **tugas**, dan **label**.
- Satu **tugas** bisa dikerjakan banyak user (`task_assignees`) dan punya banyak **komentar**.
- Satu **tugas** bisa bergantung pada tugas lain (`task_dependencies`).

### Struktur tabel inti

| Tabel             | Kolom utama                                                                | Keterangan            |
| ----------------- | -------------------------------------------------------------------------- | --------------------- |
| `users`           | id, name, email (unik), password, token_version, deleted_at                | Akun pengguna         |
| `refresh_tokens`  | id, user_id, token_hash, expires_at, revoked_at                            | Sesi login            |
| `projects`        | id, owner_id, name, description, status, deadline                          | Project kelompok      |
| `project_members` | id, project_id, user_id, role                                              | Keanggotaan dan peran |
| `board_columns`   | id, project_id, name, position, is_done_column                             | Kolom kanban          |
| `tasks`           | id, project_id, column_id, title, priority, weight, due_date, completed_at | Tugas                 |
| `comments`        | id, task_id, user_id, parent_id, body                                      | Diskusi tugas         |
| `activity_logs`   | id, user_id, project_id, action, properties, created_at                    | Jejak aktivitas       |

### Tabel inovasi dan pendukung

| Tabel                    | Fungsi                                 |
| ------------------------ | -------------------------------------- |
| `task_assignees`         | Penanggung jawab tugas                 |
| `task_dependencies`      | Prasyarat antar tugas                  |
| `contribution_snapshots` | Riwayat laporan kontribusi per periode |
| `checklist_items`        | Rincian langkah dalam tugas            |
| `labels`, `task_labels`  | Penandaan tugas                        |
| `project_invitations`    | Undangan anggota                       |
| `notifications`          | Pemberitahuan                          |

## 4. Repositori dan Inisialisasi Proyek

**Tautan Repositori GitHub:** https://github.com/koutasatouu/TeamFlow

Dosen (supriyanto@uad.ac.id) diundang untuk akses repositori.

**Struktur Folder:**

```
TeamFlow/
├── backend/     Laravel 13 (REST API)
├── frontend/    React + Vite
├── docs/        ERD dan dokumen perencanaan
├── postman/     Koleksi request API
└── README.md
```

**Alur Kolaborasi:** branch `main` dilindungi. Setiap perubahan dikerjakan di branch fitur, lalu digabungkan lewat Pull Request yang di-review anggota lain. Pembagian tugas dicatat di GitHub Issues.

**Status Setup Lingkungan (per 19 Desember 2026):**

| Komponen                                                                  | Status  |
| ------------------------------------------------------------------------- | ------- |
| Repositori, README, dan ERD                                               | Selesai |
| Proteksi branch `main`                                                    | Selesai |
| Project database di Neon                                                  | Selesai |
| Inisialisasi Laravel 13 di `backend/`                                     | Selesai |
| Migration, model, dan JWT di backend (PR #97 dan #100 sudah masuk `main`) | Selesai |
| Inisialisasi React dengan Vite, halaman login dan register (PR #84)       | Selesai |
