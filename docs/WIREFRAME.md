# Wireframe TeamFlow

> **Catatan asal dokumen.** Wireframe ini **diturunkan dari antarmuka yang sudah dibangun** (`frontend/src/pages/` dan `frontend/src/components/`), bukan dibuat sebelum desain. Fungsinya mendokumentasikan susunan halaman untuk Milestone 1 dan menjadi acuan bila UI diubah. Bila kode berubah, dokumen ini perlu disesuaikan.

Diagram memakai teks biasa (monospace) agar tampil di GitHub tanpa alat tambahan. Tanda `[ ]` adalah input, `( )` tombol, `<...>` tautan, dan `{...}` isi yang diambil dari API.

## Peta halaman dan rute

Sumber: `frontend/src/App.jsx`.

```mermaid
flowchart LR
    root["/"] --> projects
    subgraph tamu["Halaman tamu (GuestOnly)"]
        login["/login"]
        register["/register"]
        forgot["/forgot-password"]
    end
    subgraph masuk["Perlu login (RequireAuth + AppShell)"]
        projects["/projects"]
        board["/projects/:projectId"]
        members["/projects/:projectId/members"]
        task["/projects/:projectId/tasks/:taskId"]
    end
    login --> register
    login --> forgot
    login -->|berhasil| projects
    projects --> board
    board --> members
    board --> task
    nf["* (404)"]
```

- Pengguna yang sudah login dan membuka halaman tamu diarahkan ke `/projects`; yang belum login dan membuka halaman terlindungi diarahkan ke `/login`.
- `/signup` dialihkan ke `/register`. Rute yang tidak dikenal menampilkan halaman 404.

## Kerangka halaman setelah login (AppShell)

Dipakai oleh daftar project, papan, anggota, dan detail task (`AppShell.jsx`, `Navbar.jsx`, `Sidebar.jsx`).

```text
+--------------------------------------------------------------------+
| [=] TeamFlow                                        (B) Nama pengguna v|   <- Navbar (sticky)
+----------------+---------------------------------------------------+
| Semua project  |                                                   |
|                |   <isi halaman (PageContainer):                   |
| Project ini *  |    breadcrumb, judul, deskripsi, tombol aksi,     |
|  Papan kanban  |    lalu konten>                                   |
|  Anggota       |                                                   |
+----------------+---------------------------------------------------+
  Sidebar (tetap di layar lebar, laci di layar kecil)
  * "Project ini" hanya muncul saat sebuah project dibuka.
  Tombol [=] hanya terlihat di layar kecil untuk membuka laci.
  Menu akun: email, lalu (Keluar).
```

## Tata letak halaman autentikasi

Login, register, dan lupa password memakai `AuthLayout.jsx`.

```text
Desktop (lg ke atas)                       Mobile
+---------------------+------------------+ +----------------------+
|  TeamFlow           |                  | |  TeamFlow            |
|                     |       (ikon)     | |  [maskot]            |
|     [maskot]        |   Judul          | +----------------------+
|                     |   Subjudul       | |   Judul              |
|  Slogan + deskripsi |   [ form ]       | |   Subjudul           |
|  [PM][FE][BE] badge |                  | |   [ form ]           |
+---------------------+------------------+ +----------------------+
```

## 1. Login (`/login`)

```text
Selamat datang kembali
Masuk untuk melanjutkan tugas tim kamu

  (kotak galat umum, muncul bila gagal)
  Email
  [ nama@kampus.ac.id                      ]
  Kata sandi                      (mata: tampil/sembunyi)
  [ Masukkan kata sandi                    ]
                         <Lupa kata sandi?>
  ( Masuk )

  Belum punya akun? <Daftar sekarang>
```

Validasi di sisi klien: email dan kata sandi wajib diisi. Galat dari API ditampilkan di atas form.

## 2. Register (`/register`)

