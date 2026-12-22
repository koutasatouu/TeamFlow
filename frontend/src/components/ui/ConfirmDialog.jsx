import { useState } from 'react';
import { Button } from './Button';
import { FormError } from './FormError';
import { Modal } from './Modal';

/** Konfirmasi aksi berbahaya (hapus). onConfirm boleh async; error ditampilkan di dalam dialog. */
export function ConfirmDialog({ open, title, message, confirmLabel = 'Hapus', onConfirm, onClose }) {
  const [state, setState] = useState({ loading: false, error: '' });

  const confirm = async () => {
    setState({ loading: true, error: '' });
    try {
      await onConfirm();
      setState({ loading: false, error: '' });
    } catch (error) {
      setState({ loading: false, error: error.message });
    }
  };

  const handleClose = () => {
    if (state.loading) return;
    setState({ loading: false, error: '' });
    onClose();
  };

  return (
    <Modal
      open={open}
      onClose={handleClose}
      title={title}
      footer={
        <>
          <Button variant="ghost" onClick={handleClose} disabled={state.loading}>
            Batal
          </Button>
          <Button variant="danger" loading={state.loading} onClick={confirm}>
            {confirmLabel}
          </Button>
        </>
      }
    >
      <p className="mb-3 text-sm">{message}</p>
      <FormError message={state.error} />
    </Modal>
  );
}
