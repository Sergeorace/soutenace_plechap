import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import 'providers.dart';

final _dashboardProvider = FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
  (ref, shopId) => ref.watch(shopRepositoryProvider).dashboard(shopId),
);
final _statsProvider = FutureProvider.autoDispose.family<Map<String, dynamic>, String>(
  (ref, shopId) => ref.watch(shopRepositoryProvider).stats(shopId),
);

/// Tableau de bord + statistiques boutique (RF-BOU-03/08, RF-RAP-01).
class ShopDashboardScreen extends ConsumerWidget {
  const ShopDashboardScreen({super.key, required this.shopId});

  final String shopId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final dash = ref.watch(_dashboardProvider(shopId));
    final stats = ref.watch(_statsProvider(shopId));

    return Scaffold(
      appBar: AppBar(title: Text(l10n.dashboard)),
      body: dash.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (d) => RefreshIndicator(
          onRefresh: () async {
            ref.invalidate(_dashboardProvider(shopId));
            ref.invalidate(_statsProvider(shopId));
          },
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              GridView.count(
                crossAxisCount: 2,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                mainAxisSpacing: 8,
                crossAxisSpacing: 8,
                childAspectRatio: 2.2,
                children: [
                  _kpi(context, l10n.todayOrders, '${d['commandes_aujourdhui'] ?? 0}'),
                  _kpi(context, l10n.todayRevenue, Format.money((d['ca_aujourdhui'] as num?) ?? 0)),
                  _kpi(context, l10n.ordersInProgress, '${d['commandes_en_cours'] ?? 0}'),
                  _kpi(context, l10n.articlesPublished, '${d['articles_publies'] ?? 0}'),
                ],
              ),
              const SizedBox(height: 16),
              Text(l10n.topArticles, style: Theme.of(context).textTheme.titleSmall),
              const SizedBox(height: 8),
              stats.when(
                loading: () => const Center(child: CircularProgressIndicator()),
                error: (_, _) => Text(l10n.errorGeneric),
                data: (s) {
                  final top = (s['top_articles'] as List? ?? const []);
                  if (top.isEmpty) {
                    return Text(l10n.noResults);
                  }
                  return Column(
                    children: [
                      for (final t in top)
                        ListTile(
                          dense: true,
                          leading: const Icon(Icons.leaderboard_outlined),
                          title: Text(t['article_id'] as String? ?? ''),
                          trailing: Text('${t['quantite']} · ${Format.money((t['ca'] as num?) ?? 0)}'),
                        ),
                    ],
                  );
                },
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _kpi(BuildContext context, String label, String value) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Text(value, style: Theme.of(context).textTheme.titleLarge),
            Text(label, style: Theme.of(context).textTheme.bodySmall, maxLines: 1, overflow: TextOverflow.ellipsis),
          ],
        ),
      ),
    );
  }
}
