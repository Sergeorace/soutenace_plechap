import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../auth/providers.dart';

final _adminDashboardProvider =
    FutureProvider.autoDispose<Map<String, dynamic>>(
      (ref) async => Map<String, dynamic>.from(
        await ref.watch(apiClientProvider).get('/admin/dashboard') as Map,
      ),
    );

/// Tableau de bord admin (maquette) : KPI + commandes des 7 derniers jours.
class AdminDashboardScreen extends ConsumerWidget {
  const AdminDashboardScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final dash = ref.watch(_adminDashboardProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.adminDashboard)),
      body: dash.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (d) => RefreshIndicator(
          onRefresh: () async => ref.invalidate(_adminDashboardProvider),
          child: ListView(
            padding: const EdgeInsets.all(16),
            children: [
              GridView.count(
                crossAxisCount: 2,
                shrinkWrap: true,
                physics: const NeverScrollableScrollPhysics(),
                mainAxisSpacing: 8,
                crossAxisSpacing: 8,
                childAspectRatio: 1.6,
                children: [
                  _kpi(context, l10n.kpiUsers, d['utilisateurs']),
                  _kpi(
                    context,
                    l10n.kpiActiveShops,
                    '${d['boutiques_actives']}/${d['boutiques']}',
                  ),
                  _kpi(context, l10n.kpiOrders, d['commandes']),
                  _kpi(
                    context,
                    l10n.kpiOrdersInProgress,
                    d['commandes_en_cours'],
                  ),
                  _kpi(
                    context,
                    l10n.kpiActiveDeliveries,
                    d['livraisons_actives'],
                  ),
                  _kpi(context, l10n.kpiOpenLitiges, d['litiges_ouverts']),
                  _kpi(context, l10n.kpiOpenTickets, d['tickets_ouverts']),
                  _kpi(
                    context,
                    l10n.kpiActiveSubscriptions,
                    d['abonnements_actifs'],
                  ),
                ],
              ),
              const SizedBox(height: 24),
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(16),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        l10n.ordersLast7Days,
                        style: Theme.of(context).textTheme.titleMedium,
                      ),
                      const SizedBox(height: 16),
                      _OrdersChart(raw: d['commandes_par_jour']),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _kpi(BuildContext context, String label, Object? value) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.center,
          children: [
            Text(
              value?.toString() ?? '0',
              style: Theme.of(context).textTheme.titleLarge
                  ?.copyWith(color: PlechapColors.orange),
            ),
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
}

/// Histogramme simple des commandes sur 7 jours (pas de lib de chart).
class _OrdersChart extends StatelessWidget {
  const _OrdersChart({required this.raw});

  final Object? raw;

  @override
  Widget build(BuildContext context) {
    final counts = <DateTime, int>{};
    if (raw is Map) {
      for (final e in (raw as Map).entries) {
        final day = DateTime.tryParse(e.key.toString());
        if (day != null) {
          counts[DateTime(day.year, day.month, day.day)] =
              (e.value as num?)?.toInt() ?? 0;
        }
      }
    }
    final days = List.generate(
      7,
      (i) => DateTime.now().subtract(Duration(days: 6 - i)),
    );
    final normalized = [
      for (final d0 in days) DateTime(d0.year, d0.month, d0.day),
    ];
    final values = [for (final d0 in normalized) counts[d0] ?? 0];
    final max = values.fold<int>(0, (a, b) => a > b ? a : b);

    return SizedBox(
      height: 140,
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
                    Text(
                      '${values[i]}',
                      style: Theme.of(context).textTheme.labelSmall,
                    ),
                    const SizedBox(height: 4),
                    Container(
                      height: max == 0 ? 4.0 : 4.0 + 80.0 * values[i] / max,
                      decoration: BoxDecoration(
                        color: PlechapColors.orange,
                        borderRadius: const BorderRadius.vertical(
                          top: Radius.circular(4),
                        ),
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      '${normalized[i].day}',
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
