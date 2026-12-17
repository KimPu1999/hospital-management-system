'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { api, ApiError } from '../../lib/api';

type UserResponse = { data?: { user?: { name?: string } } };
type CollectionResponse = { data?: unknown[]; meta?: { pagination?: { total?: number } } };

export default function Dashboard() {
  const router = useRouter();
  const [name, setName] = useState('Patient');
  const [loading, setLoading] = useState(true);
  const [message, setMessage] = useState('');
  const [counts, setCounts] = useState({ appointments: 0, results: 0, prescriptions: 0 });

  useEffect(() => {
    let active = true;
    Promise.all([
      api<UserResponse>('/auth/me'),
      api<CollectionResponse>('/patient/appointments'),
      api<CollectionResponse>('/patient/laboratory-results'),
      api<CollectionResponse>('/patient/prescriptions'),
    ]).then(([profile, appointments, results, prescriptions]) => {
      if (!active) return;
      setName(profile.data?.user?.name ?? 'Patient');
      setCounts({ appointments: appointments.meta?.pagination?.total ?? appointments.data?.length ?? 0, results: results.meta?.pagination?.total ?? results.data?.length ?? 0, prescriptions: prescriptions.meta?.pagination?.total ?? prescriptions.data?.length ?? 0 });
    }).catch(reason => {
      if (!active) return;
      if (reason instanceof ApiError && reason.status === 401) router.replace('/login');
      else setMessage('Some patient services are not available yet. No private medical data is shown.');
    }).finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [router]);

  async function logout() {
    try { await api('/patient/auth/logout', { method: 'POST' }); } finally { router.replace('/login'); }
  }

  return <main className="dashboard-shell"><aside className="portal-side"><div className="brand"><span className="brand-mark" aria-hidden="true">✚</span><div>MEDICORE<small>PATIENT PORTAL</small></div></div><div className="nav-label">Workspace</div><Link className="nav-link active" href="/dashboard">Overview</Link><Link className="nav-link" href="/appointments">Appointments</Link><Link className="nav-link" href="/records">Health records</Link><Link className="nav-link" href="/prescriptions">Prescriptions</Link><div className="nav-label">Account</div><Link className="nav-link" href="/profile">Profile & settings</Link></aside><section className="portal-main"><header className="portal-head"><div><h1>Patient overview</h1><p>Private workspace · Verified access only</p></div><button className="logout-button" onClick={logout}>Sign out</button></header><div className="portal-content"><div className="welcome"><h2>Hello, {name.split(' ')[0]}</h2><p>Here is your care activity at a glance.</p></div>{message && <div className="alert" role="status">{message}</div>}<div className="metric-grid"><div className="metric-card"><span>Upcoming appointments</span><strong>{loading ? '—' : counts.appointments}</strong></div><div className="metric-card"><span>Released results</span><strong>{loading ? '—' : counts.results}</strong></div><div className="metric-card"><span>Active prescriptions</span><strong>{loading ? '—' : counts.prescriptions}</strong></div></div><h3 className="section-title">Your care workspace</h3><div className="empty-card"><strong>Only released and authorized information appears here.</strong>Appointments, results, prescriptions, billing, support, and notifications are loaded from the Laravel API and remain empty until the corresponding verified patient services publish data.</div></div></section></main>;
}
