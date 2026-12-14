export const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL ?? '').trim().replace(/\/+$/, '');

export function resolveApiUrl(path: string, baseUrl: string = API_BASE_URL): string {
  const trimmed = path.trim();
  if (/^https?:\/\//i.test(trimmed)) {
    return trimmed;
  }
  const normalizedBase = baseUrl.trim().replace(/\/+$/, '');
  if (normalizedBase === '') {
    return trimmed;
  }
  const normalizedPath = trimmed.startsWith('/') ? trimmed : `/${trimmed}`;
  return `${normalizedBase}${normalizedPath}`;
}

export function resolveMediaUrl(path?: string | null, baseUrl: string = API_BASE_URL): string {
  const trimmed = (path ?? '').trim();
  if (trimmed === '') {
    return '';
  }
  if (/^(?:https?:\/\/|data:|blob:)/i.test(trimmed)) {
    return trimmed;
  }
  const normalizedPath = trimmed.startsWith('/DAS/uploads/')
    ? `/uploads/${trimmed.slice('/DAS/uploads/'.length)}`
    : trimmed.startsWith('/')
      ? trimmed
      : `/uploads/${trimmed}`;
  return resolveApiUrl(normalizedPath, baseUrl);
}

export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly data?: Record<string, unknown>
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

type TokenAccessor = () => string | null;
type RefreshHandler = () => Promise<string | null>;

let getToken: TokenAccessor = () => null;
let refreshHandler: RefreshHandler | null = null;
let inflightRefresh: Promise<string | null> | null = null;

export function configureApiAuth(accessor: TokenAccessor, onRefresh: RefreshHandler): void {
  getToken = accessor;
  refreshHandler = onRefresh;
}

async function refreshAccessTokenSingleFlight(): Promise<string | null> {
  if (!refreshHandler) {
    return null;
  }
  if (!inflightRefresh) {
    inflightRefresh = refreshHandler().finally(() => {
      inflightRefresh = null;
    });
  }
  return inflightRefresh;
}

export interface ApiFetchOptions extends Omit<RequestInit, 'body'> {
  body?: unknown;
  skipAuth?: boolean;
}

export async function apiFetch<T>(path: string, options: ApiFetchOptions = {}): Promise<T> {
  const { body, skipAuth = false, headers: customHeaders, ...rest } = options;

  const buildHeaders = (token: string | null): Headers => {
    const headers = new Headers(customHeaders);
    if (!(body instanceof FormData) && body !== undefined && !headers.has('Content-Type')) {
      headers.set('Content-Type', 'application/json');
    }
    if (!skipAuth && token) {
      headers.set('Authorization', `Bearer ${token}`);
    }
    return headers;
  };

  const serializeBody = (): BodyInit | undefined => {
    if (body === undefined || body === null) {
      return undefined;
    }
    if (body instanceof FormData || typeof body === 'string') {
      return body;
    }
    return JSON.stringify(body);
  };

  const execute = (token: string | null) =>
    fetch(resolveApiUrl(path), {
      ...rest,
      mode: 'cors',
      credentials: 'include',
      headers: buildHeaders(token),
      body: serializeBody(),
    });

  let response = await execute(getToken());

  if (response.status === 401 && !skipAuth && !path.startsWith('/api/auth/refresh')) {
    const nextToken = await refreshAccessTokenSingleFlight();
    if (nextToken) {
      response = await execute(nextToken);
    }
  }

  const text = await response.text();
  let parsed: unknown = null;
  if (text.trim() !== '') {
    try {
      parsed = JSON.parse(text);
    } catch {
      parsed = { message: text };
    }
  }

  if (!response.ok) {
    const obj = (parsed && typeof parsed === 'object' ? parsed : {}) as Record<string, unknown>;
    const message =
      (typeof obj.message === 'string' && obj.message) ||
      (typeof obj.error === 'string' && obj.error) ||
      `Request failed (${response.status})`;
    throw new ApiError(message, response.status, obj);
  }

  return parsed as T;
}
