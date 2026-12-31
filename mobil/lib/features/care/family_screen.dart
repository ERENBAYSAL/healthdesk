import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/format.dart';
import '../../core/l10n.dart';
import '../../core/providers.dart';
import '../../core/theme.dart';
import '../../widgets/error_banner.dart';
import '../../widgets/ui.dart';
import '../booking/booking_screen.dart';
import '../home/acting_banner.dart';
import 'care.dart';
import 'care_api.dart';

class FamilyScreen extends ConsumerWidget {
  const FamilyScreen({super.key});

  Future<void> _add(BuildContext context, WidgetRef ref) async {
    final name = await showModalBottomSheet<String>(
      context: context,
      isScrollControlled: true,
      useSafeArea: true,
      showDragHandle: true,
      builder: (_) => const ChildForm(),
    );
    if (name == null) return;
    ref.invalidate(childrenProvider);
    if (context.mounted) showMessage(context, context.t('care.child_added', {'name': name}));
  }

  Future<void> _remove(BuildContext context, WidgetRef ref, Child child) async {
    final yes = await confirmDialog(context, title: context.t('care.remove_child', {'name': child.name}), body: context.t('mobile.appt_cancel_body'), yes: context.t('care.delete'));
    if (!yes) return;

    try {
      await ref.read(careApiProvider).removeChild(child.id);
      if (ref.read(activeChildProvider)?.id == child.id) ref.read(activeChildProvider.notifier).state = null;
      ref.invalidate(childrenProvider);
      if (context.mounted) showMessage(context, context.t('care.child_removed'));
    } on ApiException catch (e) {
      if (context.mounted) showMessage(context, messageFor(context, e));
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final active = ref.watch(activeChildProvider);

    void act(Child child) => ref.read(activeChildProvider.notifier).state = ActiveChild(child.id, child.name);

    return Scaffold(
      appBar: AppBar(title: Text(context.t('care.family_title'))),
      body: AsyncPage<List<Child>>(
        value: ref.watch(childrenProvider),
        onRefresh: () => ref.refresh(childrenProvider.future),
        builder: (children) => [
          const ActingBanner(),
          Text(context.t('care.family_desc'), style: TextStyle(color: context.hd.soft, fontSize: 16, height: 1.45)),
          const SizedBox(height: 20),
          for (final child in children)
            Padding(
              padding: const EdgeInsets.only(bottom: 12),
              child: HdCard(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Row(
                      children: [
                        HdAvatar(name: child.name),
                        const SizedBox(width: 14),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(child.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 18)),
                              Text(formatDate(context, child.birthDate), style: TextStyle(color: context.hd.soft)),
                            ],
                          ),
                        ),
                        IconButton(
                          tooltip: context.t('care.delete'),
                          onPressed: () => _remove(context, ref, child),
                          icon: Icon(Icons.delete_outline, color: context.hd.soft),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    if (!child.isMinor)
                      Text(context.t('care.child_adult'), style: TextStyle(color: context.hd.soft))
                    else ...[
                      FilledButton(
                        onPressed: () {
                          act(child);
                          openPage<void>(context, const BookingScreen());
                        },
                        child: Text(context.t('nav.book_appointment')),
                      ),
                      const SizedBox(height: 10),
                      if (active?.id != child.id)
                        OutlinedButton(
                          key: Key('open_child_${child.id}'),
                          onPressed: () {
                            act(child);
                            Navigator.of(context).popUntil((route) => route.isFirst);
                          },
                          child: Text(context.t('care.open_profile')),
                        ),
                    ],
                  ],
                ),
              ),
            ),
          const SizedBox(height: 6),
          OutlinedButton.icon(
            key: const Key('add_child'),
            onPressed: () => _add(context, ref),
            icon: const Icon(Icons.add),
            label: Text(context.t('care.add_child')),
          ),
        ],
      ),
    );
  }
}

class ChildForm extends ConsumerStatefulWidget {
  const ChildForm({super.key});

