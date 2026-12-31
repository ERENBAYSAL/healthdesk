import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/l10n.dart';
import '../../core/providers.dart';
import '../../core/theme.dart';
import '../../widgets/language_button.dart';
import '../auth/auth_scaffold.dart';

const List<(IconData?, String, String)> _pages = [
  (null, 'mobile.onb_1_title', 'mobile.onb_1_body'),
  (Icons.folder_shared_outlined, 'mobile.onb_2_title', 'mobile.onb_2_body'),
  (Icons.notifications_active_outlined, 'mobile.onb_3_title', 'mobile.onb_3_body'),
];

class OnboardingScreen extends ConsumerStatefulWidget {
  const OnboardingScreen({super.key});

  @override
  ConsumerState<OnboardingScreen> createState() => _OnboardingScreenState();
}

class _OnboardingScreenState extends ConsumerState<OnboardingScreen> {
  final PageController _controller = PageController();
  int _page = 0;

  bool get _isLast => _page == _pages.length - 1;

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  /// Görüldü olarak işaretlenir; yönlendirici giriş ekranına geçer.
  Future<void> _finish() => ref.read(onboardingSeenProvider.notifier).markSeen();

  Future<void> _next() async {
    if (_isLast) return _finish();
    await _controller.nextPage(duration: const Duration(milliseconds: 300), curve: Curves.easeOut);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: DecoratedBox(
        decoration: const BoxDecoration(gradient: hdGradient),
        child: SafeArea(
          child: Column(
            children: [
              Padding(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                child: Row(
                  children: [
                    const LanguageButton(light: true),
                    const Spacer(),
                    if (!_isLast)
                      TextButton(
                        key: const Key('onb_skip'),
                        style: TextButton.styleFrom(foregroundColor: Colors.white),
                        onPressed: _finish,
                        child: Text(context.t('mobile.onb_skip')),
                      ),
                  ],
                ),
              ),
              Expanded(
                child: PageView.builder(
                  controller: _controller,
                  itemCount: _pages.length,
                  onPageChanged: (value) => setState(() => _page = value),
                  itemBuilder: (context, index) => _OnboardingPage(page: _pages[index]),
                ),
              ),
              Row(
                mainAxisAlignment: MainAxisAlignment.center,
                children: [
                  for (var i = 0; i < _pages.length; i++)
                    AnimatedContainer(
                      duration: const Duration(milliseconds: 200),
                      margin: const EdgeInsets.symmetric(horizontal: 4),
                      width: i == _page ? 26 : 8,
                      height: 8,
                      decoration: BoxDecoration(color: Colors.white.withValues(alpha: i == _page ? 1 : 0.4), borderRadius: BorderRadius.circular(4)),
                    ),
                ],
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(24, 20, 24, 20),
                child: FilledButton(
                  key: const Key('onb_next'),
                  style: FilledButton.styleFrom(backgroundColor: Colors.white, foregroundColor: const Color(0xFF0A3AA8)),
                  onPressed: _next,
                  child: Text(context.t(_isLast ? 'mobile.onb_start' : 'mobile.onb_next')),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _OnboardingPage extends StatelessWidget {
  const _OnboardingPage({required this.page});

  final (IconData?, String, String) page;

  @override
  Widget build(BuildContext context) {
    final (icon, title, body) = page;

    return LayoutBuilder(
      builder: (context, box) => SingleChildScrollView(
        // Küçük ekranlarda ya da uzun metinli dillerde taşmasın diye kaydırılabilir.
        child: ConstrainedBox(
          constraints: BoxConstraints(minHeight: box.maxHeight),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.end,
            children: [
              SizedBox(
                height: (box.maxHeight * 0.5).clamp(170, 400),
                child: icon == null
                    ? const ClipRect(child: DoctorTrio(fadeBottom: true))
                    : Center(
                        child: Container(
                          width: 168,
                          height: 168,
                          decoration: BoxDecoration(color: Colors.white.withValues(alpha: 0.16), borderRadius: BorderRadius.circular(52)),
                          child: Icon(icon, size: 80, color: Colors.white),
                        ),
                      ),
              ),
              Padding(
                padding: const EdgeInsets.fromLTRB(28, 30, 28, 30),
                child: Column(
                  children: [
                    Text(
                      context.t(title),
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontSize: 31, fontWeight: FontWeight.w700, letterSpacing: -1.3, height: 1.12, color: Colors.white),
                    ),
                    const SizedBox(height: 14),
                    Text(
                      context.t(body),
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: Color(0xFFDCEBFF), fontSize: 17, height: 1.45),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}
