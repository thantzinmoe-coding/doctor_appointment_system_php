import { Link } from 'react-router-dom';
import { Stethoscope, MapPin, Phone, Mail } from 'lucide-react';
import { useI18n } from '../i18n/I18nContext';

export function Footer() {
  const { t } = useI18n();

  return (
    <footer className="bg-slate-900 text-slate-300 mt-16">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-3 gap-8">
        <div className="space-y-3">
          <div className="flex items-center gap-2.5">
            <div className="w-9 h-9 rounded-xl bg-teal-600 text-white flex items-center justify-center">
              <Stethoscope className="w-5 h-5" />
            </div>
            <span className="text-lg font-extrabold text-white">DAS Healthcare</span>
          </div>
          <p className="text-sm text-slate-400">{t('home_hero_desc')}</p>
        </div>

        <div className="space-y-3">
          <h4 className="text-sm font-bold text-white uppercase tracking-wider">{t('footer_quick_links')}</h4>
          <ul className="space-y-2 text-sm">
            <li>
              <Link to="/doctors" className="hover:text-teal-400 transition">
                {t('nav_doctors')}
              </Link>
            </li>
            <li>
              <Link to="/hospitals" className="hover:text-teal-400 transition">
                {t('nav_hospitals')}
              </Link>
            </li>
            <li>
              <Link to="/emergency" className="hover:text-red-400 transition">
                {t('nav_emergency')}
              </Link>
            </li>
            <li>
              <Link to="/chat" className="hover:text-teal-400 transition">
                {t('nav_chat')}
              </Link>
            </li>
          </ul>
        </div>

        <div className="space-y-3">
          <h4 className="text-sm font-bold text-white uppercase tracking-wider">{t('footer_contact')}</h4>
          <ul className="space-y-2 text-sm text-slate-400">
            <li className="flex items-center gap-2">
              <MapPin className="w-4 h-4 text-teal-400 shrink-0" />
              <span>{t('footer_address')}</span>
            </li>
            <li className="flex items-center gap-2">
              <Phone className="w-4 h-4 text-teal-400 shrink-0" />
              <span>+95 9 123 456 789</span>
            </li>
            <li className="flex items-center gap-2">
              <Mail className="w-4 h-4 text-teal-400 shrink-0" />
              <span>support@das-healthcare.mm</span>
            </li>
          </ul>
        </div>
      </div>

      <div className="border-t border-slate-800 py-4 text-center text-xs text-slate-500">
        {t('footer_rights')}
      </div>
    </footer>
  );
}
