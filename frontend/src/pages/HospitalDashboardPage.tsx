import { useRef, useState, type ChangeEvent, type FormEvent } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import {
  Camera,
  Users,
  CalendarCheck,
  Ambulance,
  Plus,
  Trash2,
  Eye,
  X,
  Clock,
  MapPin,
} from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import { useAuth } from '../features/auth/AuthContext';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';
import { MediaImage } from '../components/MediaImage';
import { ConfirmModal } from '../components/ConfirmModal';
import { PasswordInput } from '../components/PasswordInput';
import { TableSkeleton } from '../components/Skeleton';
import type { AppointmentItem, Doctor, EmergencyRequest, HospitalAdminOverview } from '../types/api';

const DAYS = ['MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT', 'SUN'] as const;

export function HospitalDashboardPage() {
  const { t } = useI18n();
  const { notify } = useToast();
  const { updateUser } = useAuth();
  const queryClient = useQueryClient();
  const fileRef = useRef<HTMLInputElement>(null);

  const [viewDoctorAppts, setViewDoctorAppts] = useState<{
    doctorName: string;
    appointments: AppointmentItem[];
  } | null>(null);
  const [availModalOpen, setAvailModalOpen] = useState(false);
  const [addDocModalOpen, setAddDocModalOpen] = useState(false);
  const [deleteSlotTarget, setDeleteSlotTarget] = useState<{ id: number; name: string; day: string } | null>(null);
  const [deletingSlot, setDeletingSlot] = useState(false);

  // Availability form state
  const [availDoctorId, setAvailDoctorId] = useState('');
  const [availDays, setAvailDays] = useState<string[]>(['MON']);
  const [availTime, setAvailTime] = useState('09:00-12:00');
  const [savingAvail, setSavingAvail] = useState(false);

  // Add Doctor form state
  const [docName, setDocName] = useState('');
  const [docEmail, setDocEmail] = useState('');
  const [docPassword, setDocPassword] = useState('');
  const [docJobType, setDocJobType] = useState('');
  const [docCredential, setDocCredential] = useState('');
  const [docGender, setDocGender] = useState('Male');
  const [docFee, setDocFee] = useState('25000');
  const [docExp, setDocExp] = useState('');
  const [docProfile, setDocProfile] = useState('');
  const [docImage, setDocImage] = useState<File | null>(null);
  const [savingDoc, setSavingDoc] = useState(false);

  const { data: overview, isLoading } = useQuery({
    queryKey: ['hospital-overview'],
    queryFn: () =>
      apiFetch<HospitalAdminOverview & { status: string }>('/api/hospital-admin/overview'),
  });

  const { data: emergencyFeed } = useQuery({
    queryKey: ['hospital-emergencies'],
    queryFn: () =>
      apiFetch<{ status: string; total: number; requests: EmergencyRequest[] }>(
        '/api/emergency/hospital'
      ),
    refetchInterval: 10000,
  });

  const { data: allDoctorsRes } = useQuery({
    queryKey: ['all-doctors-for-assign'],
    queryFn: () => apiFetch<{ doctors: Doctor[] }>('/api/doctors?limit=100'),
    enabled: availModalOpen,
  });

  const handleHospitalAvatar = async (e: ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('profile_image', file);
    try {
      const res = await apiFetch<{ status: string; imagePath?: string }>('/api/hospitals/avatar', {
        method: 'POST',
        body: fd,
      });
      if (res.imagePath) {
        updateUser({ profileImage: res.imagePath });
      }
      notify('Hospital photo updated!', 'success');
      await queryClient.invalidateQueries({ queryKey: ['hospital-overview'] });
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to upload photo.', 'error');
    }
  };

  const handleViewAppointments = async (doctorId: number, doctorName: string) => {
    try {
      const res = await apiFetch<{ appointments: AppointmentItem[] }>(
        `/api/hospital-admin/doctors/${doctorId}/appointments`
      );
      setViewDoctorAppts({ doctorName, appointments: res.appointments });
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Could not load appointments.', 'error');
    }
  };

  const handleDeleteSlot = async () => {
    if (!deleteSlotTarget) return;
    setDeletingSlot(true);
    try {
      await apiFetch(`/api/doctors/availability/${deleteSlotTarget.id}`, { method: 'DELETE' });
      notify('Availability slot removed.', 'success');
      setDeleteSlotTarget(null);
      await queryClient.invalidateQueries({ queryKey: ['hospital-overview'] });
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to remove slot.', 'error');
    } finally {
      setDeletingSlot(false);
    }
  };

  const handleAddAvailability = async (e: FormEvent) => {
    e.preventDefault();
    if (!availDoctorId || availDays.length === 0 || !availTime.trim()) return;
    setSavingAvail(true);
    try {
      await apiFetch('/api/doctors/availability', {
        method: 'POST',
        body: {
          doctor_id: Number(availDoctorId),
          available_days: availDays,
          available_times: availDays.map(() => availTime.trim()),
        },
      });
      notify('Doctor availability added!', 'success');
      setAvailModalOpen(false);
      await queryClient.invalidateQueries({ queryKey: ['hospital-overview'] });
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to add availability.', 'error');
    } finally {
      setSavingAvail(false);
    }
  };

  const handleAddDoctor = async (e: FormEvent) => {
    e.preventDefault();
    if (!docImage) {
      notify('Please select a doctor profile image.', 'warning');
      return;
    }
    const fd = new FormData();
    fd.append('name', docName.trim());
    fd.append('email', docEmail.trim());
    fd.append('password', docPassword);
    fd.append('job_type', docJobType.trim());
    fd.append('credential', docCredential.trim());
    fd.append('gender', docGender);
    fd.append('consultation_fee', docFee);
    fd.append('experience', docExp.trim());
    fd.append('profile', docProfile.trim());
    fd.append('profile_image', docImage);

    setSavingDoc(true);
    try {
      const res = await apiFetch<{ status: string; message: string }>('/api/doctors', {
        method: 'POST',
        body: fd,
      });
      notify(res.message || 'Doctor added successfully!', 'success');
      setAddDocModalOpen(false);
      setDocName('');
      setDocEmail('');
      setDocPassword('');
      setDocJobType('');
      setDocCredential('');
      setDocGender('Male');
      setDocFee('25000');
      setDocExp('');
      setDocProfile('');
      setDocImage(null);
      await queryClient.invalidateQueries({ queryKey: ['hospital-overview'] });
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to add doctor.', 'error');
    } finally {
      setSavingDoc(false);
    }
  };

  if (isLoading) {
    return (
      <div className="max-w-7xl mx-auto px-4 py-12">
        <TableSkeleton rows={6} />
      </div>
    );
  }

  const emergencies = emergencyFeed?.requests ?? overview?.emergencyRequests ?? [];

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
      {/* Hospital Header */}
      <div className="das-card p-6 flex flex-col md:flex-row items-center justify-between gap-6">
        <div className="flex items-center gap-4">
          <div className="relative">
            <MediaImage
              src={overview?.hospital.profile_image}
              fallback="/uploads/hospital1.jpg"
              alt={overview?.hospital.name || 'Hospital'}
              className="w-20 h-20 rounded-2xl object-cover border border-slate-200"
            />
            <button
              type="button"
              onClick={() => fileRef.current?.click()}
              className="absolute -bottom-1 -right-1 w-7 h-7 rounded-full bg-teal-600 text-white flex items-center justify-center shadow-sm hover:bg-teal-700"
              title={t('prof_change_photo')}
            >
              <Camera className="w-3.5 h-3.5" />
            </button>
            <input ref={fileRef} type="file" accept="image/*" onChange={handleHospitalAvatar} className="hidden" />
          </div>
          <div>
            <span className="das-badge-teal">{t('dash_hospital_title')}</span>
            <h1 className="text-2xl font-extrabold text-slate-900 mt-1">{overview?.hospital.name}</h1>
            <p className="text-xs text-slate-500 flex items-center gap-1">
              <MapPin className="w-3.5 h-3.5 text-teal-600" />
              {overview?.hospital.location}
            </p>
          </div>
        </div>

        <div className="flex flex-wrap gap-2.5">
          <button type="button" onClick={() => setAvailModalOpen(true)} className="das-btn-outline text-xs">
            <Clock className="w-4 h-4 text-teal-600" />
            {t('dash_add_availability')}
          </button>
          <button type="button" onClick={() => setAddDocModalOpen(true)} className="das-btn-primary text-xs">
            <Plus className="w-4 h-4" />
            {t('dash_add_doctor')}
          </button>
        </div>
      </div>

      {/* KPIs */}
      <div className="grid grid-cols-1 sm:grid-cols-3 gap-5">
        <div className="das-card p-5 flex items-center gap-4">
          <div className="p-3 rounded-xl bg-teal-50 text-teal-600">
            <Users className="w-6 h-6" />
          </div>
          <div>
            <div className="text-2xl font-extrabold text-slate-900">{overview?.totalDoctors ?? 0}</div>
            <div className="text-xs text-slate-500">{t('dash_total_doctors')}</div>
          </div>
        </div>
        <div className="das-card p-5 flex items-center gap-4">
          <div className="p-3 rounded-xl bg-sky-50 text-sky-600">
            <CalendarCheck className="w-6 h-6" />
          </div>
          <div>
            <div className="text-2xl font-extrabold text-slate-900">{overview?.totalAppointments ?? 0}</div>
            <div className="text-xs text-slate-500">{t('dash_total_appointments')}</div>
          </div>
        </div>
        <div className="das-card p-5 flex items-center gap-4">
          <div className="p-3 rounded-xl bg-red-50 text-red-600">
            <Ambulance className="w-6 h-6" />
          </div>
          <div>
            <div className="text-2xl font-extrabold text-slate-900">{emergencies.length}</div>
            <div className="text-xs text-slate-500">{t('dash_total_emergencies')}</div>
          </div>
        </div>
      </div>

      {/* Live Emergency Requests */}
      <div className="das-card p-6 space-y-4">
        <div className="flex items-center justify-between">
          <h2 className="text-lg font-bold text-slate-900 flex items-center gap-2">
            <Ambulance className="w-5 h-5 text-red-600" />
            {t('dash_emergencies')}
          </h2>
          <span className="text-xs text-slate-400">Auto-refreshes every 10s</span>
        </div>

        {emergencies.length === 0 ? (
          <p className="text-sm text-slate-500 py-4">{t('dash_no_data')}</p>
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-2 gap-4">
            {emergencies.map((emg) => (
              <div key={emg.id} className="rounded-xl border border-red-200 bg-red-50/40 p-4 space-y-1.5">
                <div className="flex items-center justify-between">
                  <span className="font-bold text-slate-900">{emg.patient_name}</span>
                  <span className="text-[11px] text-slate-500">{emg.submitted_at}</span>
                </div>
                <p className="text-xs text-red-700 font-medium">{emg.symptoms}</p>
                <p className="text-xs text-slate-600">
                  {[emg.street, emg.township, emg.division].filter(Boolean).join(', ') || 'Location pending'}
                  {emg.latitude && emg.longitude && ` (${emg.latitude}, ${emg.longitude})`}
                </p>
              </div>
            ))}
          </div>
        )}
      </div>

      {/* Doctor Schedules Table */}
      <div className="das-card p-6 space-y-4">
        <h2 className="text-lg font-bold text-slate-900">{t('dash_doctors')} & Schedules</h2>
        {(overview?.doctors ?? []).length === 0 ? (
          <p className="text-sm text-slate-500 py-6 text-center">{t('dash_no_data')}</p>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm text-left">
              <thead className="text-xs uppercase text-slate-500 border-b border-slate-200">
                <tr>
                  <th className="py-3 pr-4">Doctor</th>
                  <th className="py-3 pr-4">Specialty</th>
                  <th className="py-3 pr-4">Day</th>
                  <th className="py-3 pr-4">Time Slot</th>
                  <th className="py-3 pr-4">Bookings</th>
                  <th className="py-3 text-right">{t('dash_actions')}</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-100">
                {overview?.doctors.map((slot) => (
                  <tr key={slot.id} className="hover:bg-slate-50/70">
                    <td className="py-3.5 pr-4 font-semibold text-slate-900">{slot.name}</td>
                    <td className="py-3.5 pr-4">
                      <span className="das-badge-teal">{slot.job_type}</span>
                    </td>
                    <td className="py-3.5 pr-4 font-medium">{slot.available_day}</td>
                    <td className="py-3.5 pr-4">
                      <span className="das-badge-slate">{slot.available_time}</span>
                    </td>
                    <td className="py-3.5 pr-4 font-bold text-slate-800">{slot.total_appointments}</td>
                    <td className="py-3.5 text-right space-x-2">
                      <button
                        type="button"
                        onClick={() => handleViewAppointments(slot.doctor_id, slot.name)}
                        className="das-btn-outline text-xs py-1.5 px-2.5"
                      >
                        <Eye className="w-3.5 h-3.5 text-teal-600" />
                        {t('dash_view_appts')}
                      </button>
                      <button
                        type="button"
                        onClick={() => setDeleteSlotTarget({ id: slot.id, name: slot.name, day: slot.available_day })}
                        className="das-btn-outline text-xs py-1.5 px-2.5 text-red-600 hover:bg-red-50"
                        title="Delete slot"
                      >
                        <Trash2 className="w-3.5 h-3.5" />
                      </button>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* View Doctor Appointments Modal */}
      {viewDoctorAppts && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
          <div className="das-card max-w-2xl w-full p-6 space-y-4 shadow-clinical-lg max-h-[85vh] overflow-y-auto">
            <div className="flex items-center justify-between">
              <h3 className="text-lg font-bold text-slate-900">
                Appointments — {viewDoctorAppts.doctorName}
              </h3>
              <button type="button" onClick={() => setViewDoctorAppts(null)}>
                <X className="w-5 h-5 text-slate-400" />
              </button>
            </div>
            {viewDoctorAppts.appointments.length === 0 ? (
              <p className="text-sm text-slate-500 py-6 text-center">{t('dash_no_data')}</p>
            ) : (
              <div className="space-y-2.5">
                {viewDoctorAppts.appointments.map((a) => (
                  <div key={a.id} className="p-3 rounded-xl border border-slate-200 flex justify-between items-center text-xs">
                    <div>
                      <span className="das-badge-teal mr-2">#{a.token_number}</span>
                      <strong className="text-slate-900">{a.patient_name}</strong> ({a.useremail})
                      <p className="text-slate-500 mt-1">{a.symptoms}</p>
                    </div>
                    <span className="das-badge-slate shrink-0">
                      {a.appointment_date} {a.start_time}
                    </span>
                  </div>
                ))}
              </div>
            )}
          </div>
        </div>
      )}

      {/* Add Availability Modal */}
      {availModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
          <form
            onSubmit={handleAddAvailability}
            className="das-card max-w-md w-full p-6 space-y-4 shadow-clinical-lg"
          >
            <div className="flex items-center justify-between">
              <h3 className="text-lg font-bold text-slate-900">{t('dash_add_availability')}</h3>
              <button type="button" onClick={() => setAvailModalOpen(false)}>
                <X className="w-5 h-5 text-slate-400" />
              </button>
            </div>

            <div className="space-y-1.5">
              <label className="text-xs font-semibold text-slate-700">Select Doctor</label>
              <select
                required
                value={availDoctorId}
                onChange={(e) => setAvailDoctorId(e.target.value)}
                className="das-input"
              >
                <option value="">-- Choose Doctor --</option>
                {(allDoctorsRes?.doctors ?? []).map((d) => (
                  <option key={d.doctor_id} value={d.doctor_id}>
                    {d.name} ({d.job_type})
                  </option>
                ))}
              </select>
            </div>

            <div className="space-y-1.5">
              <label className="text-xs font-semibold text-slate-700">Available Days</label>
              <div className="flex flex-wrap gap-1.5">
                {DAYS.map((day) => {
                  const active = availDays.includes(day);
                  return (
                    <button
                      key={day}
                      type="button"
                      onClick={() =>
                        setAvailDays((prev) =>
                          prev.includes(day) ? prev.filter((x) => x !== day) : [...prev, day]
                        )
                      }
                      className={`px-2.5 py-1.5 rounded-lg text-xs font-bold border ${
                        active
                          ? 'bg-teal-600 text-white border-teal-600'
                          : 'bg-white text-slate-600 border-slate-200'
                      }`}
                    >
                      {day}
                    </button>
                  );
                })}
              </div>
            </div>

            <div className="space-y-1.5">
              <label className="text-xs font-semibold text-slate-700">Time Slot (e.g. 09:00-12:00)</label>
              <input
                type="text"
                required
                value={availTime}
                onChange={(e) => setAvailTime(e.target.value)}
                className="das-input"
              />
            </div>

            <div className="flex justify-end gap-2 pt-2">
              <button type="button" onClick={() => setAvailModalOpen(false)} className="das-btn-outline">
                {t('dash_close')}
              </button>
              <button type="submit" disabled={savingAvail} className="das-btn-primary">
                {savingAvail ? 'Saving...' : t('dash_save')}
              </button>
            </div>
          </form>
        </div>
      )}

      {/* Add Doctor Modal */}
      {addDocModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
          <form
            onSubmit={handleAddDoctor}
            className="das-card max-w-lg w-full p-6 space-y-3.5 shadow-clinical-lg max-h-[90vh] overflow-y-auto"
          >
            <div className="flex items-center justify-between">
              <h3 className="text-lg font-bold text-slate-900">{t('dash_add_doctor')}</h3>
              <button type="button" onClick={() => setAddDocModalOpen(false)}>
                <X className="w-5 h-5 text-slate-400" />
              </button>
            </div>

            <div className="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <input required placeholder="Full Name" value={docName} onChange={(e) => setDocName(e.target.value)} className="das-input" />
              <input required type="email" placeholder="Email" value={docEmail} onChange={(e) => setDocEmail(e.target.value)} className="das-input" />
              <PasswordInput required placeholder="Password" value={docPassword} onChange={(e) => setDocPassword(e.target.value)} />
              <input required placeholder="Specialty (e.g. Cardiology)" value={docJobType} onChange={(e) => setDocJobType(e.target.value)} className="das-input" />
              <input required placeholder="Credentials (e.g. MBBS, MRCP)" value={docCredential} onChange={(e) => setDocCredential(e.target.value)} className="das-input" />
              <select value={docGender} onChange={(e) => setDocGender(e.target.value)} className="das-input">
                <option value="Male">Male</option>
                <option value="Female">Female</option>
                <option value="Other">Other</option>
              </select>
              <input required type="number" placeholder="Fee (MMK)" value={docFee} onChange={(e) => setDocFee(e.target.value)} className="das-input" />
              <input required placeholder="Experience (e.g. 10 yrs)" value={docExp} onChange={(e) => setDocExp(e.target.value)} className="das-input" />
            </div>

            <textarea required rows={2} placeholder="Short Bio / Profile" value={docProfile} onChange={(e) => setDocProfile(e.target.value)} className="das-input" />
            <div>
              <label className="block text-xs font-semibold text-slate-700 mb-1">Profile Photo</label>
              <input type="file" required accept="image/*" onChange={(e) => setDocImage(e.target.files?.[0] || null)} className="text-xs" />
            </div>

            <div className="flex justify-end gap-2 pt-2">
              <button type="button" onClick={() => setAddDocModalOpen(false)} className="das-btn-outline">
                {t('dash_close')}
              </button>
              <button type="submit" disabled={savingDoc} className="das-btn-primary">
                {savingDoc ? 'Saving...' : t('dash_save')}
              </button>
            </div>
          </form>
        </div>
      )}

      <ConfirmModal
        open={deleteSlotTarget !== null}
        title="Remove Availability Slot?"
        description={`Remove ${deleteSlotTarget?.name}'s ${deleteSlotTarget?.day} schedule slot from this hospital?`}
        confirmLabel="Confirm"
        cancelLabel="Cancel"
        loading={deletingSlot}
        onConfirm={handleDeleteSlot}
        onCancel={() => setDeleteSlotTarget(null)}
      />
    </div>
  );
}
