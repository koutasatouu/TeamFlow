import { useState } from 'react';
import { Button } from '../ui/Button';
import { Field } from '../ui/Field';
import { FormError } from '../ui/FormError';
import { useSubmit } from '../../hooks/useSubmit';

export function ColumnForm({ initial, onSave, onCancel }) {
  const [name, setName] = useState(initial?.name || '');
  const [done, setDone] = useState(Boolean(initial?.is_done_column));
  const { submit, loading, errors, message } = useSubmit(() => onSave({ name: name.trim(), is_done_column: done }));

  return (
    <form onSubmit={submit} className="space-y-3" noValidate>
      <FormError message={message} />
      <Field label="Nama kolom" value={name} onChange={(e) => setName(e.target.value)} error={errors.name} maxLength={100} required autoFocus />
      <label className="flex cursor-pointer items-center gap-2 text-sm">
        <input type="checkbox" className="checkbox checkbox-sm checkbox-primary" checked={done} onChange={(e) => setDone(e.target.checked)} />
        Task di kolom ini dianggap selesai
      </label>
      <div className="modal-action">
        <Button variant="ghost" onClick={onCancel} disabled={loading}>
          Batal
        </Button>
        <Button type="submit" loading={loading}>
          Simpan
        </Button>
      </div>
    </form>
  );
}
