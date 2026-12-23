import './globals.css';
import './portal-foundation.css';
import './support.css';
import './profile.css';
import './directory.css';
import './appointments.css';
import './admissions.css';
import './billing-health.css';
import './clinical-history.css';
import './family.css';
import './pwa.css';
import PwaRuntime from './PwaRuntime';
export const metadata = { title: 'MEDICORE Patient Portal', description: 'Secure patient access to authorized healthcare information.' };
export default function Layout({ children }: { children: React.ReactNode }) { return <html lang="en" suppressHydrationWarning><body suppressHydrationWarning>{children}<PwaRuntime /></body></html>; }

