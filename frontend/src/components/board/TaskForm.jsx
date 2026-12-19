import { useState } from 'react';
import { Button } from '../ui/Button';
import { Field } from '../ui/Field';
import { FormError } from '../ui/FormError';
import { PRIORITY_OPTIONS } from '../ui/Badge';
import { useSubmit } from '../../hooks/useSubmit';
import { toDateInput } from '../../lib/format';

/**
 * Form task. `columns` ditampilkan sebagai pilihan kolom hanya saat membuat task baru
 * (memindah kolom task yang sudah ada lewat endpoint /move, bukan form ini).
 */
export function TaskForm({ initial, columns, onSave, onCancel }) {
  const [form, setForm] = useState({
    title: initial?.title || '',
    description: initial?.description || '',
    priority: initial?.priority || 'medium',
    due_date: toDateInput(initial?.due_date),
    column_id: initial?.column_id ?? columns?.[0]?.id ?? '',
  });
  const { submit, loading, errors, message } = useSubmit(async () => {
    const payload = {
      title: form.title.trim(),
      description: form.description.trim() || null,
      priority: form.priority,
      due_date: form.due_date || null,
    };
    if (columns) payload.column_id = Number(form.column_id);
    await onSave(payload);
  });
  const set = (e) => setForm((f) => ({ ...f, [e.target.name]: e.target.value }));

  return (
    <form onSubmit={submit} className="space-y-3" noValidate>
      <FormError message={message} />
      <Field label="Judul task" name="title" value={form.title} onChange={set} error={errors.title} maxLength={200} required autoFocus />
      <Field as="textarea" label="Deskripsi" name="description" rows={4} value={form.description} onChange={set} error={errors.description} />
      <div className="grid grid-cols-2 gap-3">
        <Field as="select" label="Prioritas" name="priority" value={form.priority} onChange={set} error={errors.priority}>
          {PRIORITY_OPTIONS.map((o) => (
            <option key={o.value} value={o.value}>
              {o.label}
            </option>
          ))}
        </Field>
        <Field type="date" label="Tenggat" name="due_date" value={form.due_date} onChange={set} error={errors.due_date} />
      </div>
      {columns && (
        <Field as="select" label="Kolom" name="column_id" value={form.column_id} onChange={set} error={errors.column_id}>
          {columns.map((c) => (
            <option key={c.id} value={c.id}>
              {c.name}
            </option>
          ))}
        </Field>
      )}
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
