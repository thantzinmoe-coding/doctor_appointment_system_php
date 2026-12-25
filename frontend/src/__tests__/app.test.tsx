import '@testing-library/jest-dom/vitest';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { cleanup, fireEvent, render, screen, waitFor } from '@testing-library/react';
import { MemoryRouter, Route, Routes } from 'react-router-dom';
import { QueryClient, QueryClientProvider } from '@tanstack/react-query';
import { translations } from '../i18n/translations';
import { I18nProvider, useI18n } from '../i18n/I18nContext';
import { AuthProvider, defaultRouteForRole } from '../features/auth/AuthContext';
import { ToastProvider } from '../components/ToastProvider';
import { resolveApiUrl, resolveMediaUrl } from '../lib/apiClient';
import { PasswordInput } from '../components/PasswordInput';
import { AuthPage } from '../pages/AuthPage';
import { ProfilePage } from '../pages/ProfilePage';
import { ResetPasswordPage } from '../pages/ResetPasswordPage';

beforeEach(() => {
  localStorage.clear();
});

afterEach(() => {
  cleanup();
  localStorage.clear();
  vi.restoreAllMocks();
});

function I18nTestHarness() {
  const { lang, toggleLang, t } = useI18n();
  return (
    <div>
      <span data-testid="lang">{lang}</span>
      <span data-testid="title">{t('nav_home')}</span>
      <button type="button" onClick={toggleLang}>
        Toggle
      </button>
    </div>
  );
}

