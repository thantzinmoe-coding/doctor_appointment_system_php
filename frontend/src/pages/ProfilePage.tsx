import { useEffect, useRef, useState, type ChangeEvent, type FormEvent } from 'react';
import { Link } from 'react-router-dom';
import { useQuery } from '@tanstack/react-query';
import { Camera, Calendar, ShieldCheck } from 'lucide-react';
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
  const [saving, setSaving] = useState(false);
  const [uploading, setUploading] = useState(false);

  useEffect(() => {
    if (data?.data) {
      setUsername(data.data.username);
      setEmail(data.data.email);
    }
  }, [data]);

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

  const handleSaveProfile = async (e: FormEvent) => {
    e.preventDefault();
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
            <label className="text-xs font-semibold text-slate-700">{t('auth_email')}</label>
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
    </div>
  );
}
