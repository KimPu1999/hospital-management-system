'use client';

import Link from 'next/link';
import { useEffect, useState } from 'react';
import type { ReactNode } from 'react';
import { api, ApiError } from '../lib/api';
import PortalShell from './PortalShell';

type Row = Record<string, any>;
type Payload = { data?: any };

function Notice({ children }: { children: ReactNode }) {
  return <div className="empty-card"><strong>{children}</strong><br />Only verified appointments, approved consent and released clinical records appear here. Video access is never inferred from a browser page.</div>;
}

export default function PatientTelemedicinePage({ mode = 'dashboard' }: { mode?: 'dashboard' | 'appointments' | 'doctors' }) {
  const [data, setData] = useState<any>(); const [loading, setLoading] = useState(true); const [error, setError] = useState('');
  const endpoint = mode === 'doctors' ? '/patient/telemedicine/doctors' : mode === 'appointments' ? '/patient/telemedicine/appointments' : '/patient/telemedicine/dashboard';
  useEffect(() => { let active = true; api<Payload>(endpoint).then((result) => { if (active) setData(result.data); }).catch((reason) => { if (active) setError(reason instanceof ApiError ? reason.message : 'The telemedicine service is unavailable.'); }).finally(() => { if (active) setLoading(false); }); return () => { active = false; }; }, [endpoint]);
  return <PortalShell>
    <div className="page-heading"><p className="eyebrow">PATIENT TELEMEDICINE</p><h2>{mode === 'doctors' ? 'Online doctors' : mode === 'appointments' ? 'Online appointments' : 'Telemedicine dashboard'}</h2><p>Protected online consultation access with hospital, identity, consent and release checks.</p></div>
    {loading ? <Notice>Loading your authorized telemedicine records…</Notice> : error ? <Notice>{error}</Notice> : mode === 'doctors' ? <DoctorList rows={data?.data ?? []} /> : mode === 'appointments' ? <AppointmentList rows={data?.data ?? []} /> : <Dashboard data={data} />}
  </PortalShell>;
}

function Dashboard({ data }: { data: any }) {
  const upcoming: Row[] = data?.upcoming ?? []; const history: Row[] = data?.history ?? [];
  return <>
    <div className="metric-grid"><div className="metric-card"><span>Upcoming</span><strong>{data?.counts?.upcoming ?? 0}</strong><small>confirmed records only</small></div><div className="metric-card"><span>History</span><strong>{data?.counts?.history ?? 0}</strong><small>canonical appointment history</small></div><div className="metric-card"><span>Media</span><strong>Unavailable</strong><small>{data?.media?.message ?? 'Provider not configured'}</small></div></div>
    <div className="portal-grid"><section className="panel"><h3>Upcoming consultations</h3>{upcoming.length ? <AppointmentList rows={upcoming} /> : <Notice>No upcoming online consultation is available.</Notice>}</section><section className="panel"><h3>Quick actions</h3><div className="action-list"><Link className="primary-button" href="/telemedicine/doctors">Find an online doctor</Link><Link className="secondary-button" href="/telemedicine/book">Book an online consultation</Link><Link className="secondary-button" href="/telemedicine/device-test">Device preparation</Link></div></section></div>
    {history.length ? <section className="panel"><h3>Recent history</h3><AppointmentList rows={history} /></section> : null}
  </>;
}

function AppointmentList({ rows }: { rows: Row[] }) { return rows.length ? <div className="record-list">{rows.map((row) => <Link className="record-row" href={`/telemedicine/appointments/${row.id}`} key={row.id}><div><strong>{row.reference ?? row.appointment_reference ?? 'Online consultation'}</strong><small>{row.doctor?.name ?? 'Assigned clinician'} · {row.hospital?.name ?? 'Hospital context unavailable'}</small></div><span>{row.status ?? 'available'}<br /><small>{row.starts_at ?? ''}</small></span></Link>)}</div> : <Notice>No authorized online appointments are available.</Notice>; }
function DoctorList({ rows }: { rows: Row[] }) { return rows.length ? <div className="record-list">{rows.map((row) => <div className="record-row" key={row.id}><div><strong>{row.title ? `${row.title} ` : ''}{row.name}</strong><small>{row.department?.name ?? 'Department not published'} · {row.hospital?.name ?? 'Hospital not published'}</small></div><span>Published link<br /><small>{row.doctor_code ?? ''}</small></span></div>)}</div> : <Notice>No hospital has published an online consultation doctor link for this verified context.</Notice>; }

