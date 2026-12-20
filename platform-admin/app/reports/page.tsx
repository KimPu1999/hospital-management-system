'use client';

export default function ReportsPage() {
  return <main className="admin-content"><div className="page-heading"><p className="admin-eyebrow">REPORTING CENTER</p><h1>Reports</h1><p className="muted">Authorized report generation and private downloads.</p></div><section className="admin-card report-boundary" role="status"><span className="report-boundary-icon">▤</span><div><h2>Report service is not configured</h2><p className="muted">Saved reports, custom report queries, PDF/Excel/CSV generation, schedules and private report artifacts require an authoritative reporting service. No report data or download is fabricated here.</p></div></section></main>;
}
