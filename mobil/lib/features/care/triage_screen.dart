import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/l10n.dart';
import '../../core/phone.dart';
import '../../core/specialty.dart';
import '../../core/theme.dart';
import '../../widgets/error_banner.dart';
import '../../widgets/ui.dart';
import '../booking/booking_screen.dart';
import 'care.dart';
import 'care_api.dart';

const Map<String, String> _categoryImages = {
  'chest': 'Kardiyoloji',
  'abdomen': 'Gastroenteroloji',
  'head': 'Nöroloji',
  'back': 'Ortopedi',
  'general': 'Dahiliye',
  'child': 'Çocuk Sağlığı ve Hastalıkları',
  'eye': 'Göz Hastalıkları',
  'skin': 'Dermatoloji',
  'ent': 'Kulak Burun Boğaz Hastalıkları',
};

/// Hızlı değerlendirme: şikâyet, evet/hayır soruları, süre ve şiddet, sonuç.
class TriageScreen extends ConsumerStatefulWidget {
  const TriageScreen({super.key});

  @override
  ConsumerState<TriageScreen> createState() => _TriageScreenState();
}

class _TriageScreenState extends ConsumerState<TriageScreen> {
  final _scroll = ScrollController();
  TriageCategory? _category;
  final Map<String, bool> _answers = {};
  String? _duration;
  String? _severity;
  TriageOutcome? _outcome;
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _scroll.dispose();
    super.dispose();
  }

  void _reset() => setState(() {
        _category = null;
        _answers.clear();
        _duration = _severity = _outcome = _error = null;
        if (_scroll.hasClients) _scroll.jumpTo(0);
      });

  Future<void> _submit() async {
    setState(() {
      _busy = true;
      _error = null;
    });

    try {
      final outcome = await ref.read(careApiProvider).triage(category: _category!.key, answers: _answers, duration: _duration!, severity: _severity!);
      if (!mounted) return;
      setState(() => _outcome = outcome);
      if (_scroll.hasClients) _scroll.jumpTo(0);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = messageFor(context, e));
    }

    if (mounted) setState(() => _busy = false);
  }

  @override
  Widget build(BuildContext context) {
    final started = _category != null;

    return PopScope(
      canPop: !started || _outcome != null,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop) _reset();
      },
      child: Scaffold(
        appBar: AppBar(title: Text(context.t(_outcome == null ? 'triage.title' : 'triage.result_title'))),
        body: ListView(
          controller: _scroll,
          padding: const EdgeInsets.fromLTRB(20, 8, 20, 36),
          children: _outcome != null ? _result(_outcome!) : (started ? _questions(_category!) : _categories()),
        ),
      ),
    );
  }

  List<Widget> _categories() {
    final hd = context.hd;

    return [
      Text(context.t('care.triage_intro'), style: TextStyle(color: hd.soft, fontSize: 16, height: 1.45)),
      const SizedBox(height: 16),
      Container(
        padding: const EdgeInsets.all(18),
        decoration: BoxDecoration(color: hd.softOf(hd.red), borderRadius: BorderRadius.circular(22)),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(context.t('care.triage_emergency'), style: TextStyle(color: hd.red, height: 1.45)),
            const SizedBox(height: 14),
            const EmergencyButton(),
          ],
        ),
      ),
      SectionTitle(context.t('triage.category_question')),
      ...ref.watch(triageCategoriesProvider).when(
            skipLoadingOnReload: true,
            data: (items) => [
              for (final item in items)
                Padding(
                  padding: const EdgeInsets.only(bottom: 10),
                  child: HdCard(
                    key: Key('cat_${item.key}'),
                    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                    onTap: () => setState(() {
                      _category = item;
                      _scroll.jumpTo(0);
                    }),
                    child: Row(
                      children: [
                        specialtyImage(_categoryImages[item.key] ?? '', size: 46),
                        const SizedBox(width: 14),
                        Expanded(child: Text(item.label, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16))),
                        Icon(Icons.chevron_right, color: hd.soft),
                      ],
                    ),
                  ),
                ),
            ],
            loading: () => const [Padding(padding: EdgeInsets.all(30), child: Center(child: CircularProgressIndicator()))],
            error: (error, _) => [RetryBox(error: error, onRetry: () => ref.invalidate(triageCategoriesProvider))],
          ),
    ];
  }

  Widget _choice({required Key key, required String label, required bool selected, required VoidCallback onTap}) => Semantics(
        selected: selected,
        child: OutlinedButton(
          key: key,
          style: OutlinedButton.styleFrom(
            minimumSize: const Size(0, 48),
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
            backgroundColor: selected ? hdPrimary : null,
            foregroundColor: selected ? Colors.white : null,
            side: selected ? BorderSide.none : null,
          ),
          onPressed: onTap,
          child: Text(label, textAlign: TextAlign.center),
        ),
      );

  Widget _options(String title, String prefix, List<String> options, String? value, ValueChanged<String> onPick) => HdCard(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(context.t(title), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 17, height: 1.3)),
            const SizedBox(height: 14),
            for (final option in options) ...[
              _choice(key: Key('$prefix$option'), label: context.t('triage.$prefix$option'), selected: value == option, onTap: () => setState(() => onPick(option))),
              if (option != options.last) const SizedBox(height: 8),
            ],
          ],
        ),
      );

  List<Widget> _questions(TriageCategory category) {
    final total = category.questions.length;
    final ready = _answers.length == total && _duration != null && _severity != null;

    return [
      Text(category.label, style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w700, letterSpacing: -0.6)),
      const SizedBox(height: 12),
      ClipRRect(
        borderRadius: BorderRadius.circular(8),
        child: LinearProgressIndicator(value: _answers.length / total, minHeight: 7, backgroundColor: context.hd.line, color: hdPrimary),
      ),
      const SizedBox(height: 8),
      Text(context.t('care.answered', {'done': _answers.length, 'total': total}), style: TextStyle(color: context.hd.soft)),
      const SizedBox(height: 16),
      for (final MapEntry(key: key, value: text) in category.questions.entries)
        Padding(
          padding: const EdgeInsets.only(bottom: 12),
          child: HdCard(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(text, style: const TextStyle(fontSize: 16.5, height: 1.35)),
                const SizedBox(height: 14),
                Row(
                  children: [
                    for (final yes in [true, false]) ...[
                      Expanded(
                        child: _choice(
                          key: Key('${key}_${yes ? 'yes' : 'no'}'),
                          label: context.t(yes ? 'triage.yes' : 'triage.no'),
                          selected: _answers[key] == yes,
                          onTap: () => setState(() => _answers[key] = yes),
                        ),
                      ),
                      if (yes) const SizedBox(width: 10),
                    ],
                  ],
                ),
              ],
            ),
          ),
        ),
      _options('triage.duration_question', 'duration_', const ['new', 'few_days', 'week_plus'], _duration, (value) => _duration = value),
      const SizedBox(height: 12),
      _options('triage.severity_question', 'severity_', const ['mild', 'moderate', 'severe'], _severity, (value) => _severity = value),
      const SizedBox(height: 20),
      if (_error != null) ErrorBanner(message: _error!),
      BusyButton(key: const Key('see_result'), busy: _busy, onPressed: ready ? _submit : null, label: context.t('triage.see_result')),
    ];
  }

  List<Widget> _result(TriageOutcome outcome) {
    final hd = context.hd;
    final colors = switch (outcome.urgency) {
      'critical' => const [Color(0xFF7F1D1D), Color(0xFFDC2626)],
      'moderate' => const [Color(0xFF7C2D12), Color(0xFFC2610C)],
      _ => null,
    };

    return [
      HdHero(
        gradient: colors == null ? hdGradient : LinearGradient(begin: Alignment.topLeft, end: Alignment.bottomRight, colors: colors),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(outcome.level, key: const Key('triage_level'), style: const TextStyle(fontSize: 28, fontWeight: FontWeight.w700, letterSpacing: -1, height: 1.15)),
            const SizedBox(height: 10),
            Text(outcome.recommendation, style: const TextStyle(fontSize: 16, height: 1.45)),
            if (outcome.urgency == 'critical') ...[const SizedBox(height: 18), const EmergencyButton()],
          ],
        ),
      ),
      const SizedBox(height: 14),
      HdCard(
        child: Row(
          children: [
            specialtyImage(outcome.specialty, size: 60),
            const SizedBox(width: 16),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(context.t('triage.recommended_specialty'), style: TextStyle(color: hd.soft)),
                  Text(outcome.specialtyLabel, style: const TextStyle(fontSize: 20, fontWeight: FontWeight.w700, letterSpacing: -0.5, height: 1.25)),
                ],
              ),
            ),
          ],
        ),
      ),
      SectionTitle(context.t('triage.action_steps_title')),
      HdCard(
        child: Column(
          children: [
            for (final (index, step) in outcome.steps.indexed)
              Padding(
                padding: EdgeInsets.only(top: index == 0 ? 0 : 16),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    CircleAvatar(radius: 16, backgroundColor: hd.wash, child: Text('${index + 1}', style: TextStyle(color: hd.blue, fontWeight: FontWeight.w700))),
                    const SizedBox(width: 14),
                    Expanded(child: Padding(padding: const EdgeInsets.only(top: 5), child: Text(step, style: const TextStyle(height: 1.4)))),
                  ],
                ),
              ),
          ],
        ),
      ),
      const SizedBox(height: 20),
      FilledButton(
        key: const Key('triage_book'),
        onPressed: () => openPage<void>(context, BookingScreen(specialty: outcome.specialty)),
        child: Text(context.t('triage.book')),
      ),
      const SizedBox(height: 10),
      OutlinedButton(onPressed: _reset, child: Text(context.t('triage.reassess'))),
      const SizedBox(height: 18),
      Text(context.t('triage.disclaimer'), style: TextStyle(color: hd.soft, fontSize: 13, height: 1.45)),
    ];
  }
}
