import { BACKEND_ORIGIN } from './api';

export type RealtimeStatus = 'connecting' | 'connected' | 'reconnecting' | 'disconnected' | 'authentication-required' | 'unavailable';
export type RealtimeEvent = { event_id?: string; event_type?: string; resource_id?: string; resource_version?: number; [key: string]: unknown };
type Handler = (payload: RealtimeEvent) => void;
type Channel = { listen: (event: string, callback: Handler) => Channel };
type EchoInstance = {
  private: (name: string) => Channel;
  leave: (name: string) => void;
  disconnect: () => void;
  addStatusListener?: (listener: (status: RealtimeStatus) => void) => void;
  removeStatusListener?: (listener: (status: RealtimeStatus) => void) => void;
};

type Subscription = { handlers: Map<string, Set<Handler>> };

class NativeReverbClient implements EchoInstance {
  private socket: WebSocket | null = null;
  private socketId = '';
  private closed = false;
  private retryTimer: number | null = null;
  private retryAttempt = 0;
  private currentStatus: RealtimeStatus = 'connecting';
  private readonly subscriptions = new Map<string, Subscription>();
  private readonly statusListeners = new Set<(status: RealtimeStatus) => void>();

  constructor(private readonly key: string, private readonly host: string, private readonly port: number, private readonly secure: boolean, private readonly authEndpoint: string) {
    this.connect();
  }

  addStatusListener(listener: (status: RealtimeStatus) => void): void { this.statusListeners.add(listener); }
  removeStatusListener(listener: (status: RealtimeStatus) => void): void { this.statusListeners.delete(listener); }

  private status(status: RealtimeStatus): void { this.currentStatus = status; this.statusListeners.forEach(listener => listener(status)); }
  getStatus(): RealtimeStatus { return this.currentStatus; }

  private connect(): void {
    if (this.closed || this.socket?.readyState === WebSocket.OPEN || this.socket?.readyState === WebSocket.CONNECTING) return;
    this.status(this.retryAttempt ? 'reconnecting' : 'connecting');
    const scheme = this.secure ? 'wss' : 'ws';
    const url = `${scheme}://${this.host}:${this.port}/app/${encodeURIComponent(this.key)}?protocol=7&client=js&version=8.4.0&flash=false`;
    try { this.socket = new WebSocket(url); } catch { this.status('unavailable'); this.scheduleReconnect(); return; }
    this.socket.addEventListener('open', () => { this.retryAttempt = 0; });
    this.socket.addEventListener('message', event => this.handleMessage(String(event.data)));
    this.socket.addEventListener('error', () => this.status('unavailable'));
    this.socket.addEventListener('close', () => { this.socket = null; if (!this.closed) { this.status('disconnected'); this.scheduleReconnect(); } });
  }

  private scheduleReconnect(): void {
    if (this.closed || this.retryTimer !== null || this.subscriptions.size === 0) return;
    const delay = Math.min(30000, 500 * (2 ** this.retryAttempt));
    this.retryAttempt += 1;
    this.retryTimer = window.setTimeout(() => { this.retryTimer = null; this.connect(); }, delay);
  }

  private handleMessage(raw: string): void {
    let message: { event?: string; channel?: string; data?: unknown };
    try { message = JSON.parse(raw) as typeof message; } catch { return; }
    if (message.event === 'pusher:connection_established') {
      try { this.socketId = String((JSON.parse(String(message.data)) as { socket_id?: string }).socket_id ?? ''); } catch { this.socketId = ''; }
      this.status('connected');
      this.subscriptions.forEach((subscription, channel) => { void this.subscribe(channel, subscription); });
      return;
    }
    if (message.event === 'pusher:error') { this.status('unavailable'); return; }
    if (!message.channel || !message.event) return;
    const subscription = this.subscriptions.get(message.channel);
    const handlers = subscription?.handlers.get(message.event);
    if (!handlers) return;
    let payload: RealtimeEvent = {};
    if (typeof message.data === 'string') { try { payload = JSON.parse(message.data) as RealtimeEvent; } catch { payload = { data: message.data }; } }
    else if (message.data && typeof message.data === 'object') payload = message.data as RealtimeEvent;
    handlers.forEach(handler => handler(payload));
  }

