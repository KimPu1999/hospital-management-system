 'use client';
import Link from 'next/link';
import {usePathname, useRouter} from 'next/navigation';
import {useEffect, useState} from 'react';
import {api, ApiError} from '../lib/api';

const links = [
  ['Overview', '/dashboard', '▦'],
  ['Tenants', '/tenants', '◫'],
  ['Hospitals', '/hospitals', '▥'],
  ['Organizations', '/organizations', '◇'],
  ['Applications', '/tenant-applications', '✓'],
];

export default function PlatformShell({children}:{children:React.ReactNode}) {
  const pathname = usePathname();
  const router = useRouter();
  const isPublicAuthPage = pathname === '/login' || pathname === '/forgot-password';
  const [checking, setChecking] = useState(!isPublicAuthPage);
  const [userName, setUserName] = useState('Platform administrator');
  const [loggingOut, setLoggingOut] = useState(false);

  useEffect(() => {
    if (pathname === '/login' || pathname === '/forgot-password') { setChecking(false); return; }
    let active = true;
    api<{data?:{user?:{name?:string}}}>('/auth/me').then(result => {
      if (active) setUserName(result.data?.user?.name ?? 'Platform administrator');
    }).catch(error => {
      if (active && error instanceof ApiError && [401, 403].includes(error.status)) router.replace('/login');
    }).finally(() => { if (active) setChecking(false); });
    return () => { active = false; };
  }, [pathname, router]);

  if (isPublicAuthPage) return <>{children}</>;
  if (checking) return <main className="admin-loading"><p>Checking secure platform session…</p></main>;

  async function logout() {
    if (loggingOut) return;
    setLoggingOut(true);
    try { await api('/auth/logout', {method: 'POST'}); } finally { router.replace('/login'); }
  }

  return <div className="admin-shell">
    <aside className="admin-side">
      <div className="admin-brand"><span className="admin-brand-mark">✚</span><span>MEDICORE</span></div>
      <p className="admin-eyebrow">PLATFORM ADMIN</p>
      <nav aria-label="Platform navigation">
        {links.map(([label, href, icon]) => <Link key={href} href={href}><span className="admin-nav-icon">{icon}</span><span>{label}</span></Link>)}
      </nav>
      <div className="admin-side-foot"><span className="status-dot"/> API boundary connected</div>
    </aside>
    <section className="admin-main">
      <header className="admin-head"><div><span className="admin-eyebrow">MEDICORE CONTROL PLANE</span><strong>Platform administration</strong></div><div className="admin-user"><span className="admin-avatar">PA</span><span>{userName}</span><span className="muted">EN</span><button className="admin-logout" onClick={logout} disabled={loggingOut}>{loggingOut ? 'Signing out…' : 'Sign out'}</button></div></header>
      <div className="admin-breadcrumb"><span>MEDICORE</span><span>/</span><strong>Platform Admin</strong></div>
      {children}
    </section>
  </div>;
}
