import '@testing-library/jest-dom/vitest';
import { describe, expect, it } from 'vitest';
import { fireEvent, render, screen } from '@testing-library/react';
import { MemoryRouter } from 'react-router-dom';
import { translations } from '../i18n/translations';
import { I18nProvider, useI18n } from '../i18n/I18nContext';
import { defaultRouteForRole } from '../features/auth/AuthContext';
import { resolveApiUrl, resolveMediaUrl } from '../lib/apiClient';
import { PasswordInput } from '../components/PasswordInput';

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
});