```text
Buat akun TeamFlow
Daftar gratis dan mulai atur proyek kelompokmu

  Nama lengkap
  [ Contoh: Raka Pratama                   ]
  Email
  [ nama@kampus.ac.id                      ]
  Kata sandi                      (mata)
  [ Minimal 8 karakter                     ]
  [####----]  indikator kekuatan kata sandi
  Konfirmasi kata sandi           (mata)
  [ Ulangi kata sandi                      ]
  ( Buat Akun )

  Sudah punya akun? <Masuk>
```

## 3. Lupa password (`/forgot-password`)

```text
Lupa kata sandi?
Masukkan email terdaftar dan kami akan kirimkan tautan pemulihan

  (kotak galat)
  Email terdaftar
  [ nama@kampus.ac.id                      ]
  ( Kirim Tautan Reset )

  <Kembali ke halaman masuk>
```

Status setelah terkirim (judul "Periksa kotak masukmu"): pesan sukses, tombol (Gunakan email lain), dan tautan kembali ke login.

> **Status fitur:** backend belum punya endpoint atur ulang kata sandi. `authService.forgotPassword` sengaja melempar galat "Fitur atur ulang kata sandi belum tersedia", jadi saat ini pengguna melihat kotak galat, bukan status terkirim.

## 4. Daftar project (`/projects`)

Di dalam AppShell. Sumber: `ProjectsPage.jsx`.

```text
Project                                              ( + Project baru )
Semua project yang kamu ikuti.

+---------------------+ +---------------------+ +---------------------+
| Nama project  [Owner]| | Nama project [Anggota]| | Nama project [Pengamat]|
| Deskripsi (2 baris)  | | Deskripsi             | | Deskripsi            |
| Tenggat 12 Jan 2027  | | Tenggat ...           | |                      |
+---------------------+ +---------------------+ +---------------------+
   (kartu menautkan ke papan; grid 1/2/3 kolom sesuai lebar layar)
```

Keadaan lain: kerangka memuat (skeleton), kotak galat dengan tombol coba lagi, dan keadaan kosong "Belum ada project" dengan tombol (Buat project). (+ Project baru) membuka modal **Project baru** berisi `ProjectForm`.

## 5. Papan kanban (`/projects/:projectId`)

Sumber: `BoardPage.jsx`, `BoardColumn.jsx`, `TaskCard.jsx`.

```text
Project / Papan · peran kamu: Owner
Nama project                      (Pengaturan) (+ Kolom) (+ Task)
Deskripsi project
 (Pengaturan dan Kolom hanya owner; Task untuk owner dan anggota)

+-------------------+ +-------------------+ +-------------------+
| To Do   [2] (e)(x)| | In Progress [1]   | | Done (v) [1]      |
|                   | |                   | |                   |
| +---------------+ | | +---------------+ | | +---------------+ |
| | Judul task     | | | | Judul task     | | | | Judul task     | |
| | [Prioritas] tgl| | | | [Prioritas] tgl| | | | [Prioritas] tgl| |
| | [Pindah ke: v ]| | | | [Pindah ke: v ]| | | | [Pindah ke: v ]| |
| +---------------+ | | +---------------+ | | +---------------+ |
|                   | |                   | |                   |
| (+ Tambah task)   | | (+ Tambah task)   | | (+ Tambah task)   |
+-------------------+ +-------------------+ +-------------------+
 <-- digulir mendatar bila kolom banyak -->
```

- Judul kartu menautkan ke detail task.
- Kartu dapat diseret antar kolom (owner dan anggota). Pilihan "Pindah ke" menjadi alternatif keyboard. Pemindahan bersifat optimistis dan dikembalikan bila server menolak.
- Ikon pensil (e) dan tong sampah (x) di judul kolom hanya untuk owner. Centang (v) menandai kolom selesai.
- Pengamat (viewer) hanya melihat; tidak ada tombol tambah, seret, atau pindah.
- Kolom kosong: "Belum ada task". Papan tanpa kolom: "Papan belum punya kolom".
- Dialog: Task baru, Kolom baru/Ubah kolom, Pengaturan project (dengan tombol Hapus project), dan konfirmasi hapus kolom atau project.

## 6. Detail task dan komentar (`/projects/:projectId/tasks/:taskId`)

