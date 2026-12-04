/// App-wide settings.
///
/// The server address can be set at build time:
///   flutter run --dart-define=MEDIXA_SERVER=https://your-tunnel.trycloudflare.com
/// and changed on the login screen (Server), where it is saved on the device.
class AppConfig {
  static const String defaultServer = String.fromEnvironment(
    'MEDIXA_SERVER',
    defaultValue: 'https://medixa.example',
  );

  static const String appName = 'Medixa';

  /// Shows one-tap demo accounts (level1-4@yopmail.com) on the login screen. For test builds only:
  ///   flutter build apk --dart-define=MEDIXA_DEMO_LOGINS=true
  /// Leave it off for store builds.
  static const bool demoLogins = bool.fromEnvironment('MEDIXA_DEMO_LOGINS');

  /// Normalises what a user types: adds https:// and drops trailing slashes and /api/v1.
  static String normaliseServer(String input) {
    var s = input.trim();
    if (s.isEmpty) return defaultServer;
    if (!s.startsWith('http://') && !s.startsWith('https://')) s = 'https://$s';
    while (s.endsWith('/')) {
      s = s.substring(0, s.length - 1);
    }
    if (s.endsWith('/api/v1')) s = s.substring(0, s.length - '/api/v1'.length);
    return s;
  }
}
