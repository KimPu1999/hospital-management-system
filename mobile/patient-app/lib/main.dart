import 'package:flutter/material.dart';
import 'package:medicore_core/medicore_core.dart';

void main() => runApp(const MedicoreApp(config: MobileAppConfig(title: 'MEDICORE Patient', role: 'Patient', dashboardPath: '/patient-portal/dashboard', tokenKey: 'medicore_patient_token')));