export function PatientTelemedicineAppointmentPage({ appointmentId, subpage }: { appointmentId: string; subpage?: string }) {
  const [data, setData] = useState<any>(); const [loading, setLoading] = useState(true); const [error, setError] = useState('');
  useEffect(() => { let active = true; const endpoint = subpage === 'consent' ? `/patient/telemedicine/appointments/${appointmentId}/consent` : subpage === 'waiting-room' ? `/patient/telemedicine/appointments/${appointmentId}/waiting-room` : `/patient/telemedicine/appointments/${appointmentId}`; api<Payload>(endpoint).then((result) => { if (active) setData(result.data); }).catch((reason) => { if (active) setError(reason instanceof ApiError ? reason.message : 'The appointment service is unavailable.'); }).finally(() => { if (active) setLoading(false); }); return () => { active = false; }; }, [appointmentId, subpage]);
  const appointment = data?.appointment;
  return <PortalShell><div className="page-heading"><p className="eyebrow">ONLINE CONSULTATION</p><h2>{subpage === 'consent' ? 'Telemedicine consent' : subpage === 'waiting-room' ? 'Virtual waiting room' : subpage === 'prepare' ? 'Consultation preparation' : 'Appointment details'}</h2><p>Appointment-scoped access only. A media connection is separate from clinical completion.</p></div>{loading ? <Notice>Loading the authorized appointment…</Notice> : error ? <Notice>{error}</Notice> : subpage === 'consent' ? <ConsentCard data={data?.consent} /> : subpage === 'waiting-room' ? <WaitingRoom data={data} /> : <AppointmentCard appointment={appointment} />}</PortalShell>;
}
function AppointmentCard({ appointment }: { appointment: any }) { if (!appointment) return <Notice>Appointment details are not available.</Notice>; return <section className="panel"><h3>{appointment.reference}</h3><div className="detail-grid"><span>Status<strong>{appointment.status}</strong></span><span>Date and time<strong>{appointment.starts_at}</strong></span><span>Doctor<strong>{appointment.doctor?.name ?? 'Not published'}</strong></span><span>Hospital<strong>{appointment.hospital?.name ?? 'Not published'}</strong></span><span>Consent<strong>{appointment.consent?.status ?? 'required'}</strong></span><span>Media<strong>{appointment.session?.media_status ?? 'not started'}</strong></span></div><div className="action-list"><Link className="primary-button" href={`/telemedicine/appointments/${appointment.id}/consent`}>Review consent</Link><Link className="secondary-button" href={`/telemedicine/appointments/${appointment.id}/prepare`}>Prepare devices</Link><Link className="secondary-button" href={`/telemedicine/appointments/${appointment.id}/waiting-room`}>Waiting room</Link></div></section>; }
function ConsentCard({ data }: { data: any }) { return <section className="panel"><h3>Informed telemedicine consent</h3><p>Consent must be affirmative, versioned and appointment-scoped. It covers remote assessment limits, privacy, interruptions, participants and alternatives.</p><div className="empty-card">{data?.record ? `Recorded decision: ${data.record.decision} · ${data.record.template_version}` : 'No accepted consent has been recorded for this appointment.'}<br />{data?.approved_template ? 'An approved hospital template is available for review.' : 'The hospital has not published an approved consent template yet.'}</div></section>; }
function WaitingRoom({ data }: { data: any }) { return <section className="panel"><h3>Protected waiting room</h3><div className="detail-grid"><span>State<strong>{data?.waiting_room?.state ?? 'check_in_required'}</strong></span><span>Admission<strong>{data?.message ?? 'Hospital staff verification required.'}</strong></span><span>Other patients<strong>Never visible</strong></span><span>Media<strong>{data?.session?.media_status ?? 'not started'}</strong></span></div><Notice>Room admission and short-lived media access are issued only by the authorized hospital workflow.</Notice></section>; }
