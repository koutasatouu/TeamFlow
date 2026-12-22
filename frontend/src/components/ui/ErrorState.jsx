import { AlertCircle, Clock, ShieldAlert, WifiOff } from 'lucide-react';
import { Button } from './Button';

function metaForError(error) {
  if (!error || typeof error === 'string') {
    return { title: 'Gagal memuat data', icon: AlertCircle };
  }
  if (error.isNetwork) {
    return { title: 'Tidak dapat terhubung ke server', icon: WifiOff };
  }
  if (error.status === 403) {
    return { title: 'Akses ditolak', icon: ShieldAlert };
  }
  if (error.status === 404) {
    return { title: 'Data tidak ditemukan', icon: AlertCircle };
  }
  if (error.status === 429) {
    return { title: 'Terlalu banyak permintaan', icon: Clock };
  }
  return { title: 'Gagal memuat data', icon: AlertCircle };
}

/** Pesan error halaman penuh dengan tombol coba lagi. */
export function ErrorState({ error, onRetry }) {
  const message = typeof error === 'string' ? error : error?.message || 'Terjadi kesalahan. Coba lagi.';
  const { title, icon: Icon } = metaForError(error);

  return (
    <div role="alert" className="flex flex-col items-center gap-3 rounded-box border border-error/30 bg-error/5 px-6 py-10 text-center">
      <Icon className="h-8 w-8 text-error" aria-hidden="true" />
      <div className="space-y-1">
        <h2 className="font-display text-base font-extrabold">{title}</h2>
        <p className="max-w-md text-sm text-base-content/80">{message}</p>
      </div>
      {onRetry && (
        <Button variant="outline" size="sm" onClick={onRetry}>
          Coba lagi
        </Button>
      )}
    </div>
  );
}
