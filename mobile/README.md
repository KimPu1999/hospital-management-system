# Mobile applications

The repository now contains three Flutter application entrypoints and a shared `packages/medicore_core` package. Each app uses the canonical Laravel `/api/v1` API, secure token storage, role-specific dashboard endpoint configuration, Material 3, and a configurable `API_BASE_URL`.

```sh
cd mobile/patient-app
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

Use `localhost:8000` for an iOS simulator, `10.0.2.2:8000` for an Android emulator, and an explicitly reachable development host IP for a physical device. The client now selects the iOS simulator default automatically when no `API_BASE_URL` is supplied. Patient mobile sign-in requires `MEDICORE_DEV_PATIENT_EMAIL` and `MEDICORE_DEV_PATIENT_PASSWORD`, then `php artisan medicore:provision-dev-accounts`; platform/staff credentials are intentionally rejected by the patient app. `make mobile-analyze`, `make mobile-test`, and `make mobile-build` are available once Flutter is installed. Flutter/Dart were unavailable during Phase 15, so Android/iOS builds, device tests, screenshots, and package resolution are not claimed as successful.

