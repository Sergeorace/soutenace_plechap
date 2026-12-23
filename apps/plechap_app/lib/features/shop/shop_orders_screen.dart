import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_l10n/plechap_l10n.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../delivery/shop_deliveries_screen.dart';
import '../order/cart_controller.dart';
import '../../shared/app_bottom_nav.dart';
import '../order/my_orders_screen.dart';
import 'providers.dart' as shop_providers;

final _shopOrdersProvider = FutureProvider.autoDispose
    .family<Map<String, dynamic>, ({String shopId, String? statut})>(
      (ref, args) => ref
          .watch(orderRepositoryProvider)
          .shopOrders(args.shopId, statut: args.statut),
    );

/// File des commandes d'une boutique (RF-CMD-06/08) : transitions de cycle
/// de vie, refus motivé, commande manuelle.
class ShopOrdersScreen extends ConsumerStatefulWidget {
  const ShopOrdersScreen({super.key, required this.shopId, this.shopNom});

  final String shopId;
  final String? shopNom;

  @override
  ConsumerState<ShopOrdersScreen> createState() => _ShopOrdersScreenState();
}

class _ShopOrdersScreenState extends ConsumerState<ShopOrdersScreen> {
  String? _filtre;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);
    ref
        .read(shop_providers.activeShopIdProvider.notifier)
        .select(widget.shopId);
    final result = ref.watch(
      _shopOrdersProvider((shopId: widget.shopId, statut: _filtre)),
    );

    return Scaffold(
      bottomNavigationBar: const AppBottomNav(),
      appBar: AppBar(
        title: Text('${l10n.shopOrders} — ${widget.shopNom ?? ''}'),
        actions: [
          IconButton(
            icon: const Icon(Icons.two_wheeler),
            tooltip: AppLocalizations.of(context).shopDeliveries,
            onPressed: () => Navigator.of(context).push(
              MaterialPageRoute(
                builder: (_) => ShopDeliveriesScreen(shopId: widget.shopId),
              ),
            ),
          ),
          IconButton(
            icon: const Icon(Icons.add_shopping_cart),
            tooltip: l10n.manualOrder,
            onPressed: _commandeManuelle,
          ),
        ],
      ),
      body: Column(
        children: [
          SizedBox(
            height: 48,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
              children: [
                _filtreChip(l10n, null, l10n.seeAll),
                _filtreChip(
                  l10n,
                  'en_attente_confirmation',
                  l10n.statusPending,
                ),
                _filtreChip(l10n, 'confirmee', l10n.statusConfirmed),
                _filtreChip(l10n, 'en_preparation', l10n.statusPreparing),
                _filtreChip(l10n, 'en_livraison', l10n.statusInDelivery),
                _filtreChip(l10n, 'livree', l10n.statusDelivered),
                _filtreChip(l10n, 'annulee', l10n.statusCancelled),
              ],
            ),
          ),
          Expanded(
            child: result.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => Center(child: Text(l10n.errorGeneric)),
              data: (data) {
                final commandes = (data['commandes'] as List? ?? const [])
                    .cast<Map<String, dynamic>>();
                if (commandes.isEmpty) {
                  return Center(child: Text(l10n.cartEmpty));
                }
                return RefreshIndicator(
                  onRefresh: () async => ref.invalidate(
                    _shopOrdersProvider((
                      shopId: widget.shopId,
                      statut: _filtre,
                    )),
                  ),
                  child: ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: commandes.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 8),
                    itemBuilder: (_, i) => _CommandeTile(
                      shopId: widget.shopId,
                      commande: commandes[i],
                      onChanged: () => ref.invalidate(
                        _shopOrdersProvider((
                          shopId: widget.shopId,
                          statut: _filtre,
                        )),
                      ),
                    ),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }

  Widget _filtreChip(AppLocalizations l10n, String? statut, String label) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: ChoiceChip(
        label: Text(label),
        selected: _filtre == statut,
        onSelected: (_) => setState(() => _filtre = statut),
      ),
    );
  }

  Future<void> _commandeManuelle() async {
    final l10n = AppLocalizations.of(context);
    final clientNom = TextEditingController();
    final clientTel = TextEditingController();
    String? mode = 'especes';
    // Sélection simple : quantité 1 par article publié de la boutique.
    final articles = await _articlesBoutique();
    if (!mounted) return;
    if (articles.isEmpty) {
      ScaffoldMessenger.of(context)
          .showSnackBar(SnackBar(content: Text(l10n.noResults)));
      return;
    }

    final selectionnes = <String, int>{};
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setDlg) => AlertDialog(
          title: Text(l10n.manualOrder),
          content: SizedBox(
            width: double.maxFinite,
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  for (final a in articles)
                    CheckboxListTile(
                      dense: true,
                      title: Text(
                        '${a['titre']} — ${Format.money((a['prix'] as num?) ?? 0)}',
                      ),
                      value: selectionnes.containsKey(a['id']),
                      onChanged: (v) => setDlg(() {
                        if (v == true) {
                          selectionnes[a['id'] as String] = 1;
                        } else {
                          selectionnes.remove(a['id']);
                        }
                      }),
                    ),
                  TextField(
                    controller: clientNom,
                    decoration: InputDecoration(labelText: l10n.clientName),
                  ),
                  TextField(
                    controller: clientTel,
                    decoration: InputDecoration(labelText: l10n.clientPhone),
                  ),
                  DropdownButtonFormField<String>(
                    initialValue: mode,
                    decoration: InputDecoration(labelText: l10n.paymentMethod),
                    items: [
                      DropdownMenuItem(
                        value: 'especes',
                        child: Text(l10n.payCash),
                      ),
                      DropdownMenuItem(
                        value: 'mobile_money',
                        child: Text(l10n.mobileMoney),
                      ),
                      DropdownMenuItem(
                        value: 'a_la_livraison',
                        child: Text(l10n.payOnDelivery),
                      ),
                    ],
                    onChanged: (v) => mode = v,
                  ),
                ],
              ),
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
      ),
    );

    if (ok != true || selectionnes.isEmpty) return;

    try {
      await ref
          .read(orderRepositoryProvider)
          .manualOrder(
            widget.shopId,
            lignes: [
              for (final e in selectionnes.entries)
                {'article_id': e.key, 'quantite': e.value},
            ],
            clientNom: clientNom.text.trim().isEmpty
                ? null
                : clientNom.text.trim(),
            clientTelephone: clientTel.text.trim().isEmpty
                ? null
                : clientTel.text.trim(),
            modePaiement: mode,
          );
      ref.invalidate(
        _shopOrdersProvider((shopId: widget.shopId, statut: _filtre)),
      );
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(l10n.orderCreated)));
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  Future<List<Map<String, dynamic>>> _articlesBoutique() async {
    try {
      final data = await ref
          .read(shop_providers.shopRepositoryProvider)
          .articles(widget.shopId, etat: 'publie');
      return [
        for (final a
            in (data['articles'] as List? ?? data['data'] as List? ?? const []))
          Map<String, dynamic>.from(a as Map),
      ];
    } catch (_) {
      return const [];
    }
  }
}

