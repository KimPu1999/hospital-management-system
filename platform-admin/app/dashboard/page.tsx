'use client';

import Link from 'next/link';
import { useCallback, useEffect, useMemo, useState } from 'react';
import { ApiError, api } from '../../lib/api';

type Metric = { status: 'available' | 'not_available' | 'not_verified'; value?: number; total?: number; active?: number; by_status?: Record<string, number>; href?: string; reason?: string };
type Activity = { id: string; action: string; resource_type?: string; created_at: string };
type Overview = { metrics: Record<string, Metric>; recent_activities: Activity[]; data_freshness: { generated_at: string; source: string }; widget_availability: Record<string, { status: string; reason: string }> };
const cards = [['organizations', 'Organizations'], ['tenants', 'Tenants'], ['hospitals', 'Hospitals'], ['branches', 'Branches'], ['departments', 'Departments'], ['subscriptions', 'Subscriptions']] as const;

function MetricValue({ metric }: { metric?: Metric }) {
  if (!metric || metric.status !== 'available') return <span className="admin-unavailable">Unavailable</span>;
  const value = metric.value ?? metric.total ?? Object.values(metric.by_status ?? {}).reduce((total, item) => total + Number(item), 0);
  return <strong>{value.toLocaleString()}</strong>;
}

export default function Dashboard() {
  const [overview, setOverview] = useState<Overview | null>(null); const [error, setError] = useState(''); const [permissionDenied, setPermissionDenied] = useState(false); const [loading, setLoading] = useState(true); const [range, setRange] = useState('30');
  const load = useCallback(() => { setLoading(true); setError(''); setPermissionDenied(false); const to = new Date(); const from = new Date(to); from.setDate(to.getDate() - Number(range) + 1); const query = new URLSearchParams({ from: from.toISOString(), to: to.toISOString() }); api<{ data: Overview }>('/platform/dashboard/overview?' + query.toString()).then(result => setOverview(result.data)).catch(reason => { if (reason instanceof ApiError && [401, 403].includes(reason.status)) { setPermissionDenied(true); window.location.assign('/login?reason=platform_authorization_required'); return; } setError(reason instanceof ApiError ? reason.message : 'Unable to load the platform overview.'); }).finally(() => setLoading(false)); }, [range]);
  useEffect(() => { load(); }, [load]);
  const metricCards = useMemo(() => cards.map(([key, label]) => [key, label, overview?.metrics[key]] as const), [overview]);
  return <main className="admin-content dashboard-page" aria-busy={loading}>
    <div className="dashboard-toolbar"><div className="page-heading"><p className="admin-eyebrow">PLATFORM ADMINISTRATION</p><h1>Platform overview</h1><p className="muted">Authorized operational aggregates. Clinical records and unsupported metrics are excluded.</p></div><div className="dashboard-controls"><label>Activity period<select value={range} onChange={event => setRange(event.target.value)} aria-label="Activity period"><option value="7">Last 7 days</option><option value="30">Last 30 days</option><option value="90">Last 90 days</option></select></label><button className="admin-secondary-button" type="button" onClick={load} disabled={loading}>{loading ? 'Refreshing…' : 'Refresh'}</button></div></div>
    {permissionDenied && <div className="admin-card error-state" role="alert"><strong>Platform authorization is required.</strong><span>Your session cannot access this platform summary. Redirecting to secure sign-in…</span></div>}
    {error && <div className="admin-card error-state" role="alert"><strong>Unable to load the platform overview.</strong><span>{error}</span><button className="admin-inline-action" type="button" onClick={load}>Retry</button></div>}
    {loading && !overview && <div className="dashboard-card-grid" aria-label="Loading platform metrics">{Array.from({ length: 6 }).map((_, index) => <div className="admin-card admin-skeleton-card" key={index} aria-hidden="true" />)}</div>}
    {!loading && !overview && !error && !permissionDenied && <div className="admin-card empty-state" role="status"><strong>No platform overview data is available.</strong><span>The authorized API returned no summary payload.</span><button className="admin-secondary-button" type="button" onClick={load}>Retry</button></div>}
    {overview && <>
      <div className="dashboard-card-grid">{metricCards.map(([key, label, metric]) => <Link className="admin-card dashboard-kpi" href={metric?.href ?? '/dashboard'} key={key}><span className="muted">{label}</span><MetricValue metric={metric} />{metric?.status === 'available' && metric.active !== undefined && <small>{metric.active.toLocaleString()} active</small>}{metric?.status !== 'available' && <small>{metric?.reason ?? 'This metric is not available from the configured API.'}</small>}</Link>)}</div>
      <div className="dashboard-two-column"><section className="admin-card"><div className="section-heading"><div><p className="admin-eyebrow">WORKFLOW</p><h2>Operational queues</h2></div></div><div className="dashboard-list">{[['onboarding', 'Onboarding requests'], ['support', 'Support tickets'], ['security', 'Security events · last 24 hours']].map(([key, label]) => { const metric = overview.metrics[key]; return <div className="dashboard-list-row" key={key}><span>{label}</span><MetricValue metric={metric} /><small>{metric?.status === 'available' ? 'Persisted platform count' : metric?.reason ?? 'Not available'}</small></div>; })}</div></section><section className="admin-card"><div className="section-heading"><div><p className="admin-eyebrow">AVAILABILITY</p><h2>Data boundaries</h2></div></div><div className="dashboard-list">{Object.entries(overview.widget_availability).map(([key, item]) => <div className="dashboard-list-row" key={key}><span>{key.replaceAll('_', ' ')}</span><span className="pill pill-neutral">{item.status.replaceAll('_', ' ')}</span><small>{item.reason}</small></div>)}</div></section></div>
      <section className="admin-card dashboard-activity"><div className="section-heading"><div><p className="admin-eyebrow">AUDIT TRAIL</p><h2>Recent platform activity</h2></div><span className="muted">{overview.data_freshness.source} · {new Date(overview.data_freshness.generated_at).toLocaleString()}</span></div>{overview.recent_activities.length ? <div className="dashboard-list">{overview.recent_activities.map(activity => <div className="dashboard-list-row" key={activity.id}><span>{activity.action}</span><small>{activity.resource_type ?? 'Platform'} · {new Date(activity.created_at).toLocaleString()}</small></div>)}</div> : <p className="empty-state" role="status">No authorized platform activity is available for this period.</p>}</section>
    </>}
  </main>;
}
