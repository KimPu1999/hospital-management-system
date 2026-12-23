'use client';

import Link from 'next/link';
import { useCallback, useEffect, useState } from 'react';
import { ApiError, api } from '../../lib/api';

type Activity = { id: string; action: string; created_at: string };
type Workspace = { tasks: { status: string; reason?: string }; approvals: { status: string; reason?: string }; schedule: { status: string; reason?: string }; recent_activity: Activity[]; quick_actions: Array<{ label: string; href: string }> };
type Auth = { user?: { name?: string; email?: string; status?: string }; roles?: string[]; contexts?: Array<{ id: string; name: string; slug: string }> };

function CapabilityCard({ label, item }: { label: string; item: { status: string; reason?: string } }) {
  const available = item.status === 'available';
  return <section className="admin-card workspace-capability"><p className="admin-eyebrow">{label}</p><div className="section-heading"><h2>{available ? 'Available' : 'Not available'}</h2><span className={'pill ' + (available ? 'pill-success' : 'pill-neutral')}>{item.status.replaceAll('_', ' ')}</span></div><p className="muted">{item.reason ?? 'Open the configured workflow to continue.'}</p></section>;
}

export default function WorkspacePage() {
  const [data, setData] = useState<Workspace | null>(null); const [auth, setAuth] = useState<Auth | null>(null); const [error, setError] = useState(''); const [permissionDenied, setPermissionDenied] = useState(false); const [loading, setLoading] = useState(true);
  const load = useCallback(async () => { setLoading(true); setError(''); setPermissionDenied(false); try { const [workspace, identity] = await Promise.all([api<{ data: Workspace }>('/platform/workspace/overview'), api<{ data: Auth }>('/auth/me')]); setData(workspace.data); setAuth(identity.data); } catch (reason) { if (reason instanceof ApiError && [401, 403].includes(reason.status)) { setPermissionDenied(true); window.location.assign('/login?reason=platform_authorization_required'); return; } setError(reason instanceof ApiError ? reason.message : 'Unable to load My Workspace.'); } finally { setLoading(false); } }, []);
  useEffect(() => { void load(); }, [load]);
  return <main className="admin-content workspace-page" aria-busy={loading}>
    <div className="page-heading"><p className="admin-eyebrow">MY WORKSPACE</p><h1>My workspace</h1><p className="muted">Personalized platform administration worklist, identity summary and authorized shortcuts.</p></div>
    {loading && !data && <div className="workspace-loading" aria-label="Loading workspace"><div className="admin-card admin-skeleton-card" /><div className="admin-card admin-skeleton-card" /><div className="admin-card admin-skeleton-card" /></div>}
    {permissionDenied && <div className="admin-card error-state" role="alert"><strong>Platform authorization is required.</strong><span>Redirecting to secure sign-in…</span></div>}
    {error && <div className="admin-card error-state" role="alert"><strong>Unable to load My Workspace.</strong><span>{error}</span><button className="admin-inline-action" type="button" onClick={() => void load()}>Retry</button></div>}
    {!loading && !data && !error && !permissionDenied && <div className="admin-card empty-state" role="status"><strong>My Workspace data is not available.</strong><span>No authorized workspace payload was returned.</span><button className="admin-secondary-button" type="button" onClick={() => void load()}>Retry</button></div>}
    {data && <>
      <section className="workspace-identity admin-card"><div><p className="admin-eyebrow">SIGNED-IN ADMINISTRATOR</p><h2>{auth?.user?.name ?? 'Platform administrator'}</h2><p className="muted">{auth?.user?.email ?? 'Email not returned by the identity API'}</p></div><div className="workspace-identity-meta"><span className="pill pill-success">{auth?.user?.status ?? 'active'}</span><strong>{auth?.roles?.join(' · ') ?? 'Role not returned'}</strong><small>{auth?.contexts?.length ?? 0} authorized workspace context{(auth?.contexts?.length ?? 0) === 1 ? '' : 's'}</small></div></section>
      <div className="dashboard-two-column workspace-grid"><CapabilityCard label="MY TASKS" item={data.tasks} /><CapabilityCard label="MY APPROVALS" item={data.approvals} /><CapabilityCard label="MY SCHEDULE" item={data.schedule} /></div>
      <section className="admin-card workspace-section"><div className="section-heading"><div><p className="admin-eyebrow">AUTHORIZED SHORTCUTS</p><h2>Quick actions</h2></div></div>{data.quick_actions.length ? <div className="quick-action-grid">{data.quick_actions.map(action => <Link className="admin-secondary-button" href={action.href} key={action.href}>{action.label}</Link>)}</div> : <p className="empty-state" role="status">No role-authorized quick actions are configured.</p>}</section>
      <section className="admin-card workspace-section"><div className="section-heading"><div><p className="admin-eyebrow">MY ACTIVITY</p><h2>Recent activity</h2></div><span className="muted">Actor-scoped audit records</span></div>{data.recent_activity.length ? <div className="dashboard-list">{data.recent_activity.map(item => <div className="dashboard-list-row" key={item.id}><span>{item.action}</span><small>{new Date(item.created_at).toLocaleString()}</small></div>)}</div> : <p className="empty-state" role="status">No personal platform activity is available.</p>}</section>
    </>}
  </main>;
}
