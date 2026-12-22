import { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { ChevronLeft, ChevronRight, History, RotateCcw } from 'lucide-react';
import { PageContainer } from '../components/layout/PageContainer';
import { Button } from '../components/ui/Button';
import { EmptyState } from '../components/ui/EmptyState';
import { ErrorState } from '../components/ui/ErrorState';
import { SkeletonList } from '../components/ui/Skeleton';
import { useFetch } from '../hooks/useFetch';
import { formatDateTime } from '../lib/format';
import { boardService } from '../services/boardService';
import { projectService } from '../services/projectService';

const SUBJECT_FILTERS = [
  { value: '', label: 'Semua' },
  { value: 'task', label: 'Task' },
  { value: 'column', label: 'Kolom' },
  { value: 'comment', label: 'Komentar' },
  { value: 'member', label: 'Anggota' },
  { value: 'project', label: 'Project' },
];

const SUBJECT_LABELS = {
  project: 'Project',
  member: 'Anggota',
  column: 'Kolom',
  task: 'Task',
  comment: 'Komentar',
};

const ACTION_BADGE = {
  created: 'badge-success',
  updated: 'badge-info',
  moved: 'badge-primary',
  deleted: 'badge-error',
};

export function ActivityPage() {
  const { projectId } = useParams();
  return <ActivityView key={projectId} projectId={projectId} />;
}

function ActivityView({ projectId }) {
  const [subjectType, setSubjectType] = useState('');
  const [page, setPage] = useState(1);

  const { data, error, loading, reload } = useFetch(
    async (signal) => {
      const [project, pageResult] = await Promise.all([
        projectService.get(projectId, { signal }),
        boardService.activity(projectId, { page, perPage: 25, subjectType, signal }),
      ]);
      return { project, pageResult };
    },
    [projectId, page, subjectType]
  );

  const handleFilterChange = (nextSubject) => {
    setSubjectType(nextSubject);
    setPage(1);
  };

  if (loading && !data) {
    return (
      <PageContainer title="Riwayat aktivitas">
        <SkeletonList count={5} itemClassName="h-16 w-full" />
      </PageContainer>
    );
  }

  if (error && !data) {
    return (
      <PageContainer title="Riwayat aktivitas">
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

  const { project, pageResult } = data;
  const logs = pageResult?.data || [];
  const currentPage = pageResult?.current_page ?? 1;
  const lastPage = pageResult?.last_page ?? 1;
  const total = pageResult?.total ?? logs.length;

  return (
    <PageContainer
      title="Riwayat aktivitas"
      description={project.name}
      breadcrumb={
        <Link to={`/projects/${projectId}`} className="link-hover">
          ← Kembali ke papan
        </Link>
      }
      actions={
        <Button variant="outline" size="sm" icon={RotateCcw} loading={loading} onClick={() => reload()}>
          Muat ulang
        </Button>
      }
    >
      <div className="space-y-5">
        {/* Filter kategori aktivitas */}
        <div className="flex flex-wrap items-center justify-between gap-3">
          <div className="flex flex-wrap items-center gap-1.5" role="group" aria-label="Saring kategori aktivitas">
            {SUBJECT_FILTERS.map((f) => (
              <button
                key={f.value || 'all'}
                type="button"
                aria-pressed={subjectType === f.value}
                className={`btn btn-sm ${subjectType === f.value ? 'btn-neutral' : 'btn-ghost border border-base-300'}`}
                onClick={() => handleFilterChange(f.value)}
              >
                {f.label}
              </button>
            ))}
          </div>
          <p className="text-xs text-base-content/60 tabular-nums">{total} aktivitas tercatat</p>
        </div>

        {error && <ErrorState error={error} onRetry={reload} />}

        {loading ? (
          <SkeletonList count={5} itemClassName="h-16 w-full" />
        ) : logs.length === 0 ? (
          <EmptyState
            icon={History}
            title={subjectType ? 'Belum ada aktivitas di kategori ini' : 'Belum ada aktivitas'}
            description={
              subjectType
                ? 'Coba pilih kategori lain atau tampilkan semua aktivitas project.'
                : 'Setiap perubahan pada papan, task, komentar, dan anggota akan muncul di sini.'
            }
            action={
              subjectType ? (
                <Button variant="outline" size="sm" onClick={() => handleFilterChange('')}>
                  Tampilkan semua
                </Button>
              ) : null
            }
          />
        ) : (
          <>
            <ol className="divide-y divide-base-300 rounded-box border border-base-300 bg-base-100">
              {logs.map((log) => {
                const actorName = log.user?.name || 'Sistem';
                const initial = actorName.slice(0, 1).toUpperCase();
                const badgeCls = ACTION_BADGE[log.action] || 'badge-ghost';

                return (
                  <li key={log.id} className="flex items-start gap-3.5 p-4">
                    <span
                      aria-hidden="true"
                      className="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-base-200 font-display text-sm font-extrabold text-base-content/80"
                    >
                      {initial}
                    </span>

                    <div className="min-w-0 flex-1 space-y-1">
                      <div className="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm">
                        <strong className="font-semibold text-base-content">{actorName}</strong>
                        <span className={`badge badge-xs ${badgeCls}`}>
                          {SUBJECT_LABELS[log.subject_type] || log.subject_type}
                        </span>
                        <time
                          dateTime={log.created_at}
                          className="ml-auto text-xs text-base-content/60 tabular-nums"
                        >
                          {formatDateTime(log.created_at)}
                        </time>
                      </div>
                      <p className="text-sm text-base-content/85">{log.description}</p>
                    </div>
                  </li>
                );
              })}
            </ol>

            {lastPage > 1 && (
              <nav aria-label="Halaman riwayat aktivitas" className="flex items-center justify-between gap-3">
                <Button
                  variant="outline"
                  size="sm"
                  icon={ChevronLeft}
                  disabled={currentPage <= 1 || loading}
                  onClick={() => setPage((p) => Math.max(1, p - 1))}
                >
                  Sebelumnya
                </Button>
                <span className="text-xs text-base-content/70 tabular-nums">
                  Halaman {currentPage} dari {lastPage}
                </span>
                <Button
                  variant="outline"
                  size="sm"
                  disabled={currentPage >= lastPage || loading}
                  onClick={() => setPage((p) => Math.min(lastPage, p + 1))}
                >
                  Berikutnya
                  <ChevronRight className="h-4 w-4" aria-hidden="true" />
                </Button>
              </nav>
            )}
          </>
        )}
      </div>
    </PageContainer>
  );
}
