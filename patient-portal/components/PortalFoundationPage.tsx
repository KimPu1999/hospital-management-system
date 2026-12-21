import PortalShell from './PortalShell';

export default function PortalFoundationPage({ title, description }: { title: string; description: string }) {
  return <PortalShell><div className="page-heading"><p className="eyebrow">PATIENT PORTAL FOUNDATION</p><h2>{title}</h2><p>{description}</p></div><div className="empty-card"><strong>Service not yet available</strong><br />This feature will show only verified, released and authorized information when its authoritative MEDICORE service publishes data.</div></PortalShell>;
}
