import 'package:flutter/foundation.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

import 'api/api_client.dart';
import 'api/models.dart';
import 'config.dart';

/// Who is logged in, and the API client to use. The token lives only in the platform's
/// secure storage (Android Keystore / iOS Keychain), never in plain files.
class Session extends ChangeNotifier {
  Session({FlutterSecureStorage? storage}) : _storage = storage ?? const FlutterSecureStorage();

  final FlutterSecureStorage _storage;
  static const _kToken = 'medixa_token';
  static const _kServer = 'medixa_server';
  static const _kName = 'medixa_user_name';
  static const _kEmail = 'medixa_user_email';

  late ApiClient api;
  String server = AppConfig.defaultServer;
  String? userName;
  String? userEmail;
  bool ready = false;

  bool get loggedIn => api.token != null;

  Future<void> load() async {
    server = await _storage.read(key: _kServer) ?? AppConfig.defaultServer;
    final token = await _storage.read(key: _kToken);
    userName = await _storage.read(key: _kName);
    userEmail = await _storage.read(key: _kEmail);
    _buildClient(token);
    ready = true;
    notifyListeners();
  }

  void _buildClient(String? token) {
    api = ApiClient(server: server, token: token)..onUnauthenticated = _expired;
  }

  Future<void> setServer(String value) async {
    server = AppConfig.normaliseServer(value);
    await _storage.write(key: _kServer, value: server);
    _buildClient(api.token);
    notifyListeners();
  }

  Future<void> loggedInAs(String token, AppUser user) async {
    await _storage.write(key: _kToken, value: token);
    await _storage.write(key: _kName, value: user.name);
    await _storage.write(key: _kEmail, value: user.email);
    userName = user.name;
    userEmail = user.email;
    _buildClient(token);
    notifyListeners();
  }

  Future<void> logout() async {
    await api.logout();
    await _clear();
  }

  void _expired() {
    _clear();
  }

  Future<void> _clear() async {
    await _storage.delete(key: _kToken);
    _buildClient(null);
    notifyListeners();
  }
}
