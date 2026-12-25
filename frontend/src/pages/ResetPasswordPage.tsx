import { useState, type FormEvent } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { Lock } from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';
import { PasswordInput } from '../components/PasswordInput';

export function ResetPasswordPage() {
  const { t } = useI18n();
  const { notify } = useToast();
  const navigate = useNavigate();
  const [params] = useSearchParams();

  const [email, setEmail] = useState(params.get('email') || '');
  const [password, setPassword] = useState('');
  const [confirm, setConfirm] = useState('');
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState('');

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setError('');
    if (password !== confirm) {
      setError('Passwords do not match.');
      return;
    }
    setLoading(true);
    try {
      const res = await apiFetch<{ status: string; message: string }>('/api/auth/reset-password', {
        method: 'POST',
        body: { email: email.trim(), password },
        skipAuth: true,
      });
      notify(res.message || 'Password updated! You can now sign in.', 'success');
      navigate('/login', { replace: true });
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to update password.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="max-w-md mx-auto px-4 py-14">
      <div className="das-card p-8 space-y-6 shadow-clinical">
        <div className="text-center space-y-2">
          <div className="w-12 h-12 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center mx-auto">
            <Lock className="w-6 h-6" />
          </div>
          <h1 className="text-2xl font-extrabold text-slate-900">{t('auth_reset_title')}</h1>
          <p className="text-xs text-slate-600">{t('auth_reset_sub')}</p>
        </div>

        {error && (
          <div className="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700 font-medium">
            {error}
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-700">{t('auth_email')}</label>
            <input
              type="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              placeholder="name@example.com"
              className="das-input"
            />
          </div>

          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-700">{t('auth_new_password')}</label>
            <PasswordInput
              required
              minLength={8}
              autoComplete="new-password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              placeholder="Min. 8 characters"
            />
          </div>

          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-700">{t('auth_confirm_password')}</label>
            <PasswordInput
              required
              minLength={8}
              autoComplete="new-password"
              value={confirm}
              onChange={(e) => setConfirm(e.target.value)}
            />
          </div>

          <button type="submit" disabled={loading} className="das-btn-primary w-full py-3">
            {loading ? 'Updating...' : t('auth_reset_btn')}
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
