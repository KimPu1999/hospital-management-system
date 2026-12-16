import 'package:flutter/material.dart';
import 'package:medicore_core/medicore_core.dart';

void main() => runApp(const MedicoreApp(config: MobileAppConfig(title: 'MEDICORE Nurse', role: 'Nurse', dashboardPath: '/nurse/dashboard', tokenKey: 'medicore_nurse_token')));

