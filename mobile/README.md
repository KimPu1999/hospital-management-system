# Mobile applications

The repository now contains three Flutter application entrypoints and a shared `packages/medicore_core` package. Each app uses the canonical Laravel `/api/v1` API, secure token storage, role-specific dashboard endpoint configuration, Material 3, and a configurable `API_BASE_URL`.

```sh
cd mobile/patient-app
flutter pub get
flutter run --dart-define=API_BASE_URL=http://10.0.2.2:8000/api/v1
```

Use `localhost:8000` for an iOS simulator and an explicitly reachable development host for a physical device. `make mobile-analyze`, `make mobile-test`, and `make mobile-build` are available once Flutter is installed. Flutter/Dart were unavailable during Phase 15, so Android/iOS builds, device tests, screenshots, and package resolution are not claimed as successful.

