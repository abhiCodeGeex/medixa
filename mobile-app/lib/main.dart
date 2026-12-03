import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';

import 'config.dart';
import 'screens/home_screen.dart';
import 'screens/login_screen.dart';
import 'session.dart';
import 'theme.dart';

Future<void> main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await SystemChrome.setPreferredOrientations([DeviceOrientation.portraitUp]);
  final session = Session();
  await session.load();
  runApp(MedixaApp(session: session));
}

class MedixaApp extends StatelessWidget {
  const MedixaApp({super.key, required this.session});

  final Session session;

  @override
  Widget build(BuildContext context) {
    return ListenableBuilder(
      listenable: session,
      builder: (context, _) => MaterialApp(
        title: AppConfig.appName,
        debugShowCheckedModeBanner: false,
        theme: buildTheme(),
        // Logged in: home with People / Scan / Alerts / Account. Otherwise the login screen.
        home: session.loggedIn ? HomeScreen(session: session) : LoginScreen(session: session),
      ),
    );
  }
}
