import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import 'delivery_labels.dart';
import 'delivery_tracking_screen.dart';
import 'providers.dart';

final _shopDeliveriesProvider = FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
  (ref, shopId) => ref.watch(deliveryRepositoryProvider).shopDeliveries(shopId),
);

/// File des livraisons d'une boutique (RF-LIV-04/05) : attribution manuelle
/// ou offre automatique 60 s aux livreurs disponibles.
class ShopDeliveriesScreen extends ConsumerWidget {
  const ShopDeliveriesScreen({super.key, required this.shopId});

  final String shopId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final data = ref.watch(_shopDeliveriesProvider(shopId));

    return Scaffold(
      appBar: AppBar(title: Text(l10n.shopDeliveries)),
      body: data.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (d) {
          final list = [for (final l in (d['livraisons'] as List? ?? const [])) Map<String, dynamic>.from(l as Map)];
          if (list.isEmpty) return Center(child: Text(l10n.noMissions));
          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(_shopDeliveriesProvider(shopId)),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: list.length,
              separatorBuilder: (_, _) => const SizedBox(height: 8),
              itemBuilder: (_, i) => _LivraisonCard(shopId: shopId, livraison: list[i]),
            ),
          );
        },
      ),
    );
  }
}

class _LivraisonCard extends ConsumerWidget {
  const _LivraisonCard({required this.shopId, required this.livraison});

  final String shopId;
  final Map<String, dynamic> livraison;

  bool get _attribuable => ['en_attente_livreur', 'assignee', 'echec_livraison'].contains(livraison['statut']);

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final livreur = livraison['livreur'] as Map<String, dynamic>?;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(l10n.deliveryNumber(livraison['numero_suivi'] as String? ?? ''),
                      style: const TextStyle(fontWeight: FontWeight.w700)),
                ),
                Text(deliveryStatutLabelOf(l10n, livraison['statut'] as String? ?? '')),
              ],
            ),
            const SizedBox(height: 4),
            Text('${l10n.orderNumber(livraison['commande_numero'] as String? ?? '')} · ${livreur?['nom'] ?? l10n.dlvWaitingCourier}'),
            if (_attribuable) ...[
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                children: [
                  OutlinedButton.icon(
                    icon: const Icon(Icons.person_search, size: 18),
                    label: Text(l10n.assignCourier),
                    onPressed: () => _assigner(context, ref),
                  ),
                  FilledButton.tonalIcon(
                    icon: const Icon(Icons.send, size: 18),
                    label: Text(l10n.sendOffers),
                    onPressed: () => _offres(context, ref, l10n),
                  ),
                ],
              ),
            ],
            const SizedBox(height: 4),
            TextButton.icon(
              icon: const Icon(Icons.my_location, size: 18),
              label: Text(l10n.viewTracking),
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute(
                  builder: (_) => DeliveryTrackingScreen(numero: livraison['numero_suivi'] as String),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _assigner(BuildContext context, WidgetRef ref) async {
    final l10n = AppLocalizations.of(context);
    List<Map<String, dynamic>> livreurs;
    try {
      livreurs = await ref.read(deliveryRepositoryProvider).couriers();
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
      return;
    }
    if (!context.mounted) return;
    if (livreurs.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.noMissions)));
      return;
    }

    final choisi = await showModalBottomSheet<Map<String, dynamic>>(
      context: context,
      builder: (ctx) => SafeArea(
        child: ListView(
          shrinkWrap: true,
          children: [
            for (final l in livreurs)
              ListTile(
                leading: const Icon(Icons.two_wheeler),
                title: Text('${l['nom'] ?? ''} · ${l['vehicule'] ?? ''}'),
                subtitle: Text('${l['telephone'] ?? ''} · ${l['disponibilite'] ?? ''}'),
                onTap: () => Navigator.pop(ctx, l),
              ),
          ],
        ),
      ),
    );
    if (choisi == null) return;

    try {
      await ref.read(deliveryRepositoryProvider).assignDelivery(livraison['id'] as String, choisi['id'] as String);
      ref.invalidate(_shopDeliveriesProvider(shopId));
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  Future<void> _offres(BuildContext context, WidgetRef ref, AppLocalizations l10n) async {
    try {
      await ref.read(deliveryRepositoryProvider).sendOffers(livraison['id'] as String);
      ref.invalidate(_shopDeliveriesProvider(shopId));
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.offersSent(1))));
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }
}
