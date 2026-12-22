import 'dart:async';
import 'dart:convert';
import 'dart:io';
import 'dart:math';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:http/http.dart' as http;
import 'models.dart';

class MedicoreApiClient {
  MedicoreApiClient({required this.storage, required this.tokenKey, String? baseUrl}) : baseUrl = (baseUrl ?? _defaultBaseUrl()).replaceFirst(RegExp(r'/+$'), '');
  final FlutterSecureStorage storage;
  final String tokenKey;
  final String baseUrl;

  Future<Map<String, dynamic>> request(String path, {String method = 'GET', Map<String, dynamic>? body, String? idempotencyKey}) async {
    final headers = <String, String>{'Accept': 'application/json', 'Content-Type': 'application/json', 'X-Request-ID': DateTime.now().microsecondsSinceEpoch.toString()};
    final token = await storage.read(key: tokenKey);
    if (token != null && token.isNotEmpty) headers['Authorization'] = 'Bearer $token';
    final tenant = await storage.read(key: 'medicore_tenant_id');
    final hospital = await storage.read(key: 'medicore_hospital_id');
    final branch = await storage.read(key: 'medicore_branch_id');
    if (tenant != null) headers['X-Tenant-ID'] = tenant;
    if (hospital != null) headers['X-Hospital-ID'] = hospital;
    if (branch != null) headers['X-Branch-ID'] = branch;
    if (idempotencyKey != null) headers['Idempotency-Key'] = idempotencyKey;
    final request = http.Request(method, Uri.parse('$baseUrl${path.startsWith('/') ? path : '/$path}'))..headers.addAll(headers);
    if (body != null) request.body = jsonEncode(body);
    final client = http.Client();
    try {
      final response = await client.send(request).timeout(const Duration(seconds: 15));
      final text = await response.stream.bytesToString();
      final decoded = text.isEmpty ? <String, dynamic>{} : jsonDecode(text) as Map<String, dynamic>;
      if (response.statusCode < 200 || response.statusCode >= 300) {
        throw ApiException(decoded['message']?.toString() ?? 'Request failed (${response.statusCode})', response.statusCode, code: decoded['code']?.toString());
      }
      return decoded;
    } on TimeoutException {
      throw ApiException('MEDICORE API did not respond at $baseUrl. Check that Laravel is running and the device can reach this URL.', 0, code: 'NETWORK_UNAVAILABLE');
    } on http.ClientException {
      throw ApiException('MEDICORE API is unreachable at $baseUrl. Check API_BASE_URL and ensure Laravel is running.', 0, code: 'NETWORK_UNAVAILABLE');
    } on SocketException {
      throw ApiException('MEDICORE API is unreachable at $baseUrl. Check API_BASE_URL and ensure Laravel is running.', 0, code: 'NETWORK_UNAVAILABLE');
    } on FormatException {
      throw const ApiException('The MEDICORE API returned an invalid response.', 502, code: 'INVALID_SERVER_RESPONSE');
    } finally {
      client.close();
    }
  }

  Future<Map<String, dynamic>> login(String email, String password) async { final reference = await installationReference(); return request('/mobile/auth/login', method: 'POST', body: {'email': email, 'password': password, 'device_reference': reference, 'platform': Platform.isIOS ? 'ios' : 'android', 'device_name': 'MEDICORE Patient'}); }
  Future<Map<String, dynamic>> register(String name, String email, String password) => request('/mobile/auth/register', method: 'POST', body: {'name': name, 'email': email, 'password': password, 'password_confirmation': password, 'terms_accepted': true, 'privacy_acknowledged': true});
  Future<Map<String, dynamic>> me() => request('/mobile/auth/me');
  Future<Map<String, dynamic>> contexts() => request('/patient/contexts');
  Future<Map<String, dynamic>> hospitalContexts() => request('/patient/hospital-contexts');
  Future<Map<String, dynamic>> profileSummary() => request('/patient/profile/summary');
  Future<Map<String, dynamic>> digitalId() => request('/patient/digital-id');
  Future<Map<String, dynamic>> dashboardPreferences() => request('/patient/dashboard/preferences');
  Future<Map<String, dynamic>> updateDashboardPreferences(Map<String, dynamic> preferences) => request('/patient/dashboard/preferences', method: 'PUT', body: preferences);
  Future<Map<String, dynamic>> notificationCapabilities() => request('/patient/notification-capabilities');
  Future<Map<String, dynamic>> sessions() => request('/mobile/security/sessions');
  Future<void> revokeSession(String id) async { await request('/mobile/security/sessions/$id', method: 'DELETE'); }
  Future<Map<String, dynamic>> identity() => request('/mobile/patient/identity');
  Future<Map<String, dynamic>> createIdentityRequest(String method) => request('/mobile/patient/identity/requests', method: 'POST', body: {'method': method});
  Future<Map<String, dynamic>> directoryHospitals({String? query, int page = 1, int perPage = 20}) => request(_query('/directory/hospitals', {'query': query, 'page': '$page', 'per_page': '$perPage'}));
  Future<Map<String, dynamic>> directoryHospital(String id) => request('/directory/hospitals/$id');
  Future<Map<String, dynamic>> directoryFavorites() => request('/patient/hospitals/favorites');
  Future<Map<String, dynamic>> setHospitalFavorite(String id) => request('/patient/hospitals/favorites/$id', method: 'PUT');
  Future<Map<String, dynamic>> removeHospitalFavorite(String id) => request('/patient/hospitals/favorites/$id', method: 'DELETE');
  Future<Map<String, dynamic>> recentHospitals() => request('/patient/hospitals/recent');
  Future<Map<String, dynamic>> recordRecentHospital(String id) => request('/patient/hospitals/recent', method: 'POST', body: {'hospital_id': id});
  Future<Map<String, dynamic>> clearRecentHospitals() => request('/patient/hospitals/recent', method: 'DELETE');
  Future<String> installationReference() async { var value = await storage.read(key: 'medicore_installation_reference'); if (value == null || value.isEmpty) { final random = Random.secure(); value = List<String>.generate(24, (_) => random.nextInt(16).toRadixString(16)).join(); await storage.write(key: 'medicore_installation_reference', value: value); } return value; }
  Future<void> setContext({required String tenantId, String? hospitalId, String? branchId}) async { await storage.write(key: 'medicore_tenant_id', value: tenantId); if (hospitalId == null) { await storage.delete(key: 'medicore_hospital_id'); } else { await storage.write(key: 'medicore_hospital_id', value: hospitalId); } if (branchId == null) { await storage.delete(key: 'medicore_branch_id'); } else { await storage.write(key: 'medicore_branch_id', value: branchId); } }
  Future<void> logout() async { try { await request('/mobile/auth/logout', method: 'POST'); } finally { await storage.delete(key: tokenKey); await storage.delete(key: 'medicore_tenant_id'); await storage.delete(key: 'medicore_hospital_id'); await storage.delete(key: 'medicore_branch_id'); } }

  String _query(String path, Map<String, String?> parameters) {
    final values = <String, String>{};
    parameters.forEach((key, value) { if (value != null && value.isNotEmpty) values[key] = value; });
    final query = Uri(queryParameters: values).query;
    return query.isEmpty ? path : '$path?$query';
  }

  static String _defaultBaseUrl() {
    const configured = String.fromEnvironment('API_BASE_URL');
    if (configured.isNotEmpty) return configured;
    return Platform.isIOS ? 'http://localhost:8000/api/v1' : 'http://10.0.2.2:8000/api/v1';
  }
}
