import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import 'delivery_labels.dart';
import 'delivery_tracking_screen.dart';
import 'providers.dart';

final _deliveriesProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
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

class _DeliveryTile extends StatelessWidget {
  const _DeliveryTile({required this.delivery});

  final Map<String, dynamic> delivery;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final statut = delivery['statut'] as String? ?? '';
    final livreur = delivery['livreur'] as Map<String, dynamic>?;
    final adresse = delivery['adresse'] as Map<String, dynamic>?;

    return Card(
      child: ListTile(
        leading: const Icon(Icons.two_wheeler),
        title: Text(l10n.deliveryNumber(delivery['numero_suivi'] as String? ?? '')),
        subtitle: Text(
          [
            deliveryStatutLabelOf(l10n, statut),
            if (livreur?['nom'] != null) livreur!['nom'] as String,
            if (adresse?['quartier'] != null) adresse!['quartier'] as String,
          ].join(' · '),
        ),
        trailing: IconButton(
          icon: const Icon(Icons.my_location),
          tooltip: l10n.viewTracking,
          onPressed: () => Navigator.of(context).push(
            MaterialPageRoute(
              builder: (_) => DeliveryTrackingScreen(numero: delivery['numero_suivi'] as String),
            ),
          ),
        ),
        onTap: () => Navigator.of(context).push(
          MaterialPageRoute(
            builder: (_) => DeliveryTrackingScreen(numero: delivery['numero_suivi'] as String),
          ),
        ),
      ),
    );
  }
}
