import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../core/theme.dart';

/// Uygulama açılırken görünen marka ekranı. Telefonun kendi açılış resmiyle aynı zeminde ve aynı yerde
/// başlar (assets/images/splash_*.png), sonra çizgi ve ad belirir ve altındaki ekrana geçer.
class SplashGate extends StatefulWidget {
  const SplashGate({super.key, required this.child});

  final Widget child;

  @override
  State<SplashGate> createState() => _SplashGateState();
}

class _SplashGateState extends State<SplashGate> with SingleTickerProviderStateMixin {
  late final AnimationController _controller = AnimationController(vsync: this, duration: const Duration(milliseconds: 2100));
  static const _mark = AssetImage('assets/images/splash_mark.png');
  bool _done = false;
  bool _held = false;

  @override
  void initState() {
    super.initState();
    _controller.addStatusListener((status) {
      if (status == AnimationStatus.completed) setState(() => _done = true);
    });
    // Simge hazır olana kadar telefonun kendi açılış resmi ekranda kalır; arada boş kare görünmez.
    _held = true;
    WidgetsBinding.instance.deferFirstFrame();
    WidgetsBinding.instance.addPostFrameCallback((_) async {
      if (mounted) await precacheImage(_mark, context, onError: (_, _) {}).timeout(const Duration(seconds: 2), onTimeout: () {});
      _release();
      if (!mounted) return;
      // Hareketi azalt açıksa ekran beklemeden geçer.
      if (WidgetsBinding.instance.platformDispatcher.accessibilityFeatures.disableAnimations) {
        setState(() => _done = true);
      } else {
        _controller.forward();
      }
    });
  }

  void _release() {
    if (!_held) return;
    _held = false;
    WidgetsBinding.instance.allowFirstFrame();
  }

  @override
  void dispose() {
    _release();
    _controller.dispose();
    super.dispose();
  }

  double _step(double from, double to, [Curve curve = Curves.easeOutCubic]) =>
      curve.transform(((_controller.value - from) / (to - from)).clamp(0.0, 1.0));

  @override
  Widget build(BuildContext context) {
    return Stack(
      textDirection: TextDirection.ltr,
      fit: StackFit.expand,
      children: [
        KeyedSubtree(key: const ValueKey('app'), child: widget.child),
        if (!_done)
          AnnotatedRegion<SystemUiOverlayStyle>(
            value: SystemUiOverlayStyle.light,
            child: AbsorbPointer(
              child: AnimatedBuilder(
                animation: _controller,
                builder: (context, _) => Opacity(opacity: 1 - _step(0.84, 1, Curves.easeInOut), child: _scene()),
              ),
            ),
          ),
      ],
    );
  }

  Widget _scene() {
    final leave = _step(0.84, 1, Curves.easeIn);
    final name = _step(0.3, 0.52);

    return Directionality(
      textDirection: TextDirection.ltr,
      child: DecoratedBox(
        decoration: const BoxDecoration(gradient: hdGradient),
        child: Stack(
          fit: StackFit.expand,
          children: [
            CustomPaint(painter: _PulsePainter(_step(0.08, 0.7, Curves.easeInOut))),
            Center(
              child: Transform.scale(
                scale: 1 + 0.12 * leave,
                child: const Image(image: _mark, width: 128, height: 128, gaplessPlayback: true),
              ),
            ),
            Align(
              alignment: Alignment.center,
              child: Transform.translate(
                offset: Offset(0, 112 + 14 * (1 - name)),
                child: Opacity(
                  opacity: name,
                  child: const Text(
                    'HealthDesk',
                    style: TextStyle(fontFamily: 'Onest', fontSize: 38, fontWeight: FontWeight.w700, letterSpacing: -1.6, color: Colors.white),
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

/// Simgenin arkasından soldan sağa geçen kalp atışı çizgisi.
class _PulsePainter extends CustomPainter {
  _PulsePainter(this.progress);

  final double progress;

  @override
  void paint(Canvas canvas, Size size) {
    if (progress == 0) return;
    final y = size.height / 2;
    final middle = size.width / 2;

    // Simgenin iki yanında birer atış; ortası simgenin arkasında kalır.
    final path = Path()..moveTo(-4, y);
    for (final x in [middle - 128, middle + 104]) {
      path
        ..lineTo(x - 14, y)
        ..lineTo(x - 5, y - 16)
        ..lineTo(x + 6, y + 44)
        ..lineTo(x + 19, y - 58)
        ..lineTo(x + 30, y + 20)
        ..lineTo(x + 38, y);
    }
    path.lineTo(size.width + 4, y);

    final metric = path.computeMetrics().first;
    canvas.drawPath(
      metric.extractPath(0, metric.length * progress),
      Paint()
        ..style = PaintingStyle.stroke
        ..strokeWidth = 3
        ..strokeCap = StrokeCap.round
        ..strokeJoin = StrokeJoin.round
        ..color = const Color(0x73FFFFFF),
    );
  }

  @override
  bool shouldRepaint(_PulsePainter old) => old.progress != progress;
}
