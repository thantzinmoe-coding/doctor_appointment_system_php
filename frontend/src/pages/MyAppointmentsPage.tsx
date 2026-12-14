import { useState } from 'react';
import { Link } from 'react-router-dom';
import { useQuery, useQueryClient } from '@tanstack/react-query';
import { Calendar, Clock, Building2, Stethoscope, Trash2, CalendarClock, X } from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import { useBookingSlots } from '../features/booking/useBookingSlots';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';
import { ConfirmModal } from '../components/ConfirmModal';
import { TableSkeleton } from '../components/Skeleton';
import type { AppointmentItem } from '../types/api';

export function MyAppointmentsPage() {
  const { t } = useI18n();
  const { notify } = useToast();
  const queryClient = useQueryClient();

  const [cancelTarget, setCancelTarget] = useState<AppointmentItem | null>(null);
  const [cancelling, setCancelling] = useState(false);

  const [rescheduleTarget, setRescheduleTarget] = useState<AppointmentItem | null>(null);
  const [newDate, setNewDate] = useState('');
  const [newTime, setNewTime] = useState('');
  const [rescheduling, setRescheduling] = useState(false);

  const { dates, times, loadingDates, loadingTimes, loadDates, loadTimes, resetSlots } =
    useBookingSlots();

  const { data, isLoading } = useQuery({
    queryKey: ['my-appointments'],
    queryFn: () => apiFetch<{ status: string; appointments: AppointmentItem[] }>('/api/bookings'),
  });

  const openReschedule = (appt: AppointmentItem) => {
    setRescheduleTarget(appt);
    setNewDate('');
    setNewTime('');
    void loadDates(appt.hospital_id, appt.doctor_id);
  };

  const handleConfirmCancel = async () => {
    if (!cancelTarget) return;
    setCancelling(true);
    try {
      const res = await apiFetch<{ status: string; message: string }>(
        `/api/bookings/${cancelTarget.id}`,
        { method: 'DELETE' }
      );
      notify(res.message || 'Appointment cancelled.', 'success');
      setCancelTarget(null);
      await queryClient.invalidateQueries({ queryKey: ['my-appointments'] });
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to cancel appointment.', 'error');
    } finally {
      setCancelling(false);
    }
  };

  const handleConfirmReschedule = async () => {
    if (!rescheduleTarget || !newDate || !newTime) {
      notify('Please pick a new date and time slot.', 'warning');
      return;
    }
    setRescheduling(true);
    try {
      const res = await apiFetch<{ status: string; message: string }>(
        `/api/bookings/${rescheduleTarget.id}/reschedule`,
        {
          method: 'PATCH',
          body: { new_date: newDate, new_time: newTime },
        }
      );
      notify(res.message || 'Appointment rescheduled successfully!', 'success');
      setRescheduleTarget(null);
      resetSlots();
      await queryClient.invalidateQueries({ queryKey: ['my-appointments'] });
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to reschedule.', 'error');
    } finally {
      setRescheduling(false);
    }
  };

  const appointments = data?.appointments ?? [];

  return (
    <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-6">
      <div className="flex flex-wrap items-center justify-between gap-4">
        <div>
          <h1 className="text-3xl font-extrabold text-slate-900">{t('appt_title')}</h1>
          <p className="text-sm text-slate-600 mt-1">{t('appt_sub')}</p>
        </div>
        <Link to="/doctors" className="das-btn-primary">
          {t('appt_book_cta')}
        </Link>
      </div>

      {isLoading ? (
        <TableSkeleton rows={4} />
      ) : appointments.length === 0 ? (
        <div className="das-card p-12 text-center space-y-4">
          <Calendar className="w-10 h-10 text-slate-300 mx-auto" />
          <p className="font-semibold text-slate-700">{t('appt_empty')}</p>
          <Link to="/doctors" className="das-btn-primary inline-flex">
            {t('appt_book_cta')}
          </Link>
        </div>
      ) : (
        <div className="grid grid-cols-1 gap-4">
          {appointments.map((appt) => (
            <div
              key={appt.id}
              className="das-card p-5 flex flex-col md:flex-row md:items-center justify-between gap-4"
            >
              <div className="space-y-2">
                <div className="flex flex-wrap items-center gap-2">
                  <span className="das-badge-teal font-bold">Token #{appt.token_number}</span>
                  <span className="das-badge-slate">
                    <Calendar className="w-3 h-3" />
                    {appt.appointment_date}
                  </span>
                  <span className="das-badge-slate">
                    <Clock className="w-3 h-3" />
                    {appt.start_time} - {appt.end_time}
                  </span>
                </div>

                <div className="flex flex-wrap items-center gap-x-5 gap-y-1 text-sm">
                  {appt.doctor_name && (
                    <span className="font-bold text-slate-900 inline-flex items-center gap-1.5">
                      <Stethoscope className="w-4 h-4 text-teal-600" />
                      {appt.doctor_name}
                    </span>
                  )}
                  <span className="text-slate-600 inline-flex items-center gap-1.5">
                    <Building2 className="w-4 h-4 text-slate-400" />
                    {appt.hospital_name}
                  </span>
                </div>

                <p className="text-xs text-slate-500">
                  Patient: <strong className="text-slate-700">{appt.patient_name}</strong> — {appt.symptoms}
                </p>
              </div>

              <div className="flex flex-wrap items-center gap-2.5 shrink-0">
                <button
                  type="button"
                  onClick={() => openReschedule(appt)}
                  className="das-btn-outline text-xs py-2 px-3.5"
                >
                  <CalendarClock className="w-4 h-4 text-teal-600" />
                  {t('appt_reschedule')}
                </button>
                <button
                  type="button"
                  onClick={() => setCancelTarget(appt)}
                  className="das-btn-outline text-xs py-2 px-3.5 text-red-600 hover:bg-red-50 hover:border-red-200"
                >
                  <Trash2 className="w-4 h-4" />
                  {t('appt_cancel')}
                </button>
              </div>
            </div>
          ))}
        </div>
      )}

      <ConfirmModal
        open={cancelTarget !== null}
        title="Cancel Appointment?"
        description={`Are you sure you want to cancel your appointment${
          cancelTarget?.doctor_name
            ? ` with ${cancelTarget.doctor_name}`
            : cancelTarget?.hospital_name
              ? ` at ${cancelTarget.hospital_name}`
              : ''
        } on ${cancelTarget?.appointment_date}?`}
        confirmLabel="Confirm"
        cancelLabel="Cancel"
        loading={cancelling}
        onConfirm={handleConfirmCancel}
        onCancel={() => setCancelTarget(null)}
      />

      {rescheduleTarget && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
          <div className="das-card max-w-lg w-full p-6 space-y-5 shadow-clinical-lg">
            <div className="flex items-center justify-between">
              <div>
                <h3 className="text-lg font-bold text-slate-900">{t('appt_reschedule')}</h3>
                <p className="text-xs text-slate-500">
                  {rescheduleTarget.doctor_name} @ {rescheduleTarget.hospital_name}
                </p>
              </div>
              <button
                type="button"
                onClick={() => {
                  setRescheduleTarget(null);
                  resetSlots();
                }}
                className="text-slate-400 hover:text-slate-600"
              >
                <X className="w-5 h-5" />
              </button>
            </div>

            <div className="space-y-3">
              <label className="text-xs font-bold text-slate-700">{t('book_select_date')}</label>
              {loadingDates ? (
                <div className="h-16 rounded-xl bg-slate-100 animate-pulse" />
              ) : dates.length === 0 ? (
                <p className="text-xs text-red-600">No upcoming dates available.</p>
              ) : (
                <div className="grid grid-cols-3 sm:grid-cols-4 gap-2">
                  {dates.map((d) => (
                    <button
                      key={d.date}
                      type="button"
                      onClick={() => {
                        setNewDate(d.date);
                        setNewTime('');
                        void loadTimes(
                          rescheduleTarget.hospital_id,
                          rescheduleTarget.doctor_id,
                          d.date,
                          d.weekday
                        );
                      }}
                      className={`p-2 rounded-xl border text-center text-xs transition ${
                        newDate === d.date
                          ? 'border-teal-600 bg-teal-600 text-white'
                          : 'border-slate-200 hover:border-teal-400'
                      }`}
                    >
                      <div className="font-bold">
                        {d.month} {d.day}
                      </div>
                      <div className="opacity-75">{d.weekday}</div>
                    </button>
                  ))}
                </div>
              )}
            </div>

            {newDate && (
              <div className="space-y-2">
                <label className="text-xs font-bold text-slate-700">{t('book_select_time')}</label>
                {loadingTimes ? (
                  <div className="h-12 rounded-xl bg-slate-100 animate-pulse" />
                ) : times.length === 0 ? (
                  <p className="text-xs text-red-600">No slots available for this date.</p>
                ) : (
                  <div className="grid grid-cols-2 sm:grid-cols-3 gap-2">
                    {times.map((slot) => (
                      <button
                        key={slot}
                        type="button"
                        onClick={() => setNewTime(slot)}
                        className={`p-2.5 rounded-xl border text-xs font-semibold transition ${
                          newTime === slot
                            ? 'border-teal-600 bg-teal-600 text-white'
                            : 'border-slate-200 hover:border-teal-400'
                        }`}
                      >
                        {slot}
                      </button>
                    ))}
                  </div>
                )}
              </div>
            )}

            <div className="flex justify-end gap-2.5 pt-2 border-t border-slate-100">
              <button
                type="button"
                onClick={() => {
                  setRescheduleTarget(null);
                  resetSlots();
                }}
                className="das-btn-outline"
              >
                {t('dash_close')}
              </button>
              <button
                type="button"
                onClick={handleConfirmReschedule}
                disabled={rescheduling || !newDate || !newTime}
                className="das-btn-primary"
              >
                {rescheduling ? 'Saving...' : t('dash_save')}
              </button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
