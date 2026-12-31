import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/l10n.dart';

void main() {
  final tr = Translations(
    code: 'de',
    current: {'a': 'Hallo :name', 'k': 'Tarih :date saat :datetime'},
    english: {'a': 'Hello :name', 'b': 'English only'},
    turkish: {'a': 'Merhaba :name', 'b': 'x', 'c': 'Sadece Türkçe'},
  );

  test('metin seçili dilden gelir ve parametre yerine konur', () {
    expect(tr.t('a', {'name': 'Eren'}), 'Hallo Eren');
  });

  test('eksik metin önce İngilizceye, sonra Türkçeye düşer', () {
    expect(tr.t('b'), 'English only');
    expect(tr.t('c'), 'Sadece Türkçe');
  });

  test('hiçbir dilde yoksa anahtarın kendisi döner', () {
    expect(tr.t('zzz'), 'zzz');
  });

  test('uzun parametre adı kısa olanı bozmaz (:datetime / :date)', () {
    expect(tr.t('k', {'date': 'D', 'datetime': 'DT'}), 'Tarih D saat DT');
  });

  test('has() yedek dillerdeki anahtarı da bulur', () {
    expect(tr.has('c'), isTrue);
    expect(tr.has('zzz'), isFalse);
  });

  test('bilinmeyen dil kodu Türkçeye çevrilir, 10 dil desteklenir', () {
    expect(resolveLanguage(null), 'tr');
    expect(resolveLanguage('xx'), 'tr');
    expect(resolveLanguage('ar'), 'ar');
    expect(supportedLanguages.length, 10);
  });
}
