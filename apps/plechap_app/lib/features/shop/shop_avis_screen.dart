import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../auth/providers.dart';

final _avisProvider = FutureProvider.autoDispose.family<List<Map<String, dynamic>>, String>(
  (ref, shopId) async {
    final data = await ref.watch(apiClientProvider).get('/boutiques/$shopId/avis');
    return [for (final a in (data as Map)['avis'] as List? ?? const []) Map<String, dynamic>.from(a as Map)];
  },
);

/// Avis reçus par la boutique + réponse du commerçant (RF-EVA-05).
class ShopAvisScreen extends ConsumerWidget {
  const ShopAvisScreen({super.key, required this.shopId});

  final String shopId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final avis = ref.watch(_avisProvider(shopId));

    return Scaffold(
      appBar: AppBar(title: Text(l10n.shopAvis)),
      body: avis.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (list) => list.isEmpty
            ? Center(child: Text(l10n.noResults))
            : ListView.separated(
                padding: const EdgeInsets.all(12),
                itemCount: list.length,
                separatorBuilder: (_, _) => const SizedBox(height: 8),
                itemBuilder: (_, i) => _AvisCard(avis: list[i], shopId: shopId),
              ),
      ),
    );
  }
}

class _AvisCard extends ConsumerWidget {
  const _AvisCard({required this.avis, required this.shopId});

  final Map<String, dynamic> avis;
  final String shopId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final reponse = avis['reponse'] as String?;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Text('★ ${avis['note'] ?? '-'}', style: const TextStyle(color: PlechapColors.warning)),
                const SizedBox(width: 8),
                Expanded(child: Text(avis['auteur'] as String? ?? '', style: Theme.of(context).textTheme.bodySmall)),
              ],
            ),
            if ((avis['commentaire'] as String?)?.isNotEmpty ?? false)
              Padding(padding: const EdgeInsets.only(top: 4), child: Text(avis['commentaire'] as String)),
            if (reponse != null && reponse.isNotEmpty)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Text('↳ $reponse', style: Theme.of(context).textTheme.bodySmall),
              )
            else
              Align(
                alignment: Alignment.centerRight,
                child: TextButton.icon(
                  icon: const Icon(Icons.reply, size: 18),
                  label: Text(l10n.replyAvis),
                  onPressed: () => _repondre(context, ref, l10n),
                ),
              ),
          ],
        ),
      ),
    );
  }

  Future<void> _repondre(BuildContext context, WidgetRef ref, AppLocalizations l10n) async {
    final ctrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.replyAvis),
        content: TextField(controller: ctrl, maxLines: 3, decoration: InputDecoration(hintText: l10n.replyAvisHint)),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.send)),
        ],
      ),
    );
    if (ok == true && ctrl.text.trim().length >= 2) {
      try {
        await ref.read(apiClientProvider).post('/avis/${avis['id']}/reply', data: {'reponse': ctrl.text.trim()});
        ref.invalidate(_avisProvider(shopId));
      } catch (_) {
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.errorGeneric)));
        }
      }
    }
  }
}
