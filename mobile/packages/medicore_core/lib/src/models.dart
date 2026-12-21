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
