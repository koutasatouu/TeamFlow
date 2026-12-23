# Uji API TeamFlow

Dokumen ini menjelaskan koleksi Postman `postman/teamflow-api-qa.postman_collection.json` dan cara menjalankannya. Koleksi berisi dua bagian:

1. **Jalur sukses (#95, 37 request).** Autentikasi, project, anggota, kolom, task, komentar, dan riwayat aktivitas, ditambah satu skenario 422 dan dua skenario 409.
2. **Skenario error dan keamanan Milestone 2 (#93, 156 request, ditambah 16 request penanggung jawab task dari #118).** Folder `Skenario error dan keamanan (Milestone 2)`, dibahas di bawah.

Seluruh data uji sintetis dan dibuat ulang pada setiap run.

## Hasil run terakhir

Dijalankan dengan Newman 6 pada backend lokal (PHP 8.4, `APP_DEBUG=false`) dan database SQLite sementara, lalu diulang pada PostgreSQL di Neon (host langsung, tanpa `-pooler`): 193 request, 505 assertion, 0 gagal. Run di Neon menemukan ID bukan angka dibalas 500, yang sudah diperbaiki.

Setelah folder `10b` (penanggung jawab task, #118) ditambahkan, koleksi dijalankan lagi pada backend lokal (PHP 8.5) dengan SQLite sementara: 209 request, 543 assertion, 0 gagal. Folder `10b` belum dijalankan di Neon.

| Ukuran | Jumlah |
| --- | --- |
| Request | 209 (37 jalur sukses + 172 skenario) |
| Assertion | 543 |
| Gagal | 0 |

Run yang sama diulang dua kali berturut-turut (dengan jeda satu menit) pada database yang sama dan hasilnya sama. Catatan penting: pada `main` yang belum memuat perbaikan respons create (PR #112), dua assertion lama dari jalur sukses gagal, yaitu kunci `status` pada `POST /projects` dan `is_done_column` pada `POST /projects/{project}/columns`. Setelah PR #112 digabung, keduanya lulus. Assertion skenario baru tidak bergantung pada perbaikan itu.

## Skenario per kode status

Semua skenario ada di folder `Skenario error dan keamanan (Milestone 2)`. Setiap request galat juga memeriksa bahwa body tidak memuat `exception`, `trace`, `file`, atau `line`.

| Kode | Folder | Skenario yang diuji |
| --- | --- | --- |
| 200/201/204 | `09`, `10`, `00`, `11` | Dependensi: tambah (201), daftar (200), hapus (204), pindah ke kolom selesai setelah prasyarat selesai (200). `GET /projects/{p}/contributions` dengan assert bentuk respons dan periode. Persiapan dan pembersihan data. |
| 401 | `01`, `12` | Login password salah, login email tidak terdaftar (pesan sama), tanpa token tanpa Accept JSON, tanpa token dengan Accept JSON, token rusak, tanda tangan token diubah, tanpa skema Bearer, refresh token tidak dikenal, keluar tanpa token. Folder `12`: refresh token lama dipakai ulang (semua sesi akun dicabut), access dan refresh token sesudahnya ditolak, token setelah logout ditolak. |
| 403 | `02` | Viewer membuat, mengubah, menghapus, dan memindahkan task, membuat komentar dan kolom, mengeluarkan anggota lain. Member membuat kolom, mengubah atau menghapus project, mengelola anggota, mengubah atau menghapus komentar orang lain. Bukan anggota membaca project, task, dan laporan project lain. |
| 404 | `03`, `09`, `11` | Project, task, kolom, komentar, dan dependensi yang tidak ada. Id bukan angka. Task, kolom, dan komentar milik project B diakses lewat project A. Email anggota belum terdaftar. Rute tidak ada. Project yang sudah dihapus. |
| 405 | `03` | `DELETE /projects` (rute hanya menerima GET dan POST). |
| 409 | `05` (+ jalur sukses) | Anggota ganda, ubah peran owner, keluarkan owner, hapus kolom yang masih berisi task. |
| 422 | `04`, `09`, `06` | Register email ganda dan password lemah, login tanpa password dan email salah format, `weight` di luar 1 sampai 5, `priority` tidak valid, `due_date` salah format dan tanggal tidak ada, `column_id` milik project lain, deadline sebelum start_date, nama terlalu panjang, tipe data salah, `per_page` terlalu besar, dependensi ke diri sendiri, dependensi ganda, siklus dependensi, prasyarat di project lain, pindah ke kolom selesai selagi prasyarat belum selesai (respons memuat `blocking_tasks`). |
| 429 | `07` | Lima login gagal dengan email yang sama dibalas 401, percobaan keenam dibalas 429 dengan header `Retry-After`. |
| Injeksi dan XSS | `08` | `' OR 1=1 --` pada pencarian `q`, filter aktivitas, email dan password login, dan judul task. `UNION SELECT` pada `q`. Wildcard `%`. `DROP TABLE` pada judul. `<script>alert(1)</script>` pada title, description, komentar, dan nama project. Semua dibalas 200, 201, 401, atau 422, tidak pernah 500, dan payload tersimpan sebagai teks biasa dengan `Content-Type: application/json`. |
| Penanggung jawab task | `10b` | Tunjuk (201) dan lepas (204), `assignees` di daftar dan detail task, penunjukan ganda (409), bukan anggota project atau tanpa `user_id` (422), viewer (403), tanpa token (401), task yang tidak ada atau milik project lain (404). |

### Perilaku yang teramati dan dicatat apa adanya

- **Body JSON rusak dibalas 422, bukan 400.** Laravel membaca body yang tidak bisa diurai sebagai input kosong, jadi yang muncul adalah galat validasi (`errors.name` dan sebagainya). Hal yang sama berlaku untuk `Content-Type: text/plain` dan body berupa array. Backend tidak membalas 400 pada kasus apa pun. Pernyataan "input salah membalas 422" di README lama memang benar.
- **Bukan anggota dibalas 403, bukan 404**, selama project-nya ada. Id project yang benar-benar tidak ada dibalas 404. Konsekuensinya, orang yang sudah login bisa membedakan project yang ada dan yang tidak.
- **Dependensi ganda dibalas 422** (bukan 409), karena diperiksa sebagai aturan validasi.
- **Pesan 404 untuk model memuat nama kelas** (misalnya `No query results for model [App\Models\Project] 999999`). Tidak ada path berkas atau stack trace, tetapi nama kelas internal ikut terlihat.
- **Pemakaian ulang refresh token mencabut seluruh sesi akun itu.** Itu sebabnya folder `12` dijalankan paling akhir.

### Tentang 5xx

Tidak ada skenario 5xx di koleksi. Tidak ada endpoint yang sengaja membalas 5xx, dan memicu 500 dengan cara yang dibuat-buat (misalnya merusak database) tidak aman dan tidak mewakili perilaku API. Penanganan error bekerja begini: semua rute `api/*` selalu dirender sebagai JSON (`shouldRenderJsonWhen` di `bootstrap/app.php`), validasi gagal menjadi 422, model tidak ketemu menjadi 404, dan galat yang tidak tertangani menjadi 500 dengan pesan generik. Saat `APP_DEBUG=false` body 500 tidak memuat stack trace, path berkas, atau SQL. Perilaku 500 itu **belum diuji otomatis** di koleksi ini. Yang diuji adalah bahwa semua respons 4xx tidak memuat kunci `exception`, `trace`, `file`, atau `line`, dan bahwa input bermasalah (tipe data salah, JSON rusak, payload injeksi) menghasilkan 4xx atau 2xx, tidak 500. Bug 500 pada request tanpa token sebelumnya sudah diperbaiki dan dijaga oleh tes backend `UnauthenticatedTest`.

## Field frontend untuk tim Backend

| Halaman atau alur | Field yang dibaca atau dikirim |
| --- | --- |
| Login, daftar, sesi | Respons login dan daftar memakai `user.id`, `user.name`, `user.email`, `access_token`, `refresh_token`. `GET /auth/me` memakai `user`. Refresh menerima `refresh_token` dan mengembalikan pasangan token. |
| Daftar dan detail project | `data` berisi project dengan `id`, `name`, `description`, `deadline` dan `my_role`. Form mengirim `name`, `description`, `start_date`, dan `deadline`. |
| Anggota | Setiap baris `data` berisi `user_id`, `name`, `email`, dan `role`. Field anggota berada langsung pada baris. Tambah anggota menerima `email` dan `role`. |
| Papan | `data[]` berisi kolom dengan `id`, `name`, `position`, `is_done_column`, dan `tasks[]`. Kartu membaca `id`, `title`, `column_id`, `priority`, dan `due_date`. Pemindahan mengirim `column_id` dan opsional `position`. |
| Detail dan formulir task | `data` berisi `id`, `title`, `description`, `priority`, `due_date`, `column_id`, `column.name`, `creator.name`, dan `completed_at`. Form mengirim judul, deskripsi, prioritas, tenggat, dan kolom saat membuat task. |
| Komentar | Setiap baris `data` memakai `id`, `user_id`, `body`, `author.name`, dan `created_at`. Form mengirim `body`. |
| Error dan aktivitas | Frontend membaca `message` dan `errors.{nama_field}` untuk error validasi. Endpoint aktivitas mengembalikan daftar dalam `data`; setiap item menggunakan `user`, `action`, `description`, `subject_type`, dan `created_at`. |

## Menjalankan ulang

1. Siapkan backend dengan database khusus pengujian (jangan memakai database produksi atau Neon), jalankan migrasi, lalu nyalakan server, misalnya `php artisan serve --port=8765`. Pastikan `JWT_SECRET` terisi (minimal 32 karakter).
2. Impor `postman/teamflow-api-qa.postman_collection.json` dan `postman/teamflow.postman_environment.json` ke Postman, pilih environment **TeamFlow - lokal**, dan sesuaikan `baseUrl` bila alamat API berbeda. Environment hanya berisi `baseUrl`, tanpa token atau rahasia.
3. Jalankan seluruh koleksi berurutan lewat **Run collection**. Urutan penting: folder skenario memakai data dari folder `00 Persiapan`, dan folder `12` sengaja terakhir.

Dari terminal PowerShell dengan Newman:

```powershell
pnpm.cmd dlx newman@6 run postman/teamflow-api-qa.postman_collection.json -e postman/teamflow.postman_environment.json
```

Hal yang perlu diperhatikan:

- Rate limit aktif saat pengujian. Register dibatasi 10 kali per menit per IP, dan satu run memakai 7. **Tunggu sekitar satu menit antar-run**, kalau tidak register dibalas 429 dan sisa run gagal. Setiap akun juga dibatasi 120 request per menit; satu run memakai kurang dari itu karena request dibagi ke tiga akun.
- Akun, project, dan task dibuat dengan email acak setiap run. Project dihapus oleh folder `11`; akun uji tetap ada di database pengujian.
- Pencarian dan filter pada skenario injeksi mengharapkan hasil yang tepat, jadi jalankan pada database yang tidak dipakai bersamaan oleh pengguna lain.
