import { useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { MessageSquare, Pencil, Trash2 } from 'lucide-react';
import { PageContainer } from '../components/layout/PageContainer';
import { TaskForm } from '../components/board/TaskForm';
import { TaskDependencies } from '../components/board/TaskDependencies';
import { PriorityBadge } from '../components/ui/Badge';
import { Button } from '../components/ui/Button';
import { ConfirmDialog } from '../components/ui/ConfirmDialog';
import { EmptyState } from '../components/ui/EmptyState';
import { ErrorState } from '../components/ui/ErrorState';
import { Field } from '../components/ui/Field';
import { FormError } from '../components/ui/FormError';
import { Modal } from '../components/ui/Modal';
import { SkeletonList } from '../components/ui/Skeleton';
import { useToast } from '../components/ui/Toast';
import { useAuth } from '../context/AuthContext';
import { useFetch } from '../hooks/useFetch';
import { useSubmit } from '../hooks/useSubmit';
import { formatDate, formatDateTime } from '../lib/format';
import { boardService } from '../services/boardService';
import { projectService } from '../services/projectService';

export function TaskDetailPage() {
  const { projectId, taskId } = useParams();
  return <TaskDetail key={`${projectId}-${taskId}`} projectId={projectId} taskId={taskId} />;
}

function TaskDetail({ projectId, taskId }) {
  const toast = useToast();
  const navigate = useNavigate();
  const { user } = useAuth();
  const { data, error, loading, reload } = useFetch(async (signal) => {
    const [project, task] = await Promise.all([projectService.get(projectId, { signal }), boardService.getTask(projectId, taskId, { signal })]);
    return { project, task };
  }, [projectId, taskId]);
  const [dialog, setDialog] = useState(null); // 'edit' | 'delete'
  const close = () => setDialog(null);

  const backTo = `/projects/${projectId}`;

  if (loading) {
    return (
      <PageContainer title="Memuat task…">
        <SkeletonList count={3} itemClassName="h-24 w-full" />
      </PageContainer>
    );
  }
  if (error) {
    return (
      <PageContainer title="Detail task">
        <ErrorState error={error} onRetry={reload} />
        <p className="mt-4 text-center">
          <Link to={backTo} className="link link-primary">
            Kembali ke papan
          </Link>
        </p>
      </PageContainer>
    );
  }

  const { project, task } = data;
  const role = project.my_role;
  const canEdit = role === 'owner' || role === 'member';

  const taskSaved = () => {
    close();
    toast.success('Task diperbarui.');
    reload({ silent: true });
  };
  const remove = async () => {
    await boardService.removeTask(projectId, taskId);
    toast.success('Task dihapus.');
    navigate(backTo, { replace: true });
  };

  return (
    <PageContainer
      title={task.title}
      breadcrumb={
        <>
          <Link to="/projects" className="link-hover">
            Project
          </Link>{' '}
          /{' '}
          <Link to={backTo} className="link-hover">
            {project.name}
          </Link>{' '}
          / Task
        </>
      }
      actions={
        canEdit && (
          <>
            <Button variant="outline" size="sm" icon={Pencil} onClick={() => setDialog('edit')}>
              Ubah
            </Button>
            <Button variant="danger" size="sm" icon={Trash2} onClick={() => setDialog('delete')}>
              Hapus
            </Button>
          </>
        )
      }
    >
      <div className="grid gap-6 lg:grid-cols-3">
        <div className="space-y-6 lg:col-span-2">
          <section className="card border border-base-300 bg-base-100 p-5">
            <h2 className="mb-2 font-display font-extrabold">Deskripsi</h2>
            {task.description ? <p className="whitespace-pre-wrap text-sm">{task.description}</p> : <p className="text-sm text-base-content/60">Belum ada deskripsi.</p>}
          </section>
          <TaskDependencies projectId={projectId} taskId={taskId} canEdit={canEdit} />
          <Comments projectId={projectId} taskId={taskId} role={role} currentUserId={user?.id} />
        </div>

        <aside className="card h-fit space-y-3 border border-base-300 bg-base-100 p-5 text-sm">
          <Info label="Kolom">{task.column?.name}</Info>
          <Info label="Bobot">{task.weight ?? 1} / 5</Info>
          <Info label="Penanggung jawab">
            <span className="break-words">{task.assignees?.map((user) => user.name).join(', ') || 'Belum ditentukan'}</span>
          </Info>
          <Info label="Prioritas">
            <PriorityBadge priority={task.priority} />
          </Info>
          <Info label="Tenggat">{task.due_date ? formatDate(task.due_date) : '–'}</Info>
          <Info label="Dibuat oleh">{task.creator?.name || '–'}</Info>
          {task.completed_at && <Info label="Selesai">{formatDateTime(task.completed_at)}</Info>}
        </aside>
      </div>

      <Modal open={dialog === 'edit'} onClose={close} title="Ubah task" wide>
        <TaskForm
          projectId={projectId}
          initial={task}
          onSaved={taskSaved}
          onPartialSave={() => reload({ silent: true })}
          onCancel={close}
        />
      </Modal>
      <ConfirmDialog open={dialog === 'delete'} onClose={close} title="Hapus task?" message={`Task "${task.title}" beserta komentarnya akan dihapus.`} onConfirm={remove} />
    </PageContainer>
  );
}

function Info({ label, children }) {
  return (
    <div>
      <div className="text-xs uppercase tracking-wide text-base-content/60">{label}</div>
      <div className="mt-0.5 font-medium">{children}</div>
    </div>
  );
}

function Comments({ projectId, taskId, role, currentUserId }) {
  const toast = useToast();
  const { data: comments, error, loading, reload, setData } = useFetch((signal) => boardService.comments(projectId, taskId, { signal }), [projectId, taskId]);
  const [body, setBody] = useState('');
  const [editing, setEditing] = useState(null);
  const [deleting, setDeleting] = useState(null);
  const canWrite = role === 'owner' || role === 'member';

  const { submit, loading: sending, errors, message } = useSubmit(async () => {
    const comment = await boardService.addComment(projectId, taskId, body.trim());
    setData((list) => [...(list || []), comment]);
    setBody('');
    toast.success('Komentar terkirim.');
  });

  const removeComment = async () => {
    await boardService.removeComment(projectId, deleting.id);
    setData((list) => list.filter((c) => c.id !== deleting.id));
    setDeleting(null);
    toast.success('Komentar dihapus.');
  };

  return (
    <section className="card border border-base-300 bg-base-100 p-5" aria-label="Komentar">
      <h2 className="mb-3 font-display font-extrabold">Komentar</h2>

      {loading && <SkeletonList count={2} itemClassName="h-14 w-full" />}
      {!loading && error && <ErrorState error={error} onRetry={reload} />}
      {!loading && !error && comments.length === 0 && <EmptyState icon={MessageSquare} title="Belum ada komentar" description="Mulai diskusi untuk task ini." />}
      {!loading && !error && comments.length > 0 && (
        <ul className="space-y-3">
          {comments.map((c) => (
            <li key={c.id} className="rounded-box bg-base-200 p-3">
              <div className="flex items-center justify-between gap-2 text-xs text-base-content/70">
                <span>
                  <strong className="text-base-content">{c.author?.name || 'Pengguna'}</strong> · {formatDateTime(c.created_at)}
                  {c.edited_at && ' · diubah'}
                </span>
                <div className="flex shrink-0 gap-1">
                  {canWrite && c.user_id === currentUserId && (
                    <button type="button" className="btn btn-ghost btn-xs" onClick={() => setEditing(c)} aria-label="Ubah komentar">
                      <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
                    </button>
                  )}
                  {canWrite && (c.user_id === currentUserId || role === 'owner') && (
                    <button type="button" className="btn btn-ghost btn-xs" onClick={() => setDeleting(c)} aria-label="Hapus komentar">
                      <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
                    </button>
                  )}
                </div>
              </div>
              <p className="mt-1 whitespace-pre-wrap text-sm">{c.body}</p>
            </li>
          ))}
        </ul>
      )}

      {canWrite ? (
        <form onSubmit={submit} className="mt-4 space-y-2" noValidate>
          <FormError message={errors.body ? '' : message} />
          <Field as="textarea" label="Tulis komentar" rows={3} value={body} onChange={(e) => setBody(e.target.value)} error={errors.body} maxLength={5000} />
          <div className="flex justify-end">
            <Button type="submit" size="sm" loading={sending} disabled={!body.trim()}>
              Kirim
            </Button>
          </div>
        </form>
      ) : (
        <p className="mt-4 text-sm text-base-content/60">Pengamat hanya dapat membaca komentar.</p>
      )}

      <Modal open={Boolean(editing)} onClose={() => setEditing(null)} title="Ubah komentar">
        {editing && (
          <EditCommentForm
            comment={editing}
            onCancel={() => setEditing(null)}
            onSave={async (text) => {
              const updated = await boardService.updateComment(projectId, editing.id, text);
              setData((list) => list.map((c) => (c.id === editing.id ? { ...c, ...updated } : c)));
              setEditing((current) => (current === editing ? null : current));
              toast.success('Komentar diubah.');
            }}
          />
        )}
      </Modal>
      <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} title="Hapus komentar?" message="Komentar ini akan dihapus." onConfirm={removeComment} />
    </section>
  );
}

function EditCommentForm({ comment, onSave, onCancel }) {
  const [draft, setDraft] = useState(comment.body);
  const text = draft.trim();
  const [submittedText, setSubmittedText] = useState(null);
  const { submit, loading, errors, message } = useSubmit(() => {
    setSubmittedText(text);
    return onSave(text);
  });

  return (
    <form onSubmit={submit} className="space-y-3" noValidate>
      <FormError message={errors.body ? '' : message} />
      <Field
        as="textarea"
        label="Isi komentar"
        rows={4}
        value={draft}
        onChange={(event) => setDraft(event.target.value)}
        error={submittedText === text ? errors.body : ''}
        maxLength={5000}
        disabled={loading}
      />
      <div className="flex justify-end gap-2">
        <Button variant="ghost" disabled={loading} onClick={onCancel}>
          Batal
        </Button>
        <Button type="submit" loading={loading} disabled={!text || text === comment.body.trim()}>
          Simpan
        </Button>
      </div>
    </form>
  );
}
