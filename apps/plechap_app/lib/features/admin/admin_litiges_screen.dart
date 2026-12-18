import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../payment/providers.dart';

final _adminLitigesProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) => ref.watch(paymentRepositoryProvider).adminLitiges(),
);

/// File admin des litiges (INC/ADM) : filtre par statut + décision.
class AdminLitigesScreen extends ConsumerWidget {
  const AdminLitigesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final litiges = ref.watch(_adminLitigesProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.adminLitigesTitle)),
      body: litiges.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (list) {
          if (list.isEmpty) {
            return Center(child: Text(l10n.litigesEmpty));
          }
          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(_adminLitigesProvider),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: list.length,
              separatorBuilder: (_, _) => const SizedBox(height: 8),
              itemBuilder: (_, i) => _LitigeAdminCard(litige: list[i]),
            ),
          );
        },
      ),
    );
  }
}

class _LitigeAdminCard extends ConsumerWidget {
  const _LitigeAdminCard({required this.litige});

  final Map<String, dynamic> litige;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final statut = litige['statut'] as String? ?? '';
    final decisions = ['en_cours', 'en_attente_preuves', 'resolu', 'rejete', 'clos'];

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(litige['motif'] as String? ?? '', style: Theme.of(context).textTheme.titleSmall),
                ),
                Chip(label: Text(statut), visualDensity: VisualDensity.compact),
              ],
            ),
            if ((litige['description'] as String? ?? '').isNotEmpty)
              Text(litige['description'] as String, style: Theme.of(context).textTheme.bodySmall),
            Text(
              '${litige['utilisateur']?['nom'] ?? ''} ${litige['utilisateur']?['telephone'] ?? ''}',
              style: Theme.of(context).textTheme.bodySmall,
            ),
            const SizedBox(height: 8),
            Wrap(
              spacing: 8,
              children: [
                for (final d in decisions)
                  if (d != statut)
                    TextButton(
                      onPressed: () => _resolve(context, ref, l10n, d),
                      child: Text(_decisionLabel(l10n, d)),
                    ),
              ],
            ),
          ],
        ),
      ),
    );
  }

  String _decisionLabel(AppLocalizations l10n, String d) => switch (d) {
        'resolu' => l10n.litigeResolveDone,
        'rejete' => l10n.litigeResolveReject,
        'clos' => l10n.litigeResolveClose,
        'en_cours' => l10n.litigeInProgress,
        _ => l10n.litigeAwaitEvidence,
      };

  Future<void> _resolve(BuildContext context, WidgetRef ref, AppLocalizations l10n, String decision) async {
    final controller = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(_decisionLabel(l10n, decision)),
        content: TextField(
          controller: controller,
          maxLines: 2,
          decoration: InputDecoration(labelText: l10n.litigeComment, border: const OutlineInputBorder()),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.validate)),
        ],
      ),
    );
    if (ok != true) return;
    try {
      await ref.read(paymentRepositoryProvider).resolveLitige(
            litige['id'] as String,
            decision,
            commentaire: controller.text.trim().isEmpty ? null : controller.text.trim(),
          );
      ref.invalidate(_adminLitigesProvider);
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }
}