  private async subscribe(channel: string, subscription: Subscription): Promise<void> {
    if (!this.socket || this.socket.readyState !== WebSocket.OPEN || !this.socketId) return;
    let auth: string | undefined;
    try {
      const response = await fetch(this.authEndpoint, {
        method: 'POST',
        credentials: 'include',
        headers: { Accept: 'application/json', 'Content-Type': 'application/x-www-form-urlencoded', ...this.contextHeaders() },
        body: new URLSearchParams({ socket_id: this.socketId, channel_name: channel }),
      });
      if (!response.ok) { if (response.status === 401 || response.status === 403) this.status('authentication-required'); else this.status('unavailable'); return; }
      const body = await response.json() as { auth?: string };
      auth = body.auth;
    } catch { this.status('unavailable'); return; }
    if (!auth || !this.socket || this.socket.readyState !== WebSocket.OPEN) return;
    this.socket.send(JSON.stringify({ event: 'pusher:subscribe', data: { auth, channel } }));
    void subscription;
  }

  private contextHeaders(): Record<string, string> {
    const headers: Record<string, string> = {};
    if (typeof window === 'undefined') return headers;
    for (const [header, key] of [['X-Tenant-ID', 'medicore_tenant_id'], ['X-Hospital-ID', 'medicore_hospital_id'], ['X-Branch-ID', 'medicore_branch_id']] as const) {
      const value = window.localStorage.getItem(key); if (value) headers[header] = value;
    }
    const xsrf = document.cookie.split('; ').find(value => value.startsWith('XSRF-TOKEN=')); if (xsrf) headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrf.slice('XSRF-TOKEN='.length));
    return headers;
  }

  private channelName(name: string): string { return name.startsWith('private-') ? name : `private-${name}`; }

  private listen(name: string, event: string, handler: Handler): Channel {
    const channel = this.channelName(name);
    const subscription = this.subscriptions.get(channel) ?? { handlers: new Map<string, Set<Handler>>() };
    const handlers = subscription.handlers.get(event) ?? new Set<Handler>();
    handlers.add(handler); subscription.handlers.set(event, handlers); this.subscriptions.set(channel, subscription);
    if (this.socket?.readyState === WebSocket.OPEN) void this.subscribe(channel, subscription); else this.connect();
    return { listen: (nextEvent, nextHandler) => this.listen(name, nextEvent, nextHandler) };
  }

  private(name: string): Channel { return { listen: (event, handler) => this.listen(name, event, handler) }; }

  leave(name: string): void {
    const channel = this.channelName(name); this.subscriptions.delete(channel);
    if (this.socket?.readyState === WebSocket.OPEN) this.socket.send(JSON.stringify({ event: 'pusher:unsubscribe', data: { channel } }));
  }

  disconnect(): void {
    this.closed = true; if (this.retryTimer !== null) window.clearTimeout(this.retryTimer); this.retryTimer = null; this.subscriptions.clear(); this.socket?.close(); this.socket = null; this.status('disconnected');
  }
}

let singleton: NativeReverbClient | null = null;

export function createRealtimeClient(onStatus?: (status: RealtimeStatus) => void): Promise<EchoInstance | null> {
  if (typeof window === 'undefined') return Promise.resolve(null);
  const key = process.env.NEXT_PUBLIC_REVERB_APP_KEY;
  if (!key) { onStatus?.('unavailable'); return Promise.resolve(null); }
  const host = process.env.NEXT_PUBLIC_REVERB_HOST ?? window.location.hostname;
  const port = Number(process.env.NEXT_PUBLIC_REVERB_PORT ?? 8080);
  const secure = (process.env.NEXT_PUBLIC_REVERB_SCHEME ?? 'http') === 'https';
  if (!singleton) singleton = new NativeReverbClient(key, host, port, secure, `${BACKEND_ORIGIN}/broadcasting/auth`);
  if (onStatus) { singleton.addStatusListener(onStatus); onStatus(singleton.getStatus()); }
  return Promise.resolve(singleton);
}

export function subscribeRealtime(channelName: string, eventName: string, handler: Handler, onStatus?: (status: RealtimeStatus) => void): () => void {
  let active = true;
  void createRealtimeClient(onStatus).then(client => { if (active && client) client.private(channelName).listen(eventName, handler); });
  return () => {
    active = false;
    void createRealtimeClient().then(client => {
      client?.leave(channelName);
      if (client && onStatus) client.removeStatusListener?.(onStatus);
    });
  };
}

export function disconnectRealtime(): void { singleton?.disconnect(); singleton = null; }

