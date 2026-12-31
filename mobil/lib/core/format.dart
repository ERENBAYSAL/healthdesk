import 'package:flutter/widgets.dart';
import 'package:intl/intl.dart';

String _two(int n) => n.toString().padLeft(2, '0');

String _plainDate(DateTime d) => '${d.year}-${_two(d.month)}-${_two(d.day)}';

String _localeName(BuildContext context) => Localizations.localeOf(context).toString();

/// Seçili dilde tarih; değer yoksa tire.
String formatDate(BuildContext context, DateTime? value) {
  if (value == null) return '—';

  try {
    return DateFormat.yMMMd(_localeName(context)).format(value);
  } catch (_) {
    return _plainDate(value);
  }
}

/// Seçili dilde tarih ve saat; değer yoksa tire.
String formatDateTime(BuildContext context, DateTime? value) {
  if (value == null) return '—';

  try {
    return DateFormat.yMMMd(_localeName(context)).add_Hm().format(value);
  } catch (_) {
    return '${_plainDate(value)} ${_two(value.hour)}:${_two(value.minute)}';
  }
}

/// Seçili dilin sayı kuralıyla Türk lirası tutarı.
String formatMoney(BuildContext context, double value) {
  try {
    return NumberFormat.currency(locale: _localeName(context), symbol: '₺', decimalDigits: 2).format(value);
  } catch (_) {
    return '₺${value.toStringAsFixed(2)}';
  }
}

String _pattern(BuildContext context, DateTime value, DateFormat Function(String locale) format) {
  try {
    return format(_localeName(context)).format(value);
  } catch (_) {
    return _plainDate(value);
  }
}

/// "4 Ocak Pazartesi"
String formatLongDay(BuildContext context, DateTime value) => _pattern(context, value, DateFormat.MMMMEEEEd);

/// "Pzt"
String formatWeekday(BuildContext context, DateTime value) => _pattern(context, value, DateFormat.E);

/// "Oca"
String formatMonth(BuildContext context, DateTime value) => _pattern(context, value, DateFormat.MMM);

String formatTime(DateTime value) => '${_two(value.hour)}:${_two(value.minute)}';

/// Sunucuya giden tarih: yyyy-MM-dd
String isoDate(DateTime value) => _plainDate(value);

/// Bugünden kaç gün sonra (saatler dikkate alınmaz).
int daysUntil(DateTime value) {
  final now = DateTime.now();
  return DateTime.utc(value.year, value.month, value.day).difference(DateTime.utc(now.year, now.month, now.day)).inDays;
}
