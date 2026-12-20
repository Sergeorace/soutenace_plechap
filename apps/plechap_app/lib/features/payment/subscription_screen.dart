import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../../shared/download_file.dart';
import 'providers.dart';

final _subscriptionProvider = FutureProvider.autoDispose<Map<String, dynamic>>(
  (ref) => ref.watch(paymentRepositoryProvider).mySubscription(),
);

final _invoicesProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) => ref.watch(paymentRepositoryProvider).invoices(),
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
                _SimulateCard(),
                const SizedBox(height: 16),
                _InvoicesSection(),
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

/// Liste des factures d'abonnement avec téléchargement PDF (RF-ABO-10).
class _InvoicesSection extends ConsumerWidget {
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final invoices = ref.watch(_invoicesProvider);
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(l10n.subscriptionInvoices, style: Theme.of(context).textTheme.titleMedium),
        const SizedBox(height: 8),
        ...invoices.when(
          loading: () => [const Center(child: CircularProgressIndicator())],
          error: (_, _) => [Text(l10n.errorGeneric)],
          data: (list) => list.isEmpty
              ? [Text(l10n.subscriptionNoInvoices, style: Theme.of(context).textTheme.bodySmall)]
              : [
                  for (final f in list)
                    ListTile(
                      dense: true,
                      contentPadding: EdgeInsets.zero,
                      leading: const Icon(Icons.receipt_long_outlined),
                      title: Text('${f['numero']} — ${Format.money((f['montant'] as num?) ?? 0)}'),
                      subtitle: Text('${f['statut']} · ${f['emise_le'] ?? ''}'),
                      trailing: IconButton(
                        icon: const Icon(Icons.picture_as_pdf_outlined),
                        tooltip: l10n.downloadPdf,
                        onPressed: () => _download(context, ref, f['id'] as String, f['numero'] as String?),
                      ),
                    ),
                ],
        ),
      ],
    );
  }

  Future<void> _download(BuildContext context, WidgetRef ref, String id, String? numero) async {
    try {
      final bytes = await ref.read(paymentRepositoryProvider).invoicePdf(id);
      await saveAndOpen(bytes, 'facture-${numero ?? id}.pdf');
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

/// Simulateur d'économie vs offre gratuite (RF-ABO-11).
class _SimulateCard extends ConsumerStatefulWidget {
  @override
  ConsumerState<_SimulateCard> createState() => _SimulateCardState();
}

class _SimulateCardState extends ConsumerState<_SimulateCard> {
  String _profil = 'commercant';
  final _ca = TextEditingController(text: '100000');
  Map<String, dynamic>? _resultat;
  bool _chargement = false;

  @override
  void dispose() {
    _ca.dispose();
    super.dispose();
  }

  Future<void> _simuler() async {
    setState(() => _chargement = true);
    try {
      final r = await ref.read(paymentRepositoryProvider).simulate(_profil, double.tryParse(_ca.text) ?? 0);
      if (mounted) {
        setState(() {
          _resultat = r['simulation'] as Map<String, dynamic>?;
          _chargement = false;
        });
      }
    } catch (_) {
      if (mounted) {
        setState(() {
          _resultat = null;
          _chargement = false;
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    final sim = _resultat;

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(l10n.simulateTitle, style: Theme.of(context).textTheme.titleSmall),
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: DropdownButtonFormField<String>(
                    initialValue: _profil,
                    decoration: const InputDecoration(isDense: true),
                    items: const [
                      DropdownMenuItem(value: 'commercant', child: Text('Commerçant')),
                      DropdownMenuItem(value: 'livreur', child: Text('Livreur')),
                    ],
                    onChanged: (v) => setState(() => _profil = v ?? 'commercant'),
                  ),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: TextField(
                    controller: _ca,
                    keyboardType: TextInputType.number,
                    decoration: InputDecoration(labelText: l10n.simulateCa, isDense: true),
                  ),
                ),
                IconButton(icon: const Icon(Icons.calculate), onPressed: _chargement ? null : _simuler),
              ],
            ),
            if (sim != null) ...[
              const SizedBox(height: 8),
              Text('${l10n.simulateFree}: ${Format.money((sim['gratuit'] as Map)['cout_total'] as num? ?? 0)}'),
              Text('${l10n.simulatePro}: ${Format.money((sim['pro'] as Map)['cout_total'] as num? ?? 0)}'),
              Text(
                '${l10n.simulateSavings}: ${Format.money((sim['economie'] as num?) ?? 0)}',
                style: TextStyle(color: Theme.of(context).colorScheme.primary, fontWeight: FontWeight.w700),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
