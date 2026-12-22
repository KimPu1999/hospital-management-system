'use client';

import { useEffect, useState } from 'react';

type InstallPromptEvent = Event & { prompt: () => Promise<void>; userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }> };

export default function PwaRuntime() {
  const [online, setOnline] = useState(true);
  const [installEvent, setInstallEvent] = useState<InstallPromptEvent | null>(null);
  const [updateReady, setUpdateReady] = useState(false);

  useEffect(() => {
    setOnline(navigator.onLine);
    const onOnline = () => setOnline(true);
    const onOffline = () => setOnline(false);
    const onInstall = (event: Event) => { event.preventDefault(); setInstallEvent(event as InstallPromptEvent); };
    window.addEventListener('online', onOnline);
    window.addEventListener('offline', onOffline);
    window.addEventListener('beforeinstallprompt', onInstall);
    if (process.env.NODE_ENV !== 'production') {
      void Promise.all([
        navigator.serviceWorker?.getRegistrations().then((registrations) => Promise.all(registrations.map((registration) => registration.unregister()))),
        caches?.keys().then((keys) => Promise.all(keys.filter((key) => key.startsWith('medicore-patient-portal-')).map((key) => caches.delete(key)))),
      ]).catch(() => undefined);
      return () => { window.removeEventListener('online', onOnline); window.removeEventListener('offline', onOffline); window.removeEventListener('beforeinstallprompt', onInstall); };
    }
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('/sw.js', { scope: '/' }).then((registration) => {
        if (registration.waiting) setUpdateReady(true);
        registration.addEventListener('updatefound', () => {
          const worker = registration.installing;
          worker?.addEventListener('statechange', () => { if (worker.state === 'installed' && navigator.serviceWorker.controller) setUpdateReady(true); });
        });
      }).catch(() => undefined);
    }
    return () => { window.removeEventListener('online', onOnline); window.removeEventListener('offline', onOffline); window.removeEventListener('beforeinstallprompt', onInstall); };
  }, []);

  const install = async () => { if (!installEvent) return; await installEvent.prompt(); await installEvent.userChoice; setInstallEvent(null); };
  const applyUpdate = () => { navigator.serviceWorker.controller?.postMessage({ type: 'SKIP_WAITING' }); window.location.reload(); };

  return <>
    {!online && <div className="pwa-status" role="status">Offline mode: protected patient information is not available until connection returns.</div>}
    {online && installEvent && <div className="pwa-status pwa-install"><span>Install MEDICORE for quicker access.</span><button type="button" onClick={install}>Install</button><button type="button" onClick={() => setInstallEvent(null)} aria-label="Dismiss install prompt">×</button></div>}
    {online && updateReady && <div className="pwa-status pwa-install"><span>A new MEDICORE version is ready.</span><button type="button" onClick={applyUpdate}>Refresh</button></div>}
  </>;
}