describe('DAS Frontend Core', () => {
  it('maintains identical translation keys across English and Myanmar dictionaries', () => {
    const enKeys = Object.keys(translations.en).sort();
    const myKeys = Object.keys(translations.my).sort();
    expect(myKeys).toEqual(enKeys);
  });

  it('toggles language between EN and MY and persists in localStorage', () => {
    localStorage.clear();
    render(
      <MemoryRouter>
        <I18nProvider>
          <I18nTestHarness />
        </I18nProvider>
      </MemoryRouter>
    );

    expect(screen.getByTestId('lang')).toHaveTextContent('en');
    expect(screen.getByTestId('title')).toHaveTextContent('Home');

    fireEvent.click(screen.getByText('Toggle'));

    expect(screen.getByTestId('lang')).toHaveTextContent('my');
    expect(screen.getByTestId('title')).toHaveTextContent('ပင်မစာမျက်နှာ');
    expect(localStorage.getItem('das_lang')).toBe('my');
  });

  it('resolves role-specific default landing routes', () => {
    expect(defaultRouteForRole('user')).toBe('/');
    expect(defaultRouteForRole('doctor')).toBe('/doctor-dashboard');
    expect(defaultRouteForRole('hospital')).toBe('/hospital-dashboard');
    expect(defaultRouteForRole('system')).toBe('/system-admin');
  });

  it('resolves CORS API and media URLs against VITE_API_BASE_URL', () => {
    const base = 'https://das-api.up.railway.app/';
    expect(resolveApiUrl('/api/doctors', base)).toBe('https://das-api.up.railway.app/api/doctors');
    expect(resolveApiUrl('/api/doctors', '')).toBe('/api/doctors');
    expect(resolveMediaUrl('/uploads/hospital1.jpg', base)).toBe(
      'https://das-api.up.railway.app/uploads/hospital1.jpg'
    );
    expect(resolveMediaUrl('/DAS/uploads/doctor1.jpg', base)).toBe(
      'https://das-api.up.railway.app/uploads/doctor1.jpg'
    );
    expect(
      resolveMediaUrl('https://res.cloudinary.com/demo/image/upload/v1/das/doctors/doctor_1.jpg', base)
    ).toBe('https://res.cloudinary.com/demo/image/upload/v1/das/doctors/doctor_1.jpg');
  });

  it('toggles password input visibility via show/hide button', () => {
    render(<PasswordInput placeholder="Enter password" />);
    const input = screen.getByPlaceholderText('Enter password') as HTMLInputElement;
    const toggle = screen.getByRole('button', { name: 'Show password' });

    expect(input.type).toBe('password');
    fireEvent.click(toggle);
    expect(input.type).toBe('text');
    expect(screen.getByRole('button', { name: 'Hide password' })).toBeInTheDocument();

    fireEvent.click(screen.getByRole('button', { name: 'Hide password' }));
    expect(input.type).toBe('password');
  });

  it('registers and signs in directly without redirecting to OTP verification', async () => {
    const fetchMock = vi.fn(async (input: RequestInfo | URL) => {
      const url = String(input);
      if (url.endsWith('/api/auth/refresh')) {
        return new Response(JSON.stringify({ status: 'error' }), { status: 401 });
      }
      if (url.endsWith('/api/auth/register')) {
        return new Response(
          JSON.stringify({
            status: 'success',
            accessToken: 'test-access-token',
            expiresIn: 900,
            user: {
              actorId: 101,
              role: 'user',
              name: 'Alice',
              email: 'alice@example.com',
              hospitalId: null,
              profileImage: '/uploads/bx-user-circle.svg',
            },
          }),
          { status: 201 }
        );
      }
      return new Response('{}', { status: 404 });
    });
    vi.stubGlobal('fetch', fetchMock);

    const queryClient = new QueryClient({
      defaultOptions: { queries: { retry: false } },
    });

    render(
      <QueryClientProvider client={queryClient}>
        <I18nProvider>
          <ToastProvider>
            <AuthProvider>
              <MemoryRouter initialEntries={['/login']}>
                <Routes>
                  <Route path="/login" element={<AuthPage />} />
                  <Route path="/" element={<div data-testid="home-landed">Home</div>} />
                </Routes>
              </MemoryRouter>
            </AuthProvider>
          </ToastProvider>
        </I18nProvider>
      </QueryClientProvider>
    );

    const signUpTab = screen.getAllByRole('button', { name: 'Create Account' })[0];
    fireEvent.click(signUpTab);

    fireEvent.change(screen.getByPlaceholderText('Mg Mg'), { target: { value: 'Alice' } });
    fireEvent.change(screen.getByPlaceholderText('name@example.com'), {
      target: { value: 'alice@example.com' },
    });
    fireEvent.change(screen.getByPlaceholderText('Min. 8 characters'), {
      target: { value: 'password123' },
    });

    const submitBtn = screen
      .getAllByRole('button', { name: 'Create Account' })
      .find((btn) => btn.getAttribute('type') === 'submit');
    expect(submitBtn).toBeDefined();
    fireEvent.click(submitBtn!);

    await waitFor(() => {
      expect(screen.getByTestId('home-landed')).toBeInTheDocument();
    });

    expect(
      fetchMock.mock.calls.some(([u]) => String(u).endsWith('/api/auth/register'))
    ).toBe(true);
  });

  it('resets password directly without OTP verification', async () => {
    const fetchMock = vi.fn(async (input: RequestInfo | URL) => {
      const url = String(input);
      if (url.endsWith('/api/auth/reset-password')) {
        return new Response(
          JSON.stringify({ status: 'success', message: 'Password changed successfully!' }),
          { status: 200 }
        );
      }
      return new Response('{}', { status: 404 });
    });
    vi.stubGlobal('fetch', fetchMock);

    render(
      <I18nProvider>
        <ToastProvider>
          <MemoryRouter initialEntries={['/forgot-password']}>
            <Routes>
              <Route path="/forgot-password" element={<ResetPasswordPage />} />
              <Route path="/login" element={<div data-testid="login-landed">Login</div>} />
            </Routes>
          </MemoryRouter>
        </ToastProvider>
      </I18nProvider>
    );

    fireEvent.change(screen.getByPlaceholderText('name@example.com'), {
      target: { value: 'alice@example.com' },
    });
    const passwordInputs = document.querySelectorAll('input[type="password"]');
    expect(passwordInputs.length).toBe(2);
    fireEvent.change(passwordInputs[0], { target: { value: 'NewPass123!' } });
    fireEvent.change(passwordInputs[1], { target: { value: 'NewPass123!' } });

    fireEvent.click(screen.getByRole('button', { name: 'Update Password' }));

    await waitFor(() => {
      expect(screen.getByTestId('login-landed')).toBeInTheDocument();
    });

    expect(
      fetchMock.mock.calls.some(([u]) => String(u).endsWith('/api/auth/reset-password'))
    ).toBe(true);
  });

  it('updates profile email directly without OTP verification', async () => {
    const fetchMock = vi.fn(async (input: RequestInfo | URL, init?: RequestInit) => {
      const url = String(input);
      const method = (init?.method ?? 'GET').toUpperCase();
      if (url.endsWith('/api/auth/refresh')) {
        return new Response(
          JSON.stringify({
            status: 'success',
            accessToken: 'token-1',
            expiresIn: 900,
            user: {
              actorId: 1,
              role: 'user',
              name: 'Alice',
              email: 'alice@example.com',
              hospitalId: null,
              profileImage: '/uploads/bx-user-circle.svg',
            },
          }),
          { status: 200 }
        );
      }
      if (url.endsWith('/api/profile') && method === 'GET') {
        return new Response(
          JSON.stringify({
            status: 'success',
            data: {
              userID: 1,
              username: 'Alice',
              email: 'alice@example.com',
              status: 'verified',
              date: '2026-01-01',
              profileImage: '/uploads/bx-user-circle.svg',
            },
          }),
          { status: 200 }
        );
      }
      if (url.endsWith('/api/profile') && method === 'PUT') {
        return new Response(
          JSON.stringify({
            status: 'success',
            message: 'Profile updated successfully.',
            accessToken: 'token-2',
            user: {
              actorId: 1,
              role: 'user',
              name: 'Alice',
              email: 'alice.new@example.com',
              hospitalId: null,
              profileImage: '/uploads/bx-user-circle.svg',
            },
          }),
          { status: 200 }
        );
      }
      return new Response('{}', { status: 404 });
    });
    vi.stubGlobal('fetch', fetchMock);

    const queryClient = new QueryClient({
      defaultOptions: { queries: { retry: false } },
    });

    render(
      <QueryClientProvider client={queryClient}>
        <I18nProvider>
          <ToastProvider>
            <AuthProvider>
              <MemoryRouter initialEntries={['/profile']}>
                <ProfilePage />
              </MemoryRouter>
            </AuthProvider>
          </ToastProvider>
        </I18nProvider>
      </QueryClientProvider>
    );

    const emailInput = await screen.findByDisplayValue('alice@example.com');
    fireEvent.change(emailInput, { target: { value: 'alice.new@example.com' } });
    fireEvent.click(screen.getByRole('button', { name: 'Save Changes' }));

    await waitFor(() => {
      expect(
        fetchMock.mock.calls.some(
          ([u, init]) =>
            String(u).endsWith('/api/profile') && (init?.method ?? 'GET').toUpperCase() === 'PUT'
        )
      ).toBe(true);
    });

    expect(screen.queryByText(/Verify New Email Address/i)).not.toBeInTheDocument();
  });
});
