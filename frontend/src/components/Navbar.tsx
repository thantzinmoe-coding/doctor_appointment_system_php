import { useState } from 'react';
import { Link, NavLink, useNavigate } from 'react-router-dom';
import {
  Stethoscope,
  Menu,
  X,
  Globe,
  LogOut,
  Ambulance,
  MessageCircle,
  Calendar,
  LayoutDashboard,
} from 'lucide-react';
import { defaultRouteForRole, useAuth } from '../features/auth/AuthContext';
import { useI18n } from '../i18n/I18nContext';
import { MediaImage } from './MediaImage';

export function Navbar() {
  const { user, isAuthenticated, logout } = useAuth();
  const { lang, toggleLang, t } = useI18n();
  const [mobileOpen, setMobileOpen] = useState(false);
  const navigate = useNavigate();

  const handleLogout = async () => {
    await logout();
    setMobileOpen(false);
    navigate('/');
  };

  const navItemClass = ({ isActive }: { isActive: boolean }) =>
    `px-2 2xl:px-3 py-2 rounded-xl text-xs 2xl:text-sm font-medium whitespace-nowrap transition-colors ${
      isActive
        ? 'bg-teal-50 text-teal-700 font-semibold'
        : 'text-slate-600 hover:text-teal-700 hover:bg-slate-50'
    }`;

  return (
    <header className="sticky top-0 z-40 bg-white/90 backdrop-blur-md border-b border-slate-200">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-2 sm:gap-4">
        <Link to="/" className="flex items-center gap-2.5 min-w-0 flex-1 lg:flex-initial lg:shrink-0">
          <div className="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-teal-600 text-white flex items-center justify-center shadow-sm shrink-0">
            <Stethoscope className="w-5 h-5" />
          </div>
          <div className="leading-tight min-w-0">
            <span className="block font-extrabold text-slate-900 tracking-tight truncate">DAS Healthcare</span>
            <span className="block lg:hidden 2xl:block text-[11px] text-slate-500 font-medium truncate">{t('brand_tagline')}</span>
          </div>
        </Link>

        <nav className="hidden lg:flex items-center gap-0.5 2xl:gap-1 shrink-0">
          <NavLink to="/" end className={navItemClass}>
            {t('nav_home')}
          </NavLink>
          <NavLink to="/doctors" className={navItemClass}>
            {t('nav_doctors')}
          </NavLink>
          <NavLink to="/hospitals" className={navItemClass}>
            {t('nav_hospitals')}
          </NavLink>
          {isAuthenticated && user?.role === 'user' && (
            <NavLink to="/appointments" className={navItemClass}>
              <span className="inline-flex items-center gap-1.5">
                <Calendar className="w-3.5 h-3.5" />
                {t('nav_appointments')}
              </span>
            </NavLink>
          )}
          {isAuthenticated && user && user.role !== 'user' && (
            <NavLink to={defaultRouteForRole(user.role)} className={navItemClass}>
              <span className="inline-flex items-center gap-1.5">
                <LayoutDashboard className="w-3.5 h-3.5" />
                {t('nav_dashboard')}
              </span>
            </NavLink>
          )}
          <NavLink to="/chat" className={navItemClass}>
            <span className="inline-flex items-center gap-1.5">
              <MessageCircle className="w-3.5 h-3.5" />
              {t('nav_chat')}
            </span>
          </NavLink>
          <NavLink
            to="/emergency"
            className={({ isActive }) =>
              `px-2 2xl:px-3 py-2 rounded-xl text-xs 2xl:text-sm font-semibold whitespace-nowrap inline-flex items-center gap-1.5 transition-colors ${
                isActive ? 'bg-red-600 text-white' : 'bg-red-50 text-red-600 hover:bg-red-100'
              }`
            }
          >
            <Ambulance className="w-4 h-4 shrink-0" />
            {t('nav_emergency')}
          </NavLink>
        </nav>

        <div className="hidden lg:flex items-center gap-2 shrink-0">
          <button
            type="button"
            onClick={toggleLang}
            className="das-btn-outline py-1.5 px-2.5 text-xs whitespace-nowrap"
            title="Switch Language"
          >
            <Globe className="w-3.5 h-3.5 text-teal-600 shrink-0" />
            <span>{lang === 'en' ? 'EN / MY' : 'မြန်မာ / EN'}</span>
          </button>

          {isAuthenticated && user ? (
            <div className="flex items-center gap-2">
              <Link
                to={user.role === 'user' ? '/profile' : defaultRouteForRole(user.role)}
                className="flex items-center gap-2 pl-1.5 pr-2.5 py-1 rounded-full border border-slate-200 hover:border-teal-300 bg-slate-50/70 transition"
              >
                <MediaImage
                  src={user.profileImage}
                  alt={user.name}
                  className="w-7 h-7 rounded-full object-cover border border-slate-200 bg-white shrink-0"
                />
                <span className="text-xs font-semibold text-slate-800 max-w-[90px] 2xl:max-w-[120px] truncate">{user.name}</span>
              </Link>
              <button
                type="button"
                onClick={handleLogout}
                className="das-btn-outline py-1.5 px-2.5 text-xs text-slate-600 hover:text-red-600 whitespace-nowrap"
                title={t('nav_logout')}
              >
                <LogOut className="w-3.5 h-3.5 shrink-0" />
                <span>{t('nav_logout')}</span>
              </button>
            </div>
          ) : (
            <Link to="/login" className="das-btn-primary py-2 px-4 text-xs whitespace-nowrap">
              {t('nav_login')}
            </Link>
          )}
        </div>

        <div className="flex lg:hidden items-center gap-1.5 shrink-0">
          <button type="button" onClick={toggleLang} className="das-btn-outline py-1.5 px-2.5 text-xs">
            <Globe className="w-3.5 h-3.5 text-teal-600" />
            <span>{lang === 'en' ? 'EN' : 'MY'}</span>
          </button>
          <button
            type="button"
            onClick={() => setMobileOpen((prev) => !prev)}
            className="p-2 rounded-xl border border-slate-200 text-slate-700"
            aria-label="Toggle Menu"
          >
            {mobileOpen ? <X className="w-5 h-5" /> : <Menu className="w-5 h-5" />}
          </button>
        </div>
      </div>

      {mobileOpen && (
        <div className="lg:hidden border-t border-slate-200 bg-white px-4 py-4 space-y-1.5">
          <NavLink to="/" end className={({ isActive }) => `block ${navItemClass({ isActive })}`} onClick={() => setMobileOpen(false)}>
            {t('nav_home')}
          </NavLink>
          <NavLink to="/doctors" className={({ isActive }) => `block ${navItemClass({ isActive })}`} onClick={() => setMobileOpen(false)}>
            {t('nav_doctors')}
          </NavLink>
          <NavLink to="/hospitals" className={({ isActive }) => `block ${navItemClass({ isActive })}`} onClick={() => setMobileOpen(false)}>
            {t('nav_hospitals')}
          </NavLink>
          {isAuthenticated && user?.role === 'user' && (
            <>
              <NavLink to="/appointments" className={({ isActive }) => `block ${navItemClass({ isActive })}`} onClick={() => setMobileOpen(false)}>
                {t('nav_appointments')}
              </NavLink>
              <NavLink to="/profile" className={({ isActive }) => `block ${navItemClass({ isActive })}`} onClick={() => setMobileOpen(false)}>
                {t('nav_profile')}
              </NavLink>
            </>
          )}
          {isAuthenticated && user && user.role !== 'user' && (
            <NavLink
              to={defaultRouteForRole(user.role)}
              className={({ isActive }) => `block ${navItemClass({ isActive })}`}
              onClick={() => setMobileOpen(false)}
            >
              {t('nav_dashboard')}
            </NavLink>
          )}
          <NavLink to="/chat" className={({ isActive }) => `block ${navItemClass({ isActive })}`} onClick={() => setMobileOpen(false)}>
            {t('nav_chat')}
          </NavLink>
          <NavLink
            to="/emergency"
            className="block px-3 py-2 rounded-xl text-sm font-semibold bg-red-50 text-red-600"
            onClick={() => setMobileOpen(false)}
          >
            {t('nav_emergency')}
          </NavLink>
          <div className="pt-2 border-t border-slate-100">
            {isAuthenticated ? (
              <button type="button" onClick={handleLogout} className="das-btn-outline w-full text-red-600">
                <LogOut className="w-4 h-4" />
                {t('nav_logout')}
              </button>
            ) : (
              <Link to="/login" onClick={() => setMobileOpen(false)} className="das-btn-primary w-full">
                {t('nav_login')}
              </Link>
            )}
          </div>
        </div>
      )}
    </header>
  );
}
