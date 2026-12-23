import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../../shared/app_bottom_nav.dart';
import '../../shared/download_file.dart';
import 'providers.dart';

final _walletsProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) => ref.watch(paymentRepositoryProvider).wallets(),
);

/// Portefeuilles : soldes boutique/livreur/client + opérations (RF-PAI-07).
class WalletsScreen extends ConsumerWidget {
  const WalletsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final wallets = ref.watch(_walletsProvider);

    return Scaffold(
      bottomNavigationBar: const AppBottomNav(),
      appBar: AppBar(
        title: Text(l10n.walletsTitle),
        actions: [
          IconButton(
            icon: const Icon(Icons.download_outlined),
            tooltip: l10n.statementCsv,
            onPressed: () => _releve(context, ref, l10n),
          ),
        ],
      ),
      body: wallets.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (list) {
          if (list.isEmpty) {
            return Center(child: Text(l10n.walletsEmpty));
          }
          return RefreshIndicator(
            onRefresh: () async => ref.invalidate(_walletsProvider),
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [for (final p in list) _WalletCard(portefeuille: p)],
            ),
          );
        },
      ),
    );
  }

  /// Relevé CSV des opérations (RF-PAI-09).
  Future<void> _releve(
    BuildContext context,
    WidgetRef ref,
    AppLocalizations l10n,
  ) async {
    try {
      final bytes = await ref.read(paymentRepositoryProvider).statementCsv();
      await saveAndOpen(bytes, 'releve-portefeuille.csv');
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }
}

class _WalletCard extends StatelessWidget {
  const _WalletCard({required this.portefeuille});

  final Map<String, dynamic> portefeuille;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final type = portefeuille['type'] as String? ?? '';
    final ops = portefeuille['operations'] as List? ?? const [];

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  _typeLabel(l10n, type),
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                Text(
                  Format.money((portefeuille['solde'] as num?) ?? 0),
                  style: Theme.of(context).textTheme.titleMedium,
                ),
              ],
            ),
            for (final o in ops.cast<Map>())
              ListTile(
                dense: true,
                contentPadding: EdgeInsets.zero,
                leading: Icon(
                  o['type'] == 'debit' ? Icons.south_west : Icons.north_east,
                  size: 18,
                ),
                title: Text(o['libelle'] as String? ?? ''),
                subtitle: Text(o['date_op'] as String? ?? ''),
                trailing: Text(Format.money((o['montant'] as num?) ?? 0)),
              ),
          ],
        ),
      ),
    );
  }

  String _typeLabel(AppLocalizations l10n, String type) => switch (type) {
    'boutique' => l10n.walletShop,
    'livreur' => l10n.walletCourier,
    _ => l10n.walletClient,
  };
}
