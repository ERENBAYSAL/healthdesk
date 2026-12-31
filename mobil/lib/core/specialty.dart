import 'package:flutter/material.dart';

import 'l10n.dart';

const Map<String, String> _images = {
  'Kardiyoloji': 'kardiyoloji',
  'Nöroloji': 'noroloji',
  'Dermatoloji': 'dermatoloji',
  'Ortopedi': 'ortopedi',
  'Göz Hastalıkları': 'goz',
  'Çocuk Sağlığı ve Hastalıkları': 'cocuk',
  'Gastroenteroloji': 'gastro',
  'Göğüs Hastalıkları': 'gogus',
  'Üroloji': 'uroloji',
  'Genel Cerrahi': 'cerrahi',
  'Dahiliye': 'dahiliye',
  'Kulak Burun Boğaz Hastalıkları': 'kbb',
};

/// Bölümün görseli; bilinmeyen bölümde simge.
Widget specialtyImage(String key, {double size = 52}) {
  final name = _images[key];

  return SizedBox(
    width: size,
    height: size,
    child: name == null
        ? const Icon(Icons.local_hospital_outlined)
        : ClipRRect(
            // Görsellerin zemini beyazdır; koyu görünümde yuvarlak köşeli beyaz kutu olarak durur.
            borderRadius: BorderRadius.circular(size * 0.28),
            child: Image.asset('assets/images/spec/spec-$name.webp', excludeFromSemantics: true),
          ),
  );
}

/// Bölümün seçili dildeki adı.
String specialtyName(BuildContext context, String key) {
  if (key.isEmpty) return '';
  final translations = I18n.of(context);
  final full = 'specialties.$key';
  return translations.has(full) ? translations.t(full) : key;
}
