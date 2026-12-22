'use client';

import Link from 'next/link';
import {usePathname, useRouter} from 'next/navigation';
import {KeyboardEvent, useEffect, useMemo, useState} from 'react';
import {api, ApiError} from '../lib/api';

type NavItem = {id: string; label: string; href: string; icon: string; permission?: string};
type NavGroup = {id: string; label: string; items: NavItem[]};
type AuthData = {data?: {user?: {name?: string; email?: string}; roles?: string[]; permissions?: string[]; contexts?: Array<{id:string;name:string;slug:string}>}};

const navGroups: NavGroup[] = [
  {id: 'workspace', label: 'Workspace', items: [{id: 'dashboard', label: 'Overview', href: '/dashboard', icon: '▦'}, {id: 'my-workspace', label: 'My workspace', href: '/workspace', icon: '☷'}]},
  {id: 'administration', label: 'Administration', items: [
    {id: 'analytics', label: 'Analytics', href: '/analytics', icon: '◔'},
    {id: 'reports', label: 'Reports', href: '/reports', icon: '▤'},
    {id: 'support', label: 'Support center', href: '/support', icon: '?'},
    {id: 'system-health', label: 'System health', href: '/system-health', icon: '◉'},
    {id: 'security', label: 'Security center', href: '/security', icon: '⌁'},
    {id: 'settings', label: 'Platform settings', href: '/settings', icon: '⚙'},
    {id: 'users', label: 'Users', href: '/users', icon: '♙'},
    {id: 'tenants', label: 'Tenants', href: '/tenants', icon: '◫'}, {id: 'organizations', label: 'Organizations', href: '/organizations', icon: '◇'}, {id: 'hospitals', label: 'Hospitals', href: '/hospitals', icon: '▥'}, {id: 'branches', label: 'Branches', href: '/branches', icon: '⌘'}, {id: 'departments', label: 'Departments', href: '/departments', icon: '≡'}, {id: 'applications', label: 'Onboarding', href: '/tenant-applications', icon: '✓'}, {id: 'plans', label: 'Subscription plans', href: '/subscription-plans', icon: '$'}, {id: 'billing', label: 'SaaS billing', href: '/billing', icon: '¤'}, {id: 'modules', label: 'Modules', href: '/modules', icon: '▣'}, {id: 'flags', label: 'Feature flags', href: '/feature-flags', icon: '⚑'},
  ]},
];
const labels: Record<string,string> = {dashboard: 'Overview', workspace: 'My workspace', analytics: 'Analytics', reports: 'Reports', support: 'Support center', 'system-health': 'System health', security: 'Security center', settings: 'Platform settings', users: 'Users', onboarding: 'Onboarding', tenants: 'Tenants', hospitals: 'Hospitals', branches: 'Branches', departments: 'Departments', organizations: 'Organizations', 'tenant-applications': 'Tenant applications', 'subscription-plans': 'Subscription plans', billing: 'SaaS billing', modules: 'Modules', 'feature-flags': 'Feature flags'};