class _CommandeTile extends ConsumerWidget {
  const _CommandeTile({
    required this.shopId,
    required this.commande,
    required this.onChanged,
  });

  final String shopId;
  final Map<String, dynamic> commande;
  final VoidCallback onChanged;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final statut = commande['statut'] as String? ?? '';

    return Card(
      child: ListTile(
        title: Text(l10n.orderNumber(commande['numero'] as String? ?? '')),
        subtitle: Text(
          '${commande['client']?['nom'] ?? commande['utilisateur']?['nom'] ?? '—'} · ${statutLabelOf(l10n, statut)}',
        ),
        trailing: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(Format.money((commande['total'] as num?) ?? 0)),
            const Icon(Icons.chevron_right),
          ],
        ),
        onTap: () => _detail(context, ref, l10n, statut),
      ),
    );
  }

  Future<void> _detail(
    BuildContext context,
    WidgetRef ref,
    AppLocalizations l10n,
    String statut,
  ) async {
    final detail = await ref
        .read(orderRepositoryProvider)
        .shopOrder(shopId, commande['id'] as String);
    if (!context.mounted) return;

    final actions = <Widget>[];
    void addAction(
      String label,
      Future<void> Function() fn, {
      bool danger = false,
    }) {
      actions.add(
        TextButton(
          onPressed: () async {
            Navigator.pop(context);
            try {
              await fn();
              onChanged();
            } catch (e) {
              if (context.mounted) {
                ScaffoldMessenger.of(context)
                    .showSnackBar(SnackBar(content: Text(e.toString())));
              }
            }
          },
          child: Text(
            label,
            style: TextStyle(color: danger ? PlechapColors.danger : null),
          ),
        ),
      );
    }

    // Transitions disponibles côté commerçant.
    const suite = {
      'en_attente_confirmation': ['confirmee', 'annulee'],
      'en_attente_paiement': ['confirmee', 'annulee'],
      'confirmee': ['en_preparation', 'annulee'],
      'en_preparation': ['prete', 'annulee'],
      'prete': ['en_livraison'],
      'en_livraison': ['livree'],
      'livree': ['cloturee'],
    };
    for (final s in suite[statut] ?? const <String>[]) {
      addAction(
        _labelFor(l10n, s),
        () => ref
            .read(orderRepositoryProvider)
            .updateOrderStatus(shopId, commande['id'] as String, s),
      );
    }
    // Confirmation dédiée (décrémente le stock côté serveur).
    if (['en_attente_confirmation', 'en_attente_paiement'].contains(statut)) {
      actions.add(
        TextButton(
          onPressed: () async {
            Navigator.pop(context);
            try {
              await ref
                  .read(orderRepositoryProvider)
                  .confirmOrder(shopId, commande['id'] as String);
              onChanged();
            } catch (e) {
              if (context.mounted) {
                ScaffoldMessenger.of(context)
                    .showSnackBar(SnackBar(content: Text(e.toString())));
              }
            }
          },
          child: Text(l10n.confirm),
        ),
      );
    }
    if ([
      'en_attente_confirmation',
      'en_attente_paiement',
      'confirmee',
    ].contains(statut)) {
      actions.add(
        TextButton(
          onPressed: () async {
            final motif = await _motifDialog(context, l10n);
            if (motif == null || !context.mounted) return;
            try {
              await ref
                  .read(orderRepositoryProvider)
                  .rejectOrder(shopId, commande['id'] as String, motif);
              onChanged();
            } catch (e) {
              if (context.mounted) {
                ScaffoldMessenger.of(context)
                    .showSnackBar(SnackBar(content: Text(e.toString())));
              }
            }
          },
          child: Text(
            l10n.rejectOrder,
            style: const TextStyle(color: PlechapColors.danger),
          ),
        ),
      );
    }

    await showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.orderDetail),
        content: SizedBox(
          width: double.maxFinite,
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  '${l10n.orderNumber(detail['numero'] as String? ?? '')} · ${statutLabelOf(l10n, detail['statut'] as String? ?? '')}',
                ),
                const SizedBox(height: 8),
                for (final l in (detail['lignes'] as List? ?? const []))
                  Text(
                    '• ${(l as Map)['article']?['titre'] ?? ''} × ${l['quantite']} — ${Format.money(((l['prix_unitaire'] as num?) ?? 0) * ((l['quantite'] as num?) ?? 1))}',
                  ),
                const Divider(),
                Text(
                  '${l10n.subtotal} : ${Format.money((detail['total'] as num?) ?? 0)}',
                ),
                Text(
                  '${l10n.deliveryFee} : ${Format.money((detail['frais_livraison'] as num?) ?? 0)}',
                ),
                if (detail['client'] != null)
                  Text(
                    '${l10n.clientName} : ${detail['client']['nom'] ?? ''} — ${detail['client']['telephone'] ?? ''}',
                  ),
              ],
            ),
          ),
        ),
        actions: actions,
      ),
    );
  }

  String _labelFor(AppLocalizations l10n, String s) => switch (s) {
    'confirmee' => l10n.statusConfirmed,
    'en_preparation' => l10n.statusPreparing,
    'prete' => l10n.statusReady,
    'en_livraison' => l10n.statusInDelivery,
    'livree' => l10n.statusDelivered,
    'cloturee' => l10n.statusClosed,
    'annulee' => l10n.statusCancelled,
    _ => s,
  };

  Future<String?> _motifDialog(BuildContext context, AppLocalizations l10n) {
    final ctrl = TextEditingController();
    return showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.rejectReason),
        content: TextField(controller: ctrl, maxLines: 2),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx),
            child: Text(l10n.cancel),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, ctrl.text.trim()),
            child: Text(l10n.rejectOrder),
          ),
        ],
      ),
    );
  }
}
