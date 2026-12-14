import { useState, type FormEvent } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { KeyRound, Mail } from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';

export function ForgotPasswordPage() {
  const { t } = useI18n();
  const { notify } = useToast();
  const navigate = useNavigate();

  const [email, setEmail] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const res = await apiFetch<{ valid: boolean; message: string }>(
        '/api/auth/request-password-reset',
        {
          method: 'POST',
          body: { email: email.trim() },
          skipAuth: true,
        }
      );
      notify(res.message || 'Verification code sent.', 'success');
      navigate(`/verify?email=${encodeURIComponent(email.trim())}&content=forget`);
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Unable to send verification code.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="max-w-md mx-auto px-4 py-14">
      <div className="das-card p-8 space-y-6 shadow-clinical">
        <div className="text-center space-y-2">
          <div className="w-12 h-12 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center mx-auto">
            <KeyRound className="w-6 h-6" />
          </div>
          <h1 className="text-2xl font-extrabold text-slate-900">{t('auth_forgot_title')}</h1>
          <p className="text-xs text-slate-600">{t('auth_forgot_sub')}</p>
        </div>

        {error && (
          <div className="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700 font-medium">
            {error}
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-700">{t('auth_email')}</label>
            <div className="relative">
              <Mail className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
              <input
                type="email"
                required
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                className="das-input pl-10"
                placeholder="name@example.com"
              />
            </div>
          </div>

          <button type="submit" disabled={loading} className="das-btn-primary w-full py-3">
            {loading ? 'Sending...' : t('auth_send_code')}
          </button>
        </form>

        <div className="text-center pt-2 border-t border-slate-100">
          <Link to="/login" className="text-xs font-semibold text-teal-700 hover:underline">
            {t('auth_back_login')}
          </Link>
        </div>
      </div>
    </div>
  );
}
