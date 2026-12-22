'use client';

import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { useEffect, useState } from 'react';
import { Badge, CommandPalette } from './ui';

const groups = [
  ['Overview', [['Dashboard', '/dashboard', '▦'], ['My Workspace', '/dashboard', '⌂']]],
  ['Clinical', [['Patients', '/patients', '♙'], ['Appointments', '/appointments', '◷'], ['OPD', '/opd', '＋'], ['IPD', '/ipd', '▥'], ['Emergency', '/emergency', '!'], ['Nursing', '/nursing', '♧'], ['Surgery', '/surgery', '✦'], ['Blood Bank', '/blood-bank', '♢'], ['Maternity', '/maternity', '♧'], ['Ambulance', '/ambulance', '➜'], ['Referrals', '/referrals', '↗'], ['Telemedicine', '/telemedicine', '⌁'], ['Rehab', '/rehabilitation', '◌']]],
  ['Operations', [['Radiology', '/radiology', '◈'], ['Laboratory', '/laboratory', '◌'], ['Pharmacy', '/pharmacy', '⌁'], ['Inventory', '/inventory', '▤'], ['Assets', '/assets', '◈'], ['Maintenance', '/maintenance', '⚒'], ['Facilities', '/facilities', '⌂'], ['Suppliers', '/suppliers', '◫'], ['Procurement', '/procurement', '⇄'], ['Warehouses', '/warehouses', '▥'], ['Billing', '/billing', '$'], ['Insurance', '/insurance', '◍'], ['Revenue Cycle', '/revenue-cycle', '↔'], ['Finance', '/finance', '∑'], ['HR', '/hr', '♙'], ['Patient Portal', '/patient-portal', '♙']]],
  ['System', [['Analytics', '/analytics', '◒'], ['Notifications', '/notifications', '◉'], ['Settings', '/settings/preferences', '⚙']],],
] as const;

type Theme = 'system' | 'light' | 'dark';
type Locale = 'en' | 'my';

export default function Shell({ children, title }: { children: React.ReactNode; title: string }) {
  const pathname = usePathname();
  const router = useRouter();
  const [collapsed, setCollapsed] = useState(false);
  const [mobile, setMobile] = useState(false);
  const [palette, setPalette] = useState(false);
  const [theme, setTheme] = useState<Theme>('system');
  const [locale, setLocale] = useState<Locale>('en');

  useEffect(() => {
    const sidebar = localStorage.getItem('medicore-sidebar');
    if (sidebar) setCollapsed(sidebar === 'collapsed');
    const savedTheme = localStorage.getItem('medicore-theme');
    if (savedTheme === 'light' || savedTheme === 'dark' || savedTheme === 'system') setTheme(savedTheme);
    const savedLocale = localStorage.getItem('medicore-locale');
    if (savedLocale === 'en' || savedLocale === 'my') setLocale(savedLocale);
    const key = (event: KeyboardEvent) => {
      if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') { event.preventDefault(); setPalette(true); }
    };
    window.addEventListener('keydown', key);
    return () => window.removeEventListener('keydown', key);
  }, []);
  useEffect(() => { document.documentElement.lang = locale; }, [locale]);

  const isActive = (href: string) => pathname === href || (href !== '/dashboard' && pathname.startsWith(`${href}/`));
  const toggleSidebar = () => { const next = !collapsed; setCollapsed(next); localStorage.setItem('medicore-sidebar', next ? 'collapsed' : 'expanded'); };
  const cycleTheme = () => { const next: Theme = theme === 'system' ? 'light' : theme === 'light' ? 'dark' : 'system'; setTheme(next); localStorage.setItem('medicore-theme', next); };
  const chooseLocale = (value: string) => { if (value === 'en' || value === 'my') { setLocale(value); localStorage.setItem('medicore-locale', value); } };

  return <div className={`shell ${collapsed ? 'sidebar-collapsed' : ''} ${mobile ? 'mobile-open' : ''} theme-${theme}`}>
    <div className="mobile-scrim" onClick={() => setMobile(false)} />
    <aside className="sidebar"><div className="brand"><span className="brand-mark">✚</span><span>MEDICORE</span></div><div className="workspace"><span className="workspace-avatar">M</span><div><strong>MEDICORE Health</strong><small>Yangon · Main Branch</small></div></div>
      <nav className="nav" aria-label="Primary navigation">{groups.map(([group, links]) => <div className="nav-group" key={group}><div className="nav-label">{group}</div>{links.map(([label, href, icon]) => <Link key={label} href={href} aria-label={label} aria-current={isActive(href) ? 'page' : undefined} className={isActive(href) ? 'active' : ''} onClick={() => setMobile(false)}><span className="nav-icon">{icon}</span><span>{label}</span></Link>)}</div>)}</nav>
      <div className="sidebar-foot"><Badge tone="info">● Authorization enforced</Badge></div></aside>
    <section className="main"><header className="header"><div className="header-left"><button className="icon-button menu-button" aria-label="Open navigation" onClick={() => setMobile(true)}>☰</button><button className="collapse-button" aria-label="Toggle sidebar" onClick={toggleSidebar}>{collapsed ? '›' : '‹'}</button><div><span className="eyebrow">HOSPITAL OPERATIONS</span><strong>{title}</strong></div></div><div className="header-actions"><button className="search-trigger" onClick={() => setPalette(true)} aria-label="Open global search"><span>⌕</span><span>Search anything</span><kbd>⌘ K</kbd></button><button className="icon-button" aria-label="Notifications" onClick={() => router.push('/notifications')}>◉<i /></button><button className="icon-button theme-toggle" onClick={cycleTheme} aria-label={`Switch appearance, currently ${theme}`}>{theme === 'dark' ? '☾' : theme === 'light' ? '☀' : '◐'}</button><select aria-label="Language" value={locale} onChange={event => chooseLocale(event.target.value)}><option value="en">EN</option><option value="my">မြန်မာ</option></select><button className="profile-chip" aria-label="Open user menu"><span className="avatar">KA</span><span className="profile-name">Khin Aye</span><span>⌄</span></button></div></header><div className="breadcrumb"><span>MEDICORE Health</span><span>/</span><strong>{title}</strong><span className="connection"><span className="status-dot" /> API status shown by each workspace</span></div><main className="content">{children}</main></section><CommandPalette open={palette} onClose={() => setPalette(false)} />
  </div>;
}
