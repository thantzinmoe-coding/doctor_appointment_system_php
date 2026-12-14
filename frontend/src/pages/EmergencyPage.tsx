import { useState, type FormEvent } from 'react';
import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Ambulance, MapPin, Navigation, AlertCircle, CheckCircle2 } from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';
import type { Hospital } from '../types/api';

export function EmergencyPage() {
  const { t } = useI18n();
  const { notify } = useToast();

  const [patientName, setPatientName] = useState('');
  const [symptoms, setSymptoms] = useState('');
  const [hospitalId, setHospitalId] = useState('');
  const [division, setDivision] = useState('');
  const [township, setTownship] = useState('');
  const [street, setStreet] = useState('');
  const [latitude, setLatitude] = useState<number | null>(null);
  const [longitude, setLongitude] = useState<number | null>(null);
  const [submitting, setSubmitting] = useState(false);
  const [submittedSuccess, setSubmittedSuccess] = useState(false);

  const { data } = useQuery({
    queryKey: ['emergency-hospitals'],
    queryFn: () =>
      apiFetch<{ status: string; hospitals: Hospital[] }>('/api/emergency/hospitals', {
        skipAuth: true,
      }),
  });

  const detectLocation = () => {
    if (!navigator.geolocation) {
      notify('Geolocation is not supported by your browser.', 'warning');
      return;
    }
    navigator.geolocation.getCurrentPosition(
      (pos) => {
        setLatitude(Number(pos.coords.latitude.toFixed(6)));
        setLongitude(Number(pos.coords.longitude.toFixed(6)));
        notify('GPS coordinates captured!', 'success');
      },
      () => {
        notify('Unable to access GPS. Please enter your address manually.', 'warning');
      }
    );
  };

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    if (!hospitalId) {
      notify('Please select an emergency hospital.', 'warning');
      return;
    }
    setSubmitting(true);
    try {
      const res = await apiFetch<{ status: string; message: string }>('/api/emergency', {
        method: 'POST',
        body: {
          patient_name: patientName.trim(),
          symptoms: symptoms.trim(),
          hospital_id: Number(hospitalId),
          division: division.trim(),
          township: township.trim(),
          street: street.trim(),
          latitude,
          longitude,
        },
        skipAuth: true,
      });
      setSubmittedSuccess(true);
      setPatientName('');
      setSymptoms('');
      setDivision('');
      setTownship('');
      setStreet('');
      notify(res.message || 'Emergency request submitted!', 'success');
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to submit emergency request.', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  const selectedHospitalName =
    data?.hospitals.find((h) => String(h.hospital_id) === hospitalId)?.name || '—';

  return (
    <div className="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
      <div className="rounded-3xl bg-gradient-to-r from-red-600 to-rose-700 text-white p-6 sm:p-8 flex flex-wrap items-center justify-between gap-4 shadow-clinical">
        <div className="space-y-1">
          <div className="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-red-100">
            <Ambulance className="w-4 h-4" /> 24/7 Emergency Dispatch
          </div>
          <h1 className="text-2xl sm:text-3xl font-extrabold">{t('emg_title')}</h1>
          <p className="text-sm text-red-100 max-w-2xl">{t('emg_sub')}</p>
        </div>
        <Link to="/" className="px-4 py-2 rounded-xl bg-white/15 hover:bg-white/25 text-xs font-semibold">
          {t('emg_back_home')}
        </Link>
      </div>

      {submittedSuccess && (
        <div className="rounded-2xl bg-emerald-50 border border-emerald-200 p-5 flex items-center gap-3 text-emerald-900">
          <CheckCircle2 className="w-6 h-6 text-emerald-600 shrink-0" />
          <div>
            <p className="font-bold">Emergency request dispatched to {selectedHospitalName}!</p>
            <p className="text-xs text-emerald-700">
              The hospital emergency desk has received your alert and coordinates.
            </p>
          </div>
        </div>
      )}

      <div className="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <form onSubmit={handleSubmit} className="lg:col-span-7 das-card p-6 sm:p-8 space-y-5">
          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-700">{t('emg_patient_name')}</label>
            <input
              type="text"
              required
              value={patientName}
              onChange={(e) => setPatientName(e.target.value)}
              placeholder={t('emg_patient_ph')}
              className="das-input"
            />
          </div>

          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-700">{t('emg_symptoms')}</label>
            <textarea
              rows={3}
              required
              value={symptoms}
              onChange={(e) => setSymptoms(e.target.value)}
              placeholder={t('emg_symptoms_ph')}
              className="das-input"
            />
          </div>

          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-700">{t('emg_hospital')}</label>
            <select
              required
              value={hospitalId}
              onChange={(e) => setHospitalId(e.target.value)}
              className="das-input"
            >
              <option value="">-- {t('emg_hospital')} --</option>
              {(data?.hospitals ?? []).map((h) => (
                <option key={h.hospital_id} value={h.hospital_id}>
                  {h.name} ({h.location})
                </option>
              ))}
            </select>
          </div>

          <div className="space-y-3 pt-2 border-t border-slate-100">
            <div className="flex flex-wrap items-center justify-between gap-2">
              <label className="text-xs font-bold text-slate-800">{t('emg_location_section')}</label>
              <button
                type="button"
                onClick={detectLocation}
                className="das-btn-outline text-xs py-1.5 px-3 text-teal-700 border-teal-200 bg-teal-50/50"
              >
                <Navigation className="w-3.5 h-3.5" />
                {t('emg_share_loc')}
              </button>
            </div>

            <p className="text-xs text-slate-500">
              {latitude !== null && longitude !== null
                ? `GPS Captured: ${latitude}, ${longitude}`
                : t('emg_loc_not_shared')}
            </p>

            <div className="grid grid-cols-1 sm:grid-cols-3 gap-3">
              <input
                type="text"
                value={division}
                onChange={(e) => setDivision(e.target.value)}
                placeholder={t('emg_division')}
                className="das-input"
              />
              <input
                type="text"
                value={township}
                onChange={(e) => setTownship(e.target.value)}
                placeholder={t('emg_township')}
                className="das-input"
              />
              <input
                type="text"
                value={street}
                onChange={(e) => setStreet(e.target.value)}
                placeholder={t('emg_street')}
                className="das-input"
              />
            </div>
          </div>

          <button type="submit" disabled={submitting} className="das-btn-danger w-full py-3">
            <Ambulance className="w-4 h-4" />
            {submitting ? 'Sending Alert...' : t('emg_submit')}
          </button>
        </form>

        {/* Live Preview */}
        <div className="lg:col-span-5 das-card p-6 space-y-4">
          <div className="flex items-center gap-2 text-red-600 font-bold text-sm">
            <AlertCircle className="w-4 h-4" />
            {t('emg_summary_title')}
          </div>

          {!patientName && !symptoms ? (
            <p className="text-xs text-slate-500 py-4">{t('emg_summary_empty')}</p>
          ) : (
            <dl className="space-y-3 text-xs">
              <div>
                <dt className="text-slate-400 font-medium">Patient</dt>
                <dd className="font-bold text-slate-900 text-sm">{patientName || '—'}</dd>
              </div>
              <div>
                <dt className="text-slate-400 font-medium">Target Hospital</dt>
                <dd className="font-semibold text-teal-700">{selectedHospitalName}</dd>
              </div>
              <div>
                <dt className="text-slate-400 font-medium">Symptoms</dt>
                <dd className="text-slate-700">{symptoms || '—'}</dd>
              </div>
              <div>
                <dt className="text-slate-400 font-medium">Location</dt>
                <dd className="text-slate-700 flex items-center gap-1">
                  <MapPin className="w-3.5 h-3.5 text-red-500 shrink-0" />
                  <span>
                    {[street, township, division].filter(Boolean).join(', ') || 'Manual address pending'}
                    {latitude !== null && longitude !== null ? ` (${latitude}, ${longitude})` : ''}
                  </span>
                </dd>
              </div>
            </dl>
          )}
        </div>
      </div>
    </div>
  );
}
