'use client';

import Link from 'next/link';
import { ReactNode, useEffect, useState } from 'react';
import { usePathname, useRouter } from 'next/navigation';
import { api, ApiError } from '../lib/api';

type PortalMe = { data?: { user?: { name?: string; email?: string }; link_status?: string } };
const groups = [
  { label: 'Overview', items: [['Dashboard', '/dashboard'], ['My profile', '/profile'], ['Family & dependents', '/family']] },
  { label: 'Healthcare services', items: [['Find a hospital', '/hospitals'], ['Find a doctor', '/doctors'], ['Appointments', '/appointments'], ['Queue status', '/queue-status'], ['Telemedicine', '/telemedicine'], ['Admissions', '/admissions'], ['Current admission', '/admissions/current'], ['Billing', '/billing'], ['Personal health', '/health']] },
  { label: 'Medical records', items: [['Medical history', '/medical-history'], ['Medications', '/medications'], ['Prescriptions', '/prescriptions'], ['Laboratory', '/laboratory'], ['Laboratory results', '/laboratory-results'], ['Radiology', '/radiology'], ['Radiology reports', '/radiology-reports'], ['Medical documents', '/documents']] },
  { label: 'Account & support', items: [['Messages', '/messages'], ['Notifications', '/notifications'], ['Privacy', '/privacy'], ['Help & support', '/support'], ['Settings', '/settings']] },
] as const;

export default function PortalShell({ children }: { children: ReactNode }) {
  const pathname = usePathname(); const router = useRouter();
  const [user, setUser] = useState<PortalMe['data']>(); const [checking, setChecking] = useState(true); const [error, setError] = useState(''); const [unread, setUnread] = useState<number | null>(null);
  const [locale, setLocale] = useState<'en' | 'my'>('en'); const [theme, setTheme] = useState<'system' | 'light' | 'dark'>('system'); const [mobileOpen, setMobileOpen] = useState(false);
  useEffect(() => { const savedLocale = localStorage.getItem('medicore-portal-locale'); if (savedLocale === 'en' || savedLocale === 'my') setLocale(savedLocale); const savedTheme = localStorage.getItem('medicore-portal-theme'); if (savedTheme === 'system' || savedTheme === 'light' || savedTheme === 'dark') setTheme(savedTheme); }, []);
  useEffect(() => { document.documentElement.lang = locale; document.documentElement.dataset.portalTheme = theme; localStorage.setItem('medicore-portal-locale', locale); localStorage.setItem('medicore-portal-theme', theme); }, [locale, theme]);
  useEffect(() => { let active = true; const controller = new AbortController(); const timeout = window.setTimeout(() => controller.abort(), 6000); api<PortalMe>('/patient-portal/me', { signal: controller.signal }).then(result => { if (active) setUser(result.data); }).catch(reason => { if (!active) return; if (reason instanceof ApiError && [401, 419].includes(reason.status)) router.replace('/login'); else setError(reason instanceof ApiError ? reason.message : 'The patient portal service is unavailable.'); }).finally(() => { window.clearTimeout(timeout); if (active) setChecking(false); }); return () => { active = false; controller.abort(); window.clearTimeout(timeout); }; }, [pathname, router]);
  useEffect(() => { let active = true; api<{ data?: { count?: number } }>('/patient/notifications/unread-count').then(result => { if (active) setUnread(result.data?.count ?? 0); }).catch(() => { if (active) setUnread(null); }); return () => { active = false; }; }, [pathname]);
  useEffect(() => { setMobileOpen(false); }, [pathname]);
  async function logout() { try { await api('/patient/auth/logout', { method: 'POST' }); } finally { router.replace('/login'); } }
  if (checking) return <main className="portal-state"><p>Checking secure patient session…</p><small>Connecting to the authorized patient portal service.</small></main>;
  if (error) return <main className="portal-state"><p role="alert">{error}</p><button className="primary-button" onClick={() => router.refresh()}>Retry</button></main>;
  return <main className="dashboard-shell"><div className={`portal-mobile-scrim ${mobileOpen ? 'open' : ''}`} onClick={() => setMobileOpen(false)} /><aside className={`portal-side ${mobileOpen ? 'open' : ''}`} aria-label="Patient portal navigation"><div className="brand"><span className="brand-mark" aria-hidden="true">✚</span><div>MEDICORE<small>PATIENT PORTAL</small></div></div>{groups.map(group => <div key={group.label}><div className="nav-label">{group.label}</div>{group.items.map(([label, href]) => <Link key={href} className={`nav-link ${pathname === href ? 'active' : ''}`} href={href}>{label}</Link>)}</div>)}<button className="nav-link portal-logout" onClick={() => void logout()}>Sign out</button></aside><section className="portal-main"><header className="portal-head"><button className="portal-menu-button" aria-label="Open navigation" onClick={() => setMobileOpen(true)}>☰</button><div><h1>MEDICORE Patient Portal</h1><p>Verified access only</p></div><div className="portal-head-actions"><Link className="logout-button" href="/notifications" aria-label="Open notifications">🔔{unread !== null && unread > 0 ? <span aria-label={`${unread} unread notifications`}> {unread > 99 ? '99+' : unread}</span> : null}</Link><button className="logout-button" onClick={() => setLocale(locale === 'en' ? 'my' : 'en')}>{locale === 'en' ? 'မြန်မာ' : 'EN'}</button><button className="logout-button" onClick={() => setTheme(theme === 'system' ? 'light' : theme === 'light' ? 'dark' : 'system')}>{theme === 'dark' ? '☾' : theme === 'light' ? '☀' : '◐'}</button><span className="portal-user">{user?.user?.name ?? 'Patient'}</span></div></header><div className="portal-content">{children}</div><footer className="portal-footer">MEDICORE Patient Portal · Only released and authorized information appears here.</footer></section></main>;
}
