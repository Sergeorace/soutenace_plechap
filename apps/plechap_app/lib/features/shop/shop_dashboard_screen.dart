import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../../shared/app_bottom_nav.dart';
import '../../shared/app_header.dart';
import 'providers.dart';

final _dashboardProvider = FutureProvider.autoDispose
    .family<Map<String, dynamic>, String>(
      (ref, shopId) => ref.watch(shopRepositoryProvider).dashboard(shopId),
    );
final _statsProvider = FutureProvider.autoDispose
    .family<Map<String, dynamic>, String>(
      (ref, shopId) => ref.watch(shopRepositoryProvider).stats(shopId),
    );

/// Tableau de bord boutique (maquette) : nom, CA du jour, statistiques,
/// graphique 7 jours, top articles, accès rapides.
class ShopDashboardScreen extends ConsumerWidget {
  const ShopDashboardScreen({super.key, required this.shopId});

  final String shopId;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final dash = ref.watch(_dashboardProvider(shopId));
    final stats = ref.watch(_statsProvider(shopId));
    ref.read(activeShopIdProvider.notifier).select(shopId);

    return Scaffold(
      bottomNavigationBar: const AppBottomNav(),
      body: Column(
        children: [
          const AppHeader(),
          Expanded(
            child: dash.when(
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
                    if (d['boutique'] is Map)
                      Padding(
                        padding: const EdgeInsets.only(bottom: 12),
                        child: Text(
                          (d['boutique'] as Map)['nom'] as String? ?? '',
                          style: Theme.of(context).textTheme.titleLarge,
                        ),
                      ),
                    // Carte « CA du jour » (maquette).
                    Card(
                      color: PlechapColors.orange,
                      child: Padding(
                        padding: const EdgeInsets.all(20),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              l10n.todayRevenue,
                              style: TextStyle(
                                color: PlechapColors.white.withValues(alpha: 0.7),
                                fontSize: 13,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              Format.money((d['ca_aujourdhui'] as num?) ?? 0),
                              style: const TextStyle(
                                color: PlechapColors.white,
                                fontSize: 28,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                            const SizedBox(height: 4),
                            Text(
                              l10n.ordersTodayCount(
                                (d['commandes_aujourdhui'] as num?)?.toInt() ??
                                    0,
                              ),
                              style: TextStyle(
                                color: PlechapColors.white.withValues(alpha: 0.7),
                                fontSize: 12,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: 12),
                    GridView.count(
                      crossAxisCount: 2,
                      shrinkWrap: true,
                      physics: const NeverScrollableScrollPhysics(),
                      mainAxisSpacing: 8,
                      crossAxisSpacing: 8,
                      childAspectRatio: 2.2,
                      children: [
                        _kpi(
                          context,
                          l10n.ordersInProgress,
                          '${d['commandes_en_cours'] ?? 0}',
                        ),
                        _kpi(
                          context,
                          l10n.articlesPublished,
                          '${d['articles_publies'] ?? 0}',
                        ),
                        _kpi(
                          context,
                          l10n.outOfStock,
                          '${d['articles_epuises'] ?? 0}',
                        ),
                        _kpi(
                          context,
                          l10n.todayOrders,
                          '${d['commandes_aujourdhui'] ?? 0}',
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    // Accès rapides (onglets maquette).
                    Wrap(
                      spacing: 8,
                      children: [
                        ActionChip(
                          avatar: const Icon(
                            Icons.receipt_long_outlined,
                            size: 18,
                          ),
                          label: Text(l10n.shopOrders),
                          onPressed: () =>
                              context.push('/boutiques/$shopId/commandes'),
                        ),
                        ActionChip(
                          avatar: const Icon(
                            Icons.inventory_2_outlined,
                            size: 18,
                          ),
                          label: Text(l10n.myArticles),
                          onPressed: () =>
                              context.push('/boutiques/$shopId/articles'),
                        ),
                        ActionChip(
                          avatar: const Icon(Icons.settings_outlined, size: 18),
                          label: Text(l10n.shopSettings),
                          onPressed: () =>
                              context.push('/boutiques/$shopId/parametres'),
                        ),
                        ActionChip(
                          avatar: const Icon(Icons.star_outline, size: 18),
                          label: Text(l10n.shopAvis),
                          onPressed: () =>
                              context.push('/boutiques/$shopId/avis'),
                        ),
                      ],
                    ),
                    const SizedBox(height: 16),
                    stats.when(
                      loading: () =>
                          const Center(child: CircularProgressIndicator()),
                      error: (_, _) => Text(l10n.errorGeneric),
                      data: (s) {
                        final parJour = (s['par_jour'] as List? ?? const []);
                        final caPeriode = parJour.fold<num>(
                          0,
                          (sum, e) => sum + ((e as Map)['ca'] as num? ?? 0),
                        );
                        final top = (s['top_articles'] as List? ?? const []);
                        return Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            _kpiWide(
                              context,
                              l10n.revenuePeriod(
                                (s['periode_jours'] as num?)?.toInt() ?? 30,
                              ),
                              Format.money(caPeriode),
                            ),
                            const SizedBox(height: 12),
                            if (parJour.isNotEmpty) ...[
                              Text(
                                l10n.ordersLast7Days,
                                style: Theme.of(context).textTheme.titleSmall,
                              ),
                              const SizedBox(height: 8),
                              _WeekChart(parJour: parJour),
                              const SizedBox(height: 16),
                            ],
                            Text(
                              l10n.topArticles,
                              style: Theme.of(context).textTheme.titleSmall,
                            ),
                            const SizedBox(height: 8),
                            if (top.isEmpty)
                              Text(l10n.noResults)
                            else
                              for (final t in top)
                                ListTile(
                                  dense: true,
                                  leading: const Icon(
                                    Icons.leaderboard_outlined,
                                  ),
                                  title: Text(
                                    (t as Map)['article_id'] as String? ?? '',
                                  ),
                                  trailing: Text(
                                    '${t['quantite']} · ${Format.money((t['ca'] as num?) ?? 0)}',
                                  ),
                                ),
                          ],
                        );
                      },
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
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
            Text(
              label,
              style: Theme.of(context).textTheme.bodySmall,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }

  Widget _kpiWide(BuildContext context, String label, String value) {
    return Card(
      child: ListTile(
        leading: const Icon(Icons.trending_up, color: PlechapColors.orange),
        title: Text(value, style: Theme.of(context).textTheme.titleMedium),
        subtitle: Text(label),
      ),
    );
  }
}

/// Mini-histogramme des commandes des 7 derniers jours.
class _WeekChart extends StatelessWidget {
  const _WeekChart({required this.parJour});

  final List parJour;

  @override
  Widget build(BuildContext context) {
    final byDay = <String, num>{};
    for (final e in parJour) {
      final m = e as Map;
      byDay[m['jour']?.toString() ?? ''] = (m['nb'] as num?) ?? 0;
    }
    final days = List.generate(7, (i) {
      final d = DateTime.now().subtract(Duration(days: 6 - i));
      return '${d.year}-${d.month.toString().padLeft(2, '0')}-${d.day.toString().padLeft(2, '0')}';
    });
    final values = [for (final d in days) (byDay[d] ?? 0).toDouble()];
    final max = values.fold<double>(0, (a, b) => a > b ? a : b);

    return SizedBox(
      height: 110,
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          for (var i = 0; i < days.length; i++)
            Expanded(
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 3),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.end,
                  children: [
                    Container(
                      height: max == 0 ? 4.0 : 4.0 + 70.0 * values[i] / max,
                      decoration: BoxDecoration(
                        color: PlechapColors.orange,
                        borderRadius: const BorderRadius.vertical(
                          top: Radius.circular(4),
                        ),
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      days[i].substring(8),
                      style: Theme.of(context).textTheme.labelSmall,
                    ),
                  ],
                ),
              ),
            ),
        ],
      ),
    );
  }
}
