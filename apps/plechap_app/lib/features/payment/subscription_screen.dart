import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import 'providers.dart';

final _subscriptionProvider = FutureProvider.autoDispose<Map<String, dynamic>>(
  (ref) => ref.watch(paymentRepositoryProvider).mySubscription(),
);

final _plansProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) => ref.watch(paymentRepositoryProvider).plans(),
);

/// Abonnements : offre courante + catalogue des offres (RF-ABO-01/02/04).
class SubscriptionScreen extends ConsumerWidget {
  const SubscriptionScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final sub = ref.watch(_subscriptionProvider);
    final plans = ref.watch(_plansProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.subscriptionTitle)),
      body: sub.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (data) {
          final abonnement = data['abonnement'] as Map<String, dynamic>?;
          final offre = data['offre'] as Map<String, dynamic>?;
          return RefreshIndicator(
            onRefresh: () async {
              ref.invalidate(_subscriptionProvider);
              ref.invalidate(_plansProvider);
            },
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Card(
                  child: ListTile(
                    leading: const Icon(Icons.workspace_premium_outlined),
                    title: Text(offre?['libelle'] as String? ?? l10n.subscriptionFree),
                    subtitle: Text(
                      abonnement == null
                          ? l10n.subscriptionNone
                          : '${abonnement['statut']} · ${abonnement['echeance'] ?? ''}',
                    ),
                    trailing: abonnement?['statut'] == 'actif'
                        ? TextButton(
                            onPressed: () => _resilier(context, ref, l10n),
                            child: Text(l10n.subscriptionCancel, style: TextStyle(color: Theme.of(context).colorScheme.error)),
                          )
                        : null,
                  ),
                ),
                const SizedBox(height: 16),
                Text(l10n.subscriptionPlans, style: Theme.of(context).textTheme.titleMedium),
                const SizedBox(height: 8),
                ...plans.when(
                  loading: () => [const Center(child: CircularProgressIndicator())],
                  error: (_, _) => [Text(l10n.errorGeneric)],
                  data: (list) => [
                    for (final p in list)
                      _PlanCard(
                        plan: p,
                        currentOffreId: offre?['id'] as String?,
                        hasActiveAbonnement: abonnement?['statut'] == 'actif',
                      ),
                  ],
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  Future<void> _resilier(BuildContext context, WidgetRef ref, AppLocalizations l10n) async {
    try {
      await ref.read(paymentRepositoryProvider).cancelSubscription();
      ref.invalidate(_subscriptionProvider);
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }
}

class _PlanCard extends ConsumerWidget {
  const _PlanCard({required this.plan, required this.currentOffreId, required this.hasActiveAbonnement});

  final Map<String, dynamic> plan;
  final String? currentOffreId;
  final bool hasActiveAbonnement;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final prix = (plan['prix_mensuel'] as num?) ?? 0;
    final actif = plan['id'] == currentOffreId;

    return Card(
      child: ListTile(
        title: Text(plan['libelle'] as String? ?? ''),
        subtitle: Text(
          '${plan['profil']} · ${prix == 0 ? l10n.subscriptionFree : '${Format.money(prix)}/mois'}'
          '${(plan['limite_articles'] as num?) != null ? ' · ${l10n.subscriptionMaxArticles(plan['limite_articles'])}' : ''}',
        ),
        trailing: actif
            ? Chip(label: Text(l10n.subscriptionCurrent), visualDensity: VisualDensity.compact)
            : FilledButton.tonal(
                onPressed: () => _souscrire(context, ref, l10n),
                child: Text(l10n.subscriptionChoose),
              ),
      ),
    );
  }

  Future<void> _souscrire(BuildContext context, WidgetRef ref, AppLocalizations l10n) async {
    try {
      // Abonnement déjà actif → changement d'offre (RF-ABO-05), sinon souscription.
      final res = hasActiveAbonnement
          ? await ref.read(paymentRepositoryProvider).changeSubscription(plan['id'] as String)
          : await ref.read(paymentRepositoryProvider).subscribe(plan['id'] as String);
      ref.invalidate(_subscriptionProvider);
      if (!context.mounted) return;
      final paiement = res['paiement'] as Map<String, dynamic>?;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(paiement == null ? l10n.subscriptionActivated : l10n.subscriptionPaymentPending)),
      );
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }
}