  @override
  ConsumerState<ChildForm> createState() => _ChildFormState();
}

class _ChildFormState extends ConsumerState<ChildForm> {
  final _name = TextEditingController();
  final _tc = TextEditingController();
  DateTime? _birth;
  String? _gender;
  bool _confirmed = false;
  bool _busy = false;
  ApiException? _error;

  @override
  void dispose() {
    _name.dispose();
    _tc.dispose();
    super.dispose();
  }

  Future<void> _pickBirth() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: _birth ?? DateTime(now.year - 5, now.month, now.day),
      firstDate: DateTime(now.year - 18, now.month, now.day + 1),
      lastDate: now,
    );
    if (picked != null) setState(() => _birth = picked);
  }

  Future<void> _save() async {
    setState(() {
      _busy = true;
      _error = null;
    });

    try {
      final name = _name.text.trim();
      await ref.read(careApiProvider).addChild(name: name, tcNo: _tc.text, birthDate: _birth!, gender: _gender, confirmed: _confirmed);
      if (mounted) Navigator.of(context).pop(name);
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _error = e;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final ready = _name.text.trim().isNotEmpty && _tc.text.length == 11 && _birth != null && _confirmed;

    return SingleChildScrollView(
      padding: EdgeInsets.fromLTRB(20, 0, 20, 20 + MediaQuery.viewInsetsOf(context).bottom),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(context.t('care.add_child'), style: const TextStyle(fontSize: 23, fontWeight: FontWeight.w700, letterSpacing: -0.7)),
          const SizedBox(height: 18),
          if (_error != null && _error!.fieldErrors.isEmpty) ErrorBanner(message: messageFor(context, _error!)),
          if (_error?.firstError('guardian_confirm') case final message?) ErrorBanner(message: message),
          TextField(
            key: const Key('child_name'),
            controller: _name,
            textCapitalization: TextCapitalization.words,
            onChanged: (_) => setState(() {}),
            decoration: InputDecoration(labelText: context.t('care.child_name'), errorText: _error?.firstError('name')),
          ),
          const SizedBox(height: 14),
          TextField(
            key: const Key('child_tc'),
            controller: _tc,
            keyboardType: TextInputType.number,
            inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(11)],
            onChanged: (_) => setState(() {}),
            decoration: InputDecoration(labelText: context.t('patient.tc_no'), errorText: _error?.firstError('tc_no')),
          ),
          const SizedBox(height: 14),
          InkWell(
            key: const Key('child_birth'),
            borderRadius: BorderRadius.circular(16),
            onTap: _pickBirth,
            child: InputDecorator(
              isEmpty: _birth == null,
              decoration: InputDecoration(
                labelText: context.t('patient.birth_date'),
                errorText: _error?.firstError('birth_date'),
                suffixIcon: const Icon(Icons.calendar_today_outlined),
              ),
              child: _birth == null ? null : Text(formatDate(context, _birth)),
            ),
          ),
          const SizedBox(height: 14),
          DropdownButtonFormField<String?>(
            initialValue: _gender,
            decoration: InputDecoration(labelText: context.t('patient.gender')),
            items: [
              DropdownMenuItem(value: null, child: Text(context.t('patient.gender_unspecified'))),
              for (final gender in ['female', 'male', 'other']) DropdownMenuItem(value: gender, child: Text(context.t('patient.gender_$gender'))),
            ],
            onChanged: (value) => _gender = value,
          ),
          const SizedBox(height: 8),
          CheckboxListTile(
            key: const Key('child_confirm'),
            contentPadding: EdgeInsets.zero,
            controlAffinity: ListTileControlAffinity.leading,
            value: _confirmed,
            onChanged: (value) => setState(() => _confirmed = value ?? false),
            title: Text(context.t('care.guardian_confirm')),
          ),
          const SizedBox(height: 14),
          BusyButton(key: const Key('save_child'), busy: _busy, onPressed: ready ? _save : null, label: context.t('care.save')),
        ],
      ),
    );
  }
}
