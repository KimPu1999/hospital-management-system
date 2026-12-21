import type { MetadataRoute } from 'next';

export default function manifest(): MetadataRoute.Manifest {
  return {
    name: 'MEDICORE Patient Portal', short_name: 'MEDICORE',
    description: 'Secure access to authorized MEDICORE patient services.',
    start_url: '/dashboard', scope: '/', display: 'standalone',
    background_color: '#f8fafc', theme_color: '#0f766e', lang: 'en',
    icons: [
      { src: '/icons/icon.svg', sizes: 'any', type: 'image/svg+xml', purpose: 'any' },
      { src: '/icons/icon.svg', sizes: 'any', type: 'image/svg+xml', purpose: 'maskable' },
    ],
  };
}
