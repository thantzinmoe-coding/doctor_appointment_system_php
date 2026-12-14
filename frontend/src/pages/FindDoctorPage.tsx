import { useEffect, useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Search, Filter, CalendarPlus, Stethoscope } from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import type { Doctor } from '../types/api';
import { useAuth } from '../features/auth/AuthContext';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';
import { MediaImage } from '../components/MediaImage';
import { CardGridSkeleton } from '../components/Skeleton';

interface DoctorsApiResponse {
  status: string;
  doctors: Doctor[];
  jobTypes: string[];
  hasMore: boolean;
}

export function FindDoctorPage() {
  const { t } = useI18n();
  const { isAuthenticated, user } = useAuth();
  const { notify } = useToast();
  const navigate = useNavigate();

  const [searchInput, setSearchInput] = useState('');
  const [debouncedSearch, setDebouncedSearch] = useState('');
  const [jobType, setJobType] = useState('All');
  const [gender, setGender] = useState('All');
  const [offset, setOffset] = useState(0);
  const [accumulated, setAccumulated] = useState<Doctor[]>([]);

  useEffect(() => {
    const timer = window.setTimeout(() => {
      setDebouncedSearch(searchInput.trim());
      setOffset(0);
    }, 300);
    return () => window.clearTimeout(timer);
  }, [searchInput]);

  const { data, isLoading, isFetching } = useQuery({
    queryKey: ['doctors', debouncedSearch, jobType, gender, offset],
    queryFn: () => {
      const params = new URLSearchParams({
        limit: '20',
        offset: String(offset),
        search: debouncedSearch,
        job_type: jobType,
        gender,
      });
      return apiFetch<DoctorsApiResponse>(`/api/doctors?${params.toString()}`, { skipAuth: true });
    },
  });

  useEffect(() => {
    if (!data?.doctors) return;
    if (offset === 0) {
      setAccumulated(data.doctors);
    } else {
      setAccumulated((prev) => {
        const seen = new Set(prev.map((d) => d.doctor_id));
        const extra = data.doctors.filter((d) => !seen.has(d.doctor_id));
        return [...prev, ...extra];
      });
    }
  }, [data, offset]);

  const handleBook = (doctorId: number) => {
    if (!isAuthenticated || !user) {
      notify(t('doc_login_required_msg'), 'warning');
      navigate('/login', { state: { from: `/booking/doctor/${doctorId}` } });
      return;
    }
    if (user.role !== 'user') {
      notify('Only patient accounts can create bookings.', 'warning');
      return;
    }
    navigate(`/booking/doctor/${doctorId}`);
  };

  return (
    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10 space-y-6 sm:space-y-8">
      <div className="space-y-1.5">
        <h1 className="text-2xl sm:text-3xl font-extrabold text-slate-900">{t('doc_page_title')}</h1>
        <p className="text-sm text-slate-600">{t('doc_page_sub')}</p>
      </div>

      {/* Filters Bar */}
      <div className="das-card p-4 sm:p-5 space-y-4">
        <div className="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4">
          <div className="md:col-span-6 relative min-w-0">
            <Search className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
            <input
              type="text"
              value={searchInput}
              onChange={(e) => setSearchInput(e.target.value)}
              placeholder={t('doc_search_ph')}
              className="das-input pl-10"
            />
          </div>

          <div className="md:col-span-3 min-w-0">
            <div className="relative min-w-0">
              <Filter className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
              <select
                value={jobType}
                onChange={(e) => {
                  setJobType(e.target.value);
                  setOffset(0);
                }}
                className="das-input pl-10 pr-8 min-w-0 max-w-full truncate"
                aria-label={t('doc_specialty')}
              >
                <option value="All">
                  {t('doc_specialty')}: {t('doc_all')}
                </option>
                {(data?.jobTypes ?? []).map((jt) => (
                  <option key={jt} value={jt}>
                    {jt}
                  </option>
                ))}
              </select>
            </div>
          </div>

          <div className="md:col-span-3 min-w-0 flex items-center gap-1.5 bg-slate-100 p-1 rounded-xl">
            {(['All', 'Male', 'Female'] as const).map((g) => (
              <button
                key={g}
                type="button"
                onClick={() => {
                  setGender(g);
                  setOffset(0);
                }}
                className={`flex-1 py-2 px-2 rounded-lg text-xs font-semibold transition ${
                  gender === g ? 'bg-white text-teal-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'
                }`}
              >
                {g === 'All' ? t('doc_all') : g === 'Male' ? t('doc_male') : t('doc_female')}
              </button>
            ))}
          </div>
        </div>
      </div>

      {/* Results */}
      {isLoading && offset === 0 ? (
        <CardGridSkeleton count={6} />
      ) : accumulated.length === 0 ? (
        <div className="das-card p-12 text-center space-y-2">
          <Stethoscope className="w-10 h-10 text-slate-300 mx-auto" />
          <p className="font-semibold text-slate-700">{t('doc_no_results')}</p>
        </div>
      ) : (
        <>
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6">
            {accumulated.map((doc) => (
              <div key={doc.doctor_id} className="das-card-hover p-4 sm:p-5 min-w-0 flex flex-col justify-between space-y-4">
                <div className="space-y-3 min-w-0">
                  <div className="flex items-start gap-3.5 sm:gap-4 min-w-0">
                    <MediaImage
                      src={doc.profile_image}
                      alt={doc.name}
                      className="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl object-cover border border-slate-200 bg-slate-50 shrink-0"
                    />
                    <div className="min-w-0 flex-1">
                      <span className="das-badge-teal mb-1 max-w-full truncate">{doc.job_type}</span>
                      <h3 className="font-bold text-slate-900 text-base truncate">{doc.name}</h3>
                      <p className="text-xs text-slate-500 line-clamp-2 break-words">{doc.credential}</p>
                    </div>
                  </div>
                  {doc.profile && <p className="text-xs text-slate-600 line-clamp-2 break-words">{doc.profile}</p>}
                </div>

                <div className="space-y-3 pt-2 border-t border-slate-100">
                  <div className="flex items-center justify-between text-xs">
                    <span className="text-slate-500">
                      {t('doc_experience')}:{' '}
                      <strong className="text-slate-800">
                        {/^\d+$/.test(doc.experience.trim()) ? `${doc.experience.trim()} yrs` : doc.experience}
                      </strong>
                    </span>
                    <span className="font-bold text-teal-700">
                      {Number(doc.consultation_fee).toLocaleString()} MMK
                    </span>
                  </div>
                  <button
                    type="button"
                    onClick={() => handleBook(doc.doctor_id)}
                    className="das-btn-primary w-full"
                  >
                    <CalendarPlus className="w-4 h-4" />
                    {t('doc_book_now')}
                  </button>
                </div>
              </div>
            ))}
          </div>

          {data?.hasMore && (
            <div className="text-center pt-4">
              <button
                type="button"
                onClick={() => setOffset((prev) => prev + 20)}
                disabled={isFetching}
                className="das-btn-outline px-6"
              >
                {isFetching ? 'Loading...' : t('doc_load_more')}
              </button>
            </div>
          )}
        </>
      )}
    </div>
  );
}
