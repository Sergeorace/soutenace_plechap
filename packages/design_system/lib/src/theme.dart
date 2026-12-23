import 'package:material_ui/material_ui.dart';

/// Palette Pléchap (charte §13.1).
abstract final class PlechapColors {
  static const Color orange = Color(0xFFE8590C);
  static const Color orangeLight = Color(0xFFFF8A3D);
  static const Color orangePale = Color(0xFFFFE8D6);
  static const Color black = Color(0xFF111111);
  static const Color white = Color(0xFFFFFFFF);
  static const Color cream = Color(0xFFFFF4EC);
  static const Color success = Color(0xFF1E9E5A);
  static const Color warning = Color(0xFFF5B700);
  static const Color danger = Color(0xFFD64545);
  static const Color info = Color(0xFF2F6FED);
  static const Color muted = Color(0xFF6E6E6E);
  static const Color star = Color(0xFFF5B700);
}

/// Espacements Pléchap (échelle en pixels logiques).
abstract final class PlechapSpacing {
  static const double xs = 4;
  static const double sm = 8;
  static const double md = 16;
  static const double lg = 24;
  static const double xl = 32;
  static const double xxl = 48;
}

/// Rayons de bordure Pléchap.
abstract final class PlechapRadius {
  static const double sm = 8;
  static const double md = 12;
  static const double lg = 16;
  static const double xl = 24;
  static const double full = 999;
}

/// Thèmes clair et sombre Material 3 de Pléchap.
abstract final class PlechapTheme {
  static ThemeData light() => _base(Brightness.light);

  static ThemeData dark() => _base(Brightness.dark);

  static ThemeData _base(Brightness brightness) {
    final isDark = brightness == Brightness.dark;
    final scheme = ColorScheme.fromSeed(
      seedColor: PlechapColors.orange,
      brightness: brightness,
      primary: PlechapColors.orange,
      onPrimary: PlechapColors.white,
      secondary: PlechapColors.orangeLight,
      surface: isDark ? const Color(0xFF1A1A1A) : PlechapColors.white,
      onSurface: isDark ? PlechapColors.white : PlechapColors.black,
    );

    return ThemeData(
      useMaterial3: true,
      colorScheme: scheme,
      scaffoldBackgroundColor: isDark ? const Color(0xFF141414) : PlechapColors.cream,
      fontFamily: 'Fira Sans',
      textTheme: _textTheme(isDark),
      appBarTheme: AppBarTheme(
        backgroundColor: isDark ? const Color(0xFF1A1A1A) : PlechapColors.white,
        foregroundColor: isDark ? PlechapColors.white : PlechapColors.black,
        elevation: 0,
        centerTitle: true,
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: PlechapColors.orange,
          foregroundColor: PlechapColors.white,
          minimumSize: const Size.fromHeight(52),
          textStyle: const TextStyle(fontFamily: 'Poppins', fontWeight: FontWeight.w600),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: isDark ? const Color(0xFF242424) : PlechapColors.white,
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)),
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
      ),
    );
  }

  static TextTheme _textTheme(bool isDark) {
    final base = isDark ? Brightness.dark : Brightness.light;
    return TextTheme(
      displaySmall: TextStyle(fontFamily: 'Poppins', fontWeight: FontWeight.w700, color: base == Brightness.dark ? PlechapColors.white : PlechapColors.black),
      headlineMedium: TextStyle(fontFamily: 'Poppins', fontWeight: FontWeight.w700, color: base == Brightness.dark ? PlechapColors.white : PlechapColors.black),
      titleLarge: TextStyle(fontFamily: 'Poppins', fontWeight: FontWeight.w600, color: base == Brightness.dark ? PlechapColors.white : PlechapColors.black),
      bodyLarge: TextStyle(fontFamily: 'Fira Sans', color: base == Brightness.dark ? PlechapColors.white : PlechapColors.black),
      bodyMedium: TextStyle(fontFamily: 'Fira Sans', color: base == Brightness.dark ? PlechapColors.white : PlechapColors.black),
    );
  }
}
