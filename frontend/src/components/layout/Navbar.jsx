import { LogOut, Menu } from 'lucide-react';
import { TeamFlowLogo } from '../TeamFlowLogo';
import { useAuth } from '../../context/AuthContext';

export function Navbar({ drawerId }) {
  const { user, logout } = useAuth();
  const initial = (user?.name || '?').trim().charAt(0).toUpperCase();

  return (
    <header className="navbar sticky top-0 z-30 border-b border-base-300 bg-base-100/90 backdrop-blur">
      <div className="flex-none lg:hidden">
        <label htmlFor={drawerId} className="btn btn-ghost btn-square" aria-label="Buka menu">
          <Menu className="h-5 w-5" aria-hidden="true" />
        </label>
      </div>
      <div className="flex-1 px-2">
        <TeamFlowLogo size="sm" />
      </div>
      <div className="flex-none">
        <div className="dropdown dropdown-end">
          <button type="button" tabIndex={0} className="btn btn-ghost rounded-full" aria-label="Menu akun">
            <span className="flex h-8 w-8 items-center justify-center rounded-full bg-primary text-sm font-bold text-primary-content">
              {initial}
            </span>
            <span className="hidden max-w-32 truncate text-sm sm:inline">{user?.name}</span>
          </button>
          <ul tabIndex={0} className="menu dropdown-content z-40 mt-2 w-60 rounded-box border border-base-300 bg-base-100 p-2 shadow-lg">
            <li className="menu-title normal-case">
              <span className="truncate">{user?.email}</span>
            </li>
            <li>
              <button type="button" onClick={logout}>
                <LogOut className="h-4 w-4" aria-hidden="true" /> Keluar
              </button>
            </li>
          </ul>
        </div>
      </div>
    </header>
  );
}
