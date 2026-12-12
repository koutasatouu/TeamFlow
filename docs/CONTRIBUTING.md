# Cara Berkontribusi di TeamFlow

Baca sekali sebelum mulai. Tujuannya supaya kerjaan tidak saling menimpa dan kontribusi tiap orang kelihatan.

## Sebelum commit pertama

Pakai email yang sama dengan akun GitHub, supaya commit terhitung atas namamu.

```bash
git config user.name "Nama Kamu"
git config user.email "email-akun-github-kamu"
```

## Pembagian folder

| Folder | Isi | Penanggung jawab |
|---|---|---|
| `backend/` | Laravel 13, hanya sebagai REST API | Backend |
| `frontend/` | React, Vite, Tailwind, DaisyUI | Frontend |
| `docs/` | ERD dan dokumen perencanaan | Project Manager |
| `postman/` | Koleksi request | Backend |

Kalau perlu mengubah folder milik orang lain, kabari dulu pemiliknya. `resources/views` di Laravel tidak dipakai, semua tampilan ada di `frontend/`.

## Alur kerja

1. Ambil issue yang ditugaskan kepadamu.
2. Buat branch dari `main` yang terbaru.
   ```bash
   git switch main
   git pull
   git switch -c feat/nama-fitur
   ```
3. Kerjakan, commit kecil-kecil, lalu push.
   ```bash
   git push -u origin feat/nama-fitur
   ```
4. Buka Pull Request ke `main`. Di deskripsinya tulis `Closes #nomor-issue`. Untuk beberapa issue, tulis `Closes` di tiap nomor: `Closes #12, closes #14`.
5. Minta satu anggota lain me-review.
6. Setelah disetujui, merge, lalu hapus branch-nya.

Satu branch untuk satu pekerjaan. Jangan pakai lagi branch yang sudah di-merge.

## Nama branch

| Awalan | Dipakai untuk | Contoh |
|---|---|---|
| `feat/` | fitur baru | `feat/task-crud` |
| `fix/` | perbaikan bug | `fix/login-error` |
| `docs/` | dokumentasi | `docs/postman` |
| `chore/` | konfigurasi dan alat | `chore/lint-format` |

## Pesan commit

Polanya `jenis(area): isi singkat`.

```
feat(auth): tambah endpoint refresh token
fix(board): task tidak pindah saat di-drag
docs(readme): cara menjalankan frontend
```

Hindari pesan seperti "update", "fix", atau "coba lagi".

## Saat me-review

- [ ] Perubahannya sesuai dengan issue
- [ ] Sudah dicoba jalan di komputer sendiri, bukan cuma dibaca
- [ ] Tidak ada `.env`, password, atau connection string
- [ ] Tidak ada `node_modules/`, `vendor/`, atau `dist/`
- [ ] Endpoint baru memeriksa hak akses dan memvalidasi input
- [ ] Nama field di frontend dan backend sama

Tulis komentar yang jelas tentang apa yang perlu diubah. Yang dikomentari kodenya, bukan orangnya.

## Rahasia

- Nilai asli hanya ada di `.env` di komputer masing-masing.
- Kalau menambah variabel baru, tambahkan namanya ke `.env.example` tanpa nilai.
- Connection string dan secret dikirim lewat chat pribadi, bukan grup.
- Kalau ada yang terlanjur ter-push, langsung kabari PM dan **ganti nilainya**. Menghapus commit saja tidak cukup.

## Sebuah tugas dianggap selesai kalau

- Jalan di komputer lain dengan mengikuti README
- PR sudah di-review dan di-merge
- Issue-nya sudah tertutup
