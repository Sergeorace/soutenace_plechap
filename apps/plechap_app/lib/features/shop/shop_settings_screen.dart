import 'package:material_ui/material_ui.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import 'providers.dart';

/// Paramètres boutique : frais, employés, livreurs privés (RF-BOU-04/09, RF-CPT-06, RF-PAI-03).
class ShopSettingsScreen extends ConsumerStatefulWidget {
  const ShopSettingsScreen({super.key, required this.shopId});

  final String shopId;

  @override
  ConsumerState<ShopSettingsScreen> createState() => _ShopSettingsScreenState();
}

class _ShopSettingsScreenState extends ConsumerState<ShopSettingsScreen> {
  late final Future<
    ({
      Map<String, dynamic> shop,
      List<Map<String, dynamic>> employes,
      List<Map<String, dynamic>> livreurs,
    })
  >
  _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<
    ({
      Map<String, dynamic> shop,
      List<Map<String, dynamic>> employes,
      List<Map<String, dynamic>> livreurs,
    })
  >
  _load() async {
    final repo = ref.read(shopRepositoryProvider);
    final results = await Future.wait([
      repo.shop(widget.shopId),
      repo.employees(widget.shopId),
      repo.couriers(widget.shopId),
    ]);
    return (
      shop: results[0] as Map<String, dynamic>,
      employes: results[1] as List<Map<String, dynamic>>,
      livreurs: results[2] as List<Map<String, dynamic>>,
    );
  }

  void _reload() => setState(() => _future = _load());

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    ref.read(activeShopIdProvider.notifier).select(widget.shopId);
    return Scaffold(
      appBar: AppBar(title: Text(l10n.shopSettings)),
      body: FutureBuilder(
        future: _future,
        builder: (context, snap) {
          if (snap.connectionState != ConnectionState.done) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snap.hasError) {
            return Center(child: Text(l10n.errorGeneric));
          }
          final data = snap.data!;
          return ListView(
            padding: const EdgeInsets.all(16),
            children: [
              _SettingsCard(
                shopId: widget.shopId,
                shop: data.shop,
                onSaved: _reload,
              ),
              const SizedBox(height: 16),
              _EmployeesSection(
                shopId: widget.shopId,
                employes: data.employes,
                onChanged: _reload,
              ),
              const SizedBox(height: 16),
              _CouriersSection(
                shopId: widget.shopId,
                livreurs: data.livreurs,
                onChanged: _reload,
              ),
            ],
          );
        },
      ),
    );
  }
}

class _SettingsCard extends ConsumerStatefulWidget {
  const _SettingsCard({
    required this.shopId,
    required this.shop,
    required this.onSaved,
  });

  final String shopId;
  final Map<String, dynamic> shop;
  final VoidCallback onSaved;

  @override
  ConsumerState<_SettingsCard> createState() => _SettingsCardState();
}

class _SettingsCardState extends ConsumerState<_SettingsCard> {
  final _seuilCtrl = TextEditingController();
  String _payeur = 'client';
  final Set<String> _moyens = {};
  bool _saving = false;

  static const _methodes = ['especes', 'mobile_money', 'carte'];

  @override
  void initState() {
    super.initState();
    final p =
        (widget.shop['parametres'] as Map?)?.cast<String, dynamic>() ??
        const {};
    _payeur = p['payeur_frais'] as String? ?? 'client';
    _seuilCtrl.text = (p['seuil_livraison_offerte'] as num? ?? 0).toString();
    _moyens.addAll([
      for (final m in (p['moyens_paiement'] as List? ?? const [])) m.toString(),
    ]);
  }

