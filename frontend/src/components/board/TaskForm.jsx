import { useState } from 'react';
import { Button } from '../ui/Button';
import { Field } from '../ui/Field';
import { FormError } from '../ui/FormError';
import { PRIORITY_OPTIONS } from '../ui/Badge';
import { useSubmit } from '../../hooks/useSubmit';
import { useFetch } from '../../hooks/useFetch';
import { boardService } from '../../services/boardService';
import { projectService } from '../../services/projectService';
import { toDateInput } from '../../lib/format';

/**
 * Form task. `columns` ditampilkan sebagai pilihan kolom hanya saat membuat task baru
 * (memindah kolom task yang sudah ada lewat endpoint /move, bukan form ini).
 */
export function TaskForm({ projectId, initial, columns, onSaved, onPartialSave, onCancel }) {
  const members = useFetch((signal) => projectService.members(projectId, { signal }), [projectId]);
  const [savedId, setSavedId] = useState(null);
  const [selected, setSelected] = useState(() => (initial?.assignees ?? []).map((user) => user.id));
  const options = members.data ?? [];
  const former = (initial?.assignees ?? []).filter(
    (user) => !options.some((m) => m.user_id === user.id)
  );
  const [form, setForm] = useState({
    title: initial?.title || '',
    description: initial?.description || '',
    priority: initial?.priority || 'medium',
    weight: initial?.weight ?? 1,
    due_date: toDateInput(initial?.due_date),
    column_id: initial?.column_id ?? columns?.[0]?.id ?? '',
  });
  const { submit, loading, errors, message } = useSubmit(async () => {
    const payload = {
      title: form.title.trim(),
      description: form.description.trim() || null,
      priority: form.priority,
      weight: Number(form.weight),
      due_date: form.due_date || null,
    };
    const id = initial?.id ?? savedId;
    if (!id) payload.column_id = Number(form.column_id);
    const task = id
      ? await boardService.updateTask(projectId, id, payload)
      : await boardService.createTask(projectId, payload);
    try {
      await boardService.syncAssignees(projectId, task, selected);
    } catch (error) {
      // Task sudah tersimpan. Saat dicoba lagi, perbarui ID ini agar tidak membuat duplikat.
      setSavedId(task.id);
      onPartialSave();
      throw error;
    }
    onSaved();
  });
  const set = (e) => setForm((f) => ({ ...f, [e.target.name]: e.target.value }));

  return (
    <form onSubmit={submit} className="space-y-3" noValidate>
      {savedId && (
        <p role="status" className="text-sm font-medium">
          Task sudah tersimpan. Penanggung jawab belum sepenuhnya diperbarui. Periksa pilihan lalu
          simpan lagi.
        </p>
      )}
      <FormError message={message} />
      <fieldset disabled={loading} className="min-w-0 space-y-3">
        <Field
          label="Judul task"
          name="title"
          value={form.title}
          onChange={set}
          error={errors.title}
          maxLength={200}
          required
          autoFocus
        />
        <Field
          as="textarea"
          label="Deskripsi"
          name="description"
          rows={4}
          value={form.description}
          onChange={set}
          error={errors.description}
        />
        <div className="grid grid-cols-2 gap-3">
          <Field
            as="select"
            label="Prioritas"
            name="priority"
            value={form.priority}
            onChange={set}
            error={errors.priority}
          >
            {PRIORITY_OPTIONS.map((o) => (
              <option key={o.value} value={o.value}>
                {o.label}
              </option>
            ))}
          </Field>
          <Field
            type="date"
            label="Tenggat"
            name="due_date"
            value={form.due_date}
            onChange={set}
            error={errors.due_date}
          />
        </div>
        <div className="grid gap-3 sm:grid-cols-2">
          <Field
            as="select"
            label="Bobot"
            name="weight"
            value={form.weight}
            onChange={set}
            error={errors.weight}
          >
            {[1, 2, 3, 4, 5].map((weight) => (
              <option key={weight} value={weight}>
                {weight}
              </option>
            ))}
          </Field>
          {columns && !savedId && (
            <Field
              as="select"
              label="Kolom"
              name="column_id"
              value={form.column_id}
              onChange={set}
              error={errors.column_id}
            >
              {columns.map((c) => (
                <option key={c.id} value={c.id}>
                  {c.name}
                </option>
              ))}
            </Field>
          )}
        </div>
        <fieldset className="space-y-2" aria-invalid={Boolean(errors.user_id)}>
          <legend className="pl-1 text-sm font-medium">Penanggung jawab</legend>
          {members.loading ? (
            <p role="status">Memuat anggota…</p>
          ) : members.error ? (
            <div role="alert">
              Daftar anggota gagal dimuat.{' '}
              <Button variant="outline" size="sm" onClick={() => members.reload()}>
                Coba lagi
              </Button>
            </div>
          ) : (
            <div className="grid max-h-36 gap-1 overflow-y-auto rounded-box border border-base-300 p-2 sm:grid-cols-2">
              {!options.length && !former.length && <p className="text-sm">Belum ada anggota.</p>}
              {[
                ...options,
                ...former.map((user) => ({ user_id: user.id, name: user.name, former: true })),
              ].map((member) => (
                <label
                  key={member.user_id}
                  className="flex cursor-pointer items-center gap-2 rounded-lg p-2 text-sm hover:bg-base-200"
                >
                  <input
                    type="checkbox"
                    className="checkbox checkbox-primary checkbox-sm"
                    checked={selected.includes(member.user_id)}
                    onChange={(e) => {
                      const checked = e.target.checked;
                      setSelected((ids) =>
                        checked
                          ? [...ids, member.user_id]
                          : ids.filter((id) => id !== member.user_id)
                      );
                    }}
                  />
                  <span className="min-w-0 break-words">
                    {member.name}
                    {member.former && ' (sudah keluar)'}
                  </span>
                </label>
              ))}
            </div>
          )}
          {errors.user_id && (
            <p role="alert" className="text-sm text-error">
              {errors.user_id}
            </p>
          )}
        </fieldset>
      </fieldset>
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
