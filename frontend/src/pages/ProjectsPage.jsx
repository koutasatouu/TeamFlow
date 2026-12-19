import { useState } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { CalendarDays, FolderKanban, Plus } from 'lucide-react';
import { PageContainer } from '../components/layout/PageContainer';
import { Button } from '../components/ui/Button';
import { EmptyState } from '../components/ui/EmptyState';
import { ErrorState } from '../components/ui/ErrorState';
import { Modal } from '../components/ui/Modal';
import { SkeletonList } from '../components/ui/Skeleton';
import { useToast } from '../components/ui/Toast';
import { ProjectForm } from '../components/project/ProjectForm';
import { useFetch } from '../hooks/useFetch';
import { ROLE_LABELS, formatDate } from '../lib/format';
import { projectService } from '../services/projectService';

export function ProjectsPage() {
  const { data: projects, error, loading, reload } = useFetch((signal) => projectService.list({ signal }));
  const [creating, setCreating] = useState(false);
  const toast = useToast();
  const navigate = useNavigate();

  const create = async (payload) => {
    const project = await projectService.create(payload);
    setCreating(false);
    toast.success('Project berhasil dibuat.');
    navigate(`/projects/${project.id}`);
  };

  return (
    <PageContainer
      title="Project"
      description="Semua project yang kamu ikuti."
      actions={
        <Button icon={Plus} onClick={() => setCreating(true)}>
          Project baru
        </Button>
      }
    >
      {loading && <SkeletonList count={3} itemClassName="h-28 w-full" />}
      {!loading && error && <ErrorState error={error} onRetry={reload} />}
      {!loading && !error && projects.length === 0 && (
        <EmptyState
          icon={FolderKanban}
          title="Belum ada project"
          description="Buat project pertamamu, lalu undang anggota kelompok."
          action={<Button onClick={() => setCreating(true)}>Buat project</Button>}
        />
      )}
      {!loading && !error && projects.length > 0 && (
        <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
          {projects.map((p) => (
            <li key={p.id}>
              <Link to={`/projects/${p.id}`} className="card h-full border border-base-300 bg-base-100 p-5 transition-colors hover:border-primary">
                <div className="flex items-start justify-between gap-2">
                  <h2 className="font-display text-lg font-extrabold leading-snug">{p.name}</h2>
                  <span className="badge badge-outline badge-sm shrink-0">{ROLE_LABELS[p.my_role] || p.my_role}</span>
                </div>
                {p.description && <p className="mt-1 line-clamp-2 text-sm text-base-content/70">{p.description}</p>}
                {p.deadline && (
                  <p className="mt-3 inline-flex items-center gap-1.5 text-xs text-base-content/70">
                    <CalendarDays className="h-3.5 w-3.5" aria-hidden="true" /> Tenggat {formatDate(p.deadline)}
                  </p>
                )}
              </Link>
            </li>
          ))}
        </ul>
      )}

      <Modal open={creating} onClose={() => setCreating(false)} title="Project baru">
        <ProjectForm onSave={create} onCancel={() => setCreating(false)} />
      </Modal>
    </PageContainer>
  );
}
