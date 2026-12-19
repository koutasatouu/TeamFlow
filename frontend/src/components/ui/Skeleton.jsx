/** Kotak abu-abu berdenyut sebagai pengganti konten saat loading. */
export function Skeleton({ className = '' }) {
  return <div className={`skeleton ${className}`} aria-hidden="true" />;
}

/** Beberapa baris skeleton dengan label untuk pembaca layar. */
export function SkeletonList({ count = 3, itemClassName = 'h-20 w-full' }) {
  return (
    <div role="status" aria-label="Memuat data" className="space-y-3">
      {Array.from({ length: count }, (_, i) => (
        <Skeleton key={i} className={itemClassName} />
      ))}
    </div>
  );
}
