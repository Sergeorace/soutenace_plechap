import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../auth/providers.dart';

final _couriersProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) async {
    final data = await ref.watch(apiClientProvider).get('/admin/couriers');
    return [for (final l in (data as Map)['livreurs'] as List? ?? const []) Map<String, dynamic>.from(l as Map)];
  },
);

final _promoCodesProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) async {
    final data = await ref.watch(apiClientProvider).get('/admin/promo-codes');
    return [for (final c in (data as Map)['codes_promo'] as List? ?? const []) Map<String, dynamic>.from(c as Map)];
  },
);

final _zonesProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) async {
    final data = await ref.watch(apiClientProvider).get('/admin/zones');
    return [for (final z in (data as Map)['zones'] as List? ?? const []) Map<String, dynamic>.from(z as Map)];
  },
);

final _plansProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) async {
    final data = await ref.watch(apiClientProvider).get('/admin/plans');
    return [for (final p in (data as Map)['offres'] as List? ?? const []) Map<String, dynamic>.from(p as Map)];
  },
);

final _configProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) async {
    final data = await ref.watch(apiClientProvider).get('/admin/config');
    return [for (final c in (data as Map)['config'] as List? ?? const []) Map<String, dynamic>.from(c as Map)];
  },
);

/// Référentiels admin : validation livreurs + codes promo (RF-ADM-01/14).
class AdminReferentielsScreen extends ConsumerWidget {
  const AdminReferentielsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);

    return DefaultTabController(
      length: 5,
      child: Scaffold(
        appBar: AppBar(
          title: Text(l10n.adminReferentiels),
          bottom: TabBar(
            isScrollable: true,
            tabs: [
              Tab(text: l10n.couriersValidation),
              Tab(text: l10n.promoCodes),
              Tab(text: l10n.zones),
              Tab(text: l10n.subscriptionPlans),
              Tab(text: l10n.configTitle),
            ],
          ),
        ),
        body: TabBarView(
          children: [_CouriersTab(), _PromoCodesTab(), _ZonesTab(), _PlansTab(), _ConfigTab()],
        ),
      ),
    );
  }
}

class _CouriersTab extends ConsumerWidget {
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final couriers = ref.watch(_couriersProvider);

    return couriers.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (_, _) => Center(child: Text(l10n.errorGeneric)),
      data: (list) => list.isEmpty
          ? Center(child: Text(l10n.noResults))
          : ListView.separated(
              padding: const EdgeInsets.all(12),
              itemCount: list.length,
              separatorBuilder: (_, _) => const SizedBox(height: 8),
              itemBuilder: (_, i) {
                final l = list[i];
                final statut = l['statut_validation'] as String? ?? 'en_attente';
                return Card(
                  child: ListTile(
                    leading: const Icon(Icons.two_wheeler),
                    title: Text(l['nom'] as String? ?? l['telephone'] as String? ?? ''),
                    subtitle: Text('${l['vehicule'] ?? ''} · ${l['telephone'] ?? ''} · $statut'),
                    trailing: statut == 'en_attente'
                        ? Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              IconButton(
                                icon: const Icon(Icons.check, color: Colors.green),
                                onPressed: () => _setStatut(ref, l['id'] as String, 'valide'),
                              ),
                              IconButton(
                                icon: const Icon(Icons.close, color: Colors.red),
                                onPressed: () => _setStatut(ref, l['id'] as String, 'rejete'),
                              ),
                            ],
                          )
                        : null,
                  ),
                );
              },
            ),
    );
  }

  Future<void> _setStatut(WidgetRef ref, String id, String statut) async {
    await ref.read(apiClientProvider).patch('/admin/couriers/$id', data: {'statut_validation': statut});
    ref.invalidate(_couriersProvider);
  }
}

class _PromoCodesTab extends ConsumerWidget {
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final codes = ref.watch(_promoCodesProvider);

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.all(8),
          child: FilledButton.tonalIcon(
            icon: const Icon(Icons.add),
            label: Text(l10n.newPromoCode),
            onPressed: () => _creer(context, ref, l10n),
          ),
        ),
        Expanded(
          child: codes.when(
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (_, _) => Center(child: Text(l10n.errorGeneric)),
            data: (list) => list.isEmpty
                ? Center(child: Text(l10n.noResults))
                : ListView.separated(
                    padding: const EdgeInsets.symmetric(horizontal: 12),
                    itemCount: list.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 8),
                    itemBuilder: (_, i) {
                      final c = list[i];
                      return Card(
                        child: ListTile(
                          leading: const Icon(Icons.local_offer_outlined),
                          title: Text(c['code'] as String? ?? ''),
                          subtitle: Text('${c['type']} · ${c['valeur']} · ${c['utilisations'] ?? 0} util.'),
                          trailing: Switch(
                            value: c['actif'] == true,
                            onChanged: (v) async {
                              await ref.read(apiClientProvider).patch('/admin/promo-codes/${c['id']}', data: {'actif': v});
                              ref.invalidate(_promoCodesProvider);
                            },
                          ),
                        ),
                      );
                    },
                  ),
          ),
        ),
      ],
    );
  }

  Future<void> _creer(BuildContext context, WidgetRef ref, AppLocalizations l10n) async {
    final code = TextEditingController();
    final valeur = TextEditingController();
    String type = 'pourcentage';
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: Text(l10n.newPromoCode),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: code, decoration: InputDecoration(labelText: l10n.promoCode)),
              TextField(controller: valeur, keyboardType: TextInputType.number, decoration: InputDecoration(labelText: l10n.promoValue)),
              DropdownButtonFormField<String>(
                initialValue: type,
                items: const [
                  DropdownMenuItem(value: 'pourcentage', child: Text('%')),
                  DropdownMenuItem(value: 'montant_fixe', child: Text('XOF')),
                ],
                onChanged: (v) => setS(() => type = v ?? 'pourcentage'),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
            FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.create)),
          ],
        ),
      ),
    );
    if (ok == true && code.text.trim().isNotEmpty) {
      await ref.read(apiClientProvider).post('/admin/promo-codes', data: {
        'code': code.text.trim().toUpperCase(),
        'type': type,
        'valeur': double.tryParse(valeur.text) ?? 0,
        'devise': 'XOF',
      });
      ref.invalidate(_promoCodesProvider);
    }
  }
}

