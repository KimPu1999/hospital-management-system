import './globals.css';
import './portal-foundation.css';
export const metadata = { title: 'MEDICORE Patient Portal', description: 'Secure patient access to authorized healthcare information.' };
export default function Layout({ children }: { children: React.ReactNode }) { return <html lang="en" suppressHydrationWarning><body suppressHydrationWarning>{children}</body></html>; }

