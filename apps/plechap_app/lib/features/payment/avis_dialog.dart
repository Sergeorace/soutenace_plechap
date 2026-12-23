import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import 'providers.dart';

/// Dialogue d'évaluation d'une boutique après livraison (RF-EVA).
Future<void> showAvisDialog(
  BuildContext context,
  WidgetRef ref, {
  required String boutiqueId,
  String? commandeId,
}) {
  return showDialog<void>(
    context: context,
    builder: (_) => _AvisDialog(boutiqueId: boutiqueId, commandeId: commandeId),
  );
}

class _AvisDialog extends ConsumerStatefulWidget {
  const _AvisDialog({required this.boutiqueId, this.commandeId});

  final String boutiqueId;
  final String? commandeId;

  @override
  ConsumerState<_AvisDialog> createState() => _AvisDialogState();
}

class _AvisDialogState extends ConsumerState<_AvisDialog> {
  int _note = 5;
  final _commentaire = TextEditingController();
  bool _busy = false;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return AlertDialog(
      title: Text(l10n.avisTitle),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              for (var i = 1; i <= 5; i++)
                IconButton(
                  icon: Icon(i <= _note ? Icons.star : Icons.star_border, color: PlechapColors.warning),
                  onPressed: () => setState(() => _note = i),
                ),
            ],
          ),
          TextField(
            controller: _commentaire,
            maxLines: 2,
            decoration: InputDecoration(labelText: l10n.avisComment, border: const OutlineInputBorder()),
          ),
        ],
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context), child: Text(l10n.cancel)),
        FilledButton(onPressed: _busy ? null : _submit, child: Text(l10n.validate)),
      ],
    );
  }

  Future<void> _submit() async {
    setState(() => _busy = true);
    try {
      await ref.read(paymentRepositoryProvider).createAvis(
            cibleType: 'boutique',
            cibleId: widget.boutiqueId,
            note: _note,
            commentaire: _commentaire.text.trim().isEmpty ? null : _commentaire.text.trim(),
            commandeId: widget.commandeId,
          );
      if (mounted) {
        Navigator.pop(context);
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(AppLocalizations.of(context).avisSent)));
      }
    } catch (e) {
      if (mounted) {
        setState(() => _busy = false);
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }
}
