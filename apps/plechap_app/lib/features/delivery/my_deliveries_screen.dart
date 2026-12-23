import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import 'delivery_chat_sheet.dart';
import 'delivery_labels.dart';
import '../../shared/app_bottom_nav.dart';
import 'delivery_tracking_screen.dart';
import 'providers.dart';

final _deliveriesProvider =
    FutureProvider.autoDispose<List<Map<String, dynamic>>>(
      (ref) => ref.watch(deliveryRepositoryProvider).myDeliveries(),
    );

/// Livraisons du client connecté (RF-SUI-01/04).
class MyDeliveriesScreen extends ConsumerWidget {
  const MyDeliveriesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final deliveries = ref.watch(_deliveriesProvider);

    return Scaffold(
      bottomNavigationBar: const AppBottomNav(),
      appBar: AppBar(title: Text(l10n.myDeliveries)),
      body: deliveries.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (list) {
          if (list.isEmpty) {
            return Center(child: Text(l10n.noMissions));
          }
          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(_deliveriesProvider),
            child: ListView.separated(
              padding: const EdgeInsets.all(16),
              itemCount: list.length,
              separatorBuilder: (_, _) => const SizedBox(height: 8),
              itemBuilder: (_, i) => _DeliveryTile(delivery: list[i]),
            ),
          );
        },
      ),
    );
  }
}

class _DeliveryTile extends ConsumerWidget {
  const _DeliveryTile({required this.delivery});

  final Map<String, dynamic> delivery;

  static const _reprogrammons = {
    'en_attente_livreur',
    'assignee',
    'acceptee',
    'en_route_retrait',
    'colis_recupere',
    'en_cours_livraison',
    'arrive_destination',
  };

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final statut = delivery['statut'] as String? ?? '';
    final livreur = delivery['livreur'] as Map<String, dynamic>?;
    final adresse = delivery['adresse'] as Map<String, dynamic>?;
    final peutReprogrammer = _reprogrammons.contains(statut);

    return Card(
      child: ListTile(
        leading: const Icon(Icons.two_wheeler),
        title: Text(
          l10n.deliveryNumber(delivery['numero_suivi'] as String? ?? ''),
        ),
        subtitle: Text(
          [
            deliveryStatutLabelOf(l10n, statut),
            if (livreur?['nom'] != null) livreur!['nom'] as String,
            if (adresse?['quartier'] != null) adresse!['quartier'] as String,
          ].join(' · '),
        ),
        trailing: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            if (peutReprogrammer)
              IconButton(
                icon: const Icon(Icons.event_repeat),
                tooltip: l10n.deliveryReschedule,
                onPressed: () => _reprogrammer(context, ref, l10n),
              ),
            IconButton(
              icon: const Icon(Icons.chat_bubble_outline),
              tooltip: l10n.chatTitle,
              onPressed: () =>
                  DeliveryChatSheet.show(context, delivery['id'] as String),
            ),
            IconButton(
              icon: const Icon(Icons.my_location),
              tooltip: l10n.viewTracking,
              onPressed: () => Navigator.of(context).push(
                MaterialPageRoute(
                  builder: (_) => DeliveryTrackingScreen(
                    numero: delivery['numero_suivi'] as String,
                  ),
                ),
              ),
            ),
          ],
        ),
        onTap: () => Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => DeliveryTrackingScreen(
              numero: delivery['numero_suivi'] as String,
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _reprogrammer(
    BuildContext context,
    WidgetRef ref,
    AppLocalizations l10n,
  ) async {
    final creneau = TextEditingController(
      text: delivery['creneau'] as String? ?? '',
    );
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.deliveryReschedule),
        content: TextField(
          controller: creneau,
          decoration: InputDecoration(
            labelText: l10n.deliveryRescheduleSlot,
            border: const OutlineInputBorder(),
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text(l10n.cancel),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(l10n.validate),
          ),
        ],
      ),
    );
    if (ok != true) return;
    try {
      await ref
          .read(deliveryRepositoryProvider)
          .rescheduleDelivery(
            delivery['id'] as String,
            creneau: creneau.text.trim().isEmpty ? null : creneau.text.trim(),
          );
      ref.invalidate(_deliveriesProvider);
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(l10n.deliveryRescheduled)));
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }
}
