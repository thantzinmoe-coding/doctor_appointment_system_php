import { useState, type FormEvent } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Building2, Users, Ambulance, UserPlus, Trash2, Plus, X, Edit3, Search } from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';
import { MediaImage } from '../components/MediaImage';
import { ConfirmModal } from '../components/ConfirmModal';
import { TableSkeleton } from '../components/Skeleton';
import { PasswordInput } from '../components/PasswordInput';
import type { Doctor, Hospital, SystemAdminOverview } from '../types/api';

type AdminTab = 'hospitals' | 'doctors' | 'admins' | 'emergencies';

export function SystemAdminDashboardPage() {
  const { t } = useI18n();
  const { notify } = useToast();
  const queryClient = useQueryClient();

  const [tab, setTab] = useState<AdminTab>('hospitals');
  const [hospitalSearch, setHospitalSearch] = useState('');
  const [doctorSearch, setDoctorSearch] = useState('');
  const [deleteTarget, setDeleteTarget] = useState<
    | { type: 'hospital'; item: Hospital }
    | { type: 'doctor'; item: Doctor }
    | null
  >(null);
  const [deleting, setDeleting] = useState(false);
  const [hospitalModal, setHospitalModal] = useState<{ open: boolean; editing: Hospital | null }>({
    open: false,
    editing: null,
  });

  // Hospital form
  const [hName, setHName] = useState('');
  const [hLocation, setHLocation] = useState('');
  const [hSpecialty, setHSpecialty] = useState('');
  const [hContact, setHContact] = useState('');
  const [hRating, setHRating] = useState('4.5');
  const [hEmergency, setHEmergency] = useState(true);
  const [hImage, setHImage] = useState<File | null>(null);
  const [savingHospital, setSavingHospital] = useState(false);

  // Admin form
  const [admName, setAdmName] = useState('');
  const [admEmail, setAdmEmail] = useState('');
  const [admPass, setAdmPass] = useState('');
  const [admRole, setAdmRole] = useState<'hospital' | 'system'>('hospital');
  const [admHospitalId, setAdmHospitalId] = useState('');
  const [creatingAdmin, setCreatingAdmin] = useState(false);

  const { data: overview, isLoading } = useQuery({
    queryKey: ['system-overview'],
    queryFn: () =>
      apiFetch<SystemAdminOverview & { status: string }>('/api/system-admin/overview'),
  });

  const openHospitalModal = (editing: Hospital | null) => {
    setHospitalModal({ open: true, editing });
    setHName(editing?.name || '');
    setHLocation(editing?.location || '');
    setHSpecialty(editing?.specialty || '');
    setHContact(editing?.contact || '');
    setHRating(editing?.rating ? String(editing.rating) : '4.5');
    setHEmergency(editing?.emergency_services === 1);
    setHImage(null);
  };

  const handleSaveHospital = async (e: FormEvent) => {
    e.preventDefault();
    const fd = new FormData();
    fd.append('name', hName.trim());
    fd.append('location', hLocation.trim());
    fd.append('specialty', hSpecialty.trim());
    fd.append('contact', hContact.trim());
    fd.append('rating', hRating);
    fd.append('emergency_services', hEmergency ? '1' : '0');
    if (hImage) {
      fd.append('profile_image', hImage);
    }

    const editingId = hospitalModal.editing?.hospital_id;
    const url = editingId ? `/api/hospitals/${editingId}` : '/api/hospitals';

    setSavingHospital(true);
    try {
      await apiFetch(url, { method: 'POST', body: fd });
      notify(editingId ? 'Hospital updated!' : 'Hospital created!', 'success');
      setHospitalModal({ open: false, editing: null });
      await queryClient.invalidateQueries({ queryKey: ['system-overview'] });
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to save hospital.', 'error');
    } finally {
      setSavingHospital(false);
    }
  };

  const handleConfirmDelete = async () => {
    if (!deleteTarget) return;
    setDeleting(true);
    try {
      if (deleteTarget.type === 'hospital') {
        await apiFetch(`/api/hospitals/${deleteTarget.item.hospital_id}`, { method: 'DELETE' });
        notify('Hospital deleted.', 'success');
      } else {
        await apiFetch(`/api/doctors/${deleteTarget.item.doctor_id}`, { method: 'DELETE' });
        notify('Doctor deleted.', 'success');
      }
      setDeleteTarget(null);
      await queryClient.invalidateQueries({ queryKey: ['system-overview'] });
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Delete failed.', 'error');
    } finally {
      setDeleting(false);
    }
  };

  const handleCreateAdmin = async (e: FormEvent) => {
    e.preventDefault();
    setCreatingAdmin(true);
    try {
      const res = await apiFetch<{ status: string; message: string }>('/api/admin/users', {
        method: 'POST',
        body: {
          name: admName.trim(),
          email: admEmail.trim(),
          password: admPass,
          role: admRole,
          hospitalId: admRole === 'hospital' && admHospitalId ? Number(admHospitalId) : null,
        },
      });
      notify(res.message || 'Admin account created!', 'success');
      setAdmName('');
      setAdmEmail('');
      setAdmPass('');
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to create admin.', 'error');
    } finally {
      setCreatingAdmin(false);
    }
  };

  if (isLoading) {
    return (
      <div className="max-w-7xl mx-auto px-4 py-12">
        <TableSkeleton rows={6} />
      </div>
    );
  }

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <span className="das-badge-teal">{t('dash_system_title')}</span>
          <h1 className="text-3xl font-extrabold text-slate-900 mt-1">{t('dash_overview')}</h1>
        </div>
        <button type="button" onClick={() => openHospitalModal(null)} className="das-btn-primary text-xs">
          <Plus className="w-4 h-4" />
          Add Hospital
        </button>
      </div>

      {/* KPIs */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div className="das-card p-5 flex items-center gap-4">
          <div className="p-3 rounded-xl bg-teal-50 text-teal-600">
            <Building2 className="w-6 h-6" />
          </div>
          <div>
            <div className="text-2xl font-extrabold text-slate-900">{overview?.totalHospitals ?? 0}</div>
            <div className="text-xs text-slate-500">{t('dash_total_hospitals')}</div>
          </div>
        </div>
        <div className="das-card p-5 flex items-center gap-4">
          <div className="p-3 rounded-xl bg-sky-50 text-sky-600">
            <Users className="w-6 h-6" />
          </div>
          <div>
            <div className="text-2xl font-extrabold text-slate-900">{overview?.totalDoctors ?? 0}</div>
            <div className="text-xs text-slate-500">{t('dash_total_doctors')}</div>
          </div>
        </div>
        <div className="das-card p-5 flex items-center gap-4">
          <div className="p-3 rounded-xl bg-red-50 text-red-600">
            <Ambulance className="w-6 h-6" />
          </div>
          <div>
            <div className="text-2xl font-extrabold text-slate-900">{overview?.totalEmergencyRequests ?? 0}</div>
            <div className="text-xs text-slate-500">{t('dash_total_emergencies')}</div>
          </div>
        </div>
      </div>

      {/* Tabs */}
      <div className="flex flex-wrap gap-2 bg-slate-100 p-1.5 rounded-xl w-fit">
        {(
          [
            { id: 'hospitals', label: t('dash_hospitals'), icon: Building2 },
            { id: 'doctors', label: t('dash_doctors'), icon: Users },
            { id: 'admins', label: t('dash_add_admin'), icon: UserPlus },
            { id: 'emergencies', label: t('dash_emergencies'), icon: Ambulance },
          ] as const
        ).map((item) => (
          <button
            key={item.id}
            type="button"
            onClick={() => setTab(item.id)}
            className={`px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition ${
              tab === item.id ? 'bg-white text-teal-700 shadow-xs' : 'text-slate-600'
            }`}
          >
            <item.icon className="w-4 h-4" />
            {item.label}
          </button>
        ))}
      </div>

      {tab === 'hospitals' && (
        <div className="das-card p-6 space-y-4">
          <div className="relative max-w-sm">
            <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input
              type="text"
              value={hospitalSearch}
              onChange={(e) => setHospitalSearch(e.target.value)}
              placeholder="Filter hospitals..."
              className="das-input pl-10"
            />
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-sm text-left">
              <thead className="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                  <th className="py-3 pr-4">Hospital</th>
                  <th className="py-3 pr-4">Location</th>
                  <th className="py-3 pr-4">Specialty</th>
                  <th className="py-3 pr-4">Emergency</th>
                  <th className="py-3 text-right">{t('dash_actions')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {(overview?.hospitals ?? [])
                  .filter((h) => {
                    const q = hospitalSearch.trim().toLowerCase();
                    if (!q) return true;
                    return (
                      h.name.toLowerCase().includes(q) ||
                      h.location.toLowerCase().includes(q) ||
                      (h.specialty || '').toLowerCase().includes(q)
                    );
                  })
                  .map((h) => (
                    <tr key={h.hospital_id}>
                      <td className="py-3 pr-4 font-semibold text-slate-900">
                        <div className="flex items-center gap-2.5">
                          <MediaImage
                            src={h.profile_image}
                            fallback="/uploads/hospital1.jpg"
                            className="w-9 h-9 rounded-lg object-cover border border-slate-200 shrink-0"
                          />
                          <span>{h.name}</span>
                        </div>
                      </td>
                      <td className="py-3 pr-4 text-slate-600">{h.location}</td>
                      <td className="py-3 pr-4 text-slate-600">{h.specialty || '—'}</td>
                      <td className="py-3 pr-4">
                        <span className={h.emergency_services === 1 ? 'das-badge-teal' : 'das-badge-slate'}>
                          {h.emergency_services === 1 ? '24/7' : 'Standard'}
                        </span>
                      </td>
                      <td className="py-3 text-right whitespace-nowrap space-x-2">
                        <button
                          type="button"
                          onClick={() => openHospitalModal(h)}
                          className="das-btn-outline text-xs py-1 px-2.5"
                          title="Edit hospital"
                        >
                          <Edit3 className="w-3.5 h-3.5" />
                        </button>
                        <button
                          type="button"
                          onClick={() => setDeleteTarget({ type: 'hospital', item: h })}
                          className="das-btn-outline text-xs py-1 px-2.5 text-red-600 hover:bg-red-50"
                          title="Delete hospital"
                        >
                          <Trash2 className="w-3.5 h-3.5" />
                        </button>
                      </td>
                    </tr>
                  ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'doctors' && (
        <div className="das-card p-6 space-y-4">
          <div className="relative max-w-sm">
            <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input
              type="text"
              value={doctorSearch}
              onChange={(e) => setDoctorSearch(e.target.value)}
              placeholder="Filter doctors..."
              className="das-input pl-10"
            />
          </div>
          <div className="overflow-x-auto">
            <table className="w-full text-sm text-left">
              <thead className="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                  <th className="py-3 pr-4">Doctor</th>
                  <th className="py-3 pr-4">Specialty</th>
                  <th className="py-3 pr-4">Email</th>
                  <th className="py-3 pr-4">Fee</th>
                  <th className="py-3 text-right">{t('dash_actions')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {(overview?.doctors ?? [])
                  .filter((d) => {
                    const q = doctorSearch.trim().toLowerCase();
                    if (!q) return true;
                    return (
                      d.name.toLowerCase().includes(q) ||
                      d.job_type.toLowerCase().includes(q) ||
                      (d.email || '').toLowerCase().includes(q)
                    );
                  })
                  .map((d) => (
                    <tr key={d.doctor_id}>
                      <td className="py-3 pr-4 font-semibold text-slate-900">
                        <div className="flex items-center gap-2.5">
                          <MediaImage
                            src={d.profile_image}
                            className="w-9 h-9 rounded-full object-cover border border-slate-200 shrink-0"
                          />
                          <span>{d.name}</span>
                        </div>
                      </td>
                      <td className="py-3 pr-4">
                        <span className="das-badge-teal">{d.job_type}</span>
                      </td>
                      <td className="py-3 pr-4 text-slate-600">{d.email}</td>
                      <td className="py-3 pr-4 font-semibold whitespace-nowrap">
                        {Number(d.consultation_fee).toLocaleString()} MMK
                      </td>
                      <td className="py-3 text-right">
                        <button
                          type="button"
                          onClick={() => setDeleteTarget({ type: 'doctor', item: d })}
                          className="das-btn-outline text-xs py-1 px-2.5 text-red-600 hover:bg-red-50"
                          title="Delete doctor"
                        >
                          <Trash2 className="w-3.5 h-3.5" />
                        </button>
                      </td>
                    </tr>
                  ))}
              </tbody>
            </table>
          </div>
        </div>
      )}

      {tab === 'admins' && (
        <form onSubmit={handleCreateAdmin} className="das-card max-w-lg p-6 space-y-4">
          <h2 className="text-lg font-bold text-slate-900">{t('dash_add_admin')}</h2>
          <input
            required
            placeholder="Admin Name"
            value={admName}
            onChange={(e) => setAdmName(e.target.value)}
            className="das-input"
          />
          <input
            required
            type="email"
            placeholder="Admin Email"
            value={admEmail}
            onChange={(e) => setAdmEmail(e.target.value)}
            className="das-input"
          />
          <PasswordInput
            required
            placeholder="Password"
            value={admPass}
            onChange={(e) => setAdmPass(e.target.value)}
          />
          <select
            value={admRole}
            onChange={(e) => setAdmRole(e.target.value as 'hospital' | 'system')}
            className="das-input"
          >
            <option value="hospital">Hospital Admin</option>
            <option value="system">System Admin</option>
          </select>
          {admRole === 'hospital' && (
            <select
              required
              value={admHospitalId}
              onChange={(e) => setAdmHospitalId(e.target.value)}
              className="das-input"
            >
              <option value="">-- Select Assigned Hospital --</option>
              {(overview?.hospitals ?? []).map((h) => (
                <option key={h.hospital_id} value={h.hospital_id}>
                  {h.name}
                </option>
              ))}
            </select>
          )}
          <button type="submit" disabled={creatingAdmin} className="das-btn-primary w-full">
            {creatingAdmin ? 'Creating...' : 'Create Admin Account'}
          </button>
        </form>
      )}

      {tab === 'emergencies' && (
        <div className="das-card p-6 grid grid-cols-1 md:grid-cols-2 gap-4">
          {(overview?.emergencyRequests ?? []).length === 0 ? (
            <p className="text-sm text-slate-500 col-span-2 text-center py-6">{t('dash_no_data')}</p>
          ) : (
            overview?.emergencyRequests.map((emg) => (
              <div key={emg.id} className="rounded-xl border border-red-200 bg-red-50/40 p-4 space-y-1">
                <div className="flex justify-between items-center">
                  <strong className="text-slate-900">{emg.patient_name}</strong>
                  <span className="text-[11px] text-slate-500">{emg.submitted_at}</span>
                </div>
                <p className="text-xs text-red-700 font-medium">{emg.symptoms}</p>
                <p className="text-xs text-slate-600">
                  {[emg.street, emg.township, emg.division].filter(Boolean).join(', ')}
                </p>
              </div>
            ))
          )}
        </div>
      )}

      {hospitalModal.open && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
          <form onSubmit={handleSaveHospital} className="das-card max-w-md w-full p-6 space-y-4 shadow-clinical-lg">
            <div className="flex items-center justify-between">
              <h3 className="text-lg font-bold text-slate-900">
                {hospitalModal.editing ? 'Edit Hospital' : 'Add Hospital'}
              </h3>
              <button type="button" onClick={() => setHospitalModal({ open: false, editing: null })}>
                <X className="w-5 h-5 text-slate-400" />
              </button>
            </div>
            <input required placeholder="Hospital Name" value={hName} onChange={(e) => setHName(e.target.value)} className="das-input" />
            <input required placeholder="Location" value={hLocation} onChange={(e) => setHLocation(e.target.value)} className="das-input" />
            <input placeholder="Specialty" value={hSpecialty} onChange={(e) => setHSpecialty(e.target.value)} className="das-input" />
            <input placeholder="Contact Phone" value={hContact} onChange={(e) => setHContact(e.target.value)} className="das-input" />
            <input type="number" step="0.1" min="0" max="5" placeholder="Rating (0-5)" value={hRating} onChange={(e) => setHRating(e.target.value)} className="das-input" />
            <label className="flex items-center gap-2 text-xs font-semibold text-slate-700">
              <input type="checkbox" checked={hEmergency} onChange={(e) => setHEmergency(e.target.checked)} />
              24/7 Emergency Services Available
            </label>
            <input type="file" accept="image/*" onChange={(e) => setHImage(e.target.files?.[0] || null)} className="text-xs" />
            <div className="flex justify-end gap-2 pt-2">
              <button type="button" onClick={() => setHospitalModal({ open: false, editing: null })} className="das-btn-outline">
                {t('dash_close')}
              </button>
              <button type="submit" disabled={savingHospital} className="das-btn-primary">
                {savingHospital ? 'Saving...' : t('dash_save')}
              </button>
            </div>
          </form>
        </div>
      )}

      <ConfirmModal
        open={deleteTarget !== null}
        title={deleteTarget?.type === 'hospital' ? 'Delete Hospital?' : 'Delete Doctor?'}
        description={`Are you sure you want to permanently delete ${deleteTarget?.item.name}?`}
        confirmLabel="Confirm"
        cancelLabel="Cancel"
        loading={deleting}
        onConfirm={handleConfirmDelete}
        onCancel={() => setDeleteTarget(null)}
      />
    </div>
  );
}
