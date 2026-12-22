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
