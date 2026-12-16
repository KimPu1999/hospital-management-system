import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'api_client.dart';
import 'models.dart';

class AuthSession extends ChangeNotifier {
  AuthSession(this.client);
  final MedicoreApiClient client;
  bool loading = false;
  Map<String, dynamic>? user;
  String? error;
  bool get signedIn => user != null;

  Future<void> restore() async {
    loading = true; notifyListeners();
    try { user = (await client.me())['data']?['user'] as Map<String, dynamic>?; } catch (_) { await client.storage.delete(key: client.tokenKey); user = null; } finally { loading = false; notifyListeners(); }
  }

  Future<bool> login(String email, String password) async {
    loading = true; error = null; notifyListeners();
    try { final result = await client.login(email, password); final token = result['data']?['token']?.toString(); if (token == null || token.isEmpty) throw const ApiException('Authentication token was not returned.', 502, code: 'TOKEN_MISSING'); await client.storage.write(key: client.tokenKey, value: token); user = result['data']?['user'] as Map<String, dynamic>?; return true; } catch (exception) { error = exception.toString(); return false; } finally { loading = false; notifyListeners(); }
  }

  Future<void> logout() async { await client.logout(); user = null; notifyListeners(); }
}
