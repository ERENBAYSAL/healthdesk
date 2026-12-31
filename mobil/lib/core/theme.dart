import 'package:flutter/material.dart';

/// Sitedeki renkler. Açık ve koyu görünüm için ayrı seçilmiştir; ekranlar `context.hd` ile okur.
@immutable
class HdColors extends ThemeExtension<HdColors> {
  const HdColors({
    required this.page,
    required this.card,
    required this.tint,
    required this.line,
    required this.ink,
    required this.soft,
    required this.blue,
    required this.wash,
    required this.green,
    required this.orange,
    required this.red,
  });

  final Color page;
  final Color card;

  /// Kart içindeki ikinci zemin.
  final Color tint;
  final Color line;
  final Color ink;
  final Color soft;

  /// Bağlantı ve seçili öğe.
  final Color blue;

  /// Mavi simgelerin arkasındaki açık zemin.
  final Color wash;
  final Color green;
  final Color orange;
  final Color red;

  static const light = HdColors(
    page: Color(0xFFF4F7FE),
    card: Colors.white,
    tint: Color(0xFFF0F5FC),
    line: Color(0xFFDDE6F3),
    ink: Color(0xFF071B3B),
    soft: Color(0xFF51648A),
    blue: Color(0xFF0A5BE0),
    wash: Color(0xFFE6F0FF),
    green: Color(0xFF047857),
    orange: Color(0xFFB45309),
    red: Color(0xFFB91C1C),
  );

  static const dark = HdColors(
    page: Color(0xFF081223),
    card: Color(0xFF101D33),
    tint: Color(0xFF0A1527),
    line: Color(0xFF22324F),
    ink: Color(0xFFEAF1FC),
    soft: Color(0xFF9FB1D0),
    blue: Color(0xFF8FBCFF),
    wash: Color(0xFF16305C),
    green: Color(0xFF6EE7B7),
    orange: Color(0xFFFDBA74),
    red: Color(0xFFFCA5A5),
  );

  /// Uyarı kutularının zemini: rengin karta karışmış açık tonu.
  Color softOf(Color color) => Color.alphaBlend(color.withValues(alpha: 0.09), card);

  @override
  HdColors copyWith() => this;

  @override
  HdColors lerp(HdColors? other, double t) => other == null || t < 0.5 ? this : other;
}

extension HdTheme on BuildContext {
  HdColors get hd => Theme.of(this).extension<HdColors>() ?? HdColors.light;
}

const Color hdPrimary = Color(0xFF0A5BE0);

/// Ana sayfadaki mavi geçiş.
const LinearGradient hdGradient = LinearGradient(
  begin: Alignment.topLeft,
  end: Alignment.bottomRight,
  colors: [Color(0xFF08298C), Color(0xFF1A63F5), Color(0xFF4FA8FF)],
  stops: [0, 0.62, 1],
);

ThemeData buildTheme([Brightness brightness = Brightness.light]) {
  final dark = brightness == Brightness.dark;
  final hd = dark ? HdColors.dark : HdColors.light;
  final primary = dark ? const Color(0xFF2B76F5) : hdPrimary;

  final scheme = ColorScheme.fromSeed(seedColor: hdPrimary, brightness: brightness).copyWith(
    primary: primary,
    onPrimary: Colors.white,
    surface: hd.card,
    onSurface: hd.ink,
    onSurfaceVariant: hd.soft,
    outline: hd.line,
    outlineVariant: hd.line,
    error: hd.red,
  );

  OutlineInputBorder outline(Color color, [double width = 1]) => OutlineInputBorder(
        borderRadius: BorderRadius.circular(16),
        borderSide: BorderSide(color: color, width: width),
      );

  const button = TextStyle(fontFamily: 'Onest', fontWeight: FontWeight.w700, fontSize: 16);
  final shape = RoundedRectangleBorder(borderRadius: BorderRadius.circular(16));
  final base = ThemeData(useMaterial3: true, colorScheme: scheme, fontFamily: 'Onest');

  return base.copyWith(
    extensions: [hd],
    scaffoldBackgroundColor: hd.page,
    textTheme: base.textTheme.apply(bodyColor: hd.ink, displayColor: hd.ink),
    dividerTheme: DividerThemeData(color: hd.line, space: 1, thickness: 1),
    appBarTheme: AppBarTheme(
      backgroundColor: hd.page,
      foregroundColor: hd.ink,
      elevation: 0,
      scrolledUnderElevation: 0,
      centerTitle: false,
      titleTextStyle: TextStyle(fontFamily: 'Onest', fontSize: 24, fontWeight: FontWeight.w700, letterSpacing: -0.8, color: hd.ink),
    ),
    inputDecorationTheme: InputDecorationTheme(
      filled: true,
      fillColor: dark ? hd.tint : Colors.white,
      labelStyle: TextStyle(color: hd.soft),
      hintStyle: TextStyle(color: hd.soft),
      errorMaxLines: 3,
      contentPadding: const EdgeInsets.symmetric(horizontal: 18, vertical: 17),
      border: outline(hd.line),
      enabledBorder: outline(hd.line),
      focusedBorder: outline(primary, 2),
      errorBorder: outline(hd.red),
      focusedErrorBorder: outline(hd.red, 2),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: FilledButton.styleFrom(
        minimumSize: const Size.fromHeight(54),
        backgroundColor: primary,
        foregroundColor: Colors.white,
        shape: shape,
        textStyle: button,
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: OutlinedButton.styleFrom(
        minimumSize: const Size.fromHeight(54),
        backgroundColor: hd.card,
        foregroundColor: hd.ink,
        side: BorderSide(color: hd.line),
        shape: shape,
        textStyle: button,
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: TextButton.styleFrom(foregroundColor: hd.blue, textStyle: button.copyWith(fontSize: 15)),
    ),
    chipTheme: base.chipTheme.copyWith(
      backgroundColor: hd.card,
      selectedColor: primary,
      side: BorderSide(color: hd.line),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(14)),
      showCheckmark: false,
    ),
    dialogTheme: DialogThemeData(
      backgroundColor: hd.card,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(28)),
      titleTextStyle: TextStyle(fontFamily: 'Onest', fontSize: 21, fontWeight: FontWeight.w700, letterSpacing: -0.5, color: hd.ink),
      contentTextStyle: TextStyle(fontFamily: 'Onest', fontSize: 15, height: 1.45, color: hd.soft),
    ),
    bottomSheetTheme: BottomSheetThemeData(
      backgroundColor: hd.card,
      surfaceTintColor: Colors.transparent,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(30))),
    ),
    snackBarTheme: SnackBarThemeData(
      behavior: SnackBarBehavior.floating,
      backgroundColor: const Color(0xFF0A3AA8),
      contentTextStyle: const TextStyle(fontFamily: 'Onest', color: Colors.white, fontSize: 15),
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
    ),
    switchTheme: SwitchThemeData(
      trackOutlineColor: WidgetStatePropertyAll(hd.line),
      thumbColor: const WidgetStatePropertyAll(Colors.white),
      trackColor: WidgetStateProperty.resolveWith((states) => states.contains(WidgetState.selected) ? primary : (dark ? hd.line : const Color(0xFFB9C6DB))),
    ),
  );
}
