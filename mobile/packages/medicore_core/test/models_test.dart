import 'package:flutter_test/flutter_test.dart';
import 'package:medicore_core/medicore_core.dart';

void main() {
  test('mobile app configuration keeps role and API contract together', () {
    const config = MobileAppConfig(title: 'MEDICORE Patient', role: 'Patient', dashboardPath: '/patient-portal/dashboard', tokenKey: 'token');
    expect(config.role, 'Patient');
    expect(config.dashboardPath, '/patient-portal/dashboard');
  });
}
