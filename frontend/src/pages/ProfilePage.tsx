import { useEffect, useRef, useState, type ChangeEvent, type FormEvent } from 'react';
import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Camera, MailCheck, Calendar, ShieldCheck } from 'lucide-react';
import { apiFetch } from '../lib/apiClient';
import { useAuth } from '../features/auth/AuthContext';
import { useI18n } from '../i18n/I18nContext';
import { useToast } from '../components/ToastProvider';
import { MediaImage } from '../components/MediaImage';

interface ProfileDataResponse {
  status: string;
  data: {
    userID: number;
    username: string;
    email: string;
    status: string;
    date: string | null;
    profileImage: string;
  };
}

export function ProfilePage() {
  const { t } = useI18n();
  const { notify } = useToast();
  const { updateUser } = useAuth();
  const fileInputRef = useRef<HTMLInputElement>(null);

  const { data, isLoading, refetch } = useQuery({
    queryKey: ['user-profile'],
    queryFn: () => apiFetch<ProfileDataResponse>('/api/profile'),
  });

  const [username, setUsername] = useState('');
  const [email, setEmail] = useState('');
  const [originalEmail, setOriginalEmail] = useState('');
  const [verifiedEmail, setVerifiedEmail] = useState<string | null>(null);
  const [saving, setSaving] = useState(false);
  const [uploading, setUploading] = useState(false);

  // Email OTP modal state
  const [otpModalOpen, setOtpModalOpen] = useState(false);
  const [otpSent, setOtpSent] = useState(false);
  const [otpCode, setOtpCode] = useState('');
  const [otpSending, setOtpSending] = useState(false);
  const [otpVerifying, setOtpVerifying] = useState(false);

  useEffect(() => {
    if (data?.data) {
      setUsername(data.data.username);
      setEmail(data.data.email);
      setOriginalEmail(data.data.email);
    }
  }, [data]);

  const emailChanged = email.trim().toLowerCase() !== originalEmail.trim().toLowerCase();
  const isNewEmailVerified =
    !emailChanged ||
    (verifiedEmail !== null && verifiedEmail.toLowerCase() === email.trim().toLowerCase());

  const handleAvatarChange = async (e: ChangeEvent<HTMLInputElement>) => {
    const file = e.target.files?.[0];
    if (!file) return;

    const formData = new FormData();
    formData.append('profile_image', file);
    setUploading(true);
    try {
      const res = await apiFetch<{ status: string; imagePath?: string; message?: string }>(
        '/api/profile/avatar',
        { method: 'POST', body: formData }
      );
      if (res.imagePath) {
        updateUser({ profileImage: res.imagePath });
      }
      notify('Profile photo updated!', 'success');
      await refetch();
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to upload image.', 'error');
    } finally {
      setUploading(false);
    }
  };

  const handleSendEmailOtp = async () => {
    setOtpSending(true);
    try {
      const res = await apiFetch<{ status: string; message: string }>('/api/profile/email-otp', {
        method: 'POST',
        body: { email: email.trim() },
      });
      setOtpSent(true);
      notify(res.message || 'Verification code sent to your new email.', 'success');
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to send verification code.', 'error');
    } finally {
      setOtpSending(false);
    }
  };

  const handleVerifyEmailOtp = async () => {
    setOtpVerifying(true);
    try {
      const res = await apiFetch<{ status: string; message: string }>(
        '/api/profile/verify-email-otp',
        {
          method: 'POST',
          body: { email: email.trim(), otp: otpCode.trim() },
        }
      );
      setVerifiedEmail(email.trim());
      setOtpModalOpen(false);
      setOtpCode('');
      notify(res.message || 'Email verified!', 'success');
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Invalid verification code.', 'error');
    } finally {
      setOtpVerifying(false);
    }
  };

  const handleSaveProfile = async (e: FormEvent) => {
    e.preventDefault();
    if (!isNewEmailVerified) {
      setOtpModalOpen(true);
      return;
    }

    setSaving(true);
    try {
      const res = await apiFetch<{
        status: string;
        message: string;
        accessToken?: string;
        user?: { name: string; email: string; profileImage: string };
      }>('/api/profile', {
        method: 'PUT',
        body: { username: username.trim(), email: email.trim() },
      });
      if (res.user) {
        updateUser(
          { name: res.user.name, email: res.user.email, profileImage: res.user.profileImage },
          res.accessToken
        );
      }
      setOriginalEmail(email.trim());
      setVerifiedEmail(null);
      notify(res.message || 'Profile updated successfully!', 'success');
      await refetch();
    } catch (err) {
      notify(err instanceof Error ? err.message : 'Failed to save profile.', 'error');
    } finally {
      setSaving(false);
    }
  };

  if (isLoading) {
    return <div className="max-w-3xl mx-auto px-4 py-12 text-center text-slate-500">Loading profile...</div>;
  }

  return (
    <div className="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-6">
      <div>
        <h1 className="text-3xl font-extrabold text-slate-900">{t('prof_title')}</h1>
        <p className="text-sm text-slate-600 mt-1">{t('prof_sub')}</p>
      </div>

      <div className="das-card p-6 sm:p-8 space-y-6">
        <div className="flex flex-col sm:flex-row items-center gap-5 pb-6 border-b border-slate-100">
          <div className="relative">
            <MediaImage
              src={data?.data.profileImage}
              alt={username}
              className="w-24 h-24 rounded-full object-cover border-4 border-teal-50 shadow-sm bg-slate-100"
            />
            <button
              type="button"
              onClick={() => fileInputRef.current?.click()}
              disabled={uploading}
              className="absolute bottom-0 right-0 w-8 h-8 rounded-full bg-teal-600 text-white flex items-center justify-center shadow-sm hover:bg-teal-700 transition"
              title={t('prof_change_photo')}
            >
              <Camera className="w-4 h-4" />
            </button>
            <input
              ref={fileInputRef}
              type="file"
              accept="image/*"
              onChange={handleAvatarChange}
              className="hidden"
            />
          </div>

          <div className="text-center sm:text-left space-y-1">
            <h2 className="text-xl font-bold text-slate-900">{data?.data.username}</h2>
            <p className="text-sm text-slate-500">{data?.data.email}</p>
            <span className="das-badge-teal capitalize">
              <ShieldCheck className="w-3.5 h-3.5" />
              {data?.data.status}
            </span>
          </div>

          <div className="sm:ml-auto">
            <Link to="/appointments" className="das-btn-outline text-xs">
              <Calendar className="w-4 h-4 text-teal-600" />
              {t('prof_my_appointments')}
            </Link>
          </div>
        </div>

        <form onSubmit={handleSaveProfile} className="space-y-4">
          <div className="space-y-1.5">
            <label className="text-xs font-semibold text-slate-700">{t('auth_fullname')}</label>
            <input
              type="text"
              required
              value={username}
              onChange={(e) => setUsername(e.target.value)}
              className="das-input"
            />
          </div>

          <div className="space-y-1.5">
            <div className="flex items-center justify-between">
              <label className="text-xs font-semibold text-slate-700">{t('auth_email')}</label>
              {emailChanged && !isNewEmailVerified && (
                <button
                  type="button"
                  onClick={() => setOtpModalOpen(true)}
                  className="text-xs font-semibold text-amber-700 hover:underline inline-flex items-center gap-1"
                >
                  <MailCheck className="w-3.5 h-3.5" />
                  Verify new email required
                </button>
              )}
              {emailChanged && isNewEmailVerified && (
                <span className="text-xs font-semibold text-emerald-600">New email verified</span>
              )}
            </div>
            <input
              type="email"
              required
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              className="das-input"
            />
          </div>

          <div className="flex justify-end pt-2">
            <button type="submit" disabled={saving} className="das-btn-primary px-6">
              {saving ? 'Saving...' : t('prof_save')}
            </button>
          </div>
        </form>
      </div>

      {otpModalOpen && (
        <div className="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-xs p-4">
          <div className="das-card max-w-md w-full p-6 space-y-4 shadow-clinical-lg">
            <h3 className="text-lg font-bold text-slate-900">Verify New Email Address</h3>
            <p className="text-xs text-slate-600">
              We need to confirm ownership of <strong>{email}</strong> before updating your profile.
            </p>

            {!otpSent ? (
              <button
                type="button"
                onClick={handleSendEmailOtp}
                disabled={otpSending}
                className="das-btn-primary w-full"
              >
                {otpSending ? 'Sending OTP...' : 'Send 6-Digit OTP to New Email'}
              </button>
            ) : (
              <div className="space-y-3">
                <input
                  type="text"
                  maxLength={6}
                  inputMode="numeric"
                  value={otpCode}
                  onChange={(e) => setOtpCode(e.target.value.replace(/\D/g, ''))}
                  placeholder="Enter 6-digit OTP"
                  className="das-input text-center tracking-[0.3em] font-bold"
                />
                <div className="flex gap-2">
                  <button
                    type="button"
                    onClick={handleSendEmailOtp}
                    disabled={otpSending}
                    className="das-btn-outline flex-1 text-xs"
                  >
                    Resend
                  </button>
                  <button
                    type="button"
                    onClick={handleVerifyEmailOtp}
                    disabled={otpVerifying || otpCode.length < 6}
                    className="das-btn-primary flex-1 text-xs"
                  >
                    {otpVerifying ? 'Verifying...' : 'Verify OTP'}
                  </button>
                </div>
              </div>
            )}

            <button
              type="button"
              onClick={() => setOtpModalOpen(false)}
              className="das-btn-outline w-full text-xs"
            >
              Cancel
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
