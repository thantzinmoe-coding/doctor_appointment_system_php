import { useState, type FormEvent } from 'react';
import { Link, useNavigate, useSearchParams } from 'react-router-dom';
import { ShieldCheck, RefreshCw } from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import { useAuth } from '../features/auth/AuthContext';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';
import type { AuthUser } from '../types/api';

interface VerifyResponse {
  status: string;
  message: string;
  content?: string;
  accessToken?: string;
  user?: AuthUser;
}

export function VerifyOtpPage() {
  const { t } = useI18n();
  const { notify } = useToast();
  const { applyAuthResponse } = useAuth();
  const navigate = useNavigate();
  const [params] = useSearchParams();

  const initialEmail = params.get('email') || '';
  const content = params.get('content') || 'register';

  const [email, setEmail] = useState(initialEmail);
  const [otp, setOtp] = useState('');
  const [loading, setLoading] = useState(false);
  const [resending, setResending] = useState(false);
  const [error, setError] = useState('');

  const handleVerify = async (e: FormEvent) => {
    e.preventDefault();
    setError('');
    setLoading(true);
    try {
      const res = await apiFetch<VerifyResponse>('/api/auth/verify-otp', {
        method: 'POST',
        body: { email: email.trim(), otp: Number(otp), content },
        skipAuth: true,
      });

      notify(res.message || 'OTP verified!', 'success');
      if (content === 'forget') {
        navigate(`/reset-password?email=${encodeURIComponent(email.trim())}`, { replace: true });
        return;
      }

      if (res.accessToken && res.user) {
        applyAuthResponse(res.accessToken, res.user);
        navigate('/', { replace: true });
      } else {
        navigate('/login', { replace: true });
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Verification failed.');
    } finally {
      setLoading(false);
    }
  };

  const handleResend = async () => {
    if (!email.trim()) {
      setError('Please enter your email address first.');
      return;
    }
    setResending(true);
    setError('');
    try {
      const res = await apiFetch<{ status: string; message: string }>('/api/auth/resend-otp', {
        method: 'POST',
        body: { email: email.trim() },
        skipAuth: true,
      });
      notify(res.message || 'New OTP sent to your email.', 'success');
    } catch (err) {
      setError(err instanceof Error ? err.message : 'Failed to resend OTP.');
    } finally {
      setResending(false);
    }
  };

  return (
    <div className="max-w-md mx-auto px-4 py-14">
      <div className="das-card p-8 space-y-6 shadow-clinical">
        <div className="text-center space-y-2">
          <div className="w-12 h-12 rounded-2xl bg-teal-50 text-teal-600 flex items-center justify-center mx-auto">
            <ShieldCheck className="w-6 h-6" />
          </div>
          <h1 className="text-2xl font-extrabold text-slate-900">{t('auth_verify_title')}</h1>
          <p className="text-xs text-slate-600">{t('auth_verify_sub')}</p>
        </div>

        {error && (
          <div className="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700 font-medium">
            {error}
          </div>
        )}

        <form onSubmit={handleVerify} className="space-y-4">
          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-700">{t('auth_email')}</label>
            <input
              type="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="das-input"
              placeholder="name@example.com"
            />
          </div>

          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-700">{t('auth_otp_label')}</label>
            <input
              type="text"
              inputMode="numeric"
              maxLength={6}
              required
              value={otp}
              onChange={(e) => setOtp(e.target.value.replace(/\D/g, ''))}
              className="das-input text-center tracking-[0.4em] text-lg font-bold"
              placeholder="123456"
            />
          </div>

          <button type="submit" disabled={loading} className="das-btn-primary w-full py-3">
            {loading ? 'Verifying...' : t('auth_verify_btn')}
          </button>
        </form>

        <div className="flex items-center justify-between text-xs pt-2 border-t border-slate-100">
          <button
            type="button"
            onClick={handleResend}
            disabled={resending}
            className="text-teal-700 font-semibold hover:underline inline-flex items-center gap-1"
          >
            <RefreshCw className={`w-3.5 h-3.5 ${resending ? 'animate-spin' : ''}`} />
            {t('auth_resend_otp')}
          </button>
          <Link to="/login" className="text-slate-500 hover:text-slate-800">
            {t('auth_back_login')}
          </Link>
        </div>
      </div>
    </div>
  );
}
