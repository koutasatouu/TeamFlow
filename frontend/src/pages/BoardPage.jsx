import { useRef, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { Plus, Settings } from 'lucide-react';
import { PageContainer } from '../components/layout/PageContainer';
import { BoardColumn } from '../components/board/BoardColumn';
import { ColumnForm } from '../components/board/ColumnForm';
import { TaskForm } from '../components/board/TaskForm';
import { ProjectForm } from '../components/project/ProjectForm';
import { Button } from '../components/ui/Button';
import { ConfirmDialog } from '../components/ui/ConfirmDialog';
import { EmptyState } from '../components/ui/EmptyState';
import { ErrorState } from '../components/ui/ErrorState';
import { Modal } from '../components/ui/Modal';
import { Skeleton } from '../components/ui/Skeleton';
import { useToast } from '../components/ui/Toast';
import { useFetch } from '../hooks/useFetch';
import { ROLE_LABELS } from '../lib/format';
import { boardService } from '../services/boardService';
import { projectService } from '../services/projectService';

export function BoardPage() {
  const { projectId } = useParams();
  return <BoardView key={projectId} projectId={projectId} />;
}

function BoardView({ projectId }) {
  const toast = useToast();
  const navigate = useNavigate();
  const { data, error, loading, reload, setData } = useFetch(async (signal) => {
    const [project, columns] = await Promise.all([projectService.get(projectId, { signal }), boardService.board(projectId, { signal })]);
    return { project, columns };
  }, [projectId]);

  // dialog: { type: 'task' | 'column' | 'project' | 'delete-column' | 'delete-project', ...data }
  const [dialog, setDialog] = useState(null);
  const dragged = useRef(null);
  const close = () => setDialog(null);

  const role = data?.project.my_role;
  const canEdit = role === 'owner' || role === 'member';
  const isOwner = role === 'owner';

  const moveTask = async (taskId, columnId) => {
    const before = data.columns;
    const task = before.flatMap((c) => c.tasks || []).find((t) => t.id === taskId);
    if (!task || task.column_id === columnId) return;

    // Optimistic: pindahkan kartu dulu, kembalikan bila server menolak.
    setData((d) => ({
      ...d,
      columns: d.columns.map((c) => {
        const rest = (c.tasks || []).filter((t) => t.id !== taskId);
        return c.id === columnId ? { ...c, tasks: [...rest, { ...task, column_id: columnId }] } : { ...c, tasks: rest };
      }),
    }));
    try {
      await boardService.moveTask(projectId, taskId, columnId);
      reload({ silent: true });
    } catch (e) {
      setData((d) => ({ ...d, columns: before }));
      toast.error(`Gagal memindahkan task. ${e.message}`);
    }
  };

  const saveTask = async (payload) => {
    await boardService.createTask(projectId, payload);
    close();
    toast.success('Task ditambahkan.');
    reload({ silent: true });
  };

  const saveColumn = async (payload) => {
    if (dialog.column) await boardService.updateColumn(projectId, dialog.column.id, payload);
    else await boardService.createColumn(projectId, payload);
    close();
    toast.success('Kolom disimpan.');
    reload({ silent: true });
  };

  const deleteColumn = async () => {
    await boardService.removeColumn(projectId, dialog.column.id);
    close();
    toast.success('Kolom dihapus.');
    reload({ silent: true });
  };

  const saveProject = async (payload) => {
    await projectService.update(projectId, payload);
    close();
    toast.success('Project diperbarui.');
    reload({ silent: true });
  };

  const deleteProject = async () => {
    await projectService.remove(projectId);
    toast.success('Project dihapus.');
    navigate('/projects', { replace: true });
  };

  if (loading) {
    return (
      <PageContainer title="Memuat papan…">
        <div role="status" aria-label="Memuat papan" className="flex gap-4 overflow-hidden">
          {[0, 1, 2].map((i) => (
            <Skeleton key={i} className="h-96 w-72 shrink-0" />
          ))}
        </div>
      </PageContainer>
    );
  }
  if (error) {
    return (
      <PageContainer title="Papan project">
        <ErrorState error={error} onRetry={reload} />
        {error.status === 404 || error.status === 403 ? (
          <p className="mt-4 text-center">
            <Link to="/projects" className="link link-primary">
              Kembali ke daftar project
            </Link>
          </p>
        ) : null}
      </PageContainer>
    );
  }

  const { project, columns } = data;

  return (
    <PageContainer
      title={project.name}
      description={project.description}
      breadcrumb={
        <>
          <Link to="/projects" className="link-hover">
            Project
          </Link>{' '}
          / Papan · peran kamu: {ROLE_LABELS[role] || role}
        </>
      }
      actions={
        <>
          {isOwner && (
            <Button variant="outline" size="sm" icon={Settings} onClick={() => setDialog({ type: 'project' })}>
              Pengaturan
            </Button>
          )}
          {isOwner && (
            <Button variant="outline" size="sm" icon={Plus} onClick={() => setDialog({ type: 'column' })}>
              Kolom
            </Button>
          )}
          {canEdit && columns.length > 0 && (
            <Button size="sm" icon={Plus} onClick={() => setDialog({ type: 'task', columnId: columns[0].id })}>
              Task
            </Button>
          )}
        </>
      }
    >
      {columns.length === 0 ? (
        <EmptyState title="Papan belum punya kolom" description={isOwner ? 'Tambahkan kolom pertama, misalnya To Do.' : 'Minta owner project menambahkan kolom.'} />
      ) : (
        <div className="flex gap-4 overflow-x-auto pb-4">
          {columns.map((column) => (
            <BoardColumn
              key={column.id}
              column={column}
              columns={columns}
              projectId={projectId}
              canEdit={canEdit}
              isOwner={isOwner}
              onMove={(task, columnId) => moveTask(task.id, columnId)}
              onDragStart={(task) => (dragged.current = task)}
              onDropTask={(taskId, columnId) => moveTask(taskId || dragged.current?.id, columnId)}
              onAddTask={(columnId) => setDialog({ type: 'task', columnId })}
              onEditColumn={(c) => setDialog({ type: 'column', column: c })}
              onDeleteColumn={(c) => setDialog({ type: 'delete-column', column: c })}
            />
          ))}
        </div>
      )}

      <Modal open={dialog?.type === 'task'} onClose={close} title="Task baru" wide>
        <TaskForm initial={{ column_id: dialog?.columnId }} columns={columns} onSave={saveTask} onCancel={close} />
      </Modal>
      <Modal open={dialog?.type === 'column'} onClose={close} title={dialog?.column ? 'Ubah kolom' : 'Kolom baru'}>
        <ColumnForm initial={dialog?.column} onSave={saveColumn} onCancel={close} />
      </Modal>
      <Modal open={dialog?.type === 'project'} onClose={close} title="Pengaturan project">
        <ProjectForm initial={project} onSave={saveProject} onCancel={close} />
        <div className="mt-2 border-t border-base-300 pt-3">
          <Button variant="danger" size="sm" onClick={() => setDialog({ type: 'delete-project' })}>
            Hapus project
          </Button>
        </div>
      </Modal>
      <ConfirmDialog
        open={dialog?.type === 'delete-column'}
        onClose={close}
        title="Hapus kolom?"
        message={`Kolom "${dialog?.column?.name ?? ''}" akan dihapus. Kolom yang masih berisi task tidak bisa dihapus.`}
        onConfirm={deleteColumn}
      />
      <ConfirmDialog
        open={dialog?.type === 'delete-project'}
        onClose={close}
        title="Hapus project?"
        message={`Project "${project.name}" beserta papannya akan dihapus.`}
        onConfirm={deleteProject}
      />
    </PageContainer>
  );
}
