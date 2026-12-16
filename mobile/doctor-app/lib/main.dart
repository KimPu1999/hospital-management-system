import 'package:flutter/material.dart';
import 'package:medicore_core/medicore_core.dart';

void main() => runApp(const MedicoreApp(config: MobileAppConfig(title: 'MEDICORE Doctor', role: 'Doctor', dashboardPath: '/doctor/dashboard', tokenKey: 'medicore_doctor_token')));

