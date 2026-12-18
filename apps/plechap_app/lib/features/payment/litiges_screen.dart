import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import 'providers.dart';

final _litigesProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) => ref.watch(paymentRepositoryProvider).myLitiges(),
);

/// Litiges déclarés par l'utilisateur (INC) : liste + création.
class LitigesScreen extends ConsumerWidget {
  const LitigesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final litiges = ref.watch(_litigesProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.litigesTitle)),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => showLitigeDialog(context, ref),
        icon: const Icon(Icons.add),
        label: Text(l10n.litigeNew),
      ),
      body: litiges.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (list) {
          if (list.isEmpty) {
            return Center(child: Text(l10n.litigesEmpty));
          }
          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(_litigesProvider),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: list.length,
              separatorBuilder: (_, _) => const SizedBox(height: 8),
              itemBuilder: (_, i) {
                final l = list[i];
                return Card(
                  child: ListTile(
                    leading: const Icon(Icons.gavel_outlined),
                    title: Text(l['motif'] as String? ?? ''),
                    subtitle: Text('${l['commande_numero'] ?? ''} · ${l['statut']}'),
                    trailing: Text(l['cree_le'] as String? ?? ''),
                  ),
                );
              },
            ),
          );
        },
      ),
    );
  }
}

/// Dialogue de déclaration d'un litige (depuis une commande ou livraison).
Future<void> showLitigeDialog(BuildContext context, WidgetRef ref, {String? commandeId, String? livraisonId}) {
  return showDialog<void>(
    context: context,
    builder: (_) => _LitigeDialog(commandeId: commandeId, livraisonId: livraisonId),
  );
}

class _LitigeDialog extends ConsumerStatefulWidget {
  const _LitigeDialog({this.commandeId, this.livraisonId});

  final String? commandeId;
  final String? livraisonId;

  @override
  ConsumerState<_LitigeDialog> createState() => _LitigeDialogState();
}

class _LitigeDialogState extends ConsumerState<_LitigeDialog> {
  final _description = TextEditingController();
  String _motif = 'litige_livraison';
  bool _busy = false;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final motifs = {
      'litige_livraison': l10n.litigeDelivery,
      'litige_produit': l10n.litigeProduct,
      'litige_paiement': l10n.litigePayment,
      'autre': l10n.litigeOther,
    };

    return AlertDialog(
      title: Text(l10n.litigeNew),
      content: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          DropdownButtonFormField<String>(
            initialValue: _motif,
            decoration: InputDecoration(labelText: l10n.litigeReason),
            items: [for (final e in motifs.entries) DropdownMenuItem(value: e.key, child: Text(e.value))],
            onChanged: (v) => setState(() => _motif = v ?? _motif),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _description,
            maxLines: 3,
            decoration: InputDecoration(labelText: l10n.litigeDescription, border: const OutlineInputBorder()),
          ),
        ],
      ),
      actions: [
        TextButton(onPressed: () => Navigator.pop(context), child: Text(l10n.cancel)),
        FilledButton(
          onPressed: _busy ? null : _submit,
          child: _busy ? const SizedBox(height: 18, width: 18, child: CircularProgressIndicator(strokeWidth: 2)) : Text(l10n.validate),
        ),
      ],
    );
  }

  Future<void> _submit() async {
    final l10n = AppLocalizations.of(context);
    setState(() => _busy = true);
    try {
      await ref.read(paymentRepositoryProvider).createLitige(
            commandeId: widget.commandeId,
            livraisonId: widget.livraisonId,
            motif: _motif,
            description: _description.text.trim().isEmpty ? null : _description.text.trim(),
          );
      ref.invalidate(_litigesProvider);
      if (mounted) {
        Navigator.pop(context);
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.litigeCreated)));
      }
    } catch (e) {
      if (mounted) {
        setState(() => _busy = false);
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }
}