export default function PlatformShell({children}:{children:React.ReactNode}) {
  const pathname = usePathname(); const router = useRouter();
  const isPublicAuthPage = pathname === '/login' || pathname === '/forgot-password';
  const [checking, setChecking] = useState(!isPublicAuthPage); const [auth, setAuth] = useState<AuthData['data']>();
  const [collapsed, setCollapsed] = useState(false); const [mobileOpen, setMobileOpen] = useState(false); const [searchOpen, setSearchOpen] = useState(false); const [query, setQuery] = useState(''); const [searching, setSearching] = useState(false); const [searchResults, setSearchResults] = useState<Array<Record<string,unknown>>>([]);
  const [profileOpen, setProfileOpen] = useState(false); const [notificationsOpen, setNotificationsOpen] = useState(false); const [workspaceOpen, setWorkspaceOpen] = useState(false); const [locale, setLocale] = useState<'en'|'my'>('en'); const [theme, setTheme] = useState<'system'|'light'|'dark'>('system'); const [loggingOut, setLoggingOut] = useState(false);

  useEffect(() => {
    if (isPublicAuthPage) { setChecking(false); return; }
    let active = true;
    api<AuthData>('/auth/me').then(result => {
      const authenticated = result.data;
      if (!authenticated?.roles?.includes('platform_administrator')) {
        router.replace('/login?reason=platform_authorization_required');
        return;
      }
      if (active) setAuth(authenticated);
    }).catch(error => {
      if (active && error instanceof ApiError && [401,403].includes(error.status)) router.replace('/login');
    }).finally(() => { if (active) setChecking(false); });
    return () => { active = false; };
  }, [isPublicAuthPage, pathname, router]);
  useEffect(() => { const saved = localStorage.getItem('medicore-platform-sidebar'); if (saved) setCollapsed(saved === 'collapsed'); const savedLocale = localStorage.getItem('medicore-platform-locale'); if (savedLocale === 'en' || savedLocale === 'my') setLocale(savedLocale); const savedTheme = localStorage.getItem('medicore-platform-theme'); if (savedTheme === 'system' || savedTheme === 'light' || savedTheme === 'dark') setTheme(savedTheme); }, []);
  useEffect(() => { document.documentElement.lang = locale; document.documentElement.dataset.theme = theme; localStorage.setItem('medicore-platform-locale', locale); localStorage.setItem('medicore-platform-theme', theme); }, [locale, theme]);
  useEffect(() => { const key = (event: globalThis.KeyboardEvent) => {if ((event.metaKey || event.ctrlKey) && event.key.toLowerCase() === 'k') {event.preventDefault(); setSearchOpen(true)}}; window.addEventListener('keydown', key); return () => window.removeEventListener('keydown', key); }, []);
  useEffect(() => { setMobileOpen(false); setProfileOpen(false); setNotificationsOpen(false); setWorkspaceOpen(false); }, [pathname]);

  const permitted = (item: NavItem) => !item.permission || auth?.permissions?.includes(item.permission) || auth?.roles?.includes('platform_administrator');
  const breadcrumb = useMemo(() => pathname.split('/').filter(Boolean).map(part => labels[part] ?? part.replaceAll('-', ' ')).map((part, index) => index === 0 ? part.charAt(0).toUpperCase()+part.slice(1) : part), [pathname]);
  async function search() { if (!query.trim()) {setSearchResults([]); return} setSearching(true); try {const result = await api<{data?:Array<Record<string,unknown>>}>(`/platform/search?q=${encodeURIComponent(query.trim())}`); setSearchResults(result.data ?? [])} catch {setSearchResults([])} finally {setSearching(false)} }
  function searchKey(event: KeyboardEvent<HTMLInputElement>) {if (event.key === 'Enter') void search(); if (event.key === 'Escape') setSearchOpen(false)}
  async function logout() {if (loggingOut) return; setLoggingOut(true); try {await api('/auth/logout', {method:'POST'})} finally {router.replace('/login')}}
  function toggleSidebar() {const next = !collapsed; setCollapsed(next); localStorage.setItem('medicore-platform-sidebar', next ? 'collapsed' : 'expanded');}
  if (isPublicAuthPage) return <>{children}</>;
  if (checking) return <main className="admin-loading"><p>Checking secure platform session…</p></main>;

  return <div className={`admin-shell ${collapsed ? 'admin-collapsed' : ''} ${mobileOpen ? 'admin-mobile-open' : ''}`}>
    <div className="admin-mobile-scrim" onClick={() => setMobileOpen(false)} />
    <aside className="admin-side" aria-label="Platform navigation">
      <div className="admin-brand"><span className="admin-brand-mark">✚</span><span>MEDICORE</span></div><p className="admin-eyebrow">PLATFORM ADMIN</p>
      <button className="admin-sidebar-toggle" type="button" aria-label={collapsed ? 'Expand sidebar' : 'Collapse sidebar'} onClick={toggleSidebar}>{collapsed ? '›' : '‹'}<span>{collapsed ? 'Expand' : 'Collapse'}</span></button>
      <nav>{navGroups.map(group => <div className="admin-nav-group" key={group.id}><div className="admin-nav-group-label">{group.label}</div>{group.items.filter(permitted).map(item => <Link key={item.id} href={item.href} aria-current={pathname === item.href ? 'page' : undefined} className={pathname === item.href ? 'active' : ''}><span className="admin-nav-icon">{item.icon}</span><span>{item.label}</span></Link>)}</div>)}</nav>
      <div className="admin-side-foot"><span className="status-dot"/> API boundary connected</div>
    </aside>
    <section className="admin-main">
      <header className="admin-head"><div className="admin-head-left"><button className="admin-mobile-menu" type="button" aria-label="Open navigation" onClick={() => setMobileOpen(true)}>☰</button><div><span className="admin-eyebrow">MEDICORE CONTROL PLANE</span><strong>Platform administration</strong></div></div><div className="admin-head-actions">
        <button className="admin-head-button" type="button" aria-label="Open global search" onClick={() => setSearchOpen(true)}>⌕ <span>Search</span><kbd>⌘ K</kbd></button>
        <div className="admin-menu-wrap"><button className="admin-head-button" type="button" onClick={() => setWorkspaceOpen(value => !value)} aria-expanded={workspaceOpen}>⌂ <span>Platform</span></button>{workspaceOpen && <div className="admin-popover"><strong>Authorized workspaces</strong><button className="admin-popover-row active" type="button"><span>●</span>Platform context</button>{(auth?.contexts ?? []).map(context => <button key={context.id} className="admin-popover-row" type="button" onClick={() => {localStorage.setItem('medicore_tenant_id', context.id); setWorkspaceOpen(false)}}><span>○</span>{context.name}</button>)}</div>}</div>
        <button className="admin-head-button" type="button" onClick={() => setLocale(locale === 'en' ? 'my' : 'en')} aria-label="Switch language">{locale === 'en' ? 'မြန်မာ' : 'EN'}</button><button className="admin-head-button" type="button" onClick={() => setTheme(theme === 'system' ? 'light' : theme === 'light' ? 'dark' : 'system')} aria-label="Switch theme">{theme === 'dark' ? '☾' : theme === 'light' ? '☀' : '◐'}</button>
        <div className="admin-menu-wrap"><button className="admin-icon-button" type="button" aria-label="Notifications" onClick={() => setNotificationsOpen(value => !value)}>◉</button>{notificationsOpen && <div className="admin-popover admin-notification-popover"><strong>Notifications</strong><p className="muted">Notification center is not connected for platform context.</p></div>}</div>
        <div className="admin-menu-wrap"><button className="admin-user" type="button" onClick={() => setProfileOpen(value => !value)} aria-expanded={profileOpen}><span className="admin-avatar">{(auth?.user?.name ?? 'PA').slice(0,2).toUpperCase()}</span><span className="admin-user-name">{auth?.user?.name ?? 'Platform administrator'}</span>⌄</button>{profileOpen && <div className="admin-popover admin-profile-popover"><strong>{auth?.user?.name ?? 'Platform administrator'}</strong><small>{auth?.user?.email ?? ''}</small><Link href="/login" onClick={event => {event.preventDefault(); void logout()}}>Sign out</Link></div>}</div>
      </div></header>
      <div className="admin-breadcrumb"><Link href="/dashboard">MEDICORE</Link><span>/</span>{breadcrumb.map((part,index) => <span key={`${part}-${index}`} className={index === breadcrumb.length-1 ? 'current' : ''}>{part}</span>)}</div>
      {children}<footer className="admin-footer"><span>MEDICORE Platform Administration · v0.1.0</span><span><a href="mailto:platform-support@medicore.local">Support</a> · <span>Privacy</span> · <span>Terms</span></span></footer>
    </section>
    {searchOpen && <div className="admin-search-backdrop" role="presentation" onClick={() => setSearchOpen(false)}><section className="admin-search-dialog" role="dialog" aria-modal="true" aria-label="Global search" onClick={event => event.stopPropagation()}><div className="admin-search-input-row"><span>⌕</span><input autoFocus value={query} onChange={event => setQuery(event.target.value)} onKeyDown={searchKey} placeholder="Search authorized platform resources…"/><kbd>Esc</kbd></div>{searching && <p className="muted">Searching…</p>}{!searching && query && searchResults.length === 0 && <p className="muted">No authorized results found.</p>}{searchResults.map((result,index) => <Link className="admin-search-result" key={String(result.id ?? index)} href={String(result.href ?? '#')} onClick={() => setSearchOpen(false)}><strong>{String(result.label ?? result.name ?? 'Platform record')}</strong><small>{String(result.type ?? '')}</small></Link>)}</section></div>}
  </div>;
}
