import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import {
  ArrowRight,
  Stethoscope,
  Building2,
  Ambulance,
  ShieldCheck,
  Clock,
  Star,
  MapPin,
} from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import type { HomeOverview } from '../types/api';
import { useI18n } from '../i18n/I18nContext';
import { MediaImage } from '../components/MediaImage';
import { CardGridSkeleton } from '../components/Skeleton';

export function HomePage() {
  const { t } = useI18n();

  const { data, isLoading } = useQuery({
    queryKey: ['home-overview'],
    queryFn: () => apiFetch<HomeOverview & { status: string }>('/api/home', { skipAuth: true }),
  });

  return (
    <div>
      {/* Hero */}
      <section className="relative overflow-hidden bg-gradient-to-br from-teal-900 via-teal-800 to-slate-900 text-white">
        <div className="absolute inset-0 opacity-15 bg-[radial-gradient(circle_at_top_right,#5eead4,transparent_55%)]" />
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-16 lg:py-24 relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
          <div className="lg:col-span-7 space-y-6">
            <span className="inline-flex items-center gap-2 rounded-full bg-teal-500/20 border border-teal-300/30 px-3.5 py-1 text-xs font-semibold text-teal-100">
              <ShieldCheck className="w-4 h-4" />
              {t('home_badge')}
            </span>
            <h1 className="text-3xl sm:text-5xl font-extrabold tracking-tight leading-tight">
              {t('home_hero_title')}
            </h1>
            <p className="text-base sm:text-lg text-teal-100/90 max-w-2xl">{t('home_hero_desc')}</p>
            <div className="flex flex-wrap gap-3 pt-1">
              <Link
                to="/doctors"
                className="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-semibold text-sm bg-white text-teal-800 hover:bg-teal-50 transition shadow-sm"
              >
                <Stethoscope className="w-4 h-4" />
                {t('home_cta_doctor')}
                <ArrowRight className="w-4 h-4" />
              </Link>
              <Link
                to="/hospitals"
                className="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-semibold text-sm bg-teal-700/60 text-white border border-teal-400/30 hover:bg-teal-700 transition"
              >
                <Building2 className="w-4 h-4" />
                {t('home_cta_hospital')}
              </Link>
            </div>
          </div>

          <div className="lg:col-span-5 grid grid-cols-3 gap-2.5 sm:gap-4">
            <div className="rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 p-3 sm:p-4 text-center min-w-0">
              <div className="text-xl sm:text-3xl font-extrabold text-white">
                {data ? `${data.totalDoctors}+` : '70+'}
              </div>
              <div className="text-[11px] sm:text-xs text-teal-100 mt-1 break-words">{t('home_stat_doctors')}</div>
            </div>
            <div className="rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 p-3 sm:p-4 text-center min-w-0">
              <div className="text-xl sm:text-3xl font-extrabold text-white">
                {data ? `${data.totalHospitals}+` : '30+'}
              </div>
              <div className="text-[11px] sm:text-xs text-teal-100 mt-1 break-words">{t('home_stat_hospitals')}</div>
            </div>
            <div className="rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 p-3 sm:p-4 text-center min-w-0">
              <div className="text-xl sm:text-3xl font-extrabold text-teal-300">24/7</div>
              <div className="text-[11px] sm:text-xs text-teal-100 mt-1 break-words">{t('home_stat_care')}</div>
            </div>
          </div>
        </div>
      </section>

      {/* Featured Hospitals */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14">
        <div className="flex flex-wrap items-end justify-between gap-4 mb-8">
          <div>
            <h2 className="text-2xl font-extrabold text-slate-900">{t('home_hospitals_title')}</h2>
            <p className="text-sm text-slate-600 mt-1">{t('home_hospitals_sub')}</p>
          </div>
          <Link to="/hospitals" className="text-sm font-semibold text-teal-700 hover:text-teal-800 inline-flex items-center gap-1">
            {t('home_cta_hospital')} <ArrowRight className="w-4 h-4" />
          </Link>
        </div>

        {isLoading ? (
          <CardGridSkeleton count={3} />
        ) : (
          <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
            {data?.featuredHospitals.map((h) => (
              <div key={h.hospital_id} className="das-card-hover overflow-hidden flex flex-col">
                <div className="h-44 bg-slate-100 overflow-hidden relative">
                  <MediaImage
                    src={h.profile_image}
                    fallback="/uploads/hospital1.jpg"
                    alt={h.name}
                    className="w-full h-full object-cover"
                  />
                  {h.emergency_services === 1 && (
                    <span className="absolute top-3 right-3 rounded-full bg-red-600 text-white text-[11px] font-bold px-2.5 py-1 shadow-sm">
                      24/7 Emergency
                    </span>
                  )}
                </div>
                <div className="p-5 flex-1 flex flex-col justify-between space-y-4">
                  <div className="space-y-1.5">
                    <h3 className="font-bold text-slate-900 text-lg line-clamp-1">{h.name}</h3>
                    <p className="text-xs text-slate-500 flex items-center gap-1.5">
                      <MapPin className="w-3.5 h-3.5 text-teal-600 shrink-0" />
                      <span className="line-clamp-1">{h.location}</span>
                    </p>
                    <div className="flex items-center gap-2 pt-1">
                      {h.specialty && <span className="das-badge-teal">{h.specialty}</span>}
                      {h.rating !== null && (
                        <span className="das-badge-slate">
                          <Star className="w-3 h-3 text-amber-500 fill-amber-500" />
                          {h.rating}
                        </span>
                      )}
                    </div>
                  </div>
                  <Link to={`/booking/hospital/${h.hospital_id}`} className="das-btn-outline w-full">
                    {t('hos_book_btn')}
                  </Link>
                </div>
              </div>
            ))}
          </div>
        )}
      </section>

      {/* Featured Doctors */}
      <section className="bg-slate-100/70 border-y border-slate-200/70 py-14">
        <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div className="flex flex-wrap items-end justify-between gap-4 mb-8">
            <div>
              <h2 className="text-2xl font-extrabold text-slate-900">{t('home_doctors_title')}</h2>
              <p className="text-sm text-slate-600 mt-1">{t('home_doctors_sub')}</p>
            </div>
            <Link to="/doctors" className="text-sm font-semibold text-teal-700 hover:text-teal-800 inline-flex items-center gap-1">
              {t('home_cta_doctor')} <ArrowRight className="w-4 h-4" />
            </Link>
          </div>

          {isLoading ? (
            <CardGridSkeleton count={3} />
          ) : (
            <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
              {data?.featuredDoctors.map((doc) => (
                <div key={doc.doctor_id} className="das-card-hover p-5 flex flex-col justify-between space-y-4">
                  <div className="flex items-start gap-4">
                    <MediaImage
                      src={doc.profile_image}
                      alt={doc.name}
                      className="w-16 h-16 rounded-2xl object-cover border border-slate-200 bg-slate-50 shrink-0"
                    />
                    <div className="min-w-0">
                      <span className="das-badge-teal mb-1.5">{doc.job_type}</span>
                      <h3 className="font-bold text-slate-900 truncate">{doc.name}</h3>
                      <p className="text-xs text-slate-500 line-clamp-2 mt-0.5">{doc.credential}</p>
                    </div>
                  </div>
                  <div className="flex items-center justify-between text-xs text-slate-600 pt-2 border-t border-slate-100">
                    <span>
                      {t('doc_experience')}:{' '}
                      {/^\d+$/.test(doc.experience.trim()) ? `${doc.experience.trim()} yrs` : doc.experience}
                    </span>
                    <span className="font-bold text-teal-700">
                      {Number(doc.consultation_fee).toLocaleString()} MMK
                    </span>
                  </div>
                  <Link to={`/booking/doctor/${doc.doctor_id}`} className="das-btn-primary w-full">
                    {t('doc_book_now')}
                  </Link>
                </div>
              ))}
            </div>
          )}
        </div>
      </section>

      {/* Why Choose DAS + Emergency CTA */}
      <section className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-14 space-y-12">
        <div className="text-center max-w-2xl mx-auto">
          <h2 className="text-2xl font-extrabold text-slate-900">{t('home_why_title')}</h2>
          <p className="text-sm text-slate-600 mt-1">{t('home_why_sub')}</p>
        </div>

        <div className="grid grid-cols-1 md:grid-cols-3 gap-6">
          {[
            { icon: Stethoscope, title: t('home_feat1_title'), desc: t('home_feat1_desc') },
            { icon: Building2, title: t('home_feat2_title'), desc: t('home_feat2_desc') },
            { icon: Clock, title: t('home_feat3_title'), desc: t('home_feat3_desc') },
          ].map((feat, i) => (
            <div key={i} className="das-card p-6 space-y-3">
              <div className="w-11 h-11 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center">
                <feat.icon className="w-5 h-5" />
              </div>
              <h3 className="font-bold text-slate-900">{feat.title}</h3>
              <p className="text-sm text-slate-600">{feat.desc}</p>
            </div>
          ))}
        </div>

        <div className="rounded-3xl bg-gradient-to-r from-red-600 to-rose-700 text-white p-8 sm:p-10 flex flex-col md:flex-row items-start md:items-center justify-between gap-6 shadow-clinical">
          <div className="space-y-2 max-w-2xl">
            <div className="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-red-100">
              <Ambulance className="w-4 h-4" />
              24/7 Dispatch
            </div>
            <h3 className="text-2xl font-extrabold">{t('home_emg_title')}</h3>
            <p className="text-sm text-red-100">{t('home_emg_desc')}</p>
          </div>
          <Link
            to="/emergency"
            className="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-bold text-sm bg-white text-red-700 hover:bg-red-50 transition shrink-0"
          >
            <Ambulance className="w-4 h-4" />
            {t('home_emg_btn')}
          </Link>
        </div>
      </section>
    </div>
  );
}
