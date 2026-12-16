import './globals.css';
import PlatformShell from '../components/PlatformShell';

export const metadata={title:'MEDICORE Platform Admin',description:'Authorized MEDICORE platform administration'};
export default function Layout({children}:{children:React.ReactNode}){return <html lang="en"><body><PlatformShell>{children}</PlatformShell></body></html>}

