'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import PortalShell from './PortalShell';
import { api, ApiError } from '../lib/api';

type Event = { id: string; type?: string; title?: string; occurred_at?: string; hospital?: { name?: string } | null; department?: { name?: string } | null; category?: string; availability?: string };
type Overview = { counts?: { opd_visits?: number; ipd_admissions?: number; medical_documents?: number; diagnoses?: number } };

export default function HealthRecordsPage() {
  const [overview, setOverview] = useState<Overview['counts']>(); const [events, setEvents] = useState<Event[]>([]); const [error, setError] = useState(''); const [loading, setLoading] = useState(true);
  useEffect(() => { let active = true; Promise.all([api<{ data?: Overview }>('/patient/health-records/overview'), api<{ data?: Event[] }>('/patient/health-records/timeline')]).then(([summary, timeline]) => { if (!active) return; setOverview(summary.data?.counts); setEvents(timeline.data ?? []); }).catch(reason => { if (active) setError(reason instanceof ApiError ? reason.message : 'The health-record service is unavailable.'); }).finally(() => { if (active) setLoading(false); }); return () => { active = false; }; }, []);
  return <PortalShell><div className="page-heading"><p className="eyebrow">RELEASED CLINICAL INFORMATION</p><h2>Health records</h2><p>Only records explicitly released for this verified patient context are shown. Signed clinical records remain read-only.</p></div>{error && <div className="alert" role="alert">{error}</div>}{loading ? <div className="empty-card">Loading released health records…</div> : <><div className="metric-grid record-summary"><div className="metric-card"><span>OPD visits</span><strong>{overview?.opd_visits ?? '—'}</strong></div><div className="metric-card"><span>IPD admissions</span><strong>{overview?.ipd_admissions ?? '—'}</strong></div><div className="metric-card"><span>Medical documents</span><strong>{overview?.medical_documents ?? '—'}</strong></div></div><div className="record-links"><Link href="/medical-history">View health timeline</Link><Link href="/documents">Medical documents</Link><Link href="/records">Released results</Link></div>{events.length === 0 ? <div className="empty-card"><strong>No released timeline events</strong>There are no released clinical events for the active patient context.</div> : <div className="timeline">{events.map(event => <article className="timeline-item" key={`${event.type}-${event.id}`}><span className="timeline-dot" aria-hidden="true" /><div><small>{event.occurred_at ? new Date(event.occurred_at).toLocaleDateString() : 'Date unavailable'}</small><h3>{event.title ?? 'Released health event'}</h3><p>{event.hospital?.name ?? 'Source hospital unavailable'}{event.department?.name ? ` · ${event.department.name}` : ''}</p></div></article>)}</div>}</>}</PortalShell>;
}
