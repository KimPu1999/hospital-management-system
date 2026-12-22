# Mobile applications

The repository now contains three Flutter application entrypoints and a shared `packages/medicore_core` package. Each app uses the canonical Laravel `/api/v1` API, secure token storage, role-specific dashboard endpoint configuration, Material 3, and a configurable `API_BASE_URL`.

```sh
cd mobile/patient-app
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

Start the Laravel API first with `make backend` from the repository root (or
`php -S 127.0.0.1:8000 -t backend/public` for a direct local process). Verify
`http://127.0.0.1:8000/api/v1/health` returns HTTP 200 before launching the
mobile app.

Use `localhost:8000` for an iOS simulator, `10.0.2.2:8000` for an Android emulator, and an explicitly reachable development host IP for a physical device. For a physical device, set `MEDICORE_API_HOST=0.0.0.0` and restart the managed stack with `MEDICORE_API_HOST=0.0.0.0 make restart`, then launch Flutter with `--dart-define=API_BASE_URL=http://<your-lan-ip>:8000/api/v1`; keep the device and computer on the same trusted network. The client now selects the iOS simulator default automatically when no `API_BASE_URL` is supplied. Patient mobile sign-in requires `MEDICORE_DEV_PATIENT_EMAIL` and `MEDICORE_DEV_PATIENT_PASSWORD`, then `php artisan medicore:provision-dev-accounts`; platform/staff credentials are intentionally rejected by the patient app. `make mobile-analyze`, `make mobile-test`, and `make mobile-build` are available once Flutter is installed. Flutter/Dart were unavailable during Phase 15, so Android/iOS builds, device tests, screenshots, and package resolution are not claimed as successful.

