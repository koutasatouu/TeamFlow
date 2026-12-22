import { useState } from 'react';
import { Link, useParams } from 'react-router-dom';
import { UserPlus } from 'lucide-react';
import { PageContainer } from '../components/layout/PageContainer';
import { Button } from '../components/ui/Button';
import { ConfirmDialog } from '../components/ui/ConfirmDialog';
import { ErrorState } from '../components/ui/ErrorState';
import { Field } from '../components/ui/Field';
import { FormError } from '../components/ui/FormError';
import { Modal } from '../components/ui/Modal';
import { SkeletonList } from '../components/ui/Skeleton';
import { useToast } from '../components/ui/Toast';
import { useAuth } from '../context/AuthContext';
import { useFetch } from '../hooks/useFetch';
import { useSubmit } from '../hooks/useSubmit';
import { ROLE_LABELS, formatDate } from '../lib/format';
import { projectService } from '../services/projectService';

export function MembersPage() {
  const { projectId } = useParams();
  return <MembersView key={projectId} projectId={projectId} />;
}

function MembersView({ projectId }) {
  const toast = useToast();
  const { user } = useAuth();
  const { data, error, loading, reload } = useFetch(async (signal) => {
    const [project, members] = await Promise.all([projectService.get(projectId, { signal }), projectService.members(projectId, { signal })]);
    return { project, members };
  }, [projectId]);
  const [dialog, setDialog] = useState(null); // { type: 'add' } | { type: 'remove', member }
  const [updatingRoleId, setUpdatingRoleId] = useState(null);
  const close = () => setDialog(null);

  if (loading) {
    return (
      <PageContainer title="Anggota">
        <SkeletonList count={3} itemClassName="h-16 w-full" />
      </PageContainer>
    );
  }
  if (error) {
    return (
      <PageContainer title="Anggota">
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

  const { project, members } = data;
  const isOwner = project.my_role === 'owner';

  const changeRole = async (member, role) => {
    setUpdatingRoleId(member.user_id);
    try {
      await projectService.updateMember(projectId, member.user_id, role);
      toast.success(`Peran ${member.name} diubah.`);
    } catch (e) {
      toast.error(e.message);
    } finally {
      setUpdatingRoleId(null);
    }
    reload({ silent: true });
  };

  const remove = async () => {
    await projectService.removeMember(projectId, dialog.member.user_id);
    close();
    toast.success('Anggota dikeluarkan.');
    reload({ silent: true });
  };

  return (
    <PageContainer
      title="Anggota"
      description={project.name}
      breadcrumb={
        <Link to={`/projects/${projectId}`} className="link-hover">
          ← Kembali ke papan
        </Link>
      }
      actions={
        isOwner && (
          <Button size="sm" icon={UserPlus} onClick={() => setDialog({ type: 'add' })}>
            Tambah anggota
          </Button>
        )
      }
    >
      <div className="overflow-x-auto rounded-box border border-base-300 bg-base-100">
        <table className="table">
          <thead>
            <tr>
              <th>Nama</th>
              <th>Email</th>
              <th>Peran</th>
              <th>Bergabung</th>
              <th />
            </tr>
          </thead>
          <tbody>
            {members.map((m) => {
              const isSelf = m.user_id === user?.id;
              const locked = m.role === 'owner';
              return (
                <tr key={m.user_id}>
                  <td className="font-medium">
                    {m.name} {isSelf && <span className="badge badge-ghost badge-sm">kamu</span>}
                  </td>
                  <td>{m.email}</td>
                  <td>
                    {isOwner && !locked ? (
                      <div className="inline-flex items-center gap-2">
                        <select
                          className="select select-sm"
                          aria-label={`Peran ${m.name}`}
                          value={m.role}
                          disabled={updatingRoleId === m.user_id}
                          onChange={(e) => changeRole(m, e.target.value)}
                        >
                          <option value="member">{ROLE_LABELS.member}</option>
                          <option value="viewer">{ROLE_LABELS.viewer}</option>
                        </select>
                        {updatingRoleId === m.user_id && (
                          <span className="loading loading-spinner loading-xs" aria-label="Menyimpan peran" />
                        )}
                      </div>
                    ) : (
                      ROLE_LABELS[m.role] || m.role
                    )}
                  </td>
                  <td>{formatDate(m.joined_at)}</td>
                  <td className="text-right">
                    {!locked && (isOwner || isSelf) && (
                      <Button variant="ghost" size="xs" onClick={() => setDialog({ type: 'remove', member: m })}>
                        {isSelf ? 'Keluar' : 'Keluarkan'}
                      </Button>
                    )}
                  </td>
                </tr>
              );
            })}
          </tbody>
        </table>
      </div>

      <Modal open={dialog?.type === 'add'} onClose={close} title="Tambah anggota">
        <AddMemberForm
          onCancel={close}
          onSave={async (payload) => {
            await projectService.addMember(projectId, payload);
            close();
            toast.success('Anggota ditambahkan.');
            reload({ silent: true });
          }}
        />
      </Modal>
      <ConfirmDialog
        open={dialog?.type === 'remove'}
        onClose={close}
        title={dialog?.member?.user_id === user?.id ? 'Keluar dari project?' : 'Keluarkan anggota?'}
        message={`${dialog?.member?.name ?? ''} tidak akan bisa mengakses project ini lagi.`}
        confirmLabel="Ya, lanjutkan"
        onConfirm={remove}
      />
    </PageContainer>
  );
}

function AddMemberForm({ onSave, onCancel }) {
  const [form, setForm] = useState({ email: '', role: 'member' });
  const { submit, loading, errors, message } = useSubmit(() => onSave({ email: form.email.trim(), role: form.role }));
  const set = (e) => setForm((f) => ({ ...f, [e.target.name]: e.target.value }));

  return (
    <form onSubmit={submit} className="space-y-3" noValidate>
      <FormError message={message} />
      <Field type="email" label="Email anggota (sudah terdaftar)" name="email" value={form.email} onChange={set} error={errors.email} autoFocus required />
      <Field as="select" label="Peran" name="role" value={form.role} onChange={set} error={errors.role}>
        <option value="member">{ROLE_LABELS.member} (bisa mengubah task)</option>
        <option value="viewer">{ROLE_LABELS.viewer} (hanya membaca)</option>
      </Field>
      <div className="modal-action">
        <Button variant="ghost" onClick={onCancel} disabled={loading}>
          Batal
        </Button>
        <Button type="submit" loading={loading}>
          Tambah
        </Button>
      </div>
    </form>
  );
}
