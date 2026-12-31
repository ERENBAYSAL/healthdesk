import 'package:flutter/material.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/format.dart';
import '../../core/l10n.dart';
import '../../core/specialty.dart';
import '../../core/theme.dart';
import '../../widgets/error_banner.dart';
import '../../widgets/ui.dart';
import '../appointments/appointments_providers.dart';
import '../home/acting_banner.dart';
import '../profile/health_profile_providers.dart';
import '../profile/health_profile_screen.dart';
import 'booking.dart';
import 'booking_providers.dart';

class BookingScreen extends ConsumerWidget {
  const BookingScreen({super.key, this.specialty});

  /// Hızlı değerlendirmenin önerdiği bölüm; seçili gelir.
  final String? specialty;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final profile = ref.watch(healthProfileProvider);

    return Scaffold(
      appBar: AppBar(title: Text(context.t('nav.book_appointment'))),
      body: profile.when(
        skipLoadingOnReload: true,
        data: (value) => value == null ? const _ProfileNeeded() : _BookingForm(specialty: specialty),
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (error, _) => ListView(
          padding: const EdgeInsets.all(20),
          children: [RetryBox(error: error, onRetry: () => ref.invalidate(healthProfileProvider))],
        ),
      ),
    );
  }
}

/// Sunucu, hasta profili olmayan hesaba randevu vermez; önce profil formuna yönlendirilir.
class _ProfileNeeded extends StatelessWidget {
  const _ProfileNeeded();

  @override
  Widget build(BuildContext context) => ListView(
        padding: const EdgeInsets.all(24),
        children: [
          EmptyState(
            icon: Icons.assignment_ind_outlined,
            text: context.t('mobile.book_profile_needed'),
            action: FilledButton(
              key: const Key('go_profile'),
              onPressed: () => openPage<void>(context, const HealthProfileScreen()),
              child: Text(context.t('mobile.book_go_profile')),
            ),
          ),
        ],
      );
}

class _BookingForm extends ConsumerStatefulWidget {
  const _BookingForm({this.specialty});

  final String? specialty;

  @override
  ConsumerState<_BookingForm> createState() => _BookingFormState();
}

class _BookingFormState extends ConsumerState<_BookingForm> {
  /// Sunucu bugünden itibaren en fazla 30 gün sonrasına saat verir.
  static const int _horizonDays = 30;

  late final List<DateTime> _days = () {
    final now = DateTime.now();
    return List<DateTime>.generate(_horizonDays + 1, (i) => DateTime(now.year, now.month, now.day + i));
  }();

  late String? _specialty = widget.specialty;
  BookableDoctor? _doctor;
  DateTime? _date;
  SlotsResult? _slots;
  TimeSlot? _slot;
  bool _loadingSlots = false;
  bool _busy = false;
  String? _error;

  void _pickSpecialty(String? value) => setState(() {
        _specialty = value;
        _doctor = null;
        _date = null;
        _slots = null;
        _slot = null;
        _error = null;
      });

  Future<void> _loadSlots({bool keepError = false}) async {
    final doctor = _doctor;
    final date = _date;
    if (doctor == null || date == null) return;

    setState(() {
      _loadingSlots = true;
      _slots = null;
      _slot = null;
      if (!keepError) _error = null;
    });

    try {
      final result = await ref.read(bookingApiProvider).slots(doctor.id, isoDate(date));
      if (!mounted || doctor != _doctor || date != _date) return;
      setState(() {
        _slots = result;
        _loadingSlots = false;
      });
    } on ApiException catch (e) {
      if (!mounted || doctor != _doctor || date != _date) return;
      setState(() {
        _loadingSlots = false;
        _error = messageFor(context, e);
      });
    }
  }

  Future<void> _book() async {
    final doctor = _doctor;
    final slot = _slot;
    if (_busy || doctor == null || slot == null) return;

    final navigator = Navigator.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final doneText = context.t('mobile.book_done');

    setState(() {
      _busy = true;
      _error = null;
    });

    try {
      await ref.read(bookingApiProvider).book(doctorId: doctor.id, startsAt: slot.startsAt);
      if (!mounted) return;
      setState(() => _busy = false);
      ref.invalidate(appointmentsProvider);
      messenger.showSnackBar(SnackBar(content: Text(doneText)));
      navigator.popUntil((route) => route.isFirst);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _error = messageFor(context, e);
      });

