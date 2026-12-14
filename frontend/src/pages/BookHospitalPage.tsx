import { useState, type FormEvent } from 'react';
import { Link, useNavigate, useParams } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Stethoscope, Clock, CheckCircle2, ArrowLeft, MapPin } from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import { useAuth } from '../features/auth/AuthContext';
import { useBookingSlots } from '../features/booking/useBookingSlots';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';
import { MediaImage } from '../components/MediaImage';
import type { Hospital } from '../types/api';

interface HospitalBookingContext {
  status: string;
  hospital: Hospital;
  doctors: Array<{ doctor_id: number; name: string }>;
}

export function BookHospitalPage() {
  const { hospitalId } = useParams();
  const id = Number(hospitalId || 0);
  const { user } = useAuth();
  const { t } = useI18n();
  const { notify } = useToast();
  const navigate = useNavigate();

  const { dates, times, loadingDates, loadingTimes, loadDates, loadTimes, allocateToken } =
    useBookingSlots();

  const [selectedDoctorId, setSelectedDoctorId] = useState<number | null>(null);
  const [selectedDate, setSelectedDate] = useState('');
  const [selectedTime, setSelectedTime] = useState('');
  const [patientName, setPatientName] = useState(user?.name || '');
  const [symptoms, setSymptoms] = useState('');
  const [submitting, setSubmitting] = useState(false);

  const { data, isLoading, error } = useQuery({
    queryKey: ['booking-hospital-context', id],
    queryFn: () => apiFetch<HospitalBookingContext>(`/api/bookings/context/hospital/${id}`),
    enabled: id > 0,
  });

  const activeStep = selectedTime ? 4 : selectedDate ? 3 : selectedDoctorId ? 2 : 1;

  const handleSelectDoctor = (doctorId: number) => {
    setSelectedDoctorId(doctorId);
    setSelectedDate('');
    setSelectedTime('');
    void loadDates(id, doctorId);
  };

  const handleSelectDate = (date: string, weekday: string) => {
    if (!selectedDoctorId) return;
    setSelectedDate(date);
    setSelectedTime('');
    void loadTimes(id, selectedDoctorId, date, weekday);
  };

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    if (!selectedDoctorId || !selectedDate || !selectedTime) {
      notify('Please select a doctor, date, and time slot first.', 'warning');
      return;
    }

    setSubmitting(true);
    try {
      const tokenNumber = await allocateToken(id, selectedDoctorId);
      const res = await apiFetch<{ status: string; message: string }>('/api/bookings', {
        method: 'POST',
        body: {
          doctor_id: selectedDoctorId,
          hospital_id: id,
          date: selectedDate,
          time: selectedTime,
          patient_name: patientName.trim(),
          symptoms: symptoms.trim(),
          token_number: tokenNumber,
        },
      });
      notify(res.message || 'Appointment booked successfully!', 'success');
      navigate('/appointments');
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to book appointment.', 'error');
    } finally {
      setSubmitting(false);
    }
  };

  if (isLoading) {
    return <div className="max-w-4xl mx-auto px-4 py-12 text-center text-slate-500">Loading hospital doctors...</div>;
  }

  if (error || !data?.hospital) {
    return (
      <div className="max-w-3xl mx-auto px-4 py-12 text-center space-y-4">
        <p className="text-red-600 font-semibold">Hospital details could not be loaded.</p>
        <Link to="/hospitals" className="das-btn-outline">
          <ArrowLeft className="w-4 h-4" /> Back to Hospitals
        </Link>
      </div>
    );
  }

  return (
    <div className="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-6">
      <div className="space-y-1">
        <h1 className="text-2xl sm:text-3xl font-extrabold text-slate-900">{t('book_hospital_title')}</h1>
        <p className="text-sm text-slate-600">{t('book_hospital_sub')}</p>
      </div>

      {/* Stepper */}
      <div className="grid grid-cols-4 gap-2">
        {[
          { num: 1, label: t('book_select_doctor') },
          { num: 2, label: t('book_select_date') },
          { num: 3, label: t('book_select_time') },
          { num: 4, label: t('book_confirm_btn') },
        ].map((step) => (
          <div
            key={step.num}
            className={`rounded-xl border px-3 py-2 text-xs font-semibold flex items-center gap-2 ${
              activeStep === step.num
                ? 'border-teal-600 bg-teal-50 text-teal-800'
                : activeStep > step.num
                  ? 'border-emerald-200 bg-emerald-50 text-emerald-700'
                  : 'border-slate-200 bg-white text-slate-500'
            }`}
          >
            <span className="w-5 h-5 rounded-full bg-current/15 flex items-center justify-center shrink-0">
              {activeStep > step.num ? <CheckCircle2 className="w-3.5 h-3.5" /> : step.num}
            </span>
            <span className="truncate hidden sm:inline">{step.label}</span>
          </div>
        ))}
      </div>

      <div className="das-card p-6 sm:p-8 space-y-6">
        {/* Hospital Header */}
        <div className="flex flex-col sm:flex-row items-center gap-4 p-4 rounded-2xl bg-slate-50 border border-slate-200 text-center sm:text-left">
          <MediaImage
            src={data.hospital.profile_image}
            fallback="/uploads/hospital1.jpg"
            alt={data.hospital.name}
            className="w-24 h-20 rounded-2xl object-cover border border-slate-200 bg-white shrink-0"
          />
          <div className="space-y-1">
            {data.hospital.specialty && <span className="das-badge-teal">{data.hospital.specialty}</span>}
            <h2 className="text-xl font-bold text-slate-900">{data.hospital.name}</h2>
            <p className="text-xs text-slate-600 flex items-center justify-center sm:justify-start gap-1">
              <MapPin className="w-3.5 h-3.5 text-teal-600" />
              {data.hospital.location}
            </p>
          </div>
        </div>

        {/* Step 1: Doctors */}
        <div className="space-y-2.5">
          <label className="text-sm font-bold text-slate-800">1. {t('book_select_doctor')}</label>
          {data.doctors.length === 0 ? (
            <p className="text-sm text-slate-500 py-3">No doctors scheduled at this hospital yet.</p>
          ) : (
            <div className="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3">
              {data.doctors.map((d) => (
                <button
                  key={d.doctor_id}
                  type="button"
                  onClick={() => handleSelectDoctor(d.doctor_id)}
                  className={`p-3.5 rounded-xl border text-left transition flex items-center gap-2.5 ${
                    selectedDoctorId === d.doctor_id
                      ? 'border-teal-600 bg-teal-50 text-teal-900 ring-2 ring-teal-500/25'
                      : 'border-slate-200 hover:border-teal-300 bg-white text-slate-700'
                  }`}
                >
                  <Stethoscope className="w-4 h-4 text-teal-600 shrink-0" />
                  <span className="text-sm font-semibold line-clamp-1">{d.name}</span>
                </button>
              ))}
            </div>
          )}
        </div>

        {/* Step 2: Dates */}
        {selectedDoctorId && (
          <div className="space-y-2.5">
            <label className="text-sm font-bold text-slate-800">2. {t('book_select_date')}</label>
            {loadingDates ? (
              <div className="grid grid-cols-4 sm:grid-cols-7 gap-2.5 animate-pulse">
                {Array.from({ length: 5 }).map((_, i) => (
                  <div key={i} className="h-20 rounded-xl bg-slate-200" />
                ))}
              </div>
            ) : dates.length === 0 ? (
              <p className="text-sm text-red-600">No upcoming available dates found for this doctor.</p>
            ) : (
              <div className="grid grid-cols-3 sm:grid-cols-7 gap-2.5">
                {dates.map((d) => (
                  <button
                    key={d.date}
                    type="button"
                    onClick={() => handleSelectDate(d.date, d.weekday)}
                    className={`p-3 rounded-xl border text-center transition ${
                      selectedDate === d.date
                        ? 'border-teal-600 bg-teal-600 text-white shadow-sm'
                        : 'border-slate-200 bg-white hover:border-teal-400 text-slate-800'
                    }`}
                  >
                    <span className="block text-[11px] uppercase opacity-75">{d.month}</span>
                    <span className="block text-lg font-extrabold">{d.day}</span>
                    <span className="block text-[11px] opacity-80">{d.weekday}</span>
                  </button>
                ))}
              </div>
            )}
          </div>
        )}

        {/* Step 3: Times */}
        {selectedDate && (
          <div className="space-y-2.5">
            <label className="text-sm font-bold text-slate-800">3. {t('book_select_time')}</label>
            {loadingTimes ? (
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5 animate-pulse">
                {Array.from({ length: 4 }).map((_, i) => (
                  <div key={i} className="h-12 rounded-xl bg-slate-200" />
                ))}
              </div>
            ) : times.length === 0 ? (
              <p className="text-sm text-red-600">No time slots available for this date.</p>
            ) : (
              <div className="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                {times.map((slot) => (
                  <button
                    key={slot}
                    type="button"
                    onClick={() => setSelectedTime(slot)}
                    className={`p-3 rounded-xl border text-xs font-bold flex items-center justify-center gap-1.5 transition ${
                      selectedTime === slot
                        ? 'border-teal-600 bg-teal-600 text-white shadow-sm'
                        : 'border-slate-200 bg-white hover:border-teal-400 text-slate-800'
                    }`}
                  >
                    <Clock className="w-3.5 h-3.5" />
                    {slot}
                  </button>
                ))}
              </div>
            )}
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4 pt-4 border-t border-slate-100">
          <div className="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div className="space-y-1.5">
              <label className="text-xs font-semibold text-slate-700">{t('book_patient_name')}</label>
              <input
                type="text"
                required
                value={patientName}
                onChange={(e) => setPatientName(e.target.value)}
                className="das-input"
              />
            </div>
            <div className="space-y-1.5">
              <label className="text-xs font-semibold text-slate-700">{t('auth_email')}</label>
              <input type="email" disabled value={user?.email || ''} className="das-input bg-slate-50 text-slate-500" />
            </div>
          </div>

          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-700">{t('book_symptoms')}</label>
            <textarea
              rows={3}
              required
              value={symptoms}
              onChange={(e) => setSymptoms(e.target.value)}
              placeholder="Briefly describe your symptoms or reason for visit..."
              className="das-input"
            />
          </div>

          <div className="flex flex-wrap items-center justify-end gap-3 pt-2">
            <Link to="/hospitals" className="das-btn-outline">
              {t('dash_back')}
            </Link>
            <button type="submit" disabled={submitting} className="das-btn-primary px-6">
              {submitting ? 'Booking...' : t('book_confirm_btn')}
            </button>
          </div>
        </form>
      </div>
    </div>
  );
}
