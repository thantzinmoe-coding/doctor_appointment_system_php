import { useCallback, useState } from 'react';
import { apiFetch } from '../../lib/apiClient';

export interface AvailableDateOption {
  date: string;
  month: string;
  day: number;
  weekday: string;
}

export function useBookingSlots() {
  const [dates, setDates] = useState<AvailableDateOption[]>([]);
  const [times, setTimes] = useState<string[]>([]);
  const [loadingDates, setLoadingDates] = useState(false);
  const [loadingTimes, setLoadingTimes] = useState(false);

  const loadDates = useCallback(async (hospitalId: number, doctorId: number) => {
    setLoadingDates(true);
    setDates([]);
    setTimes([]);
    try {
      const [bookedRes, countRes, scheduleDays] = await Promise.all([
        apiFetch<{ available_dates?: string[] }>(
          `/api/bookings/booked-dates?hospital_id=${hospitalId}&doctor_id=${doctorId}`
        ),
        apiFetch<{ total?: number }>(
          `/api/bookings/count?hospital_id=${hospitalId}&doctor_id=${doctorId}`
        ),
        apiFetch<string[]>(
          `/api/schedule/dates?hospital_id=${hospitalId}&doctor_id=${doctorId}`
        ),
      ]);

      const bookedDates = Array.isArray(bookedRes.available_dates) ? bookedRes.available_dates : [];
      const rowCount = Number(countRes.total ?? 0);
      const schedule = Array.isArray(scheduleDays) ? scheduleDays : [];

      if (schedule.length === 0) {
        setDates([]);
        return;
      }

      const today = new Date();
      const seen = new Set<string>();
      const upcoming: AvailableDateOption[] = [];

      for (let i = 0; i < 60; i++) {
        const tempDate = new Date(today.getFullYear(), today.getMonth(), today.getDate() + i);
        const yyyy = tempDate.getFullYear();
        const mm = String(tempDate.getMonth() + 1).padStart(2, '0');
        const dd = String(tempDate.getDate()).padStart(2, '0');
        const dateStr = `${yyyy}-${mm}-${dd}`;
        const weekday = tempDate.toLocaleString('en-US', { weekday: 'short' });

        const matchesSchedule =
          schedule.includes(dateStr) ||
          schedule.some((d) => d.toLowerCase() === weekday.toLowerCase());

        if (matchesSchedule && !seen.has(dateStr) && (!bookedDates.includes(dateStr) || rowCount < 5)) {
          seen.add(dateStr);
          upcoming.push({
            date: dateStr,
            month: tempDate.toLocaleString('en-US', { month: 'short' }),
            day: tempDate.getDate(),
            weekday,
          });
        }
        if (upcoming.length === 7) break;
      }

      setDates(upcoming);
    } finally {
      setLoadingDates(false);
    }
  }, []);

  const loadTimes = useCallback(
    async (hospitalId: number, doctorId: number, date: string, weekday: string) => {
      setLoadingTimes(true);
      setTimes([]);
      try {
        const data = await apiFetch<string[]>(
          `/api/schedule/times?hospital_id=${hospitalId}&doctor_id=${doctorId}&date=${encodeURIComponent(
            date
          )}&day=${encodeURIComponent(weekday)}`
        );
        setTimes(Array.isArray(data) ? data : []);
      } finally {
        setLoadingTimes(false);
      }
    },
    []
  );

  const allocateToken = useCallback(async (hospitalId: number, doctorId: number): Promise<number> => {
    try {
      const tokens = await apiFetch<number[]>(
        `/api/bookings/token?hospital_id=${hospitalId}&doctor_id=${doctorId}`
      );
      for (let i = 1; i <= 5; i++) {
        if (!tokens.includes(i)) {
          return i;
        }
      }
    } catch {
      // fallback to token 1
    }
    return 1;
  }, []);

  return {
    dates,
    times,
    loadingDates,
    loadingTimes,
    loadDates,
    loadTimes,
    allocateToken,
    resetSlots: () => {
      setDates([]);
      setTimes([]);
    },
  };
}
