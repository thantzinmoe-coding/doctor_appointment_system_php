import {
  createContext,
  useCallback,
  useContext,
  useEffect,
  useRef,
  useState,
  type ReactNode,
} from 'react';
import { useQueryClient } from '@tanstack/react-query';
import { apiFetch, configureApiAuth, resolveApiUrl } from '../../lib/apiClient';
import type { AuthUser, UserRole } from '../../types/api';

interface AuthResponse {
  status: string;
  message?: string;
  accessToken: string;
  expiresIn: number;
  user: AuthUser;
}

interface AuthContextValue {
  user: AuthUser | null;
  accessToken: string | null;
  isAuthenticated: boolean;
  isLoading: boolean;
  login: (email: string, password: string) => Promise<AuthUser>;
  register: (username: string, email: string, password: string) => Promise<AuthUser>;
  logout: () => Promise<void>;
  applyAuthResponse: (accessToken: string, user: AuthUser) => void;
  updateUser: (patch: Partial<AuthUser>, nextToken?: string) => void;
}

const AuthContext = createContext<AuthContextValue | undefined>(undefined);

let inflightStartupRefresh: Promise<AuthResponse | null> | null = null;

async function fetchRefreshSingleFlight(): Promise<AuthResponse | null> {
  if (!inflightStartupRefresh) {
    inflightStartupRefresh = (async () => {
      try {
        const res = await fetch(resolveApiUrl('/api/auth/refresh'), {
          method: 'POST',
          mode: 'cors',
          credentials: 'include',
        });
        if (!res.ok) {
          return null;
        }
        const data = (await res.json()) as AuthResponse;
        return data.status === 'success' && data.accessToken && data.user ? data : null;
      } catch {
        return null;
      }
    })().finally(() => {
      inflightStartupRefresh = null;
    });
  }
  return inflightStartupRefresh;
}

export function AuthProvider({ children }: { children: ReactNode }) {
  const queryClient = useQueryClient();
  const [user, setUser] = useState<AuthUser | null>(null);
  const [accessToken, setAccessToken] = useState<string | null>(null);
  const [isLoading, setIsLoading] = useState(true);
  const tokenRef = useRef<string | null>(null);

  const applyAuthResponse = useCallback((token: string, nextUser: AuthUser) => {
    tokenRef.current = token;
    setAccessToken(token);
    setUser(nextUser);
  }, []);

  const updateUser = useCallback((patch: Partial<AuthUser>, nextToken?: string) => {
    if (nextToken) {
      tokenRef.current = nextToken;
      setAccessToken(nextToken);
    }
    setUser((prev) => (prev ? { ...prev, ...patch } : prev));
  }, []);

  const refreshToken = useCallback(async (): Promise<string | null> => {
    const data = await fetchRefreshSingleFlight();
    if (!data) {
      tokenRef.current = null;
      setAccessToken(null);
      setUser(null);
      return null;
    }
    applyAuthResponse(data.accessToken, data.user);
    return data.accessToken;
  }, [applyAuthResponse]);

  useEffect(() => {
    configureApiAuth(() => tokenRef.current, refreshToken);
  }, [refreshToken]);

  useEffect(() => {
    let active = true;
    (async () => {
      await refreshToken();
      if (active) {
        setIsLoading(false);
      }
    })();
    return () => {
      active = false;
    };
  }, [refreshToken]);

  const login = useCallback(
    async (email: string, password: string): Promise<AuthUser> => {
      const data = await apiFetch<AuthResponse>('/api/auth/login', {
        method: 'POST',
        body: { email, password },
        skipAuth: true,
      });
      queryClient.clear();
      applyAuthResponse(data.accessToken, data.user);
      return data.user;
    },
    [applyAuthResponse, queryClient]
  );

  const register = useCallback(
    async (username: string, email: string, password: string): Promise<AuthUser> => {
      const data = await apiFetch<AuthResponse>('/api/auth/register', {
        method: 'POST',
        body: { username, email, password },
        skipAuth: true,
      });
      queryClient.clear();
      applyAuthResponse(data.accessToken, data.user);
      return data.user;
    },
    [applyAuthResponse, queryClient]
  );

  const logout = useCallback(async () => {
    try {
      await apiFetch('/api/auth/logout', { method: 'POST' });
    } catch {
      // Clear local auth even if network call fails
    }
    tokenRef.current = null;
    setAccessToken(null);
    setUser(null);
    queryClient.clear();
  }, [queryClient]);

  return (
    <AuthContext.Provider
      value={{
        user,
        accessToken,
        isAuthenticated: user !== null && accessToken !== null,
        isLoading,
        login,
        register,
        logout,
        applyAuthResponse,
        updateUser,
      }}
    >
      {children}
    </AuthContext.Provider>
  );
}

export function useAuth(): AuthContextValue {
  const ctx = useContext(AuthContext);
  if (!ctx) {
    throw new Error('useAuth must be used within an AuthProvider');
  }
  return ctx;
}

export function defaultRouteForRole(role: UserRole): string {
  switch (role) {
    case 'doctor':
      return '/doctor-dashboard';
    case 'hospital':
      return '/hospital-dashboard';
    case 'system':
      return '/system-admin';
    default:
      return '/';
  }
}
