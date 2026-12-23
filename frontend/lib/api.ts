export const API_URL = (process.env.NEXT_PUBLIC_API_URL ?? 'http://localhost:8000/api/v1').replace(/\/+$/, '');
export const BACKEND_ORIGIN = (process.env.NEXT_PUBLIC_BACKEND_URL ?? API_URL.replace(/\/api\/v1$/, '')).replace(/\/+$/, '');

function localApiUrl(value: string): string {
  if (typeof window === 'undefined') return value;
  const pageHost = window.location.hostname;
  if (!['localhost', '127.0.0.1'].includes(pageHost)) return value;
  try { const url = new URL(value); if (['localhost', '127.0.0.1'].includes(url.hostname)) url.hostname = pageHost; return url.toString().replace(/\/+$/, ''); } catch { return value; }
}

function browserApiBase(value: string): string {
  if (typeof window === 'undefined') return value;
  return value.replace(/\/api\/v1\/?$/, '') === value
    ? '/_medicore_api'
    : '/_medicore_api/api/v1';
}

export class ApiError extends Error {
  constructor(
    message: string,
    public readonly status: number,
    public readonly code?: string,
    public readonly details?: unknown,
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

let csrfRequest: Promise<void> | null = null;

function csrfToken(): string | undefined {
  if (typeof document === 'undefined') return undefined;
  const value = document.cookie.split('; ').find((entry) => entry.startsWith('XSRF-TOKEN='));
  return value ? decodeURIComponent(value.slice('XSRF-TOKEN='.length)) : undefined;
}

async function ensureCsrf(): Promise<void> {
  if (typeof window === 'undefined') return;
  if (csrfToken()) return;
  if (!csrfRequest) csrfRequest = fetch(`${browserApiBase(BACKEND_ORIGIN)}/sanctum/csrf-cookie`, { credentials: 'include', headers: { Accept: 'application/json' } }).then((response) => { if (!response.ok) throw new ApiError('Unable to initialize secure session', response.status, 'CSRF_UNAVAILABLE'); }).finally(() => { csrfRequest = null; });
  await csrfRequest;
}

export function clearAccessToken(): void { /* Session authentication is cookie-based; credentials never enter localStorage. */ }

export async function api<T>(path: string, init: RequestInit = {}): Promise<T> {
  const method = (init.method ?? 'GET').toUpperCase();
  const isMutation = !['GET', 'HEAD', 'OPTIONS'].includes(method);
  const headers = new Headers(init.headers);
  if (isMutation) await ensureCsrf();
  headers.set('Accept', 'application/json');
  if (!(init.body instanceof FormData) && !headers.has('Content-Type')) headers.set('Content-Type', 'application/json');
  const token = csrfToken();
  if (token && isMutation) headers.set('X-XSRF-TOKEN', token);
  const tenantId = typeof window !== 'undefined' ? window.localStorage.getItem('medicore_tenant_id') : null;
  const hospitalId = typeof window !== 'undefined' ? window.localStorage.getItem('medicore_hospital_id') : null;
  const branchId = typeof window !== 'undefined' ? window.localStorage.getItem('medicore_branch_id') : null;
  if (tenantId) headers.set('X-Tenant-ID', tenantId);
  if (hospitalId) headers.set('X-Hospital-ID', hospitalId);
  if (branchId) headers.set('X-Branch-ID', branchId);
  headers.set('X-Request-ID', globalThis.crypto?.randomUUID?.() ?? `medicore-${Date.now()}`);

  const controller = new AbortController();
  const timeout = setTimeout(() => controller.abort(), 15000);
  if (init.signal) {
    if (init.signal.aborted) controller.abort();
    else init.signal.addEventListener('abort', () => controller.abort(), { once: true });
  }

  const url = `${browserApiBase(API_URL)}${path.startsWith('/') ? path : `/${path}`}`;
  const maxAttempts = method === 'GET' ? 2 : 1;
  try {
    let response: Response | undefined;
    for (let attempt = 1; attempt <= maxAttempts; attempt += 1) {
      try {
        response = await fetch(url, { ...init, headers, credentials: 'include', signal: controller.signal });
        break;
      } catch (error) {
        if (attempt === maxAttempts) throw error;
        await new Promise((resolve) => setTimeout(resolve, 250));
      }
    }
    if (!response) throw new Error('No response received');
    const contentType = response.headers.get('content-type') ?? '';
    const body: unknown = contentType.includes('application/json') ? await response.json().catch(() => null) : await response.text().catch(() => '');
    if (!response.ok) {
      const payload = body as { message?: string; code?: string; errors?: unknown } | null;
      throw new ApiError(payload?.message || `Request failed (${response.status})`, response.status, payload?.code ?? (response.status === 419 ? 'CSRF_EXPIRED' : undefined), payload?.errors);
    }
    return body as T;
  } catch (error) {
    if (error instanceof ApiError) throw error;
    if (error instanceof DOMException && error.name === 'AbortError') throw new ApiError('Request timed out or was cancelled', 408, 'REQUEST_TIMEOUT');
    throw new ApiError('Unable to reach the backend service. Confirm Laravel is running on port 8000.', 0, 'NETWORK_ERROR');
  } finally {
    clearTimeout(timeout);
  }
}

