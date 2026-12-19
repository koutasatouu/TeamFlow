# Panduan Tema dan Komponen Frontend

Dokumen singkat untuk menjawab issue #30 (tema DaisyUI dan panduan komponen) dan #32 (terapkan tema).

## Tema `teamflow`

Didefinisikan di `frontend/src/index.css` lewat `@plugin "daisyui/theme"` dan dipasang di `<html data-theme="teamflow">`. Warnanya mengikuti halaman login/register.

| Peran | Nilai | Dipakai untuk |
|---|---|---|
| `primary` | `#2563eb` | tombol utama, tautan, fokus |
| `secondary` / `neutral` | `#111318` | tombol gelap, teks tebal |
| `base-100/200/300` | `#ffffff` / `#f6f8fb` / `#e5e7eb` | kartu, latar halaman, garis |
| `success` / `warning` / `error` / `info` | hijau, oranye, merah, biru muda | status dan toast |

Font judul `Nunito`, teks `DM Sans`. Sudut membulat besar (`--radius-box: 1rem`), tanpa bayangan berat.

Pakai kelas semantik DaisyUI (`bg-base-200`, `text-primary`, `btn-primary`), jangan menulis hex langsung di komponen baru.

## Struktur komponen

| Folder | Isi |
|---|---|
| `components/layout/` | `AppShell` (Navbar + Sidebar + isi), `Navbar`, `Sidebar`, `PageContainer` |
| `components/ui/` | `Button`, `Modal`, `Toast` (+ `ToastProvider`), `Skeleton`, `EmptyState`, `ErrorState`, `Field` |
| `components/board/` | `BoardColumn`, `TaskCard`, `TaskForm` |
| `pages/` | satu file per halaman |
| `services/` | akses API (`api.js` memakai `fetch`), satu file per sumber daya |
| `context/` | `AuthContext` |

## Aturan komponen

1. Satu komponen, satu tanggung jawab, props lewat objek yang jelas. Komponen UI tidak memanggil API.
2. Semua teks dari pengguna ditulis sebagai teks React (`{task.title}`). Jangan memakai `dangerouslySetInnerHTML`.
3. Setiap halaman yang mengambil data wajib punya tiga keadaan: loading (`Skeleton`), error (`ErrorState` dengan tombol coba lagi), dan kosong (`EmptyState`).
4. Aksi yang mengubah data memberi umpan balik lewat `Toast` dan menonaktifkan tombol selama proses (`Button loading`).
5. Pesan 422 dari backend ditampilkan per kolom lewat `Field error=...`.
6. Dialog (`Modal`) bisa ditutup dengan Esc dan fokus berpindah ke dalamnya.
