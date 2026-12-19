import { NavLink } from 'react-router-dom';
import { FolderKanban, KanbanSquare, Users } from 'lucide-react';

const linkClass = ({ isActive }) => (isActive ? 'menu-active font-semibold' : '');

/** Menu samping. Menu project muncul saat sedang membuka sebuah project. */
export function Sidebar({ projectId, onNavigate }) {
  return (
    <nav aria-label="Menu utama" className="menu min-h-full w-64 gap-1 border-r border-base-300 bg-base-100 p-3">
      <ul onClick={onNavigate} className="contents">
        <li>
          <NavLink to="/projects" end className={linkClass}>
            <FolderKanban className="h-4 w-4" aria-hidden="true" /> Semua project
          </NavLink>
        </li>
        {projectId && (
          <>
            <li className="menu-title mt-3">Project ini</li>
            <li>
              <NavLink to={`/projects/${projectId}`} end className={linkClass}>
                <KanbanSquare className="h-4 w-4" aria-hidden="true" /> Papan kanban
              </NavLink>
            </li>
            <li>
              <NavLink to={`/projects/${projectId}/members`} className={linkClass}>
                <Users className="h-4 w-4" aria-hidden="true" /> Anggota
              </NavLink>
            </li>
          </>
        )}
      </ul>
    </nav>
  );
}
