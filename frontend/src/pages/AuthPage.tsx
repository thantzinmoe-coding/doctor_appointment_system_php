import { useState, type FormEvent } from 'react';
import { Link, useLocation, useNavigate } from 'react-router-dom';
import { CheckCircle2, Lock, Mail, User, Stethoscope } from 'lucide-react';
import { ApiError, apiFetch } from '../lib/apiClient';
import { defaultRouteForRole, useAuth } from '../features/auth/AuthContext';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';

export function AuthPage() {
  const { t } = useI18n();
  const { login } = useAuth();
  const { notify } = useToast();
  const navigate = useNavigate();
  const location = useLocation();
  const redirectFrom = (location.state as { from?: string } | null)?.from;

  const [tab, setTab] = useState<'signin' | 'signup'>('signin');
  const [loading, setLoading] = useState(false);
  const [errorMsg, setErrorMsg] = useState('');

  // Sign In state
  const [loginEmail, setLoginEmail] = useState('');
  const [loginPassword, setLoginPassword] = useState('');

  // Sign Up state
  const [username, setUsername] = useState('');
  const [regEmail, setRegEmail] = useState('');
  const [regPassword, setRegPassword] = useState('');

  const handleSignIn = async (e: FormEvent) => {
    e.preventDefault();
    setErrorMsg('');
    setLoading(true);
    try {
      const user = await login(loginEmail.trim(), loginPassword);
      notify(`Welcome back, ${user.name}!`, 'success');
      if (user.role === 'user' && redirectFrom) {
        navigate(redirectFrom, { replace: true });
      } else {
        navigate(defaultRouteForRole(user.role), { replace: true });
      }
    } catch (err) {
      if (err instanceof ApiError && err.status === 403 && err.data?.status === 'verify') {
        notify('Please verify your account first.', 'warning');
        navigate(`/verify?email=${encodeURIComponent(loginEmail.trim())}&content=register`);
        return;
      }
      setErrorMsg(err instanceof Error ? err.message : 'Sign in failed.');
    } finally {
      setLoading(false);
    }
  };

  const handleSignUp = async (e: FormEvent) => {
    e.preventDefault();
    setErrorMsg('');
    setLoading(true);
    try {
      const res = await apiFetch<{ status: string; message: string; email: string }>(
        '/api/auth/register',
        {
          method: 'POST',
          body: {
            username: username.trim(),
            email: regEmail.trim(),
            password: regPassword,
          },
          skipAuth: true,
        }
      );
      notify(res.message || 'Verification code sent to your email!', 'success');
      navigate(`/verify?email=${encodeURIComponent(res.email || regEmail.trim())}&content=register`);
    } catch (err) {
      setErrorMsg(err instanceof Error ? err.message : 'Registration failed.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div className="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-12">
      <div className="das-card overflow-hidden grid grid-cols-1 lg:grid-cols-12 shadow-clinical-lg">
        {/* Left Clinical Panel */}
        <div className="lg:col-span-5 bg-gradient-to-br from-teal-700 via-teal-800 to-slate-900 text-white p-8 flex flex-col justify-between space-y-8">
          <div className="space-y-4">
            <div className="w-11 h-11 rounded-xl bg-white/15 flex items-center justify-center">
              <Stethoscope className="w-6 h-6 text-teal-200" />
            </div>
            <h2 className="text-2xl font-extrabold leading-snug">{t('auth_welcome_title')}</h2>
            <p className="text-sm text-teal-100/90">{t('auth_welcome_desc')}</p>
          </div>

          <ul className="space-y-3 text-sm text-teal-50">
            {[t('auth_feat_1'), t('auth_feat_2'), t('auth_feat_3')].map((item, idx) => (
              <li key={idx} className="flex items-start gap-2.5">
                <CheckCircle2 className="w-4 h-4 text-teal-300 mt-0.5 shrink-0" />
                <span>{item}</span>
              </li>
            ))}
          </ul>
        </div>

        {/* Right Form Panel */}
        <div className="lg:col-span-7 p-6 sm:p-10 space-y-6">
          <div className="flex gap-2 p-1 bg-slate-100 rounded-xl">
            <button
              type="button"
              onClick={() => {
                setTab('signin');
                setErrorMsg('');
              }}
              className={`flex-1 py-2.5 text-sm font-semibold rounded-lg transition ${
                tab === 'signin' ? 'bg-white text-teal-700 shadow-xs' : 'text-slate-600'
              }`}
            >
              {t('auth_tab_signin')}
            </button>
            <button
              type="button"
              onClick={() => {
                setTab('signup');
                setErrorMsg('');
              }}
              className={`flex-1 py-2.5 text-sm font-semibold rounded-lg transition ${
                tab === 'signup' ? 'bg-white text-teal-700 shadow-xs' : 'text-slate-600'
              }`}
            >
              {t('auth_tab_signup')}
            </button>
          </div>

          {errorMsg && (
            <div className="rounded-xl bg-red-50 border border-red-200 px-4 py-3 text-sm text-red-700 font-medium">
              {errorMsg}
            </div>
          )}

          {tab === 'signin' ? (
            <form onSubmit={handleSignIn} className="space-y-4">
              <div>
                <h1 className="text-xl font-extrabold text-slate-900">{t('auth_signin_title')}</h1>
                <p className="text-xs text-slate-500 mt-0.5">{t('auth_signin_sub')}</p>
              </div>

              <div className="space-y-1.5">
                <label className="text-xs font-semibold text-slate-700">{t('auth_email')}</label>
                <div className="relative">
                  <Mail className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                  <input
                    type="email"
                    name="email"
                    autoComplete="email"
                    required
                    value={loginEmail}
                    onChange={(e) => setLoginEmail(e.target.value)}
                    placeholder="name@example.com"
                    className="das-input pl-10"
                  />
                </div>
              </div>

              <div className="space-y-1.5">
                <div className="flex items-center justify-between">
                  <label className="text-xs font-semibold text-slate-700">{t('auth_password')}</label>
                  <Link to="/forgot-password" className="text-xs font-semibold text-teal-700 hover:underline">
                    {t('auth_forgot')}
                  </Link>
                </div>
                <div className="relative">
                  <Lock className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                  <input
                    type="password"
                    name="password"
                    autoComplete="current-password"
                    required
                    value={loginPassword}
                    onChange={(e) => setLoginPassword(e.target.value)}
                    placeholder="••••••••"
                    className="das-input pl-10"
                  />
                </div>
              </div>

              <button type="submit" disabled={loading} className="das-btn-primary w-full py-3">
                {loading ? 'Signing in...' : t('auth_signin_btn')}
              </button>
            </form>
          ) : (
            <form onSubmit={handleSignUp} className="space-y-4">
              <div>
                <h1 className="text-xl font-extrabold text-slate-900">{t('auth_signup_title')}</h1>
                <p className="text-xs text-slate-500 mt-0.5">{t('auth_signup_sub')}</p>
              </div>

              <div className="space-y-1.5">
                <label className="text-xs font-semibold text-slate-700">{t('auth_fullname')}</label>
                <div className="relative">
                  <User className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                  <input
                    type="text"
                    name="name"
                    autoComplete="name"
                    required
                    value={username}
                    onChange={(e) => setUsername(e.target.value)}
                    placeholder="Mg Mg"
                    className="das-input pl-10"
                  />
                </div>
              </div>

              <div className="space-y-1.5">
                <label className="text-xs font-semibold text-slate-700">{t('auth_email')}</label>
                <div className="relative">
                  <Mail className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                  <input
                    type="email"
                    name="register-email"
                    autoComplete="email"
                    required
                    value={regEmail}
                    onChange={(e) => setRegEmail(e.target.value)}
                    placeholder="name@example.com"
                    className="das-input pl-10"
                  />
                </div>
              </div>

              <div className="space-y-1.5">
                <label className="text-xs font-semibold text-slate-700">{t('auth_password')}</label>
                <div className="relative">
                  <Lock className="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2" />
                  <input
                    type="password"
                    name="new-password"
                    autoComplete="new-password"
                    required
                    minLength={8}
                    value={regPassword}
                    onChange={(e) => setRegPassword(e.target.value)}
                    placeholder="Min. 8 characters"
                    className="das-input pl-10"
                  />
                </div>
              </div>

              <button type="submit" disabled={loading} className="das-btn-primary w-full py-3">
                {loading ? 'Creating account...' : t('auth_signup_btn')}
              </button>
            </form>
          )}
        </div>
      </div>
    </div>
  );
}
