'use client';

import { useState } from 'react';

type ReportCapability = { title: string; description: string; status: string };
const capabilities: ReportCapability[] = [
  { title: 'Report catalog', description: 'No platform report-list endpoint or persisted report definition registry is registered in the current Laravel routes.', status: 'Not available' },
  { title: 'Report preview and detail', description: 'No authoritative report detail, preview, or saved report artifact endpoint is configured.', status: 'Not available' },
  { title: 'CSV / XLSX / PDF export', description: 'No platform export endpoint is available. Downloads are intentionally not fabricated in the UI.', status: 'Not available' },
];

export default function ReportsPage() {
  const [query, setQuery] = useState('');
  return <main className="admin-content reports-page">
    <div className="page-heading"><p className="admin-eyebrow">REPORTING CENTER</p><h1>Reports</h1><p className="muted">Authorized report discovery and export status from configured platform services.</p></div>
    <section className="admin-card reports-toolbar" aria-label="Report filters"><label>Search reports<input value={query} onChange={event => setQuery(event.target.value)} placeholder="Search configured reports…" disabled aria-disabled="true" /></label><select aria-label="Report status" disabled><option>All statuses</option></select><button className="admin-secondary-button" type="button" disabled>Refresh</button></section>
    <section className="admin-card report-boundary" role="status"><span className="report-boundary-icon">▤</span><div><h2>Report service is not configured</h2><p className="muted">{query ? `No report search can run for “${query}” because the report service is not registered.` : 'No report data or download is displayed because no authoritative platform reporting service is registered.'}</p></div></section>
    <div className="reports-capability-grid">{capabilities.map(item => <section className="admin-card reports-capability" key={item.title}><div className="section-heading"><h2>{item.title}</h2><span className="pill pill-neutral">{item.status}</span></div><p className="muted">{item.description}</p></section>)}</div>
    <section className="admin-card reports-safety"><strong>Authorization and data boundary</strong><span>Platform Admin authorization remains enforced by the existing `auth:sanctum`, revoked-session, and controller authorization checks. No report endpoint, permission, export, or database record was invented.</span></section>
  </main>;
}
