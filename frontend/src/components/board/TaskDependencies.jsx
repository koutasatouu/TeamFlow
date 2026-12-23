import { useState } from 'react';
import { Link } from 'react-router-dom';
import { CheckCircle2, Clock, Link2, LockKeyhole, Plus, Unlink } from 'lucide-react';
import { useFetch } from '../../hooks/useFetch';
import { boardService } from '../../services/boardService';
import { dependencyService } from '../../services/dependencyService';
import { Button } from '../ui/Button';
import { ConfirmDialog } from '../ui/ConfirmDialog';
import { ErrorState } from '../ui/ErrorState';
import { Field } from '../ui/Field';
import { SkeletonList } from '../ui/Skeleton';
import { useToast } from '../ui/Toast';

export function TaskDependencies({ projectId, taskId, canEdit }) {
  const toast = useToast();
  const [removing, setRemoving] = useState(null);
  const { data, loading, error, reload, setData } = useFetch(
    (signal) => dependencyService.get(projectId, taskId, signal),
    [projectId, taskId]
  );

  if (loading) return <SkeletonList itemClassName="h-12" />;
  if (error) return <ErrorState error={error} onRetry={reload} />;

  const remove = async () => {
    await dependencyService.remove(projectId, taskId, removing.id);
    setRemoving(null);
    reload();
    toast.success('Prasyarat dilepas.');
  };

  return (
    <section
      className="card min-w-0 gap-4 border border-base-300 bg-base-100 p-5"
      aria-label="Dependensi task"
    >
      <div className="flex flex-wrap items-center justify-between gap-2">
        <h2 className="flex items-center gap-2 font-display font-extrabold">
          <Link2 size={18} aria-hidden="true" /> Dependensi task
        </h2>
        {data.is_blocked && (
          <span className="badge badge-warning gap-1" role="status">
            <LockKeyhole size={14} aria-hidden="true" /> Terblokir
          </span>
        )}
      </div>
      {data.is_blocked && (
        <p className="rounded-box bg-warning/15 p-3 text-sm">
          Selesaikan {data.blocking_task_ids.length} prasyarat yang masih tertunda sebelum
          menyelesaikan task ini.
        </p>
      )}
      <TaskLinks
        title="Prasyarat"
        projectId={projectId}
        tasks={data.dependencies}
        empty="Belum ada prasyarat."
        onRemove={canEdit ? setRemoving : null}
      />
      {canEdit && (
        <AddPrerequisite
          projectId={projectId}
          taskId={taskId}
          dependencies={data.dependencies}
          onAdded={setData}
        />
      )}
      <div className="border-t border-base-300 pt-3">
        <TaskLinks
          title="Task yang menunggu"
          projectId={projectId}
          tasks={data.dependents}
          empty="Belum ada task yang menunggu."
        />
      </div>
      {removing && (
        <ConfirmDialog
          open
          title="Lepas prasyarat?"
          confirmLabel="Lepas"
          message={`“${removing.title}” tidak lagi menjadi prasyarat. Task tersebut tetap ada di papan.`}
          onClose={() => setRemoving(null)}
          onConfirm={remove}
        />
      )}
    </section>
  );
}

function TaskLinks({ title, projectId, tasks, empty, onRemove }) {
  return (
    <div className="space-y-2 text-sm">
      <h3 className="font-semibold">
        {title} ({tasks.length})
      </h3>
      {!tasks.length && <p className="text-base-content/65">{empty}</p>}
      <ul className="space-y-2">
        {tasks.map((task) => (
          <li
            key={task.id}
            className="flex flex-wrap items-center gap-2 rounded-box bg-base-200 px-3 py-2"
          >
            <Link
              className="link-hover min-w-0 flex-1 basis-36 break-words font-medium text-primary"
              to={`/projects/${projectId}/tasks/${task.id}`}
            >
              {task.title}
            </Link>
            <span className="inline-flex items-center gap-1 text-xs">
              {task.completed_at ? (
                <>
                  <CheckCircle2 size={15} className="text-success" aria-hidden="true" /> Selesai
                </>
              ) : (
                <>
                  <Clock size={15} aria-hidden="true" /> Belum selesai
                </>
              )}
            </span>
            {onRemove && (
              <Button
                size="xs"
                variant="ghost"
                icon={Unlink}
                onClick={() => onRemove(task)}
                aria-label={`Lepas prasyarat ${task.title}`}
              >
                Lepas
              </Button>
            )}
          </li>
        ))}
      </ul>
    </div>
  );
}

function AddPrerequisite({ projectId, taskId, dependencies, onAdded }) {
  const toast = useToast();
  const [choice, setChoice] = useState('');
  const [saving, setSaving] = useState(false);
  const [message, setMessage] = useState('');
  const { data, error, loading, reload } = useFetch(
    (signal) => boardService.board(projectId, { signal }),
    [projectId]
  );
  if (loading) return <SkeletonList count={1} itemClassName="h-10" />;
  if (error) return <ErrorState error={error} onRetry={reload} />;

  const excluded = new Set([Number(taskId), ...dependencies.map((task) => task.id)]);
  const choices = data
    .flatMap((column) => column.tasks ?? [])
    .filter((task) => !excluded.has(task.id));
  if (!choices.length)
    return <p className="text-sm text-base-content/65">Tidak ada task lain yang bisa dipilih.</p>;

  const add = async (event) => {
    event.preventDefault();
    if (!choice || saving) return;
    setSaving(true);
    setMessage('');
    try {
      const result = await dependencyService.add(projectId, taskId, Number(choice));
      onAdded(result);
      setChoice('');
      toast.success('Prasyarat ditambahkan.');
    } catch (err) {
      setMessage(err.errors?.depends_on_task_id?.[0] || err.message);
    } finally {
      setSaving(false);
    }
  };

  return (
    <form onSubmit={add} className="flex flex-col gap-2 sm:flex-row sm:items-start">
      <div className="min-w-0 flex-1">
        <Field
          as="select"
          label="Tambah prasyarat"
          value={choice}
          disabled={saving}
          onChange={(event) => {
            setChoice(event.target.value);
            setMessage('');
          }}
          error={message}
        >
          <option value="">Pilih task dari project ini</option>
          {choices.map((task) => (
            <option key={task.id} value={task.id}>
              {task.title} (#{task.id})
            </option>
          ))}
        </Field>
      </div>
      <Button type="submit" className="sm:mt-6" icon={Plus} disabled={!choice} loading={saving}>
        Tambah
      </Button>
    </form>
  );
}
