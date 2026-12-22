'use client';

import { useCallback, useEffect, useState } from 'react';
import PortalShell from './PortalShell';
import { api, ApiError } from '../lib/api';
import { RealtimeStatus, subscribeRealtime } from '../lib/realtime';

type Queue = { id: string; token?: string; status?: string; position?: number | null; patients_ahead?: number | null; estimated_wait?: { available?: boolean; min_minutes?: number; max_minutes?: number; status?: string }; hospital?: { name?: string }; branch?: { name?: string } | null; department?: { name?: string } | null; appointment?: { reference?: string; starts_at?: string } | null; updated_at?: string };

export default function QueueStatusPage() {
  const [queues, setQueues] = useState<Queue[]>([]); const [loading, setLoading] = useState(true); const [error, setError] = useState(''); const [lastUpdated, setLastUpdated] = useState(''); const [realtimeStatus, setRealtimeStatus] = useState<RealtimeStatus>('connecting');
  const load = useCallback(async () => { setError(''); try { const result = await api<{ data?: Queue[] }>('/patient/queue/active'); setQueues(result.data ?? []); setLastUpdated(new Date().toISOString()); } catch (reason) { setError(reason instanceof ApiError ? reason.message : 'The queue service is unavailable.'); } finally { setLoading(false); } }, []);
  useEffect(() => { void load(); const timer = window.setInterval(() => void load(), 30000); return () => window.clearInterval(timer); }, [load]);
  useEffect(() => {
    let active = true; let cleanup: (() => void) | undefined;
    void api<{ data?: { contexts?: Array<{ patient_id?: string }> } }>('/patient-portal/context').then(result => {
      const patientId = result.data?.contexts?.[0]?.patient_id;
      if (!active || !patientId) { if (active) setRealtimeStatus('authentication-required'); return; }
      cleanup = subscribeRealtime(`patients.${patientId}.queue`, 'queue.updated', () => void load(), setRealtimeStatus);
    }).catch(() => { if (active) setRealtimeStatus('authentication-required'); });
    return () => { active = false; cleanup?.(); };
  }, [load]);
  const realtimeLabel = realtimeStatus === 'connected' ? 'Realtime queue updates enabled' : realtimeStatus === 'connecting' || realtimeStatus === 'reconnecting' ? 'Connecting to realtime queue updates…' : realtimeStatus === 'authentication-required' ? 'Realtime requires verified patient context' : 'Authenticated refresh enabled';
  return <PortalShell><div className="page-heading"><p className="eyebrow">AUTHORIZED PATIENT WORKSPACE</p><h2>My OPD Queue</h2><p>Your personal queue status is loaded from the hospital service. Queue order can change when operational priorities or room availability change.</p></div><div className="queue-toolbar"><span className="service-state">{error ? 'Service unavailable' : realtimeLabel}</span><button className="secondary-button" onClick={() => void load()} disabled={loading}>{loading ? 'Refreshing…' : 'Refresh'}</button></div>{error && <div className="alert" role="alert">{error}</div>}{loading ? <div className="empty-card">Loading your authorized queue…</div> : queues.length === 0 ? <div className="empty-card"><strong>No active OPD queue</strong>No verified queue entry is currently available for this patient context.</div> : <div className="queue-grid">{queues.map(queue => <article className="queue-card" key={queue.id}><div className="queue-card-head"><div><span className="muted-label">Personal token</span><strong className="queue-token">{queue.token ?? '—'}</strong></div><span className={`status-badge status-${queue.status ?? 'unknown'}`}>{queue.status ?? 'Unavailable'}</span></div><div className="queue-facts"><div><span>Status</span><strong>{queue.status ?? 'Unavailable'}</strong></div><div><span>Position</span><strong>{queue.position ?? 'Unavailable'}</strong></div><div><span>Patients ahead</span><strong>{queue.patients_ahead ?? 'Unavailable'}</strong></div></div><p className="queue-location">{queue.hospital?.name ?? 'Hospital unavailable'}{queue.branch?.name ? ` · ${queue.branch.name}` : ''}{queue.department?.name ? ` · ${queue.department.name}` : ''}</p><p className="queue-estimate">{queue.estimated_wait?.available ? `Estimated wait: ${queue.estimated_wait.min_minutes}–${queue.estimated_wait.max_minutes} minutes` : 'Waiting estimate is unavailable because sufficient operational capacity data is not available.'}</p><small>Last service update: {queue.updated_at ? new Date(queue.updated_at).toLocaleString() : 'Unavailable'}</small></article>)}</div>}{lastUpdated && <p className="last-refresh">Last refresh: {new Date(lastUpdated).toLocaleString()}</p>}</PortalShell>;
}
