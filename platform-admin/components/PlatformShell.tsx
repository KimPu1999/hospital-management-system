import Link from 'next/link';

const links = [
  ['Overview', '/dashboard', '▦'],
  ['Tenants', '/tenants', '◫'],
  ['Hospitals', '/hospitals', '▥'],
  ['Organizations', '/organizations', '◇'],
  ['Applications', '/tenant-applications', '✓'],
];

export default function PlatformShell({children}:{children:React.ReactNode}) {
  return <div className="admin-shell">
    <aside className="admin-side">
      <div className="admin-brand"><span className="admin-brand-mark">✚</span><span>MEDICORE</span></div>
      <p className="admin-eyebrow">PLATFORM ADMIN</p>
      <nav aria-label="Platform navigation">
        {links.map(([label, href, icon]) => <Link key={href} href={href}><span className="admin-nav-icon">{icon}</span><span>{label}</span></Link>)}
      </nav>
      <div className="admin-side-foot"><span className="status-dot"/> API boundary connected</div>
    </aside>
    <section className="admin-main">
      <header className="admin-head"><div><span className="admin-eyebrow">MEDICORE CONTROL PLANE</span><strong>Platform administration</strong></div><div className="admin-user"><span className="admin-avatar">SA</span><span>Super Admin</span><span className="muted">EN</span></div></header>
      <div className="admin-breadcrumb"><span>MEDICORE</span><span>/</span><strong>Platform Admin</strong></div>
      {children}
    </section>
  </div>;
}
