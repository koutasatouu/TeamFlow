# Uji API TeamFlow — #95

Pengujian dijalankan melalui koleksi Postman v2.1 menggunakan Newman 6.2.3 pada backend Laravel lokal (PHP 8.4.29) dan database SQLite sementara. Commit backend yang diuji adalah 7ff4a8159dc1. Data pengujian memakai akun dan project sintetis.

## Hasil

- Seluruh **37 request** menyelesaikan pengujian dengan status HTTP yang diharapkan. Cakupannya meliputi autentikasi, project, anggota, kolom, task, komentar, dan riwayat aktivitas, termasuk rute yang menerima PUT maupun PATCH.
- Validasi nama project kosong menghasilkan **422**. Menambahkan anggota yang sudah terdaftar di project dan menghapus kolom yang masih berisi task menghasilkan **409**.
- Run awal menghasilkan 8 kegagalan assert field. Setelah ditelaah, 6 berasal dari ekspektasi pengujian yang keliru, misalnya mengharapkan objek anggota bersarang dan memakai nama field `done_at`. Koleksi terlampir memakai nama field yang dipakai frontend dan respons backend. Versi akhir ini sudah diperiksa struktur JSON dan sintaks skripnya. Angka di atas adalah hasil run awal.
- Dua perbedaan kontrak respons berikut teramati langsung. Pengujian ini memakai SQLite lokal, sehingga hasilnya belum diverifikasi pada PostgreSQL/Neon.

## Draf laporan GitHub Issues

### POST /api/projects tidak menyertakan status saat memakai nilai bawaan

Langkah: buat project dengan `name` dan tanpa `status`, kemudian ambil project yang sama dengan `GET /api/projects/{project}`.

Aktual: respons `201` tidak memuat `data.status`. Respons `200` dari GET menampilkan field itu.

Harapan: respons pembuatan menampilkan `data.status` yang sama dengan respons detail, agar konsumen bisa memakai hasil operasi create langsung.

### POST /api/projects/{project}/columns tidak menyertakan is_done_column saat memakai nilai bawaan

Langkah: buat kolom dengan `name` dan tanpa `is_done_column`, kemudian ambil daftar kolom project.

Aktual: respons `201` tidak memuat `data.is_done_column`. Pada respons daftar, kolom yang sama memiliki field tersebut.

Harapan: respons pembuatan menyertakan `data.is_done_column` bertipe boolean, konsisten dengan respons daftar.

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

1. Nyalakan backend TeamFlow dengan database khusus pengujian dan migrasi yang sudah dijalankan.
2. Impor `postman/teamflow-api-qa.postman_collection.json` ke Postman. Sesuaikan variabel koleksi `baseUrl` dengan alamat API lokal, misalnya `http://localhost:8000/api`.
3. Jalankan semua request berurutan lewat **Run collection**. Setiap run membuat dua akun uji dan satu project, lalu menghapus project beserta data terkait pada akhir rangkaian. Dua akun uji tetap ada di database pengujian.

Untuk menjalankan dari terminal PowerShell dengan Newman:

```powershell
pnpm.cmd dlx newman@6 run postman/teamflow-api-qa.postman_collection.json --env-var "baseUrl=http://localhost:8000/api"
```

Dua assertion field yang dijelaskan dalam draf laporan menguji kontrak yang diharapkan dan dapat gagal sampai respons backend konsisten.
