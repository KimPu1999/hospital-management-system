# MEDICORE Patient Portal — Step 03.23 PWA boundary

Implemented in the patient-portal origin:

- `app/manifest.ts` uses `/dashboard` as an authenticated start URL and declares a scoped standalone app.
- `app/PwaRuntime.tsx` registers `/sw.js`, surfaces online/offline state, install capability only when the browser exposes it, and controlled worker updates.
- `public/sw.js` caches only the generic offline page, icon, and public Next static/icon assets. HTML, API, authentication, medical, financial and notification requests are network-only.
- `public/offline.html` contains no patient, account, billing or clinical data and includes English/Myanmar guidance.
- `public/icons/icon.svg` is an original MEDICORE mark used by the manifest and worker.

Safety boundary:

- Offline mode is not an authenticated session and cannot reveal patient information.
- There is no background sync for medical or financial mutations.
- The worker uses versioned cache cleanup and a `SKIP_WAITING` update path.
- Push display intentionally contains only a generic message; no payload text is shown.

Verification status: static implementation PASS; browser install/offline/push verification NOT RUN in this environment. Production verification still requires HTTPS, a browser matrix, real push-provider configuration, and icon-format QA on iOS/Android.
