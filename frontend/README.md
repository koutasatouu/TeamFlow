# TeamFlow Frontend

Antarmuka web **TeamFlow** dibangun menggunakan React, Vite, Tailwind CSS v4, dan DaisyUI v5.

## Prasyarat

- Node.js 20+
- npm 10+

## Cara Menjalankan di Lokal

1. Masuk ke folder `frontend`:

   ```bash
   cd frontend
   ```

2. Pasang dependensi:

   ```bash
   npm install
   ```

3. Salin file environment contoh dan sesuaikan alamat API backend:

   ```bash
   cp .env.example .env
   ```

   Isi `VITE_API_URL` (default lokal mengarah ke Laravel):

   ```env
   VITE_API_URL=http://localhost:8000/api
   ```

4. Jalankan server development:

   ```bash
   npm run dev
   ```

   Aplikasi berjalan di `http://localhost:5173`.

## Script yang Tersedia

| Perintah | Fungsi |
|---|---|
| `npm run dev` | Menjalankan server development Vite |
| `npm run build` | Build aplikasi untuk produksi ke folder `dist/` |
| `npm run preview` | Pratinjau hasil build produksi |
| `npm run lint` | Mengecek kode dengan ESLint |
| `npm run format` | Merapikan format kode dengan Prettier |

## Struktur Folder

```text
frontend/src/
├── components/   # Komponen UI reusable (AuthLayout, AuthInput, maskot, logo)
├── pages/        # Halaman aplikasi (LoginPage, RegisterPage, ForgotPasswordPage)
├── services/     # Konfigurasi Axios & service pemanggil API
├── App.jsx       # Definisi rute React Router
├── index.css     # Konfigurasi Tailwind CSS, DaisyUI, dan token desain
└── main.jsx      # Entry point React
```
