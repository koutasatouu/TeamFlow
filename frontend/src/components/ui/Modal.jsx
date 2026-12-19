import { useEffect, useRef } from 'react';
import { X } from 'lucide-react';

/** Dialog modal memakai elemen <dialog>: Esc menutup, fokus dikunci di dalam dialog. */
export function Modal({ open, onClose, title, children, footer, wide = false }) {
  const ref = useRef(null);

  useEffect(() => {
    const dialog = ref.current;
    if (!dialog) return;
    if (open && !dialog.open) {
      dialog.showModal();
      // showModal() memfokuskan tombol Tutup; pindahkan ke isian pertama bila ada (autoFocus React tak jalan saat dialog tertutup).
      dialog.querySelector('input:not([type=checkbox]), textarea, select')?.focus();
    }
    if (!open && dialog.open) dialog.close();
  }, [open]);

  return (
    <dialog ref={ref} className="modal" onClose={onClose} aria-labelledby="modal-title">
      <div className={`modal-box ${wide ? 'max-w-2xl' : ''}`}>
        <div className="mb-4 flex items-start justify-between gap-3">
          <h2 id="modal-title" className="font-display text-xl font-extrabold">
            {title}
          </h2>
          <button type="button" className="btn btn-ghost btn-sm btn-circle" onClick={onClose} aria-label="Tutup">
            <X className="h-4 w-4" aria-hidden="true" />
          </button>
        </div>
        {open && children}
        {open && footer && <div className="modal-action">{footer}</div>}
      </div>
      <form method="dialog" className="modal-backdrop">
        <button aria-label="Tutup dialog" tabIndex={-1} />
      </form>
    </dialog>
  );
}
