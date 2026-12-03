import 'dart:async';
import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;

import 'models.dart';

/// Error from the Medixa API. [code] is the API's "error" value when it sends one
/// (invalid_credentials, two_factor_required, email_unverified, two_factor_setup_required,
/// no_access, unknown_id, id_inactive, too_many_attempts), or "network" / "unauthenticated".
class ApiException implements Exception {
  ApiException(this.status, this.code, this.message, {this.fieldErrors = const {}});

  final int status;
  final String code;
  final String message;
  final Map<String, List<String>> fieldErrors;

  bool get isUnauthenticated => status == 401;

  @override
  String toString() => message;
}

/// Thin client for https://<server>/api/v1 (see docs/api.md in the Medixa project).
class ApiClient {
  ApiClient({required this.server, this.token, http.Client? httpClient}) : _http = httpClient ?? http.Client();

  final String server;
  String? token;
  final http.Client _http;

  /// Called when the server says the token is no longer valid (401), so the app can log out.
  void Function()? onUnauthenticated;

  Uri _uri(String path, [Map<String, String>? query]) =>
      Uri.parse('$server/api/v1$path').replace(queryParameters: (query == null || query.isEmpty) ? null : query);

  Map<String, String> get headers => {
        'Accept': 'application/json',
        'Content-Type': 'application/json',
        if (token != null) 'Authorization': 'Bearer $token',
      };

  Future<Map<String, dynamic>> _send(String method, String path, {Map<String, String>? query, Object? body}) async {
    http.Response res;
    try {
      final req = http.Request(method, _uri(path, query))..headers.addAll(headers);
      if (body != null) req.body = jsonEncode(body);
      // Generous limit: phones on slow networks (and emulators) can take a while for the first secure connection.
      res = await http.Response.fromStream(await _http.send(req).timeout(const Duration(seconds: 60)));
    } on TimeoutException {
      throw ApiException(0, 'timeout', 'The Medixa server did not answer in time. Try again.');
    } on SocketException {
      throw ApiException(0, 'network', 'Cannot reach the Medixa server. Check your internet connection and the server address.');
    } on HandshakeException {
      throw ApiException(0, 'network', 'Secure connection to the Medixa server failed. Check the server address.');
    } on Exception catch (e) {
      throw ApiException(0, 'network', 'Cannot reach the Medixa server ($e).');
    }

    Map<String, dynamic> json = {};
    if (res.body.isNotEmpty) {
      try {
        final decoded = jsonDecode(res.body);
        if (decoded is Map<String, dynamic>) json = decoded;
      } on FormatException {
        // Not JSON (e.g. a proxy error page).
      }
    }

    if (res.statusCode >= 200 && res.statusCode < 300) return json;

    if (res.statusCode == 401) {
      onUnauthenticated?.call();
      throw ApiException(401, 'unauthenticated', 'Your session has ended. Please log in again.');
    }

    final fieldErrors = <String, List<String>>{};
    final errors = json['errors'];
    if (errors is Map) {
      errors.forEach((k, v) => fieldErrors['$k'] = (v as List).map((e) => '$e').toList());
    }
    final message = (json['message'] as String?) ??
        (fieldErrors.isNotEmpty ? fieldErrors.values.first.first : 'Something went wrong (${res.statusCode}).');
    final code = (json['error'] as String?) ?? (res.statusCode == 429 ? 'too_many_attempts' : 'http_${res.statusCode}');
    throw ApiException(res.statusCode, code, message, fieldErrors: fieldErrors);
  }

  // ---- Auth ----

  /// Returns the new token. Throws ApiException(code: two_factor_required) when a code is needed.
  Future<LoginResult> login({required String email, required String password, required String deviceName, String? code}) async {
    final json = await _send('POST', '/auth/token', body: {
      'email': email,
      'password': password,
      'device_name': deviceName,
      if (code != null && code.isNotEmpty) (code.length > 8 ? 'recovery_code' : 'code'): code,
    });
    return LoginResult(token: json['token'] as String, user: AppUser.fromJson(json['user'] as Map<String, dynamic>));
  }

  Future<void> logout() async {
    try {
      await _send('POST', '/auth/logout');
    } on ApiException {
      // Token already gone: nothing to do.
    }
  }

  Future<MeInfo> me() async => MeInfo.fromJson(await _send('GET', '/me'));

  // ---- Participants ----

  Future<List<ParticipantSummary>> participants({String? query}) async {
    final json = await _send('GET', '/participants', query: {
      if (query != null && query.trim().isNotEmpty) 'q': query.trim(),
      'per_page': '100',
    });
    return (json['data'] as List).map((e) => ParticipantSummary.fromJson(e as Map<String, dynamic>)).toList();
  }

  Future<ParticipantDetail> participant(int id) async {
    final json = await _send('GET', '/participants/$id');
    return ParticipantDetail.fromJson(json['data'] as Map<String, dynamic>);
  }

  /// Resolves a scanned QR code / NFC tag (short link, scan link or bare token) to a participant.
  Future<ScanResult> scan(String value, {String? source}) async {
    final v = value.trim();
    final json = await _send('POST', '/scan', body: {
      if (v.startsWith('http') || v.contains('/')) 'url': v else 'token': v,
      if (source != null) 'source': source,
    });
    return ScanResult(
      participantId: json['participant_id'] as int,
      source: json['source'] as String? ?? 'qr',
      participant: ParticipantSummary.fromJson(json['participant'] as Map<String, dynamic>),
    );
  }

  // ---- Care notes ----

  Future<CareNotesPage> careNotes(int participantId, {int page = 1}) async {
    final json = await _send('GET', '/participants/$participantId/care-notes', query: {'page': '$page'});
    return CareNotesPage.fromJson(json);
  }

  Future<CareNote> addCareNote(int participantId, {required String category, required String body}) async {
    final json = await _send('POST', '/participants/$participantId/care-notes', body: {'category': category, 'body': body});
    return CareNote.fromJson(json['data'] as Map<String, dynamic>);
  }

  // ---- Alerts ----

  Future<AlertsPage> alerts({bool unreadOnly = false}) async {
    final json = await _send('GET', '/alerts', query: {if (unreadOnly) 'unread': '1'});
    return AlertsPage.fromJson(json);
  }

  Future<void> markAlertRead(String id) => _send('POST', '/alerts/$id/read');

  Future<void> markAllAlertsRead() => _send('POST', '/alerts/read-all');

  /// Absolute URL for a participant photo; load it with [headers] (it needs the Bearer token).
  String? photoUrl(String? url) => url;
}

class LoginResult {
  LoginResult({required this.token, required this.user});
  final String token;
  final AppUser user;
}

class ScanResult {
  ScanResult({required this.participantId, required this.source, required this.participant});
  final int participantId;
  final String source;
  final ParticipantSummary participant;
}
