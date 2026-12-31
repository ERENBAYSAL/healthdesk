import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:healthdesk_mobile/core/theme.dart';
import 'package:healthdesk_mobile/widgets/glass_bar.dart';
import 'package:healthdesk_mobile/widgets/splash_gate.dart';

class _Host extends StatefulWidget {
  const _Host({required this.actions, this.direction = TextDirection.ltr});

  final List<String> actions;
  final TextDirection direction;

  @override
  State<_Host> createState() => _HostState();
}

class _HostState extends State<_Host> {
  int selected = 0;

  @override
  Widget build(BuildContext context) => MaterialApp(
        theme: buildTheme(),
        home: Directionality(
          textDirection: widget.direction,
          child: Scaffold(
            extendBody: true,
            body: Text('sayfa $selected'),
            bottomNavigationBar: GlassBar(
              selected: selected,
              onSelected: (index) => setState(() => selected = index),
              actionIcon: Icons.add,
              actionLabel: 'Randevu Al',
              onAction: () => widget.actions.add('al'),
              items: [for (var i = 0; i < 4; i++) GlassBarItem(icon: Icons.home_outlined, selectedIcon: Icons.home, label: 'Sekme $i')],
            ),
          ),
        ),
      );
}

void main() {
  testWidgets('dokunulan sekme açılır, yuvarlak düğme sekmeyi değiştirmez', (tester) async {
    final actions = <String>[];
    await tester.pumpWidget(_Host(actions: actions));

    await tester.tap(find.text('Sekme 2'));
    await tester.pumpAndSettle();
    expect(find.text('sayfa 2'), findsOneWidget);

    await tester.tap(find.bySemanticsLabel('Randevu Al'));
    await tester.pumpAndSettle();
    expect(actions, ['al']);
    expect(find.text('sayfa 2'), findsOneWidget);
  });

  for (final direction in TextDirection.values) {
    testWidgets('parmak kaydırılınca bırakılan sekme açılır (${direction.name})', (tester) async {
      await tester.pumpWidget(_Host(actions: const [], direction: direction));

      final from = tester.getCenter(find.text('Sekme 0'));
      final to = tester.getCenter(find.text('Sekme 3'));
      final finger = await tester.startGesture(from);
      for (var i = 1; i <= 10; i++) {
        await finger.moveTo(Offset.lerp(from, to, i / 10)!);
        await tester.pump();
      }
      expect(find.text('sayfa 0'), findsOneWidget);

      await finger.up();
      await tester.pumpAndSettle();
      expect(find.text('sayfa 3'), findsOneWidget);
    });
  }

  testWidgets('açılış ekranı kendiliğinden kapanır ve altındaki ekran kullanılabilir', (tester) async {
    var taps = 0;
    await tester.pumpWidget(
      SplashGate(
        child: MaterialApp(home: Scaffold(body: TextButton(onPressed: () => taps++, child: const Text('giriş')))),
      ),
    );
    await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 100)));
    await tester.pump();
    expect(find.text('HealthDesk'), findsOneWidget);

    await tester.pumpAndSettle(const Duration(milliseconds: 100));
    expect(find.text('HealthDesk'), findsNothing);
    await tester.tap(find.text('giriş'));
    expect(taps, 1);
  });
}
