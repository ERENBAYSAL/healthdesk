import 'package:flutter/material.dart';

import '../../core/l10n.dart';
import '../../core/theme.dart';
import '../../widgets/language_button.dart';

/// Giriş, kayıt ve şifre ekranlarının ortak düzeni: üstte mavi alan, altında form.
class AuthScaffold extends StatelessWidget {
  const AuthScaffold({super.key, required this.title, required this.subtitle, required this.children, this.doctors = false});

  final String title;
  final String subtitle;
  final List<Widget> children;

  /// Üst alanda doktor fotoğrafları görünsün mü.
  final bool doctors;

  @override
  Widget build(BuildContext context) {
    final top = MediaQuery.paddingOf(context).top;

    return Scaffold(
      body: Column(
        children: [
          Expanded(
            child: ListView(
              padding: EdgeInsets.zero,
              children: [
                Container(
                  height: top + (doctors ? 268 : 104),
                  decoration: const BoxDecoration(gradient: hdGradient, borderRadius: BorderRadius.vertical(bottom: Radius.circular(34))),
                  clipBehavior: Clip.antiAlias,
                  child: Stack(
                    children: [
                      if (doctors)
                        Positioned(top: top + 62, left: 0, right: 0, bottom: 0, child: const DoctorTrio()),
                      PositionedDirectional(
                        top: top + 14,
                        start: 24,
                        end: 12,
                        child: const Row(
                          children: [
                            Expanded(
                              child: Text('HealthDesk', style: TextStyle(color: Colors.white, fontSize: 25, fontWeight: FontWeight.w700, letterSpacing: -1.1)),
                            ),
                            LanguageButton(light: true),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                Center(
                  child: ConstrainedBox(
                    constraints: const BoxConstraints(maxWidth: 480),
                    child: Padding(
                      padding: const EdgeInsets.fromLTRB(24, 28, 24, 28),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.stretch,
                        children: [
                          Text(title, style: const TextStyle(fontSize: 31, fontWeight: FontWeight.w700, letterSpacing: -1.3, height: 1.15)),
                          const SizedBox(height: 6),
                          Text(subtitle, style: TextStyle(color: context.hd.soft, fontSize: 16, height: 1.4)),
                          const SizedBox(height: 24),
                          ...children,
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

/// Sitenin ana sayfasındaki üç doktor; önce arkadakiler çizilir.
class DoctorTrio extends StatelessWidget {
  const DoctorTrio({super.key, this.fadeBottom = false});

  /// Alt kenar zemine karışsın mı (altında yazı olan yerlerde).
  final bool fadeBottom;

  static Widget _mask(Widget child, {required Alignment from, required Alignment to, required List<double> stops, required List<Color> colors}) => ShaderMask(
        blendMode: BlendMode.dstIn,
        shaderCallback: LinearGradient(begin: from, end: to, stops: stops, colors: colors).createShader,
        child: child,
      );

  @override
  Widget build(BuildContext context) {
    const clear = Colors.transparent;
    const solid = Colors.black;

    final trio = LayoutBuilder(
      builder: (context, box) {
        // Fotoğraflarda yüzler farklı büyüklükte; `scale` hepsini eşitler.
        final base = (box.maxWidth * 0.6).clamp(0.0, 340.0);
        Widget doctor(int id, double scale, double center, double top) => Positioned(
              left: box.maxWidth * center - base * scale / 2,
              top: top,
              width: base * scale,
              child: _mask(
                Image.asset('assets/images/doctor-$id.webp', fit: BoxFit.fitWidth),
                from: Alignment.centerLeft,
                to: Alignment.centerRight,
                stops: const [0, 0.13, 0.87, 1],
                colors: const [clear, solid, solid, clear],
              ),
            );

        return Stack(children: [doctor(11, 1, 0.21, 12), doctor(23, 0.84, 0.79, 26), doctor(13, 0.98, 0.5, -6)]);
      },
    );

    return ExcludeSemantics(
      child: fadeBottom
          ? _mask(trio, from: Alignment.topCenter, to: Alignment.bottomCenter, stops: const [0, 0.6, 0.86], colors: const [solid, solid, clear])
          : trio,
    );
  }
}

/// Şifre kuralları; sağlananlar mavi işaretlenir.
class PasswordRules extends StatelessWidget {
  const PasswordRules(this.password, {super.key});

  final String password;

  static List<(String, bool)> _rules(String text) => [
        ('auth.pw_check_length', text.length >= 8),
        ('auth.pw_check_upper', RegExp(r'[A-Z]').hasMatch(text)),
        ('auth.pw_check_lower', RegExp(r'[a-z]').hasMatch(text)),
        ('auth.pw_check_number', RegExp(r'[0-9]').hasMatch(text)),
      ];

  static bool satisfied(String text) => _rules(text).every((rule) => rule.$2);

  @override
  Widget build(BuildContext context) => Column(
        children: [
          for (final (key, ok) in _rules(password))
            Padding(
              padding: const EdgeInsets.only(top: 6),
              child: Row(
                children: [
                  Icon(ok ? Icons.check_circle : Icons.radio_button_unchecked, size: 18, color: ok ? context.hd.blue : context.hd.soft),
                  const SizedBox(width: 9),
                  Expanded(child: Text(context.t(key), style: TextStyle(color: ok ? context.hd.blue : context.hd.soft, fontSize: 14))),
                ],
              ),
            ),
        ],
      );
}
