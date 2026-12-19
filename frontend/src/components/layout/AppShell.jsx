import { useRef } from 'react';
import { Outlet, useParams } from 'react-router-dom';
import { Navbar } from './Navbar';
import { Sidebar } from './Sidebar';

/** Kerangka halaman setelah login: Navbar di atas, Sidebar di kiri (laci di layar kecil). */
export function AppShell() {
  const { projectId } = useParams();
  const toggle = useRef(null);

  return (
    <div className="drawer lg:drawer-open">
      <input id="app-drawer" type="checkbox" className="drawer-toggle" ref={toggle} />
      <div className="drawer-content flex min-h-dvh flex-col bg-base-200">
        <Navbar drawerId="app-drawer" />
        <main className="flex-1">
          <Outlet />
        </main>
      </div>
      <div className="drawer-side z-40">
        <label htmlFor="app-drawer" aria-label="Tutup menu" className="drawer-overlay" />
        <Sidebar projectId={projectId} onNavigate={() => toggle.current && (toggle.current.checked = false)} />
      </div>
    </div>
  );
}
