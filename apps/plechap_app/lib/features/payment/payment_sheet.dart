import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_l10n/plechap_l10n.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import 'providers.dart';

/// Feuille de paiement mobile money simulé pour une commande
/// `en_attente_paiement` (RF-PAI-01) : initiation, simulation webhook, statut.
Future<void> showPaymentSheet(BuildContext context, WidgetRef ref, Map<String, dynamic> order) {
  return showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    builder: (_) => _PaymentSheet(order: order),
  );
}

class _PaymentSheet extends ConsumerStatefulWidget {
  const _PaymentSheet({required this.order});

  final Map<String, dynamic> order;

  @override
  ConsumerState<_PaymentSheet> createState() => _PaymentSheetState();
}

class _PaymentSheetState extends ConsumerState<_PaymentSheet> {
  Map<String, dynamic>? _paiement;
  bool _busy = false;
  String? _error;

  String get _montant => Format.money((widget.order['total'] as num?) ?? 0);

  Future<void> _initier() async {
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final p = await ref.read(paymentRepositoryProvider).initiatePayment(widget.order['id'] as String);
      setState(() => _paiement = p);
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      setState(() => _busy = false);
    }
  }

  Future<void> _simuler() async {
    final id = _paiement?['id'] as String?;
    if (id == null) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final p = await ref.read(paymentRepositoryProvider).simulatePayment(id);
      setState(() => _paiement = p);
    } catch (e) {
      setState(() => _error = e.toString());
    } finally {
      setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final statut = _paiement?['statut'] as String? ?? 'en_attente';
    final confirme = statut == 'confirme';

    return Padding(
      padding: EdgeInsets.fromLTRB(20, 20, 20, MediaQuery.of(context).viewInsets.bottom + 20),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(l10n.payTitle, style: Theme.of(context).textTheme.titleLarge),
          const SizedBox(height: 8),
          Text('${l10n.payAmount} : $_montant'),
          const SizedBox(height: 16),
          if (_paiement != null) ...[
            ListTile(
              contentPadding: EdgeInsets.zero,
              leading: Icon(confirme ? Icons.check_circle : Icons.schedule, color: confirme ? PlechapColors.success : null),
              title: Text(_paiement!['reference'] as String? ?? ''),
              subtitle: Text('${l10n.payStatus} : $statut'),
            ),
            if (!confirme)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Text(l10n.paySimulateHint, style: Theme.of(context).textTheme.bodySmall),
              ),
          ],
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(top: 8),
              child: Text(_error!, style: TextStyle(color: Theme.of(context).colorScheme.error)),
            ),
          const SizedBox(height: 16),
          if (confirme)
            FilledButton(onPressed: () => Navigator.pop(context), child: Text(l10n.done))
          else if (_paiement == null)
            FilledButton(
              onPressed: _busy ? null : _initier,
              child: _busy ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2)) : Text(l10n.payInitiate),
            )
          else
            FilledButton.tonal(
              onPressed: _busy ? null : _simuler,
              child: _busy ? const SizedBox(height: 20, width: 20, child: CircularProgressIndicator(strokeWidth: 2)) : Text(l10n.paySimulate),
            ),
        ],
      ),
    );
  }
}
