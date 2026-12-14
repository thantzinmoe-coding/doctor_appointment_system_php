import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Search, MapPin, Phone, Star, Building2, Ambulance } from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import type { Hospital } from '../types/api';
import { useAuth } from '../features/auth/AuthContext';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';
import { MediaImage } from '../components/MediaImage';
import { CardGridSkeleton } from '../components/Skeleton';

export function FindHospitalPage() {
  const { t } = useI18n();
  const { isAuthenticated, user } = useAuth();
  const { notify } = useToast();
  const navigate = useNavigate();

  const [search, setSearch] = useState('');
  const [location, setLocation] = useState('');
  const [emergencyOnly, setEmergencyOnly] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ['hospitals', search, location, emergencyOnly],
    queryFn: () => {
      const params = new URLSearchParams();
      if (search.trim()) params.set('search', search.trim());
      if (location.trim()) params.set('location', location.trim());
      if (emergencyOnly) params.set('emergency', 'true');
      return apiFetch<{ status: string; hospitals: Hospital[] }>(
        `/api/hospitals?${params.toString()}`,
        { skipAuth: true }
      );
    },
  });

  const handleBook = (hospitalId: number) => {
    if (!isAuthenticated || !user) {
      notify(t('doc_login_required_msg'), 'warning');
      navigate('/login', { state: { from: `/booking/hospital/${hospitalId}` } });
      return;
    }
    if (user.role !== 'user') {
      notify('Only patient accounts can create bookings.', 'warning');
      return;
    }
    navigate(`/booking/hospital/${hospitalId}`);
  };

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
      <div className="space-y-2">
        <h1 className="text-3xl font-extrabold text-slate-900">{t('hos_page_title')}</h1>
        <p className="text-sm text-slate-600">{t('hos_page_sub')}</p>
      </div>

      {/* Filters */}
      <div className="das-card p-4 sm:p-5 grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4 items-center">
        <div className="md:col-span-5 relative min-w-0">
          <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input
            type="text"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            placeholder={t('hos_search_ph')}
            className="das-input pl-10"
          />
        </div>
        <div className="md:col-span-4 relative min-w-0">
          <MapPin className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
          <input
            type="text"
            value={location}
            onChange={(e) => setLocation(e.target.value)}
            placeholder={t('hos_location_ph')}
            className="das-input pl-10"
          />
        </div>
        <div className="md:col-span-3 min-w-0">
          <label className="flex items-center gap-2.5 cursor-pointer select-none px-3 py-2.5 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 transition text-xs font-semibold text-slate-700">
            <input
              type="checkbox"
              checked={emergencyOnly}
              onChange={(e) => setEmergencyOnly(e.target.checked)}
              className="rounded text-teal-600 focus:ring-teal-500"
            />
            <Ambulance className="w-4 h-4 text-red-600 shrink-0" />
            <span>24/7 Emergency Only</span>
          </label>
        </div>
      </div>

      {/* Hospitals Grid */}
      {isLoading ? (
        <CardGridSkeleton count={6} />
      ) : (data?.hospitals ?? []).length === 0 ? (
        <div className="das-card p-12 text-center space-y-2">
          <Building2 className="w-10 h-10 text-slate-300 mx-auto" />
          <p className="font-semibold text-slate-700">{t('hos_no_results')}</p>
        </div>
      ) : (
        <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
          {data?.hospitals.map((h) => (
            <div key={h.hospital_id} className="das-card-hover overflow-hidden flex flex-col">
              <div className="h-44 bg-slate-100 relative overflow-hidden">
                <MediaImage
                  src={h.profile_image}
                  fallback="/uploads/hospital1.jpg"
                  alt={h.name}
                  className="w-full h-full object-cover"
                />
                <span
                  className={`absolute top-3 right-3 rounded-full px-2.5 py-1 text-[11px] font-bold shadow-sm ${
                    h.emergency_services === 1
                      ? 'bg-red-600 text-white'
                      : 'bg-slate-800/80 text-white'
                  }`}
                >
                  {h.emergency_services === 1 ? t('hos_emg_yes') : t('hos_emg_no')}
                </span>
              </div>

              <div className="p-5 flex-1 flex flex-col justify-between space-y-4">
                <div className="space-y-2">
                  <div className="flex items-start justify-between gap-2">
                    <h3 className="font-bold text-slate-900 text-lg leading-snug">{h.name}</h3>
                    {h.rating !== null && (
                      <span className="das-badge-slate shrink-0">
                        <Star className="w-3 h-3 text-amber-500 fill-amber-500" />
                        {h.rating}
                      </span>
                    )}
                  </div>
                  <p className="text-xs text-slate-600 flex items-center gap-1.5">
                    <MapPin className="w-3.5 h-3.5 text-teal-600 shrink-0" />
                    <span>{h.location}</span>
                  </p>
                  {h.contact && (
                    <p className="text-xs text-slate-500 flex items-center gap-1.5">
                      <Phone className="w-3.5 h-3.5 text-slate-400 shrink-0" />
                      <span>{h.contact}</span>
                    </p>
                  )}
                  {h.specialty && <span className="das-badge-teal">{h.specialty}</span>}
                </div>

                <button
                  type="button"
                  onClick={() => handleBook(h.hospital_id)}
                  className="das-btn-primary w-full"
                >
                  {t('hos_book_btn')}
                </button>
              </div>
            </div>
          ))}
        </div>
      )}
    </div>
  );
}
