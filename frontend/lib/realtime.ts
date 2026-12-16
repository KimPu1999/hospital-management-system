import { API_URL, BACKEND_ORIGIN } from './api';

export type RealtimeStatus = 'connecting' | 'connected' | 'reconnecting' | 'disconnected' | 'authentication-required' | 'unavailable';
export type RealtimeEvent = { event_id?: string; event_type?: string; resource_id?: string; resource_version?: number; [key: string]: unknown };
type Channel = { listen: (event: string, callback: (payload: RealtimeEvent) => void) => Channel };
type EchoInstance = { private: (name: string) => Channel; leave: (name: string) => void; disconnect: () => void; connector?: { pusher?: { connection?: { bind: (event: string, callback: () => void) => void } } } };

let singleton: Promise<EchoInstance | null> | null = null;

const importAtRuntime = (moduleName: string): Promise<any> => Function('name', 'return import(name)')(moduleName);

export function createRealtimeClient(onStatus?: (status: RealtimeStatus) => void): Promise<EchoInstance | null> {
  if (typeof window === 'undefined') return Promise.resolve(null);
  if (singleton) return singleton;
  onStatus?.('connecting');
  singleton = importAtRuntime('laravel-echo').then(({ default: Echo }) => {
    const key = process.env.NEXT_PUBLIC_REVERB_APP_KEY;
    if (!key) throw new Error('NEXT_PUBLIC_REVERB_APP_KEY is not configured');
    const host = process.env.NEXT_PUBLIC_REVERB_HOST ?? '127.0.0.1';
    const port = Number(process.env.NEXT_PUBLIC_REVERB_PORT ?? 8080);
    const token = window.localStorage.getItem('medicore_access_token');
    const echo: EchoInstance = new Echo({ broadcaster: 'reverb', key, wsHost: host, wsPort: port, wssPort: port, forceTLS: (process.env.NEXT_PUBLIC_REVERB_SCHEME ?? 'http') === 'https', enabledTransports: ['ws', 'wss'], authEndpoint: `${BACKEND_ORIGIN}/broadcasting/auth`, auth: { headers: { Accept: 'application/json', ...(token ? { Authorization: `Bearer ${token}` } : {}) } } });
    const connection = echo.connector?.pusher?.connection;
    connection?.bind('connected', () => onStatus?.('connected'));
    connection?.bind('connecting', () => onStatus?.('connecting'));
    connection?.bind('unavailable', () => onStatus?.('unavailable'));
    connection?.bind('disconnected', () => onStatus?.('disconnected'));
    connection?.bind('error', () => onStatus?.('reconnecting'));
    onStatus?.('connected');
    return echo;
  }).catch((error) => { singleton = null; onStatus?.(error?.message?.includes('auth') ? 'authentication-required' : 'unavailable'); return null; });
  return singleton;
}

export function subscribeRealtime(channelName: string, eventName: string, handler: (payload: RealtimeEvent) => void, onStatus?: (status: RealtimeStatus) => void): () => void {
  let active = true;
  void createRealtimeClient(onStatus).then((echo) => { if (active && echo) echo.private(channelName).listen(eventName, handler); });
  return () => { active = false; void createRealtimeClient().then((echo) => echo?.leave(channelName)); };
}

export function disconnectRealtime(): void { singleton?.then((echo) => echo?.disconnect()); singleton = null; }

