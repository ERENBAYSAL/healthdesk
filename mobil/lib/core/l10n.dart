import 'dart:convert';

import 'package:flutter/services.dart';
import 'package:flutter/widgets.dart';

class AppLanguage {
  const AppLanguage(this.code, this.name, this.flag);

  final String code;
  final String name;
  final String flag;
}

const List<AppLanguage> supportedLanguages = [
  AppLanguage('tr', 'Türkçe', '🇹🇷'),
  AppLanguage('en', 'English', '🇬🇧'),
  AppLanguage('ru', 'Русский', '🇷🇺'),
  AppLanguage('ar', 'العربية', '🇸🇦'),
  AppLanguage('fr', 'Français', '🇫🇷'),
  AppLanguage('de', 'Deutsch', '🇩🇪'),
  AppLanguage('es', 'Español', '🇪🇸'),
  AppLanguage('it', 'Italiano', '🇮🇹'),
  AppLanguage('zh', '中文', '🇨🇳'),
  AppLanguage('ja', '日本語', '🇯🇵'),
];

String resolveLanguage(String? code) {
  for (final language in supportedLanguages) {
    if (language.code == code) return language.code;
  }
  return 'tr';
}

/// Flat key -> text maps exported from the Laravel translations (see `php artisan mobile:export-lang`).
/// A missing key falls back to English, then Turkish, then the key itself.
class Translations {
  Translations({
    required this.code,
    required Map<String, String> current,
    Map<String, String> english = const {},
    Map<String, String> turkish = const {},
  })  : _current = current,
        _english = english,
        _turkish = turkish;

  final String code;
  final Map<String, String> _current;
  final Map<String, String> _english;
  final Map<String, String> _turkish;

  bool has(String key) => _current.containsKey(key) || _english.containsKey(key) || _turkish.containsKey(key);

  String t(String key, [Map<String, Object?> params = const {}]) {
    var text = _current[key] ?? _english[key] ?? _turkish[key] ?? key;
    if (params.isEmpty) return text;

    // Longer names first so that ":datetime" is not clobbered by ":date".
    final names = params.keys.toList()..sort((a, b) => b.length.compareTo(a.length));
    for (final name in names) {
      text = text.replaceAll(':$name', '${params[name]}');
    }
    return text;
  }

  static Future<Translations> load(String code, {AssetBundle? bundle}) async {
    final assets = bundle ?? rootBundle;

    Future<Map<String, String>> read(String language) async {
      final raw = await assets.loadString('assets/l10n/$language.json');
      final decoded = jsonDecode(raw) as Map<String, dynamic>;
      return decoded.map((key, value) => MapEntry(key, '$value'));
    }

    final current = await read(code);
    final english = code == 'en' ? current : await read('en');
    final turkish = code == 'tr' ? current : await read('tr');

    return Translations(code: code, current: current, english: english, turkish: turkish);
  }
}

class I18n extends InheritedWidget {
  const I18n({super.key, required this.translations, required super.child});

  final Translations translations;

  static Translations of(BuildContext context) {
    final scope = context.dependOnInheritedWidgetOfExactType<I18n>();
    assert(scope != null, 'No I18n found above this widget');
    return scope!.translations;
  }

  @override
  bool updateShouldNotify(I18n oldWidget) => oldWidget.translations != translations;
}

extension TranslateContext on BuildContext {
  String t(String key, [Map<String, Object?> params = const {}]) => I18n.of(this).t(key, params);
}
