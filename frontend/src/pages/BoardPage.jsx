import { useMemo, useRef, useState } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { Plus, Search, Settings, X } from 'lucide-react';
import { PageContainer } from '../components/layout/PageContainer';
import { BoardColumn } from '../components/board/BoardColumn';
import { ColumnForm } from '../components/board/ColumnForm';
import { TaskForm } from '../components/board/TaskForm';
import { ProjectForm } from '../components/project/ProjectForm';
import { PRIORITY_OPTIONS } from '../components/ui/Badge';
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
  const [searchQuery, setSearchQuery] = useState('');
  const [priorityFilter, setPriorityFilter] = useState('');
  const dragged = useRef(null);
  const close = () => setDialog(null);

  const normalizedQuery = searchQuery.trim().toLowerCase();
  const isFiltering = Boolean(normalizedQuery || priorityFilter);

  const { filteredColumns, totalTasks, matchedTasks } = useMemo(() => {
    const cols = data?.columns || [];
    const total = cols.reduce((sum, col) => sum + (col.tasks || []).length, 0);
    if (!normalizedQuery && !priorityFilter) {
      return { filteredColumns: cols, totalTasks: total, matchedTasks: total };
    }
    const nextCols = cols.map((col) => {
      const visible = (col.tasks || []).filter((task) => {
        const matchTitle = !normalizedQuery || (task.title || '').toLowerCase().includes(normalizedQuery);
        const matchPriority = !priorityFilter || task.priority === priorityFilter;
        return matchTitle && matchPriority;
      });
      return { ...col, tasks: visible };
    });
    const matched = nextCols.reduce((sum, col) => sum + col.tasks.length, 0);
    return { filteredColumns: nextCols, totalTasks: total, matchedTasks: matched };
  }, [data?.columns, normalizedQuery, priorityFilter]);

  const resetFilters = () => {
    setSearchQuery('');
    setPriorityFilter('');
  };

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

  const taskSaved = () => {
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
        <div className="space-y-4">
          {/* Bar pencarian dan penyaring prioritas */}
          <div className="flex flex-wrap items-center gap-3 rounded-box border border-base-300 bg-base-100 p-3">
            <div className="relative flex-1 min-w-52">
              <Search
                className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-base-content/50"
                aria-hidden="true"
              />
              <input
                type="search"
                aria-label="Cari judul task"
                placeholder="Cari judul task…"
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                className="input input-sm input-bordered w-full pl-9 pr-8"
              />
              {searchQuery && (
                <button
                  type="button"
                  onClick={() => setSearchQuery('')}
                  aria-label="Hapus kata pencarian"
                  className="btn btn-ghost btn-xs btn-square absolute right-1 top-1/2 -translate-y-1/2"
                >
                  <X className="h-3.5 w-3.5" aria-hidden="true" />
                </button>
              )}
            </div>

            <select
              aria-label="Saring berdasarkan prioritas"
              value={priorityFilter}
              onChange={(e) => setPriorityFilter(e.target.value)}
              className="select select-sm select-bordered w-full sm:w-44"
            >
              <option value="">Semua prioritas</option>
              {PRIORITY_OPTIONS.map((opt) => (
                <option key={opt.value} value={opt.value}>
                  Prioritas: {opt.label}
                </option>
              ))}
            </select>

            {isFiltering && (
              <div className="flex items-center gap-2 text-xs text-base-content/70">
                <span className="tabular-nums">
                  {matchedTasks} dari {totalTasks} task
                </span>
                <Button variant="ghost" size="xs" onClick={resetFilters}>
                  Reset
                </Button>
              </div>
            )}
          </div>

          {isFiltering && matchedTasks === 0 ? (
            <EmptyState
              icon={Search}
              title="Tidak ada task yang cocok"
              description="Coba ubah kata kunci pencarian atau pilih prioritas lain."
              action={
                <Button variant="outline" size="sm" onClick={resetFilters}>
                  Reset pencarian
                </Button>
              }
            />
          ) : (
            <div className="flex gap-4 overflow-x-auto pb-4">
              {filteredColumns.map((column) => (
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
        </div>
      )}

      <Modal open={dialog?.type === 'task'} onClose={close} title="Task baru" wide>
        <TaskForm
          projectId={projectId}
          initial={{ column_id: dialog?.columnId }}
          columns={columns}
          onSaved={taskSaved}
          onPartialSave={() => reload({ silent: true })}
          onCancel={close}
        />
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
