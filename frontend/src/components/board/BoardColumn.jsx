import { useState } from 'react';
import { CheckCircle2, Pencil, Plus, Trash2 } from 'lucide-react';
import { TaskCard } from './TaskCard';

export function BoardColumn({ column, projectId, columns, canEdit, isOwner, onMove, onDropTask, onDragStart, onAddTask, onEditColumn, onDeleteColumn }) {
  const [over, setOver] = useState(false);
  const tasks = column.tasks || [];

  return (
    <section
      aria-label={`Kolom ${column.name}`}
      onDragOver={(e) => {
        if (!canEdit) return;
        e.preventDefault();
        setOver(true);
      }}
      onDragLeave={() => setOver(false)}
      onDrop={(e) => {
        e.preventDefault();
        setOver(false);
        if (canEdit) onDropTask(Number(e.dataTransfer.getData('text/plain')), column.id);
      }}
      className={`flex w-72 shrink-0 flex-col rounded-box border bg-base-200/70 p-3 ${over ? 'border-primary' : 'border-base-300'}`}
    >
      <header className="mb-3 flex items-center gap-2">
        <h2 className="min-w-0 flex-1 truncate font-display font-extrabold">{column.name}</h2>
        {column.is_done_column && <CheckCircle2 className="h-4 w-4 text-success" aria-label="Kolom selesai" />}
        <span className="badge badge-ghost badge-sm">{tasks.length}</span>
        {isOwner && (
          <>
            <button type="button" className="btn btn-ghost btn-xs btn-square" aria-label={`Ubah kolom ${column.name}`} onClick={() => onEditColumn(column)}>
              <Pencil className="h-3.5 w-3.5" aria-hidden="true" />
            </button>
            <button type="button" className="btn btn-ghost btn-xs btn-square" aria-label={`Hapus kolom ${column.name}`} onClick={() => onDeleteColumn(column)}>
              <Trash2 className="h-3.5 w-3.5" aria-hidden="true" />
            </button>
          </>
        )}
      </header>

      <div className="flex flex-1 flex-col gap-2">
        {tasks.length === 0 && <p className="rounded-field border border-dashed border-base-300 py-6 text-center text-sm text-base-content/50">Belum ada task</p>}
        {tasks.map((task) => (
          <TaskCard key={task.id} task={task} projectId={projectId} columns={columns} canEdit={canEdit} onMove={onMove} onDragStart={onDragStart} />
        ))}
      </div>

      {canEdit && (
        <button type="button" className="btn btn-ghost btn-sm mt-3 justify-start" onClick={() => onAddTask(column.id)}>
          <Plus className="h-4 w-4" aria-hidden="true" /> Tambah task
        </button>
      )}
    </section>
  );
}