Sumber: `TaskDetailPage.jsx`.

```text
Project / Nama project / Task
Judul task                                     (Ubah) (Hapus)
                                          (hanya owner dan anggota)
+------------------------------------------+ +----------------------+
| Deskripsi                                | | KOLOM                |
| Teks deskripsi, atau "Belum ada          | | To Do                |
| deskripsi."                              | | PRIORITAS            |
+------------------------------------------+ | [High]               |
| Komentar                                 | | TENGGAT              |
|                                          | | 12 Jan 2027          |
| +--------------------------------------+ | | DIBUAT OLEH          |
| | Siti Member · 20 Des 2026 10:15  (x) | | | Budi Owner           |
| | Isi komentar                         | | | SELESAI (bila ada)   |
| +--------------------------------------+ | | 20 Des 2026 14:00    |
| +--------------------------------------+ | +----------------------+
| | Budi Owner · 20 Des 2026 10:20 diubah| |
| | Isi komentar                         | |
| +--------------------------------------+ |
|                                          |
| Tulis komentar                           |
| [                                      ] |
| [                                      ] |
|                               ( Kirim )  |
+------------------------------------------+
  Kolom kiri (2/3 lebar), panel info kanan (1/3); tumpuk di layar kecil.
```

- (x) hapus komentar tampil untuk penulis komentar atau owner.
- Pengamat tidak melihat form komentar; diganti teks "Pengamat hanya dapat membaca komentar."
- Komentar kosong menampilkan "Belum ada komentar". (Ubah) membuka modal **Ubah task**; (Hapus) meminta konfirmasi.

## 7. Anggota project (`/projects/:projectId/members`)

Sumber: `MembersPage.jsx`.

```text
<- Kembali ke papan
Anggota                                         ( Tambah anggota )
Nama project                                     (hanya owner)

+--------------+-----------------+-----------+------------+----------+
| Nama         | Email           | Peran     | Bergabung  |          |
+--------------+-----------------+-----------+------------+----------+
| Budi [kamu]  | budi@...        | Owner     | 19 Des 2026|          |
| Siti         | siti@...        | [Anggota v]| 19 Des 2026| (Keluarkan)|
| Andi         | andi@...        | [Pengamat v]| 19 Des 2026| (Keluarkan)|
+--------------+-----------------+-----------+------------+----------+
```

- Owner dapat mengubah peran anggota lain (Anggota atau Pengamat) lewat dropdown dan mengeluarkan mereka. Baris owner terkunci.
- Anggota biasa melihat tombol (Keluar) hanya pada barisnya sendiri.
- Modal **Tambah anggota**: `[Email anggota (sudah terdaftar)]`, `[Peran v]` (Anggota: bisa mengubah task, Pengamat: hanya membaca), tombol (Batal) dan (Tambah).

## 8. Halaman 404 (`*`)

Sumber: `NotFoundPage.jsx`. Tanpa AppShell, di tengah layar.

```text
                  404
      Halaman tidak ditemukan

        ( Ke daftar project )
```

## Komponen bersama

| Komponen | Berkas | Dipakai untuk |
|---|---|---|
| `AppShell`, `Navbar`, `Sidebar`, `PageContainer` | `components/layout/` | Kerangka halaman setelah login |
| `AuthLayout`, `AuthInput`, `TeamFlowLogo`, `TeamMascotCanvas` | `components/` | Halaman login, register, lupa password |
| `BoardColumn`, `TaskCard`, `TaskForm`, `ColumnForm` | `components/board/` | Papan dan form task/kolom |
| `ProjectForm` | `components/project/` | Buat dan ubah project |
| `Modal`, `ConfirmDialog`, `Button`, `Field`, `Badge`, `EmptyState`, `ErrorState`, `Skeleton`, `FormError`, `Toast` | `components/ui/` | Dialog, tombol, form, dan keadaan kosong/galat/memuat |

## Belum ada di UI

Dependensi antar task, penugasan task, dan laporan kontribusi belum punya halaman maupun endpoint, sehingga tidak digambar di sini.
