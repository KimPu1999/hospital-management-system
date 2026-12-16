import Link from 'next/link';

export default function NotFound(){
  return <main style={{minHeight:'100vh',display:'grid',placeItems:'center',padding:32}}><section><p className="eyebrow">MEDICORE</p><h1>Page not found</h1><p>The requested workspace is not available.</p><Link href="/dashboard">Return to dashboard</Link></section></main>;
}
