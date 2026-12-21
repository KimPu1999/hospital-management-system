'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import PortalShell from './PortalShell';
import { api, ApiError } from '../lib/api';

type Row = Record<string, unknown>;

export default function PatientNotificationCenter({ endpoint = '/patient/notifications' }: { endpoint?: string }) {
  const [rows, setRows] = useState<Row[]>([]); const [loading, setLoading] = useState(true); const [error, setError] = useState('');
  useEffect(() => { let active = true; api<{ data: Row[] }>(endpoint).then(result => { if (active) setRows(result.data ?? []); }).catch(reason => { if (active) setError(reason instanceof ApiError ? reason.message : 'The notification service is unavailable.'); }).finally(() => { if (active) setLoading(false); }); return () => { active = false; }; }, [endpoint]);
  async function markRead(id: string) { await api(`/patient/notifications/${id}/read`, { method: 'POST' }); setRows(current => current.map(row => String(row.id) === id ? { ...row, status: 'read' } : row)); }
  return <PortalShell><div className="page-heading"><p className="eyebrow">COMMUNICATION CENTER</p><h2>Notifications</h2><p>Authorized in-app updates only. External delivery channels remain disabled until verified providers are configured.</p></div>{loading ? <div className="empty-card">Loading your authorized notifications…</div> : error ? <div className="empty-card"><strong>Notification service unavailable</strong>{error}</div> : rows.length ? <div className="metric-grid">{rows.map(row => <article className={`metric-card ${row.status === 'unread' ? 'active' : ''}`} key={String(row.id)}><span>{String(row.category ?? 'system')}</span><strong>{String(row.summary ?? 'MEDICORE update')}</strong><small>{String(row.created_at ?? '')} · {String(row.status ?? '')}</small>{row.status === 'unread' && <button className="secondary-button" onClick={() => void markRead(String(row.id))}>Mark as read</button>}<Link className="text-link" href={`/notifications/${String(row.id)}`}>View details</Link></article>)}</div> : <div className="empty-card"><strong>No authorized notifications</strong>Notifications appear only after an approved domain event is persisted for this patient account.</div>}</PortalShell>;
}
