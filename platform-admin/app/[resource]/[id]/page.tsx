'use client';
import Link from 'next/link';
import { useParams } from 'next/navigation';
import { useEffect, useState } from 'react';
import { ApiError, api } from '../../../lib/api';
export default function PlatformRecordPage() {
  const params = useParams<{ resource: string; id: string }>(); const [record, setRecord] = useState<Record<string, unknown> | null>(null); const [error, setError] = useState('');
  useEffect(() => { const allowed = ['organizations', 'tenants', 'hospitals', 'branches', 'departments']; if (!allowed.includes(params.resource)) { setError('This platform detail route is not configured.'); return; } api<{ data: Record<string, unknown> }>('/platform/' + params.resource + '/' + params.id).then(result => setRecord(result.data)).catch(reason => setError(reason instanceof ApiError ? reason.message : 'Unable to load the platform record.')); }, [params.id, params.resource]);
  return <main className="admin-content"><Link className="admin-secondary-button" href={'/' + params.resource}>← Back to {params.resource}</Link><div className="page-heading"><p className="admin-eyebrow">PLATFORM RECORD</p><h1>{record?.name ? String(record.name) : 'Record detail'}</h1><p className="muted">Authorized fields only. Stable identifier: {params.id}</p></div>{error && <div className="admin-card error-text" role="alert">{error}</div>}{record && <section className="admin-card detail-grid">{Object.entries(record).filter(([key]) => !['password', 'remember_token'].includes(key)).map(([key, value]) => <div key={key}><span className="muted">{key.replaceAll('_', ' ')}</span><strong>{String(value ?? '—')}</strong></div>)}</section>}</main>;
}
