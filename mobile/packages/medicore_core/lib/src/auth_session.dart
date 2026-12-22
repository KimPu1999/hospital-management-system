import 'package:flutter/foundation.dart';
import 'api_client.dart';

class AuthSession extends ChangeNotifier {
  AuthSession(this.client);
  final MedicoreApiClient client;
  bool loading = false;
  Map<String, dynamic>? user;
  String? error;
  String? errorCode;
  MobileAuthState state = MobileAuthState.initializing;
  bool get signedIn => user != null;

  Future<void> restore() async {
    if (loading) return;
    loading = true; state = MobileAuthState.initializing; notifyListeners();
    final token = await client.storage.read(key: client.tokenKey);
    if (token == null || token.isEmpty) { user = null; state = MobileAuthState.unauthenticated; loading = false; notifyListeners(); return; }
    try {
      user = (await client.me())['data']?['user'] as Map<String, dynamic>?;
      state = user == null ? MobileAuthState.unauthenticated : MobileAuthState.authorized;
    } catch (exception) {
      await client.storage.delete(key: client.tokenKey);
      user = null;
      _setFailure(exception);
    } finally { loading = false; notifyListeners(); }
  }

  Future<bool> login(String email, String password) async {
    loading = true; error = null; errorCode = null; state = MobileAuthState.initializing; notifyListeners();
    try { final result = await client.login(email, password); final token = result['data']?['token']?.toString(); if (token == null || token.isEmpty) throw const ApiException('Authentication token was not returned.', 502, code: 'TOKEN_MISSING'); await client.storage.write(key: client.tokenKey, value: token); user = result['data']?['user'] as Map<String, dynamic>?; final contexts = result['data']?['contexts']; if (contexts is List && contexts.isNotEmpty && contexts.first is Map) { final tenant = (contexts.first as Map)['tenant_id']?.toString(); if (tenant != null && tenant.isNotEmpty) await client.setContext(tenantId: tenant); } state = MobileAuthState.authorized; return true; } catch (exception) { _setFailure(exception); return false; } finally { loading = false; notifyListeners(); }
  }

  Future<bool> register(String name, String email, String password) async { loading = true; error = null; errorCode = null; notifyListeners(); try { await client.register(name, email, password); return true; } catch (exception) { _setFailure(exception); return false; } finally { loading = false; notifyListeners(); } }

  Future<void> logout() async { try { await client.logout(); } finally { user = null; notifyListeners(); } }

  void _setFailure(Object exception) {
    errorCode = exception is ApiException ? exception.code : null;
    error = switch (errorCode) {
      'INVALID_CREDENTIALS' => 'This app requires an active patient portal account with a verified patient link. Staff or platform accounts cannot sign in here.',
      'MFA_REQUIRED' => 'Additional verification is required before this mobile session can be created.',
      'VERIFICATION_REQUIRED' => 'Complete email/contact verification before signing in.',
      'NETWORK_UNAVAILABLE' => exception.toString(),
      _ => exception.toString(),
    };
    switch (errorCode) {
      case 'MFA_REQUIRED': state = MobileAuthState.mfaRequired; break;
      case 'SESSION_REVOKED': state = MobileAuthState.sessionRevoked; break;
      case 'SESSION_EXPIRED': state = MobileAuthState.sessionExpired; break;
      case 'ACCOUNT_SUSPENDED': state = MobileAuthState.accountSuspended; break;
      case 'VERIFICATION_REQUIRED': state = MobileAuthState.contactVerificationRequired; break;
      case 'NETWORK_UNAVAILABLE': state = MobileAuthState.networkUnavailable; break;
      default: state = MobileAuthState.unauthenticated;
    }
  }
}
