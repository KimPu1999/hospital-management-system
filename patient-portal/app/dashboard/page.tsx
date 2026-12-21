'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import PortalShell from '../../components/PortalShell';
import { api, ApiError } from '../../lib/api';

type DashboardResponse = { data?: { appointments?: number; prescriptions?: number; laboratory_results?: number; radiology_reports?: number } };

export default function Dashboard() {
  const [summary, setSummary] = useState<DashboardResponse['data']>(); const [error, setError] = useState('');
  useEffect(() => { let active = true; api<DashboardResponse>('/patient/dashboard').then(result => { if (active) setSummary(result.data); }).catch(reason => { if (active) setError(reason instanceof ApiError ? reason.message : 'The patient service is unavailable.'); }); return () => { active = false; }; }, []);
  return <PortalShell><div className="welcome"><p className="eyebrow">AUTHORIZED PATIENT WORKSPACE</p><h2>Your care workspace</h2><p>Only released and authorized information appears here.</p></div>{error && <div className="alert" role="status">{error}</div>}<div className="metric-grid"><div className="metric-card"><span>Upcoming appointments</span><strong>{summary?.appointments ?? '—'}</strong></div><div className="metric-card"><span>Released laboratory results</span><strong>{summary?.laboratory_results ?? '—'}</strong></div><div className="metric-card"><span>Active prescriptions</span><strong>{summary?.prescriptions ?? '—'}</strong></div></div><h3 className="section-title">Quick access</h3><div className="portal-quick-grid"><Link className="metric-card" href="/appointments"><strong>Appointments</strong><span>Review authorized scheduling information.</span></Link><Link className="metric-card" href="/records"><strong>Medical records</strong><span>Review released results and documents.</span></Link><Link className="metric-card" href="/privacy"><strong>Privacy & access</strong><span>Manage portal preferences and access requests.</span></Link></div><div className="empty-card"><strong>Clinical data is service-controlled.</strong> Counts remain unavailable until the corresponding verified patient service publishes data.</div></PortalShell>;
}
