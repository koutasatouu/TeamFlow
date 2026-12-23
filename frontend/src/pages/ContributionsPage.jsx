import { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { Award, BarChart3, CalendarRange, CheckCircle2, Clock, RotateCcw, Weight } from 'lucide-react';
import { PageContainer } from '../components/layout/PageContainer';
import { Button } from '../components/ui/Button';
import { EmptyState } from '../components/ui/EmptyState';
import { ErrorState } from '../components/ui/ErrorState';
import { Skeleton, SkeletonList } from '../components/ui/Skeleton';
import { useFetch } from '../hooks/useFetch';
import { ROLE_LABELS, formatDate } from '../lib/format';
import { projectService } from '../services/projectService';

function daysAgoIso(days) {
  const d = new Date();
  d.setDate(d.getDate() - days);
  const year = d.getFullYear();
  const month = String(d.getMonth() + 1).padStart(2, '0');
  const day = String(d.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

export function ContributionsPage() {
  const { projectId } = useParams();
  return <ContributionsView key={projectId} projectId={projectId} />;
}

function ContributionsView({ projectId }) {
  const [draft, setDraft] = useState({ from: '', to: '' });
  const [period, setPeriod] = useState({ from: '', to: '' });
  const [dateError, setDateError] = useState('');

  const { data, error, loading, reload } = useFetch(
    async (signal) => {
      const [project, report] = await Promise.all([
        projectService.get(projectId, { signal }),
        projectService.contributions(projectId, { from: period.from, to: period.to, signal }),
      ]);
      return { project, report };
    },
    [projectId, period.from, period.to]
  );

  const applyPeriod = (event) => {
    event.preventDefault();
    if (draft.from && draft.to && draft.to < draft.from) {
      setDateError('Tanggal akhir tidak boleh lebih awal dari tanggal mulai.');
      return;
    }
    setDateError('');
    setPeriod({ from: draft.from, to: draft.to });
  };

  const applyPreset = (days) => {
    setDateError('');
    if (days === null) {
      setDraft({ from: '', to: '' });
      setPeriod({ from: '', to: '' });
      return;
    }
    const next = { from: daysAgoIso(days), to: daysAgoIso(0) };
    setDraft(next);
    setPeriod(next);
  };

  const hasPeriod = Boolean(period.from || period.to);

  if (loading && !data) {
    return (
      <PageContainer title="Laporan kontribusi">
        <div className="space-y-4">
          <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            {[0, 1, 2, 3].map((i) => (
              <Skeleton key={i} className="h-24 w-full" />
            ))}
          </div>
          <SkeletonList count={4} itemClassName="h-14 w-full" />
        </div>
      </PageContainer>
    );
  }

  if (error && !data) {
    return (
      <PageContainer title="Laporan kontribusi">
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

  const { project, report } = data;
  const { summary, members } = report;
  const hasAnyCompleted = members.some((m) => m.tasks_completed > 0);

  return (
    <PageContainer
      title="Laporan kontribusi"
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
      <div className="space-y-6">
        {/* Filter periode */}
        <section
          aria-label="Filter periode kontribusi"
          className="rounded-box border border-base-300 bg-base-100 p-4"
        >
          <form onSubmit={applyPeriod} className="flex flex-wrap items-end gap-3" noValidate>
            <div className="form-control">
              <label htmlFor="contrib-from" className="label py-1 text-xs font-medium text-base-content/70">
                Dari tanggal
              </label>
              <input
                id="contrib-from"
                type="date"
                className="input input-sm input-bordered"
                value={draft.from}
                onChange={(e) => {
                  setDraft((d) => ({ ...d, from: e.target.value }));
                  if (dateError) setDateError('');
                }}
              />
            </div>

            <div className="form-control">
              <label htmlFor="contrib-to" className="label py-1 text-xs font-medium text-base-content/70">
                Sampai tanggal
              </label>
              <input
                id="contrib-to"
                type="date"
                className="input input-sm input-bordered"
                value={draft.to}
                onChange={(e) => {
                  setDraft((d) => ({ ...d, to: e.target.value }));
                  if (dateError) setDateError('');
                }}
              />
            </div>

            <div className="flex flex-wrap items-center gap-2">
              <Button type="submit" size="sm" icon={CalendarRange} loading={loading}>
                Terapkan
              </Button>
              {hasPeriod && (
                <Button type="button" variant="ghost" size="sm" onClick={() => applyPreset(null)}>
                  Reset
                </Button>
              )}
            </div>

            <div className="ml-auto flex flex-wrap items-center gap-1.5">
              <button
                type="button"
                className={`btn btn-xs ${!hasPeriod ? 'btn-neutral' : 'btn-ghost'}`}
                onClick={() => applyPreset(null)}
              >
                Semua
              </button>
              <button
                type="button"
                className="btn btn-ghost btn-xs"
                onClick={() => applyPreset(7)}
              >
                7 hari
              </button>
              <button
                type="button"
                className="btn btn-ghost btn-xs"
                onClick={() => applyPreset(30)}
              >
                30 hari
              </button>
            </div>
          </form>

          {dateError && (
            <p role="alert" className="mt-2 text-xs text-error">
              {dateError}
            </p>
          )}

          {hasPeriod && (
            <p className="mt-2 text-xs text-base-content/60">
              Menampilkan kontribusi
              {period.from ? ` mulai ${formatDate(period.from)}` : ''}
              {period.to ? ` sampai ${formatDate(period.to)}` : ''}.
            </p>
          )}
        </section>

        {/* Error saat ganti filter / muat ulang tapi data lama masih tampil */}
        {error && <ErrorState error={error} onRetry={reload} />}

        {/* Ringkasan project */}
        <section aria-label="Ringkasan project" className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
          <StatCard
            icon={CheckCircle2}
            label="Task selesai"
            value={`${summary.completed_tasks} / ${summary.total_tasks}`}
            sub={`${summary.completion_rate_percent}% dari total task`}
            tone="text-success"
          />
          <StatCard
            icon={Weight}
            label="Bobot selesai"
            value={`${summary.completed_weight} / ${summary.total_weight}`}
            sub={hasPeriod ? `${summary.credited_weight_in_period} bobot pada periode ini` : 'Total bobot terselesaikan'}
            tone="text-primary"
          />
          <StatCard
            icon={BarChart3}
            label="Sedang dikerjakan"
            value={String(summary.in_progress_tasks)}
            sub={hasPeriod ? `${summary.completed_in_period} selesai di periode ini` : 'Task aktif saat ini'}
            tone="text-info"
          />
          <StatCard
            icon={Clock}
            label="Melewati tenggat"
            value={String(summary.overdue_tasks)}
            sub={summary.overdue_tasks > 0 ? 'Perlu segera diselesaikan' : 'Tidak ada task terlambat'}
            tone={summary.overdue_tasks > 0 ? 'text-error' : 'text-base-content/60'}
          />
        </section>

        {/* Tabel per anggota */}
        {loading ? (
          <SkeletonList count={3} itemClassName="h-14 w-full" />
        ) : members.length === 0 ? (
          <EmptyState
            icon={Award}
            title="Belum ada anggota di project"
            description="Tambahkan anggota untuk mulai memantau kontribusi kerja tim."
          />
        ) : (
          <section aria-label="Tabel kontribusi anggota" className="space-y-3">
            {!hasAnyCompleted && (
              <div className="rounded-box border border-dashed border-base-300 bg-base-100 px-4 py-3 text-sm text-base-content/70">
                {hasPeriod
                  ? 'Belum ada task yang selesai pada periode ini. Coba perluas rentang tanggal atau pilih Semua.'
                  : 'Belum ada task yang selesai di project ini. Pindahkan task ke kolom selesai untuk menghitung kontribusi.'}
              </div>
            )}

            <div className="overflow-x-auto rounded-box border border-base-300 bg-base-100">
              <table className="table">
                <thead>
                  <tr>
                    <th>Anggota</th>
                    <th className="text-right">Task selesai</th>
                    <th className="text-right">Bobot</th>
                    <th className="min-w-44">Porsi bobot</th>
                    <th className="text-right">Tepat waktu</th>
                    <th className="text-right">Terlambat</th>
                    <th className="text-right">Aktivitas</th>
                  </tr>
                </thead>
                <tbody>
                  {members.map((row) => (
                    <tr key={row.user.id}>
                      <td>
                        <div className="font-medium">{row.user.name}</div>
                        <div className="flex items-center gap-1.5 text-xs text-base-content/60">
                          <span>{row.user.email}</span>
                          <span className="badge badge-ghost badge-xs">
                            {ROLE_LABELS[row.role] || row.role}
                          </span>
                        </div>
                      </td>
                      <td className="text-right font-medium tabular-nums">{row.tasks_completed}</td>
                      <td className="text-right tabular-nums">{row.weight_completed}</td>
                      <td>
                        <div className="flex items-center gap-2.5">
                          <progress
                            className="progress progress-primary h-2 flex-1"
                            value={row.weight_share_percent}
                            max="100"
                            aria-label={`Porsi kontribusi ${row.user.name} ${row.weight_share_percent}%`}
                          />
                          <span className="w-12 text-right text-xs font-semibold tabular-nums">
                            {row.weight_share_percent}%
                          </span>
                        </div>
                      </td>
                      <td className="text-right tabular-nums">
                        <span className="font-medium text-success">{row.on_time}</span>
                        {row.on_time_rate_percent !== null && (
                          <span className="ml-1 text-xs text-base-content/60">
                            ({row.on_time_rate_percent}%)
                          </span>
                        )}
                      </td>
                      <td className="text-right tabular-nums">
                        <span className={row.late > 0 ? 'font-medium text-error' : 'text-base-content/60'}>
                          {row.late}
                        </span>
                      </td>
                      <td className="text-right text-xs text-base-content/70 tabular-nums">
                        {row.activities} aksi · {row.comments} komentar
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            <p className="text-xs text-base-content/60">
              Bobot task dibagi rata ke seluruh penanggung jawab (assignee). Task tanpa tenggat tetap masuk hitungan selesai, tetapi tidak memengaruhi persentase tepat waktu.
            </p>
          </section>
        )}
      </div>
    </PageContainer>
  );
}

function StatCard({ icon: Icon, label, value, sub, tone }) {
  return (
    <div className="rounded-box border border-base-300 bg-base-100 p-4">
      <div className="flex items-center justify-between gap-2 text-xs font-medium text-base-content/60">
        <span>{label}</span>
        <Icon className={`h-4 w-4 ${tone}`} aria-hidden="true" />
      </div>
      <p className="mt-2 font-display text-2xl font-extrabold tabular-nums">{value}</p>
      <p className="mt-0.5 text-xs text-base-content/60">{sub}</p>
    </div>
  );
}