  @override
  void dispose() {
    _seuilCtrl.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    final l10n = AppLocalizations.of(context);
    setState(() => _saving = true);
    try {
      await ref.read(shopRepositoryProvider).updateSettings(widget.shopId, {
        'payeur_frais': _payeur,
        'seuil_livraison_offerte': int.tryParse(_seuilCtrl.text) ?? 0,
        'moyens_paiement': _moyens.toList(),
      });
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(l10n.settingsSaved)));
        widget.onSaved();
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              l10n.shopSettings,
              style: Theme.of(context).textTheme.titleMedium,
            ),
            const SizedBox(height: 12),
            DropdownButtonFormField<String>(
              initialValue: _payeur,
              decoration: InputDecoration(labelText: l10n.feePayer),
              items: [
                DropdownMenuItem(
                  value: 'client',
                  child: Text(l10n.feePayerClient),
                ),
                DropdownMenuItem(
                  value: 'boutique',
                  child: Text(l10n.feePayerShop),
                ),
              ],
              onChanged: (v) => setState(() => _payeur = v ?? 'client'),
            ),
            const SizedBox(height: 12),
            TextField(
              controller: _seuilCtrl,
              keyboardType: TextInputType.number,
              decoration: InputDecoration(
                labelText: l10n.freeDeliveryThreshold,
              ),
            ),
            const SizedBox(height: 12),
            Text(
              l10n.paymentMethods,
              style: Theme.of(context).textTheme.bodySmall,
            ),
            Wrap(
              spacing: 8,
              children: [
                for (final m in _methodes)
                  FilterChip(
                    label: Text(_methodLabel(l10n, m)),
                    selected: _moyens.contains(m),
                    onSelected: (sel) => setState(
                      () => sel ? _moyens.add(m) : _moyens.remove(m),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 16),
            FilledButton(
              onPressed: _saving ? null : _save,
              child: Text(l10n.save),
            ),
          ],
        ),
      ),
    );
  }

  String _methodLabel(AppLocalizations l10n, String m) => switch (m) {
    'especes' => l10n.methodCash,
    'mobile_money' => l10n.mobileMoney,
    'carte' => l10n.methodCard,
    _ => m,
  };
}

class _EmployeesSection extends ConsumerWidget {
  const _EmployeesSection({
    required this.shopId,
    required this.employes,
    required this.onChanged,
  });

  final String shopId;
  final List<Map<String, dynamic>> employes;
  final VoidCallback onChanged;

  Future<void> _addEmployee(BuildContext context, WidgetRef ref) async {
    final l10n = AppLocalizations.of(context);
    final telCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.addEmployee),
        content: TextField(
          controller: telCtrl,
          keyboardType: TextInputType.phone,
          decoration: InputDecoration(
            labelText: l10n.phoneLabel,
            hintText: l10n.phoneHint,
          ),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text(l10n.cancel),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(l10n.confirm),
          ),
        ],
      ),
    );
    if (ok != true || !context.mounted) return;
    try {
      await ref
          .read(shopRepositoryProvider)
          .addEmployee(shopId, telephone: telCtrl.text.trim());
      onChanged();
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  l10n.employees,
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                TextButton.icon(
                  onPressed: () => _addEmployee(context, ref),
                  icon: const Icon(Icons.person_add_alt),
                  label: Text(l10n.addEmployee),
                ),
              ],
            ),
            if (employes.isEmpty) Text(l10n.noEmployees),
            for (final e in employes)
              ListTile(
                dense: true,
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.badge_outlined),
                title: Text(_employeeLabel(e)),
                subtitle: Text(_droitsLabel(l10n, e)),
                trailing: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Switch(
                      value: e['actif'] == true,
                      onChanged: (v) async {
                        await ref
                            .read(shopRepositoryProvider)
                            .updateEmployee(
                              shopId,
                              e['id'] as String,
                              actif: v,
                            );
                        onChanged();
                      },
                    ),
                    IconButton(
                      icon: const Icon(Icons.delete_outline),
                      onPressed: () async {
                        await ref
                            .read(shopRepositoryProvider)
                            .removeEmployee(shopId, e['id'] as String);
                        onChanged();
                      },
                    ),
                  ],
                ),
              ),
          ],
        ),
      ),
    );
  }

  String _employeeLabel(Map<String, dynamic> e) {
    final u = (e['utilisateur'] as Map?)?.cast<String, dynamic>();
    final nom = [u?['prenom'], u?['nom']].whereType<String>().join(' ');
    return nom.isNotEmpty ? nom : (u?['telephone'] as String? ?? '?');
  }

  String _droitsLabel(AppLocalizations l10n, Map<String, dynamic> e) {
    final droits = (e['droits'] as List? ?? const []).join(', ');
    return droits.isEmpty ? l10n.allRights : droits;
  }
}

