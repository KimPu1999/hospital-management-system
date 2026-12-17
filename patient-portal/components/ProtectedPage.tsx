'use client';

import { ReactNode, useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { api, ApiError } from '../lib/api';

export default function ProtectedPage({ children }: { children: ReactNode }) {
  const router = useRouter();
  const [ready, setReady] = useState(false);
  useEffect(() => { api('/auth/me').then(() => setReady(true)).catch(error => { if (error instanceof ApiError && error.status === 401) router.replace('/login'); else setReady(true); }); }, [router]);
  return ready ? children : <main className="auth-panel"><div className="auth-card"><p className="subhead">Checking your secure patient session…</p></div></main>;
}
