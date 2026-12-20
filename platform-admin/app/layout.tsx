import './globals.css';
import './admin-overrides.css';
import './data-overrides.css';
import PlatformShell from '../components/PlatformShell';

export const metadata={title:'MEDICORE Platform Admin',description:'Authorized MEDICORE platform administration'};
export default function Layout({children}:{children:React.ReactNode}){return <html lang="en" suppressHydrationWarning><body suppressHydrationWarning><PlatformShell>{children}</PlatformShell></body></html>}

