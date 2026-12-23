import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../../shared/app_bottom_nav.dart';
import 'providers.dart';

/// Mes boutiques + création (RF-BOU-01/07, RF-CPT-05).
class MyShopsScreen extends ConsumerWidget {
  const MyShopsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final shopsAsync = ref.watch(_myShopsProvider);

    return Scaffold(
      bottomNavigationBar: const AppBottomNav(),
      appBar: AppBar(title: Text(l10n.myShops)),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => context.push('/devenir-commercant'),
        icon: const Icon(Icons.add_business_outlined),
        label: Text(l10n.createShop),
      ),
      body: shopsAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (shops) => shops.isEmpty
            ? Center(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(l10n.noResults),
                    const SizedBox(height: 12),
                    FilledButton(
                      onPressed: () => context.push('/devenir-commercant'),
                      child: Text(l10n.createShop),
                    ),
                  ],
                ),
              )
            : ListView.separated(
                padding: const EdgeInsets.all(16),
                itemCount: shops.length,
                separatorBuilder: (_, _) => const SizedBox(height: 8),
                itemBuilder: (_, i) {
                  final s = shops[i];
                  return Card(
                    child: ListTile(
                      leading: CircleAvatar(
                        backgroundColor: PlechapColors.orangePale,
                        child: Text(
                          (s['nom'] as String? ?? '?')[0].toUpperCase(),
                        ),
                      ),
                      title: Text(s['nom'] as String? ?? ''),
                      subtitle: Text(
                        _statutLabel(l10n, s['statut'] as String? ?? ''),
                      ),
                      trailing: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          IconButton(
                            icon: const Icon(Icons.dashboard_outlined),
                            tooltip: l10n.dashboard,
                            onPressed: () {
                              ref
                                  .read(activeShopIdProvider.notifier)
                                  .select(s['id'] as String);
                              context.push('/boutiques/${s['id']}/dashboard');
                            },
                          ),
                          IconButton(
                            icon: const Icon(Icons.settings_outlined),
                            tooltip: l10n.shopSettings,
                            onPressed: () {
                              ref
                                  .read(activeShopIdProvider.notifier)
                                  .select(s['id'] as String);
                              context.push('/boutiques/${s['id']}/parametres');
                            },
                          ),
                          IconButton(
                            icon: const Icon(Icons.star_outline),
                            tooltip: l10n.shopAvis,
                            onPressed: () {
                              ref
                                  .read(activeShopIdProvider.notifier)
                                  .select(s['id'] as String);
                              context.push('/boutiques/${s['id']}/avis');
                            },
                          ),
                          IconButton(
                            icon: const Icon(Icons.receipt_long_outlined),
                            tooltip: l10n.shopOrders,
                            onPressed: () {
                              ref
                                  .read(activeShopIdProvider.notifier)
                                  .select(s['id'] as String);
                              context.push('/boutiques/${s['id']}/commandes');
                            },
                          ),
                          const Icon(Icons.chevron_right),
                        ],
                      ),
                      onTap: () {
                        ref
                            .read(activeShopIdProvider.notifier)
                            .select(s['id'] as String);
                        context.push('/boutiques/${s['id']}/articles');
                      },
                    ),
                  );
                },
              ),
      ),
    );
  }

  String _statutLabel(AppLocalizations l10n, String statut) => switch (statut) {
    'active' => l10n.statePublished,
    'en_attente' => l10n.pendingValidation,
    'rejetee' => l10n.reject,
    'suspendue' => l10n.suspend,
    'fermee' => l10n.stateArchived,
    _ => statut,
  };
}

final _myShopsProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) => ref.watch(shopRepositoryProvider).myShops(),
);

/// Formulaire de création de boutique (RF-BOU-01).
class ShopFormScreen extends ConsumerStatefulWidget {
  const ShopFormScreen({super.key});

  @override
  ConsumerState<ShopFormScreen> createState() => _ShopFormScreenState();
}

class _ShopFormScreenState extends ConsumerState<ShopFormScreen> {
  final _form = GlobalKey<FormState>();
  final _nom = TextEditingController();
  final _description = TextEditingController();
  final _adresse = TextEditingController();
  bool _saving = false;
  String? _error;

  @override
  void dispose() {
    _nom.dispose();
    _description.dispose();
    _adresse.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (!(_form.currentState?.validate() ?? false)) return;
    setState(() {
      _saving = true;
      _error = null;
    });
    try {
      await ref
          .read(shopRepositoryProvider)
          .createShop(
            nom: _nom.text.trim(),
            description: _description.text.trim(),
            adresseRetrait: _adresse.text.trim(),
          );
      ref.invalidate(_myShopsProvider);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).shopCreated)),
        );
        context.pop();
      }
    } on Failure catch (e) {
      setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.createShop)),
      body: Form(
        key: _form,
        child: ListView(
          padding: const EdgeInsets.all(20),
          children: [
            TextFormField(
              controller: _nom,
              decoration: InputDecoration(labelText: l10n.shopName),
              validator: (v) =>
                  (v == null || v.trim().isEmpty) ? l10n.errorGeneric : null,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _description,
              decoration: InputDecoration(labelText: l10n.shopDescription),
              maxLines: 3,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _adresse,
              decoration: InputDecoration(labelText: l10n.shopAddress),
            ),
            if (_error != null) ...[
              const SizedBox(height: 12),
              Text(_error!, style: TextStyle(color: PlechapColors.danger)),
            ],
            const SizedBox(height: 24),
            FilledButton(
              onPressed: _saving ? null : _submit,
              child: _saving
                  ? const SizedBox(
                      height: 20,
                      width: 20,
                      child: CircularProgressIndicator(strokeWidth: 2),
                    )
                  : Text(l10n.createShop),
            ),
          ],
        ),
      ),
    );
  }
}
