import { useState } from 'react';
import { Button } from '../ui/Button';
import { Field } from '../ui/Field';
import { FormError } from '../ui/FormError';
import { useSubmit } from '../../hooks/useSubmit';
import { toDateInput } from '../../lib/format';

/** Form buat/ubah project. onSave(payload) -> Promise. */
export function ProjectForm({ initial, onSave, onCancel }) {
  const [form, setForm] = useState({
    name: initial?.name || '',
    description: initial?.description || '',
    start_date: toDateInput(initial?.start_date),
    deadline: toDateInput(initial?.deadline),
  });
  const { submit, loading, errors, message } = useSubmit(async () => {
    await onSave({
      name: form.name.trim(),
      description: form.description.trim() || null,
      start_date: form.start_date || null,
      deadline: form.deadline || null,
    });
  });
  const set = (e) => setForm((f) => ({ ...f, [e.target.name]: e.target.value }));

  return (
    <form onSubmit={submit} className="space-y-3" noValidate>
      <FormError message={message} />
      <Field label="Nama project" name="name" value={form.name} onChange={set} error={errors.name} maxLength={150} required autoFocus />
      <Field as="textarea" label="Deskripsi" name="description" rows={3} value={form.description} onChange={set} error={errors.description} />
      <div className="grid grid-cols-2 gap-3">
        <Field type="date" label="Mulai" name="start_date" value={form.start_date} onChange={set} error={errors.start_date} />
        <Field type="date" label="Tenggat" name="deadline" value={form.deadline} onChange={set} error={errors.deadline} />
      </div>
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
