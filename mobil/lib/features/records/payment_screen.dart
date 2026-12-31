import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../core/api_client.dart';
import '../../core/errors.dart';
import '../../core/format.dart';
import '../../core/l10n.dart';
import '../../core/theme.dart';
import '../../widgets/error_banner.dart';
import '../../widgets/ui.dart';
import 'card_formatters.dart';
import 'records.dart';
import 'records_providers.dart';

class PaymentScreen extends ConsumerStatefulWidget {
  const PaymentScreen({super.key, required this.invoice});

  final Invoice invoice;

  @override
  ConsumerState<PaymentScreen> createState() => _PaymentScreenState();
}

class _PaymentScreenState extends ConsumerState<PaymentScreen> {
  final _number = TextEditingController();
  final _holder = TextEditingController();
  final _expiry = TextEditingController();
  final _cvv = TextEditingController();

  bool _busy = false;
  String? _error;
  Map<String, List<String>> _errors = const {};

  @override
  void dispose() {
    _number.dispose();
    _holder.dispose();
    _expiry.dispose();
    _cvv.dispose();
    super.dispose();
  }

  String? _fieldError(String field) {
    final list = _errors[field];
    return (list == null || list.isEmpty) ? null : list.first;
  }

  Future<void> _submit() async {
    if (_busy) return;

    final navigator = Navigator.of(context);
    final messenger = ScaffoldMessenger.of(context);
    final doneText = context.t('mobile.pay_done');

    setState(() {
      _busy = true;
      _error = null;
      _errors = const {};
    });

    try {
      await ref.read(paymentApiProvider).pay(
            invoiceId: widget.invoice.id,
            cardNumber: _number.text.replaceAll(RegExp(r'\D'), ''),
            cardHolder: _holder.text.trim(),
            expiry: _expiry.text.trim(),
            cvv: _cvv.text.trim(),
          );
      if (!mounted) return;
      setState(() => _busy = false);
      ref.invalidate(medicalRecordsProvider);
      messenger.showSnackBar(SnackBar(content: Text(doneText)));
      await navigator.maybePop();
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _busy = false;
        _errors = e.fieldErrors;
        _error = e.fieldErrors.isEmpty ? messageFor(context, e) : null;
      });

      // Fatura başka yerden ödenmişse liste yenilenir.
      if (e.statusCode == 409) ref.invalidate(medicalRecordsProvider);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: Text(context.t('mobile.inv_pay'))),
      body: ListView(
        padding: const EdgeInsets.fromLTRB(20, 8, 20, 28),
        children: [
          if (_error != null) ErrorBanner(message: _error!),
          HdHero(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(context.t('mobile.inv_payable'), style: const TextStyle(color: Color(0xFFDCEBFF))),
                Text(
                  formatMoney(context, widget.invoice.payable),
                  style: const TextStyle(fontSize: 38, fontWeight: FontWeight.w700, letterSpacing: -1.6, height: 1.25),
                ),
                if (widget.invoice.doctorName != null) ...[const SizedBox(height: 6), Text(widget.invoice.doctorName!)],
              ],
            ),
          ),
          const SizedBox(height: 20),
          TextField(
            key: const Key('card_number'),
            controller: _number,
            keyboardType: TextInputType.number,
            inputFormatters: [CardNumberFormatter()],
            autocorrect: false,
            enableSuggestions: false,
            decoration: InputDecoration(
              labelText: context.t('mobile.pay_card_number'),
              errorText: _fieldError('card_number'),
            ),
          ),
          const SizedBox(height: 14),
          TextField(
            key: const Key('card_holder'),
            controller: _holder,
            textCapitalization: TextCapitalization.words,
            autocorrect: false,
            enableSuggestions: false,
            decoration: InputDecoration(
              labelText: context.t('mobile.pay_card_holder'),
              errorText: _fieldError('card_holder'),
            ),
          ),
          const SizedBox(height: 14),
          Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Expanded(
                child: TextField(
                  key: const Key('expiry'),
                  controller: _expiry,
                  keyboardType: TextInputType.number,
                  inputFormatters: [ExpiryInputFormatter()],
                  autocorrect: false,
                  enableSuggestions: false,
                  decoration: InputDecoration(
                    labelText: context.t('mobile.pay_expiry'),
                    errorText: _fieldError('expiry'),
                  ),
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: TextField(
                  key: const Key('cvv'),
                  controller: _cvv,
                  keyboardType: TextInputType.number,
                  obscureText: true,
                  inputFormatters: [FilteringTextInputFormatter.digitsOnly, LengthLimitingTextInputFormatter(4)],
                  autocorrect: false,
                  enableSuggestions: false,
                  decoration: InputDecoration(
                    labelText: context.t('mobile.pay_cvv'),
                    errorText: _fieldError('cvv'),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 24),
          BusyButton(key: const Key('pay'), busy: _busy, onPressed: _submit, label: context.t('mobile.pay_submit')),
          const SizedBox(height: 12),
          Text(
            context.t('mobile.pay_card_note'),
            textAlign: TextAlign.center,
            style: TextStyle(color: context.hd.soft, fontSize: 13, height: 1.4),
          ),
        ],
      ),
    );
  }
}
