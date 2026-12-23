import path from 'node:path';

const backendOrigin = process.env.NEXT_PUBLIC_BACKEND_URL ?? 'http://localhost:8000';
const reverbScheme = process.env.NEXT_PUBLIC_REVERB_SCHEME ?? 'http';
const reverbHost = process.env.NEXT_PUBLIC_REVERB_HOST ?? '127.0.0.1';
const reverbPort = process.env.NEXT_PUBLIC_REVERB_PORT ?? '8080';
const reverbOrigin = `${reverbScheme}://${reverbHost}:${reverbPort}`;
const websocketOrigin = reverbOrigin.replace(/^http/, 'ws');
const contentSecurityPolicy = [
  "default-src 'self'",
  "base-uri 'self'",
  "object-src 'none'",
  "frame-ancestors 'none'",
  "form-action 'self'",
  `script-src 'self' 'unsafe-inline'${process.env.NODE_ENV === 'development' ? " 'unsafe-eval'" : ''}`,
  "style-src 'self' 'unsafe-inline'",
  "img-src 'self' data: blob:",
  "font-src 'self' data:",
  `connect-src 'self' ${backendOrigin} ${reverbOrigin} ${websocketOrigin}`,
].join('; ');

const securityHeaders = [
  { key: 'Content-Security-Policy', value: contentSecurityPolicy },
  { key: 'Referrer-Policy', value: 'strict-origin-when-cross-origin' },
  { key: 'X-Content-Type-Options', value: 'nosniff' },
  { key: 'X-Frame-Options', value: 'DENY' },
  { key: 'Permissions-Policy', value: 'camera=(), microphone=(), geolocation=()' },
];

const nextConfig = {
  // Keep development output separate from production builds. Sharing `.next`
  // between `next dev` and `next build` can leave webpack pointing at missing
  // chunks and manifests.
  distDir: process.env.NODE_ENV === 'development' ? '.next-dev' : '.next',
  outputFileTracingRoot: path.join(process.cwd()),
  async headers() { return [{ source: '/(.*)', headers: securityHeaders }]; },
  async rewrites() {
    return [{ source: '/_medicore_api/:path*', destination: `${backendOrigin}/:path*` }];
  },
};

export default nextConfig;
