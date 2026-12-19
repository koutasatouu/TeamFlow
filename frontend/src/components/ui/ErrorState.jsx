import { AlertCircle } from 'lucide-react';
import { Button } from './Button';

/** Pesan error halaman penuh dengan tombol coba lagi. */
export function ErrorState({ error, onRetry }) {
  const message = typeof error === 'string' ? error : error?.message || 'Terjadi kesalahan. Coba lagi.';
  return (
    <div role="alert" className="flex flex-col items-center gap-3 rounded-box border border-error/30 bg-error/5 px-6 py-10 text-center">
      <AlertCircle className="h-8 w-8 text-error" aria-hidden="true" />
      <p className="max-w-md text-sm">{message}</p>
      {onRetry && (
        <Button variant="outline" size="sm" onClick={onRetry}>
          Coba lagi
        </Button>
      )}
    </div>
  );
}
