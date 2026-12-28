import 'package:material_ui/material_ui.dart';

/// The hotel's colours: ink black, brass and warm paper.
abstract final class Brand {
  static const ink = Color(0xFF141616);
  static const inkSoft = Color(0xFF232626);
  static const brass = Color(0xFFB8924F);
  static const brassLight = Color(0xFFD9BD84);
  static const paper = Color(0xFFF7F5F0);
}

/// Colours with a meaning: waiting, working, on the way, done, problem.
class Tones extends ThemeExtension<Tones> {
  const Tones({required this.wait, required this.work, required this.way, required this.good, required this.bad, required this.quiet});
  final Color wait, work, way, good, bad, quiet;

  static const light = Tones(
      wait: Color(0xFF8A5A00), work: Color(0xFF1558B0), way: Color(0xFF6D3BBF), good: Color(0xFF1A6E35), bad: Color(0xFFB42318), quiet: Color(0xFF5C6163));
  static const dark = Tones(
      wait: Color(0xFFF0C067), work: Color(0xFF8DBBFF), way: Color(0xFFC9ABFF), good: Color(0xFF7BD699), bad: Color(0xFFFF9C91), quiet: Color(0xFFAEB3B4));

  @override
  Tones copyWith() => this;
  @override
  Tones lerp(Tones? other, double t) => t < .5 || other == null ? this : other;
}

extension ThemeX on BuildContext {
  ColorScheme get colors => Theme.of(this).colorScheme;
  TextTheme get text => Theme.of(this).textTheme;
  Tones get tones => Theme.of(this).extension<Tones>()!;
  bool get isDark => Theme.of(this).brightness == Brightness.dark;
}

ThemeData buildTheme(Brightness brightness) {
  final dark = brightness == Brightness.dark;
  final scheme = ColorScheme.fromSeed(seedColor: Brand.brass, brightness: brightness).copyWith(
    primary: dark ? Brand.brassLight : Brand.ink,
    onPrimary: dark ? Brand.ink : Brand.paper,
    secondary: Brand.brass,
    onSecondary: Brand.ink,
    surface: dark ? const Color(0xFF1C1F1F) : Colors.white,
    onSurface: dark ? const Color(0xFFF1EDE4) : const Color(0xFF1D1F1F),
    onSurfaceVariant: dark ? const Color(0xFFADB1B0) : const Color(0xFF5F6465),
    outline: dark ? const Color(0xFF4B4F4F) : const Color(0xFFCFC8BA),
    outlineVariant: dark ? const Color(0xFF303434) : const Color(0xFFE7E2D7),
    surfaceContainerHighest: dark ? const Color(0xFF2A2E2E) : const Color(0xFFF1EDE4),
    error: dark ? Tones.dark.bad : Tones.light.bad,
  );
  final background = dark ? const Color(0xFF101212) : Brand.paper;

  TextStyle t(double size, FontWeight weight, {double height = 1.4}) =>
      TextStyle(fontFamily: 'Tajawal', fontSize: size, fontWeight: weight, height: height, color: scheme.onSurface);
  final text = TextTheme(
    displaySmall: t(30, FontWeight.w800, height: 1.2),
    headlineSmall: t(24, FontWeight.w800, height: 1.25),
    titleLarge: t(20, FontWeight.w800, height: 1.3),
    titleMedium: t(17, FontWeight.w700),
    titleSmall: t(15, FontWeight.w700),
    bodyLarge: t(16, FontWeight.w500, height: 1.5),
    bodyMedium: t(15, FontWeight.w500, height: 1.5),
    bodySmall: t(13.5, FontWeight.w500, height: 1.45).copyWith(color: scheme.onSurfaceVariant),
    labelLarge: t(15.5, FontWeight.w700, height: 1.2),
    labelMedium: t(13, FontWeight.w700, height: 1.2),
    labelSmall: t(12, FontWeight.w700, height: 1.2),
  );

  final radius = BorderRadius.circular(14);
  OutlineInputBorder border(Color c, [double w = 1]) => OutlineInputBorder(borderRadius: radius, borderSide: BorderSide(color: c, width: w));
  const buttonSize = Size(64, 50);
  final buttonShape = RoundedRectangleBorder(borderRadius: radius);

  return ThemeData(
    useMaterial3: true,
    brightness: brightness,
    colorScheme: scheme,
    fontFamily: 'Tajawal',
    textTheme: text,
    scaffoldBackgroundColor: background,
    extensions: [dark ? Tones.dark : Tones.light],
    appBarTheme: AppBarTheme(
      backgroundColor: Brand.ink,
      foregroundColor: Colors.white,
      elevation: 0,
      scrolledUnderElevation: 0,
      centerTitle: false,
      titleTextStyle: t(20, FontWeight.w800).copyWith(color: Colors.white),
    ),
    navigationBarTheme: NavigationBarThemeData(
      backgroundColor: scheme.surface,
      surfaceTintColor: Colors.transparent,
      indicatorColor: Brand.brass.withValues(alpha: dark ? .3 : .22),
      height: 68,
      labelTextStyle: WidgetStateProperty.resolveWith((s) => t(12.5, s.contains(WidgetState.selected) ? FontWeight.w800 : FontWeight.w500, height: 1.2)
          .copyWith(color: s.contains(WidgetState.selected) ? scheme.onSurface : scheme.onSurfaceVariant)),
      iconTheme: WidgetStateProperty.resolveWith((s) => IconThemeData(size: 25, color: s.contains(WidgetState.selected) ? scheme.onSurface : scheme.onSurfaceVariant)),
    ),
    filledButtonTheme: FilledButtonThemeData(style: FilledButton.styleFrom(minimumSize: buttonSize, shape: buttonShape, textStyle: text.labelLarge)),
    outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(minimumSize: buttonSize, shape: buttonShape, textStyle: text.labelLarge, foregroundColor: scheme.onSurface, side: BorderSide(color: scheme.outline))),
    textButtonTheme: TextButtonThemeData(style: TextButton.styleFrom(minimumSize: const Size(48, 48), textStyle: text.labelLarge, foregroundColor: scheme.onSurface)),
    inputDecorationTheme: InputDecorationThemeData(
      filled: true,
      fillColor: scheme.surface,
      contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 15),
      border: border(scheme.outline),
      enabledBorder: border(scheme.outline),
      focusedBorder: border(Brand.brass, 2),
      errorBorder: border(scheme.error),
      focusedErrorBorder: border(scheme.error, 2),
      hintStyle: text.bodyMedium!.copyWith(color: scheme.onSurfaceVariant),
      labelStyle: text.bodyMedium!.copyWith(color: scheme.onSurfaceVariant),
    ),
    bottomSheetTheme: BottomSheetThemeData(
      backgroundColor: background,
      surfaceTintColor: Colors.transparent,
      showDragHandle: true,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(24))),
    ),
    snackBarTheme: SnackBarThemeData(
      behavior: SnackBarBehavior.floating,
      shape: buttonShape,
      backgroundColor: dark ? const Color(0xFF353A3A) : Brand.ink,
      contentTextStyle: t(15, FontWeight.w700).copyWith(color: Colors.white),
    ),
    dividerTheme: DividerThemeData(color: scheme.outlineVariant, space: 1),
    progressIndicatorTheme: const ProgressIndicatorThemeData(color: Brand.brass),
  );
}
