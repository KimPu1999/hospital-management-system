'use client';
import Link from 'next/link';
import { useParams } from 'next/navigation';
import { useEffect, useState } from 'react';
import { ApiError, api } from '../../../lib/api';
const detailEndpoints: Record<string, string> = { tenants: 'platform/tenants', organizations: 'platform/organizations', hospitals: 'platform/hospitals', branches: 'platform/branches', departments: 'platform/departments', 'subscription-plans': 'platform/subscription-plans', 'tenant-applications': 'platform/onboarding/applications' };
const listRoutes: Record<string, string> = { 'tenant-applications': '/tenant-applications' };
export default function PlatformRecordPage() {
  const params = useParams<{ resource: string; id: string }>(); const [record, setRecord] = useState<Record<string, unknown> | null>(null); const [error, setError] = useState('');
  useEffect(() => { const endpoint = detailEndpoints[params.resource]; if (!endpoint) { setError(`The platform detail resource “${params.resource}” is not configured.`); return; } api<{ data: Record<string, unknown> }>(`/${endpoint}/${params.id}`).then(result => setRecord(result.data)).catch(reason => setError(reason instanceof ApiError ? reason.message : 'Unable to load the platform record.')); }, [params.id, params.resource]);
  const backRoute = listRoutes[params.resource] ?? `/${params.resource}`; const title = record?.name ?? record?.display_name ?? 'Record detail';
  return <main className="admin-content"><Link className="admin-secondary-button" href={backRoute}>← Back to {params.resource}</Link><div className="page-heading"><p className="admin-eyebrow">PLATFORM RECORD</p><h1>{String(title)}</h1><p className="muted">Authorized fields only. Stable identifier: {params.id}</p></div>{error && <div className="admin-card error-text" role="alert">{error}</div>}{record && <section className="admin-card detail-grid">{Object.entries(record).filter(([key]) => !['password', 'remember_token'].includes(key)).map(([key, value]) => <div key={key}><span className="muted">{key.replaceAll('_', ' ')}</span><strong>{String(value ?? '—')}</strong></div>)}</section>}</main>;
}
