import 'dart:convert';

import 'package:http/http.dart' as http;

/// Lightweight client for ColisTrak `/api/v1/comm.php` and `/api/v1/auth.php`.
class UccApiClient {
  UccApiClient({
    required this.baseUrl,
    this.accessToken,
    this.locale = 'fr',
    http.Client? httpClient,
  }) : _http = httpClient ?? http.Client();

  final String baseUrl;
  String? accessToken;
  final String locale;
  final http.Client _http;

  Map<String, String> get _headers => {
        if (accessToken != null) 'Authorization': 'Bearer $accessToken',
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        'Accept-Language': locale,
        'X-Client-Platform': 'flutter',
        'X-Client-Version': '1.0.0',
      };

  Uri _commUri(String action, [Map<String, String>? params]) {
    final q = {'action': action, if (params != null) ...params};
    return Uri.parse('$baseUrl/api/v1/comm.php').replace(queryParameters: q);
  }

  Uri _authUri([Map<String, String>? params]) {
    return Uri.parse('$baseUrl/api/v1/auth.php').replace(queryParameters: params);
  }

  Future<Map<String, dynamic>> login(String email, String password) async {
    final res = await _http.post(
      _authUri(),
      headers: _headers,
      body: jsonEncode({'email': email, 'password': password}),
    );
    final data = jsonDecode(res.body) as Map<String, dynamic>;
    if (data['success'] == true) {
      final tokens = data['data']?['tokens'] as Map<String, dynamic>?;
      accessToken = tokens?['access_token'] as String?;
    }
    return data;
  }

  Future<Map<String, dynamic>> mobileBootstrap() async {
    final res = await _http.get(_commUri('mobile_bootstrap'), headers: _headers);
    return jsonDecode(res.body) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> threads() async {
    final res = await _http.get(_commUri('threads'), headers: _headers);
    return jsonDecode(res.body) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> messages(int threadId, {int? afterId}) async {
    final res = await _http.get(
      _commUri('messages', {
        'thread_id': '$threadId',
        if (afterId != null) 'after_id': '$afterId',
      }),
      headers: _headers,
    );
    return jsonDecode(res.body) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> sendMessage(int threadId, String body) async {
    final res = await _http.post(
      _commUri('messages'),
      headers: _headers,
      body: jsonEncode({'thread_id': threadId, 'body': body}),
    );
    return jsonDecode(res.body) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> initiateCall(int calleeId, {String callType = 'audio'}) async {
    final res = await _http.post(
      _commUri('call_initiate'),
      headers: _headers,
      body: jsonEncode({'callee_id': calleeId, 'call_type': callType}),
    );
    return jsonDecode(res.body) as Map<String, dynamic>;
  }

  Future<Map<String, dynamic>> registerPush(String token, {String platform = 'fcm'}) async {
    final res = await _http.post(
      _commUri('push_register'),
      headers: _headers,
      body: jsonEncode({'token': token, 'platform': platform}),
    );
    return jsonDecode(res.body) as Map<String, dynamic>;
  }

  void dispose() => _http.close();
}