      // Saat başkası tarafından alınmış ya da bir kural değişmiş olabilir: liste yenilenir, mesaj korunur.
      if (e.statusCode == 409 || e.statusCode == 422) {
        await _loadSlots(keepError: true);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Expanded(
          child: ListView(
            padding: const EdgeInsets.fromLTRB(20, 8, 20, 24),
            children: [
              const ActingBanner(),
              ...ref.watch(bookableDoctorsProvider).when(
                    skipLoadingOnReload: true,
                    data: (list) => list.isEmpty ? [EmptyState(icon: Icons.person_search_outlined, text: context.t('mobile.book_no_doctors'))] : _steps(list),
                    loading: () => const [Padding(padding: EdgeInsets.all(60), child: Center(child: CircularProgressIndicator()))],
                    error: (error, _) => [RetryBox(error: error, onRetry: () => ref.invalidate(bookableDoctorsProvider))],
                  ),
            ],
          ),
        ),
        _bottom(),
      ],
    );
  }

  List<Widget> _steps(List<BookableDoctor> doctors) {
    final counts = <String, int>{};
    final labels = <String, String>{};
    for (final doctor in doctors) {
      counts[doctor.specialty] = (counts[doctor.specialty] ?? 0) + 1;
      labels[doctor.specialty] = doctor.specialtyLabel;
    }

    // Önerilen bölümde doktor yoksa liste baştan gösterilir.
    final specialty = counts.containsKey(_specialty) ? _specialty : null;

    if (specialty == null) {
      final keys = counts.keys.toList()..sort((a, b) => labels[a]!.compareTo(labels[b]!));

      return [
        Text(context.t('booking.pick_specialty'), style: _title),
        const SizedBox(height: 16),
        for (var i = 0; i < keys.length; i += 2)
          Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: IntrinsicHeight(
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Expanded(child: _specialtyCard(keys[i], labels[keys[i]]!, counts[keys[i]]!)),
                  const SizedBox(width: 12),
                  Expanded(child: i + 1 < keys.length ? _specialtyCard(keys[i + 1], labels[keys[i + 1]]!, counts[keys[i + 1]]!) : const SizedBox()),
                ],
              ),
            ),
          ),
      ];
    }

    return [
      _Chosen(
        key: const Key('change_specialty'),
        leading: specialtyImage(specialty, size: 44),
        title: labels[specialty]!,
        subtitle: context.t('booking.doctors_count', {'count': counts[specialty]}),
        onChange: _busy ? null : () => _pickSpecialty(null),
      ),
      if (_doctor == null) ...[
        SectionTitle(context.t('mobile.book_pick_doctor')),
        for (final doctor in doctors.where((doctor) => doctor.specialty == specialty))
          Padding(
            padding: const EdgeInsets.only(bottom: 12),
            child: HdCard(
              key: Key('doctor_${doctor.id}'),
              padding: const EdgeInsets.all(16),
              onTap: () => setState(() => _doctor = doctor),
              child: Row(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  HdAvatar(name: doctor.name, photoUrl: doctor.photoUrl, size: 72),
                  const SizedBox(width: 16),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(doctor.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 18, letterSpacing: -0.4)),
                        Text(doctor.specialtyLabel, style: TextStyle(color: context.hd.blue)),
                        if (doctor.bio != null) ...[
                          const SizedBox(height: 6),
                          Text(doctor.bio!, maxLines: 3, overflow: TextOverflow.ellipsis, style: TextStyle(color: context.hd.soft, fontSize: 14, height: 1.4)),
                        ],
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ),
      ] else ...[
        const SizedBox(height: 12),
        _Chosen(
          key: const Key('change_doctor'),
          leading: HdAvatar(name: _doctor!.name, photoUrl: _doctor!.photoUrl, size: 44),
          title: _doctor!.name,
          subtitle: _doctor!.specialtyLabel,
          onChange: _busy
              ? null
              : () => setState(() {
                    _doctor = null;
                    _date = null;
                    _slots = null;
                    _slot = null;
                  }),
        ),
        SectionTitle(context.t('mobile.book_pick_date')),
        _dayStrip(),
        if (_date != null) ...[SectionTitle(context.t('mobile.book_pick_time')), ..._times()],
      ],
    ];
  }

  Widget _specialtyCard(String key, String label, int count) => HdCard(
        key: Key('spec_$key'),
        padding: const EdgeInsets.all(16),
        onTap: () => _pickSpecialty(key),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            specialtyImage(key, size: 50),
            const SizedBox(height: 12),
            Text(label, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 15.5, height: 1.25)),
            Text(context.t('booking.doctors_count', {'count': count}), style: TextStyle(color: context.hd.soft, fontSize: 13)),
          ],
        ),
      );

  Widget _dayStrip() => SizedBox(
        height: 92,
        child: ListView.separated(
          scrollDirection: Axis.horizontal,
          clipBehavior: Clip.none,
          itemCount: _days.length,
          separatorBuilder: (_, _) => const SizedBox(width: 8),
          itemBuilder: (context, index) {
            final day = _days[index];
            final selected = _date == day;
            final color = selected ? Colors.white : context.hd.ink;

            return Semantics(
              button: true,
              selected: selected,
              child: Material(
                key: Key('day_$index'),
                color: selected ? hdPrimary : context.hd.card,
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(20),
                  side: selected ? BorderSide.none : BorderSide(color: context.hd.line),
                ),
                clipBehavior: Clip.antiAlias,
                child: InkWell(
                  onTap: _busy
                      ? null
                      : () {
                          setState(() => _date = day);
                          _loadSlots();
                        },
                  child: SizedBox(
                    width: 66,
                    child: Column(
                      mainAxisAlignment: MainAxisAlignment.center,
                      children: [
                        Text(formatWeekday(context, day), style: TextStyle(color: selected ? Colors.white : context.hd.soft, fontSize: 13)),
                        Text('${day.day}', style: TextStyle(color: color, fontSize: 24, fontWeight: FontWeight.w700, letterSpacing: -0.8, height: 1.2)),
                        Text(formatMonth(context, day), style: TextStyle(color: selected ? Colors.white : context.hd.soft, fontSize: 12)),
                      ],
                    ),
                  ),
                ),
              ),
            );
          },
        ),
      );

  List<Widget> _times() {
    final slots = _slots;

    if (_loadingSlots || slots == null) {
      return [if (_loadingSlots) const Padding(padding: EdgeInsets.all(20), child: Center(child: CircularProgressIndicator()))];
    }

    if (slots.slots.isEmpty) {
      return [Text((slots.message ?? '').isEmpty ? context.t('mobile.book_no_slots') : slots.message!, style: TextStyle(color: context.hd.soft, height: 1.4))];
    }

    final morning = slots.slots.where((slot) => slot.time.compareTo('12:00') < 0).toList();
    final afternoon = slots.slots.where((slot) => slot.time.compareTo('12:00') >= 0).toList();

    return [
      for (final (label, group) in [('booking.morning', morning), ('booking.afternoon', afternoon)])
        if (group.isNotEmpty) ...[
          Text(context.t(label), style: TextStyle(color: context.hd.soft)),
          const SizedBox(height: 8),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final slot in group)
                ChoiceChip(
                  key: Key('slot_${slot.time}'),
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 10),
                  label: Text(slot.time),
                  labelStyle: TextStyle(fontFamily: 'Onest', fontWeight: FontWeight.w700, fontSize: 15.5, color: _slot == slot ? Colors.white : context.hd.ink),
                  selected: _slot == slot,
                  onSelected: _busy ? null : (_) => setState(() => _slot = slot),
                ),
            ],
          ),
          const SizedBox(height: 16),
        ],
    ];
  }

  /// Onay düğmesi hep görünür; seçim tamamlanınca özet yazar.
  Widget _bottom() {
    final date = _date;
    final slot = _slot;

    return Material(
      color: context.hd.card,
      shape: Border(top: BorderSide(color: context.hd.line)),
      child: SafeArea(
        top: false,
        child: Padding(
          padding: const EdgeInsets.fromLTRB(20, 14, 20, 14),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              if (_error != null) ErrorBanner(message: _error!),
              if (date != null && slot != null) ...[
                Text('${formatLongDay(context, date)}, ${slot.time}', textAlign: TextAlign.center, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                const SizedBox(height: 10),
              ],
              BusyButton(key: const Key('confirm'), busy: _busy, onPressed: slot == null ? null : _book, label: context.t('mobile.book_confirm')),
            ],
          ),
        ),
      ),
    );
  }
}

const _title = TextStyle(fontSize: 23, fontWeight: FontWeight.w700, letterSpacing: -0.7, height: 1.2);

/// Seçilmiş adım; dokununca değiştirilir.
class _Chosen extends StatelessWidget {
  const _Chosen({super.key, required this.leading, required this.title, required this.subtitle, required this.onChange});

  final Widget leading;
  final String title;
  final String subtitle;
  final VoidCallback? onChange;

  @override
  Widget build(BuildContext context) => HdCard(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
        onTap: onChange,
        child: Row(
          children: [
            leading,
            const SizedBox(width: 14),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(title, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                  Text(subtitle, style: TextStyle(color: context.hd.soft, fontSize: 13.5)),
                ],
              ),
            ),
            Icon(Icons.edit_outlined, color: context.hd.blue, size: 21),
          ],
        ),
      );
}
