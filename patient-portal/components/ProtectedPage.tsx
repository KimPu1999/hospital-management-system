'use client';

import { ReactNode, useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { api, ApiError } from '../lib/api';

export default function ProtectedPage({ children }: { children: ReactNode }) {
  const router = useRouter();
  const [ready, setReady] = useState(false);
  useEffect(() => { const controller = new AbortController(); const timeout = window.setTimeout(() => controller.abort(), 6000); api('/patient-portal/me', { signal: controller.signal, cache: 'no-store' }).then(() => setReady(true)).catch(error => { if (error instanceof ApiError && [401, 419].includes(error.status)) router.replace('/login'); else setReady(true); }).finally(() => window.clearTimeout(timeout)); return () => { controller.abort(); window.clearTimeout(timeout); }; }, [router]);
  return ready ? children : <main className="auth-panel"><div className="auth-card"><p className="subhead">Checking your secure patient session…</p></div></main>;
}
