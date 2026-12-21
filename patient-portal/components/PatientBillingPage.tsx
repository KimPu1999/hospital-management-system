'use client';

import { useEffect, useState } from 'react';
import PortalShell from './PortalShell';
import { api, ApiError } from '../lib/api';

type Row = Record<string, unknown>;

export default function PatientBillingPage({ title, subtitle, endpoint, empty }: { title: string; subtitle: string; endpoint: string; empty: string }) {
  const [rows, setRows] = useState<Row[]>([]); const [data, setData] = useState<Row | null>(null); const [loading, setLoading] = useState(true); const [error, setError] = useState('');
  useEffect(() => { let active = true; api<{ data?: Row[] | Row }>(endpoint).then(result => { if (!active) return; if (Array.isArray(result.data)) setRows(result.data); else if (result.data) setData(result.data); }).catch(reason => { if (active) setError(reason instanceof ApiError ? reason.message : 'The billing service is unavailable.'); }).finally(() => { if (active) setLoading(false); }); return () => { active = false; }; }, [endpoint]);
  return <PortalShell><div className="page-heading"><p className="eyebrow">PATIENT BILLING</p><h2>{title}</h2><p>{subtitle}</p></div>{loading ? <div className="empty-card">Loading authorized financial records…</div> : error ? <div className="empty-card"><strong>Financial service unavailable</strong>{error}</div> : rows.length ? <div className="metric-grid">{rows.map((row, index) => <article className="metric-card" key={String(row.id ?? index)}><span>{String(row.invoice_number ?? row.payment_reference ?? row.receipt_number ?? row.deposit_reference ?? row.claim_number ?? 'Financial record')}</span><strong>{String(row.status ?? 'Available')}</strong><small>{String(row.currency ?? '')} {String(row.total_amount ?? row.amount ?? row.issued_at ?? row.verified_at ?? '')}</small></article>)}</div> : data?.available === false ? <div className="empty-card"><strong>Financial data is not available</strong>{String(data.reason ?? data.message ?? 'The canonical billing service has not published an authorized record.')}</div> : <div className="empty-card"><strong>{empty}</strong>Only authorized, tenant-scoped canonical billing records appear here. Unconfigured payment providers are never shown as successful.</div>}</PortalShell>;
}