class _CouriersSection extends ConsumerWidget {
  const _CouriersSection({
    required this.shopId,
    required this.livreurs,
    required this.onChanged,
  });

  final String shopId;
  final List<Map<String, dynamic>> livreurs;
  final VoidCallback onChanged;

  Future<void> _addCourier(BuildContext context, WidgetRef ref) async {
    final l10n = AppLocalizations.of(context);
    List<Map<String, dynamic>> dispo;
    try {
      dispo = await ref.read(shopRepositoryProvider).availableCouriers();
    } catch (_) {
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(l10n.errorGeneric)));
      }
      return;
    }
    if (!context.mounted) return;
    final attachees = livreurs.map((l) => l['id'] as String).toSet();
    final candidats = dispo.where((l) => !attachees.contains(l['id'])).toList();
    if (candidats.isEmpty) {
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(l10n.noCouriersAvailable)));
      return;
    }
    String? choisi;
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: Text(l10n.addCourier),
          content: DropdownButtonFormField<String>(
            initialValue: choisi,
            decoration: InputDecoration(labelText: l10n.selectCourier),
            items: [
              for (final c in candidats)
                DropdownMenuItem(
                  value: c['id'] as String,
                  child: Text(
                    '${c['nom'] ?? c['telephone'] ?? '?'} — ${c['vehicule'] ?? ''}',
                  ),
                ),
            ],
            onChanged: (v) => setDlg(() => choisi = v),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(ctx, false),
              child: Text(l10n.cancel),
            ),
            FilledButton(
              onPressed: () => Navigator.pop(ctx, choisi != null),
              child: Text(l10n.confirm),
            ),
          ],
        ),
      ),
    );
    if (ok != true || choisi == null || !context.mounted) return;
    try {
      await ref.read(shopRepositoryProvider).addCourier(shopId, choisi!);
      onChanged();
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                Text(
                  l10n.privateCouriers,
                  style: Theme.of(context).textTheme.titleMedium,
                ),
                TextButton.icon(
                  onPressed: () => _addCourier(context, ref),
                  icon: const Icon(Icons.two_wheeler_outlined),
                  label: Text(l10n.addCourier),
                ),
              ],
            ),
            if (livreurs.isEmpty) Text(l10n.noCouriers),
            for (final l in livreurs)
              ListTile(
                dense: true,
                contentPadding: EdgeInsets.zero,
                leading: const Icon(Icons.two_wheeler_outlined),
                title: Text(_courierLabel(l)),
                subtitle: Text('${l['vehicule'] ?? ''} ${l['plaque'] ?? ''}'),
                trailing: IconButton(
                  icon: const Icon(Icons.link_off),
                  onPressed: () async {
                    await ref
                        .read(shopRepositoryProvider)
                        .removeCourier(shopId, l['id'] as String);
                    onChanged();
                  },
                ),
              ),
          ],
        ),
      ),
    );
  }

  String _courierLabel(Map<String, dynamic> l) {
    final u = (l['utilisateur'] as Map?)?.cast<String, dynamic>();
    final nom = [u?['prenom'], u?['nom']].whereType<String>().join(' ');
    return nom.isNotEmpty ? nom : (u?['telephone'] as String? ?? '?');
  }
}
