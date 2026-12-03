import 'package:material_ui/material_ui.dart';

/// Medixa brand colours (same as the website).
class MxColors {
  static const blue = Color(0xFF0B52CC);
  static const blueDark = Color(0xFF0A44A8);
  static const teal = Color(0xFF19B7DA);
  static const navy = Color(0xFF102C3F);
  static const sidebar = Color(0xFF1A3D53);
  static const bg = Color(0xFFF5F9FC);
  static const soft = Color(0xFFE6F3FA);
  static const line = Color(0xFFD9E6EF);
  static const muted = Color(0xFF5F7383);
  static const warn = Color(0xFFB7791F);
  static const danger = Color(0xFFC53030);
}

ThemeData buildTheme() {
  final scheme = ColorScheme.fromSeed(
    seedColor: MxColors.blue,
    primary: MxColors.blue,
    secondary: MxColors.teal,
    surface: Colors.white,
    error: MxColors.danger,
  );

  final inputBorder = OutlineInputBorder(
    borderRadius: BorderRadius.circular(12),
    borderSide: const BorderSide(color: Color(0xFFC9D8E3)),
  );

  return ThemeData(
    useMaterial3: true,
    colorScheme: scheme,
    scaffoldBackgroundColor: MxColors.bg,
    appBarTheme: const AppBarTheme(
      backgroundColor: Colors.white,
      foregroundColor: MxColors.navy,
      elevation: 0,
      scrolledUnderElevation: 1,
      centerTitle: false,
      titleTextStyle: TextStyle(color: MxColors.navy, fontSize: 20, fontWeight: FontWeight.w700),
    ),
    cardTheme: CardThemeData(
      color: Colors.white,
      elevation: 0,
      margin: EdgeInsets.zero,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: const BorderSide(color: MxColors.line),
      ),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: Colors.white,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 14),
      border: inputBorder,
      enabledBorder: inputBorder,
      focusedBorder: inputBorder.copyWith(borderSide: const BorderSide(color: MxColors.blue, width: 2)),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        backgroundColor: MxColors.blue,
        minimumSize: const Size(64, 50),
        shape: const StadiumBorder(),
        textStyle: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        foregroundColor: MxColors.blue,
        minimumSize: const Size(64, 46),
        shape: const StadiumBorder(),
        side: const BorderSide(color: MxColors.line),
      ),
    ),
    navigationBarTheme: const NavigationBarThemeData(
      backgroundColor: Colors.white,
      indicatorColor: MxColors.soft,
    ),
  );
}
