import { useRef, useState, type ChangeEvent } from 'react';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Camera, Check, History, CalendarCheck, Search } from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import { useAuth } from '../features/auth/AuthContext';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';
import { MediaImage } from '../components/MediaImage';
import { TableSkeleton } from '../components/Skeleton';
import type { AppointmentItem, CompletedAppointmentItem } from '../types/api';

interface DoctorDashboardResponse {
  status: string;
  doctor: {
    doctor_id: number;
    name: string;
    job_type: string;
    email: string;
    profile_image: string;
  };
  hospitals: Array<{ hospital_id: number; name: string; location: string }>;
  appointments: AppointmentItem[];
}

export function DoctorDashboardPage() {
  const { t } = useI18n();
  const { notify } = useToast();
  const { updateUser } = useAuth();
  const queryClient = useQueryClient();
  const fileRef = useRef<HTMLInputElement>(null);

  const [tab, setTab] = useState<'appointments' | 'history'>('appointments');
  const [selectedHospitalId, setSelectedHospitalId] = useState<string>('all');
  const [historySearch, setHistorySearch] = useState('');
  const [completingId, setCompletingId] = useState<number | null>(null);

  const { data: dash, isLoading } = useQuery({
    queryKey: ['doctor-dashboard'],
    queryFn: () => apiFetch<DoctorDashboardResponse>('/api/doctor/dashboard'),
  });

  const { data: filteredAppts } = useQuery({
    queryKey: ['doctor-hospital-appts', selectedHospitalId],
    queryFn: () =>
      apiFetch<{ status: string; appointments: AppointmentItem[] }>(
        `/api/doctor/appointments?hospital_id=${selectedHospitalId}`
      ),
    enabled: selectedHospitalId !== 'all',
  });

  const { data: historyData, isLoading: loadingHistory } = useQuery({
    queryKey: ['doctor-history'],
    queryFn: () =>
      apiFetch<{ status: string; history: CompletedAppointmentItem[] }>('/api/doctor/history'),
    enabled: tab === 'history',
  });

  const handleAvatarUpload = async (e: ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;
    const fd = new FormData();
    fd.append('profile_image', file);
    try {
      const res = await apiFetch<{ status: string; imagePath?: string }>('/api/doctors/avatar', {
        method: 'POST',
        body: fd,
      });
      if (res.imagePath) {
        updateUser({ profileImage: res.imagePath });
      }
      notify('Doctor profile photo updated!', 'success');
      await queryClient.invalidateQueries({ queryKey: ['doctor-dashboard'] });
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Upload failed.', 'error');
    }
  };

  const handleComplete = async (id: number) => {
    setCompletingId(id);
    try {
      const res = await apiFetch<{ status: string; message: string }>(
        `/api/doctor/appointments/${id}/complete`,
        { method: 'POST' }
      );
      notify(res.message || 'Consultation marked as complete!', 'success');
      await queryClient.invalidateQueries({ queryKey: ['doctor-dashboard'] });
      await queryClient.invalidateQueries({ queryKey: ['doctor-hospital-appts'] });
      await queryClient.invalidateQueries({ queryKey: ['doctor-history'] });
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to complete appointment.', 'error');
    } finally {
      setCompletingId(null);
    }
  };

  const displayedAppointments =
    selectedHospitalId === 'all' ? dash?.appointments ?? [] : filteredAppts?.appointments ?? [];

  const filteredHistory = (historyData?.history ?? []).filter((h) => {
    const q = historySearch.trim().toLowerCase();
    if (!q) return true;
    return (
      h.patient_name.toLowerCase().includes(q) ||
      h.hospital_name.toLowerCase().includes(q) ||
      h.symptoms.toLowerCase().includes(q)
    );
  });

  if (isLoading) {
    return (
      <div className="max-w-6xl mx-auto px-4 py-12">
        <TableSkeleton rows={5} />
      </div>
    );
  }

  return (
    <div className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
      {/* Header */}
      <div className="das-card p-6 flex flex-col sm:flex-row items-center gap-5">
        <div className="relative">
          <MediaImage
            src={dash?.doctor.profile_image}
            alt={dash?.doctor.name || 'Doctor'}
            className="w-20 h-20 rounded-2xl object-cover border border-slate-200 bg-slate-50"
          />
          <button
            type="button"
            onClick={() => fileRef.current?.click()}
            className="absolute -bottom-1 -right-1 w-7 h-7 rounded-full bg-teal-600 text-white flex items-center justify-center shadow-sm hover:bg-teal-700"
            title={t('prof_change_photo')}
          >
            <Camera className="w-3.5 h-3.5" />
          </button>
          <input ref={fileRef} type="file" accept="image/*" onChange={handleAvatarUpload} className="hidden" />
        </div>

        <div className="text-center sm:text-left space-y-1 flex-1">
          <span className="das-badge-teal">{dash?.doctor.job_type}</span>
          <h1 className="text-2xl font-extrabold text-slate-900">{dash?.doctor.name}</h1>
          <p className="text-xs text-slate-500">{dash?.doctor.email}</p>
        </div>

        <div className="flex gap-2 bg-slate-100 p-1 rounded-xl">
          <button
            type="button"
            onClick={() => setTab('appointments')}
            className={`px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition ${
              tab === 'appointments' ? 'bg-white text-teal-700 shadow-xs' : 'text-slate-600'
            }`}
          >
            <CalendarCheck className="w-4 h-4" />
            {t('dash_appointments')}
          </button>
          <button
            type="button"
            onClick={() => setTab('history')}
            className={`px-4 py-2 rounded-lg text-xs font-semibold flex items-center gap-1.5 transition ${
              tab === 'history' ? 'bg-white text-teal-700 shadow-xs' : 'text-slate-600'
            }`}
          >
            <History className="w-4 h-4" />
            {t('dash_history')}
          </button>
        </div>
      </div>

      {tab === 'appointments' ? (
        <div className="das-card p-6 space-y-5">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <h2 className="text-lg font-bold text-slate-900">{t('dash_appointments')}</h2>
            <select
              value={selectedHospitalId}
              onChange={(e) => setSelectedHospitalId(e.target.value)}
              className="das-input w-auto min-w-[220px]"
            >
              <option value="all">All Affiliated Hospitals</option>
              {(dash?.hospitals ?? []).map((h) => (
                <option key={h.hospital_id} value={h.hospital_id}>
                  {h.name}
                </option>
              ))}
            </select>
          </div>

          {displayedAppointments.length === 0 ? (
            <p className="text-sm text-slate-500 py-8 text-center">{t('dash_no_data')}</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-sm text-left">
                <thead className="text-xs uppercase text-slate-500 border-b border-slate-200">
                  <tr>
                    <th className="py-3 pr-4">Token</th>
                    <th className="py-3 pr-4">Patient</th>
                    <th className="py-3 pr-4">Hospital</th>
                    <th className="py-3 pr-4">Date & Time</th>
                    <th className="py-3 pr-4">Symptoms</th>
                    <th className="py-3 text-right">{t('dash_actions')}</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {displayedAppointments.map((a) => (
                    <tr key={a.id} className="hover:bg-slate-50/70">
                      <td className="py-3.5 pr-4">
                        <span className="das-badge-teal">#{a.token_number}</span>
                      </td>
                      <td className="py-3.5 pr-4 font-semibold text-slate-900">{a.patient_name}</td>
                      <td className="py-3.5 pr-4 text-slate-600">{a.hospital_name}</td>
                      <td className="py-3.5 pr-4">
                        <span className="das-badge-slate">
                          {a.appointment_date} • {a.start_time}-{a.end_time}
                        </span>
                      </td>
                      <td className="py-3.5 pr-4 text-slate-600 max-w-xs truncate">{a.symptoms}</td>
                      <td className="py-3.5 text-right">
                        <button
                          type="button"
                          onClick={() => handleComplete(a.id)}
                          disabled={completingId === a.id}
                          className="das-btn-primary text-xs py-1.5 px-3"
                        >
                          <Check className="w-3.5 h-3.5" />
                          {completingId === a.id ? 'Completing...' : t('dash_mark_done')}
                        </button>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      ) : (
        <div className="das-card p-6 space-y-5">
          <div className="flex flex-wrap items-center justify-between gap-3">
            <h2 className="text-lg font-bold text-slate-900">{t('dash_history')}</h2>
            <div className="relative w-full sm:w-72">
              <Search className="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" />
              <input
                type="text"
                value={historySearch}
                onChange={(e) => setHistorySearch(e.target.value)}
                placeholder="Search patient, hospital, symptoms..."
                className="das-input pl-9"
              />
            </div>
          </div>

          {loadingHistory ? (
            <TableSkeleton rows={4} />
          ) : filteredHistory.length === 0 ? (
            <p className="text-sm text-slate-500 py-8 text-center">{t('dash_no_data')}</p>
          ) : (
            <div className="overflow-x-auto">
              <table className="w-full text-sm text-left">
                <thead className="text-xs uppercase text-slate-500 border-b border-slate-200">
                  <tr>
                    <th className="py-3 pr-4">Patient</th>
                    <th className="py-3 pr-4">Date</th>
                    <th className="py-3 pr-4">Time</th>
                    <th className="py-3 pr-4">Hospital</th>
                    <th className="py-3">Symptoms</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-slate-100">
                  {filteredHistory.map((h) => (
                    <tr key={h.id}>
                      <td className="py-3.5 pr-4 font-semibold text-slate-900">{h.patient_name}</td>
                      <td className="py-3.5 pr-4 text-slate-600">{h.appointment_date}</td>
                      <td className="py-3.5 pr-4">
                        <span className="das-badge-slate">
                          {h.start_time} - {h.end_time}
                        </span>
                      </td>
                      <td className="py-3.5 pr-4 text-slate-600">{h.hospital_name}</td>
                      <td className="py-3.5 text-slate-600">{h.symptoms}</td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>
          )}
        </div>
      )}
    </div>
  );
}
