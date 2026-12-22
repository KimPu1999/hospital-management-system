enum MobileAuthState {
  initializing,
  unauthenticated,
  contactVerificationRequired,
  mfaRequired,
  identityLinkingRequired,
  authorized,
  locallyLocked,
  sessionExpired,
  sessionRevoked,
  accountSuspended,
  networkUnavailable,
}

class MobileAppConfig {
  const MobileAppConfig({required this.title, required this.role, required this.dashboardPath, required this.tokenKey, this.apiBaseUrl});
  final String title;
  final String role;
  final String dashboardPath;
  final String tokenKey;
  final String? apiBaseUrl;
}

class ApiException implements Exception {
  const ApiException(this.message, this.statusCode, {this.code});
  final String message;
  final int statusCode;
  final String? code;
  @override
  String toString() => message;
}

class DashboardSection {
  const DashboardSection({required this.state, this.updatedAt, this.data});
  final String state;
  final DateTime? updatedAt;
  final dynamic data;

  factory DashboardSection.fromJson(Map<String, dynamic> json) => DashboardSection(
    state: json['state']?.toString() ?? 'temporarily_unavailable',
    updatedAt: DateTime.tryParse(json['updated_at']?.toString() ?? ''),
    data: json['data'],
  );
  bool get available => state == 'available';
  bool get empty => state == 'empty';
}

class PatientDashboard {
  const PatientDashboard({required this.context, required this.sections, this.serverTimestamp});
  final Map<String, dynamic> context;
  final Map<String, DashboardSection> sections;
  final DateTime? serverTimestamp;

  factory PatientDashboard.fromJson(Map<String, dynamic> json) {
    final rawSections = json['sections'] is Map ? Map<String, dynamic>.from(json['sections'] as Map) : <String, dynamic>{};
    return PatientDashboard(
      context: json['context'] is Map ? Map<String, dynamic>.from(json['context'] as Map) : <String, dynamic>{},
      sections: rawSections.map((key, value) => MapEntry(key, DashboardSection.fromJson(value is Map ? Map<String, dynamic>.from(value) : const {}))),
      serverTimestamp: DateTime.tryParse(json['server_timestamp']?.toString() ?? ''),
    );
  }
}

class DirectoryHospital {
  const DirectoryHospital({required this.id, required this.name, this.nameMy, this.code, this.type, this.city, this.locality, this.description, this.address, this.contacts = const [], this.branches = const [], this.departments = const [], this.services = const [], this.favorite = false, this.emergencyStatus = 'unknown', this.verifiedAt, this.viewedAt});
  final String id;
  final String name;
  final String? nameMy;
  final String? code;
  final String? type;
  final String? city;
  final String? locality;
  final String? description;
  final Map<String, dynamic>? address;
  final List<Map<String, dynamic>> contacts;
  final List<Map<String, dynamic>> branches;
  final List<Map<String, dynamic>> departments;
  final List<Map<String, dynamic>> services;
  final bool favorite;
  final String emergencyStatus;
  final String? verifiedAt;
  final String? viewedAt;

  factory DirectoryHospital.fromJson(Map<String, dynamic> json) => DirectoryHospital(
    id: json['id']?.toString() ?? '',
    name: json['name']?.toString() ?? 'Published hospital',
    nameMy: json['name_my']?.toString(),
    code: json['code']?.toString(),
    type: json['type']?.toString(),
    city: json['city']?.toString(),
    locality: json['locality']?.toString(),
    description: json['description']?.toString(),
    address: json['address'] is Map ? Map<String, dynamic>.from(json['address'] as Map) : null,
    contacts: _maps(json['contacts']),
    branches: _maps(json['branches']),
    departments: _maps(json['departments']),
    services: _maps(json['services']),
    favorite: json['favorite'] == true,
    emergencyStatus: (json['emergency'] is Map ? (json['emergency'] as Map)['status'] : null)?.toString() ?? 'unknown',
    verifiedAt: json['verified_at']?.toString(),
    viewedAt: json['viewed_at']?.toString(),
  );

  static List<Map<String, dynamic>> _maps(dynamic value) => value is List ? value.whereType<Map>().map((item) => Map<String, dynamic>.from(item)).toList() : <Map<String, dynamic>>[];
}
