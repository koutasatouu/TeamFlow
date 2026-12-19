import { Link } from 'react-router-dom';

export function NotFoundPage() {
  return (
    <div className="flex min-h-dvh flex-col items-center justify-center gap-3 bg-base-200 p-6 text-center">
      <p className="font-display text-6xl font-black text-primary">404</p>
      <h1 className="font-display text-xl font-extrabold">Halaman tidak ditemukan</h1>
      <Link to="/projects" className="btn btn-primary rounded-full">
        Ke daftar project
      </Link>
    </div>
  );
}