class _ZonesTab extends ConsumerWidget {
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final zones = ref.watch(_zonesProvider);

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.all(8),
          child: FilledButton.tonalIcon(
            icon: const Icon(Icons.add),
            label: Text(l10n.newZone),
            onPressed: () async {
              final nom = TextEditingController();
              final ok = await showDialog<bool>(
                context: context,
                builder: (ctx) => AlertDialog(
                  title: Text(l10n.newZone),
                  content: TextField(controller: nom, decoration: InputDecoration(labelText: l10n.zoneName)),
                  actions: [
                    TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
                    FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.create)),
                  ],
                ),
              );
              if (ok == true && nom.text.trim().isNotEmpty) {
                await ref.read(apiClientProvider).post('/admin/zones', data: {'nom': nom.text.trim()});
                ref.invalidate(_zonesProvider);
              }
            },
          ),
        ),
        Expanded(
          child: zones.when(
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (_, _) => Center(child: Text(l10n.errorGeneric)),
            data: (list) => ListView.separated(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              itemCount: list.length,
              separatorBuilder: (_, _) => const SizedBox(height: 8),
              itemBuilder: (_, i) {
                final z = list[i];
                return Card(
                  child: ListTile(
                    leading: const Icon(Icons.map_outlined),
                    title: Text(z['nom'] as String? ?? ''),
                    subtitle: Text(z['code_lieu'] as String? ?? ''),
                    trailing: IconButton(
                      icon: const Icon(Icons.delete_outline),
                      onPressed: () async {
                        await ref.read(apiClientProvider).delete('/admin/zones/${z['id']}');
                        ref.invalidate(_zonesProvider);
                      },
                    ),
                  ),
                );
              },
            ),
          ),
        ),
      ],
    );
  }
}

class _PlansTab extends ConsumerWidget {
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final plans = ref.watch(_plansProvider);

    return plans.when(
      loading: () => const Center(child: CircularProgressIndicator()),
      error: (_, _) => Center(child: Text(l10n.errorGeneric)),
      data: (list) => ListView.separated(
        padding: const EdgeInsets.all(12),
        itemCount: list.length,
        separatorBuilder: (_, _) => const SizedBox(height: 8),
        itemBuilder: (_, i) {
          final p = list[i];
          return Card(
            child: ListTile(
              leading: const Icon(Icons.workspace_premium_outlined),
              title: Text(p['libelle'] as String? ?? ''),
              subtitle: Text('${p['profil']} · ${p['prix_mensuel']} ${p['devise'] ?? 'XOF'} · ${p['code']}'),
              trailing: Switch(
                value: p['active'] == true,
                onChanged: (v) async {
                  await ref.read(apiClientProvider).patch('/admin/plans/${p['id']}', data: {'active': v});
                  ref.invalidate(_plansProvider);
                },
              ),
            ),
          );
        },
      ),
    );
  }
}

class _ConfigTab extends ConsumerWidget {
  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final config = ref.watch(_configProvider);

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.all(8),
          child: FilledButton.tonalIcon(
            icon: const Icon(Icons.add),
            label: Text(l10n.newConfig),
            onPressed: () => _editer(context, ref, l10n, null),
          ),
        ),
        Expanded(
          child: config.when(
            loading: () => const Center(child: CircularProgressIndicator()),
            error: (_, _) => Center(child: Text(l10n.errorGeneric)),
            data: (list) => ListView.separated(
              padding: const EdgeInsets.symmetric(horizontal: 12),
              itemCount: list.length,
              separatorBuilder: (_, _) => const SizedBox(height: 8),
              itemBuilder: (_, i) {
                final c = list[i];
                return Card(
                  child: ListTile(
                    leading: const Icon(Icons.tune),
                    title: Text(c['cle'] as String? ?? ''),
                    subtitle: Text('${c['valeur'] ?? ''}'),
                    onTap: () => _editer(context, ref, l10n, c),
                  ),
                );
              },
            ),
          ),
        ),
      ],
    );
  }

  Future<void> _editer(BuildContext context, WidgetRef ref, AppLocalizations l10n, Map<String, dynamic>? existant) async {
    final cle = TextEditingController(text: existant?['cle'] as String? ?? '');
    final valeur = TextEditingController(text: existant?['valeur']?.toString() ?? '');
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.configTitle),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(controller: cle, enabled: existant == null, decoration: InputDecoration(labelText: l10n.configKey)),
            TextField(controller: valeur, decoration: InputDecoration(labelText: l10n.configValue)),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.save)),
        ],
      ),
    );
    if (ok == true && cle.text.trim().isNotEmpty) {
      await ref.read(apiClientProvider).patch('/admin/config', data: {'cle': cle.text.trim(), 'valeur': valeur.text});
      ref.invalidate(_configProvider);
    }
  }
}
