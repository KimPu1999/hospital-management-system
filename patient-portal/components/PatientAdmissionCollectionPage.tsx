'use client';

import { useEffect, useState } from 'react';
import PortalShell from './PortalShell';
import { api, ApiError } from '../lib/api';

type Row = Record<string, unknown>;

export default function PatientAdmissionCollectionPage({ title, subtitle, endpoint, empty }: { title: string; subtitle: string; endpoint: string; empty: string }) {
  const [rows, setRows] = useState<Row[]>([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');
  useEffect(() => {
    let active = true;
    api<{ data?: Row[]; admission?: Row | null }>(endpoint)
      .then(result => {
        if (!active) return;
        const data = Array.isArray(result.data) ? result.data : result.admission ? [result.admission] : [];
        setRows(data);
      })
      .catch(reason => { if (active) setError(reason instanceof ApiError ? reason.message : 'The admission service is unavailable.'); })
      .finally(() => { if (active) setLoading(false); });
    return () => { active = false; };
  }, [endpoint]);
  return <PortalShell><div className="page-heading"><p className="eyebrow">MY HOSPITAL STAY</p><h2>{title}</h2><p>{subtitle}</p></div>{loading ? <div className="empty-card">Loading your authorized admission information…</div> : error ? <div className="empty-card"><strong>Service unavailable</strong>{error}</div> : rows.length ? <div className="metric-grid">{rows.map((row, index) => <article className="metric-card" key={String(row.id ?? index)}><span>{String(row.admission_number ?? 'Admission')}</span><strong>{String(row.status ?? 'Published')}</strong><small>{String(row.admitted_at ?? '')}</small></article>)}</div> : <div className="empty-card"><strong>{empty}</strong>Only verified, tenant-scoped admission records appear here. A reservation or admission request is not presented as an active hospitalization.</div>}</PortalShell>;
}
