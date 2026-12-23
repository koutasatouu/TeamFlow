import { Link } from 'react-router-dom';
import { CalendarDays, Users } from 'lucide-react';
import { PriorityBadge } from '../ui/Badge';
import { formatDate } from '../../lib/format';

/** Kartu task. Bisa diseret (drag) dan punya pilihan "Pindah ke" sebagai alternatif keyboard. */
export function TaskCard({ task, projectId, columns, canEdit, onMove, onDragStart }) {
  return (
    <article
      draggable={canEdit}
      onDragStart={(e) => {
        e.dataTransfer.setData('text/plain', String(task.id));
        e.dataTransfer.effectAllowed = 'move';
        onDragStart?.(task);
      }}
      className={`card border border-base-300 bg-base-100 p-3 ${canEdit ? 'cursor-grab active:cursor-grabbing' : ''}`}
    >
      <Link to={`/projects/${projectId}/tasks/${task.id}`} className="font-semibold leading-snug hover:text-primary">
        {task.title}
      </Link>
      <div className="mt-2 flex flex-wrap items-center gap-2 text-xs text-base-content/70">
        <PriorityBadge priority={task.priority} />
        <span className="badge badge-outline badge-sm">Bobot {task.weight ?? 1}/5</span>
        {task.due_date && (
          <span className="inline-flex items-center gap-1">
            <CalendarDays className="h-3.5 w-3.5" aria-hidden="true" />
            {formatDate(task.due_date)}
          </span>
        )}
      </div>
      <div className="mt-2 flex items-start gap-1.5 text-sm">
        <Users className="mt-0.5 h-4 w-4 shrink-0" aria-hidden="true" />
        <span className="sr-only">Penanggung jawab</span>
        <span className="min-w-0 break-words">{task.assignees?.map((user) => user.name).join(', ') || 'Belum ditentukan'}</span>
      </div>
      {canEdit && (
        <select
          aria-label={`Pindahkan task ${task.title}`}
          className="select select-xs mt-3 w-full"
          value={task.column_id}
          onChange={(e) => onMove(task, Number(e.target.value))}
        >
          {columns.map((c) => (
            <option key={c.id} value={c.id}>
              Pindah ke: {c.name}
            </option>
          ))}
        </select>
      )}
    </article>
  );
}
