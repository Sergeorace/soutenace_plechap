import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_l10n/plechap_l10n.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../../shared/download_file.dart';
import '../payment/avis_dialog.dart';
import '../payment/litiges_screen.dart';
import '../../shared/app_bottom_nav.dart';
import '../../shared/app_header.dart';
import '../payment/payment_sheet.dart';
import 'cart_controller.dart';

final _ordersProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) => ref.watch(orderRepositoryProvider).myOrders(),
);

/// Libellé localisé d'un statut de commande (partagé avec l'espace commerçant).
String statutLabelOf(AppLocalizations l10n, String s) => switch (s) {
  'en_attente_paiement' ||
  'en_attente_confirmation' ||
  'panier' => l10n.statusPending,
  'confirmee' => l10n.statusConfirmed,
  'en_preparation' => l10n.statusPreparing,
  'prete' => l10n.statusReady,
  'en_livraison' => l10n.statusInDelivery,
  'livree' => l10n.statusDelivered,
  'cloturee' => l10n.statusClosed,
  'annulee' => l10n.statusCancelled,
  'en_litige' || 'retournee' || 'echec_livraison' => l10n.statusDisputed,
  _ => s,
};

/// Historique des commandes client (RF-CMD-05/10) : statuts, annulation, WhatsApp.
class MyOrdersScreen extends ConsumerWidget {
  const MyOrdersScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final orders = ref.watch(_ordersProvider);

    return Scaffold(
      bottomNavigationBar: const AppBottomNav(),
      body: Column(
        children: [
          const AppHeader(),
          Expanded(
            child: orders.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => Center(child: Text(l10n.errorGeneric)),
              data: (list) {
                if (list.isEmpty) {
                  return Center(child: Text(l10n.cartEmpty));
                }
                return RefreshIndicator(
                  onRefresh: () async => ref.invalidate(_ordersProvider),
                  child: ListView.separated(
                    padding: const EdgeInsets.all(16),
                    itemCount: list.length,
                    separatorBuilder: (_, _) => const SizedBox(height: 8),
                    itemBuilder: (_, i) => _OrderCard(order: list[i]),
                  ),
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

class _OrderCard extends ConsumerWidget {
  const _OrderCard({required this.order});

  final Map<String, dynamic> order;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final statut = order['statut'] as String? ?? '';
    final boutique = order['boutique'] as Map<String, dynamic>?;
    final annulable = [
      'panier',
      'en_attente_paiement',
      'en_attente_confirmation',
      'confirmee',
      'en_preparation',
    ].contains(statut);
    final payable = statut == 'en_attente_paiement';
    final livree = ['livree', 'cloturee'].contains(statut);
    final boutiqueId = boutique?['id'] as String?;

    return Card(
      child: ExpansionTile(
        title: Text(l10n.orderNumber(order['numero'] as String? ?? '')),
        subtitle: Text(
          '${boutique?['nom'] ?? ''} · ${statutLabelOf(l10n, statut)}',
        ),
        trailing: Text(Format.money((order['total'] as num?) ?? 0)),
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
            child: Column(
              children: [
                _row(
                  l10n.subtotal,
                  Format.money((order['total'] as num?) ?? 0),
                ),
                _row(
                  l10n.deliveryFee,
                  Format.money((order['frais_livraison'] as num?) ?? 0),
                ),
                const SizedBox(height: 8),
                Wrap(
                  spacing: 8,
                  runSpacing: 4,
                  children: [
                    if (payable)
                      FilledButton.icon(
                        icon: const Icon(Icons.payments_outlined, size: 18),
                        label: Text(l10n.payInitiate),
                        onPressed: () => showPaymentSheet(context, ref, order),
                      ),
                    OutlinedButton.icon(
                      icon: const Icon(Icons.share, size: 18),
                      label: Text(l10n.shareWhatsapp),
                      onPressed: () => _whatsapp(context, ref, l10n),
                    ),
                    TextButton.icon(
                      icon: const Icon(Icons.receipt_long_outlined, size: 18),
                      label: Text(l10n.receiptPdf),
                      onPressed: () => _recu(context, ref, l10n),
                    ),
                    if (livree)
                      TextButton.icon(
                        icon: const Icon(Icons.keyboard_return, size: 18),
                        label: Text(l10n.returnRequest),
                        onPressed: () => _retour(context, ref, l10n),
                      ),
                    if (livree && boutiqueId != null)
                      TextButton.icon(
                        icon: const Icon(Icons.star_outline, size: 18),
                        label: Text(l10n.avisTitle),
                        onPressed: () => showAvisDialog(
                          context,
                          ref,
                          boutiqueId: boutiqueId,
                          commandeId: order['id'] as String?,
                        ),
                      ),
                    TextButton.icon(
                      icon: const Icon(Icons.gavel_outlined, size: 18),
                      label: Text(l10n.litigeNew),
                      onPressed: () => showLitigeDialog(
                        context,
                        ref,
                        commandeId: order['id'] as String?,
                      ),
                    ),
                    if (annulable)
                      TextButton.icon(
                        icon: const Icon(
                          Icons.cancel_outlined,
                          size: 18,
                          color: PlechapColors.danger,
                        ),
                        label: Text(
                          l10n.cancelOrder,
                          style: const TextStyle(color: PlechapColors.danger),
                        ),
                        onPressed: () => _annuler(context, ref, l10n),
                      ),
                  ],
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _row(String label, String value) => Padding(
    padding: const EdgeInsets.symmetric(vertical: 2),
    child: Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [Text(label), Text(value)],
    ),
  );

  Future<void> _whatsapp(
    BuildContext context,
    WidgetRef ref,
    AppLocalizations l10n,
  ) async {
    try {
      final data = await ref
          .read(orderRepositoryProvider)
          .whatsappLink(order['id'] as String);
      await Clipboard.setData(
        ClipboardData(
          text: data['lien'] as String? ?? data['message'] as String? ?? '',
        ),
      );
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(l10n.shareWhatsapp)));
      }
    } catch (_) {
      /* silencieux */
    }
  }

  /// Demande de retour/échange (RF-INC-05) : motif normalisé + description.
  Future<void> _retour(
    BuildContext context,
    WidgetRef ref,
    AppLocalizations l10n,
  ) async {
    const motifs = ['retour', 'echange', 'defaut', 'autre'];
    String motif = 'retour';
    final descCtrl = TextEditingController();
    String motifLabel(String code) => switch (code) {
      'retour' => l10n.returnMotifRetour,
      'echange' => l10n.returnMotifEchange,
      'defaut' => l10n.returnMotifDefaut,
      _ => l10n.returnMotifAutre,
    };
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setState) => AlertDialog(
          title: Text(l10n.returnRequest),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<String>(
                initialValue: motif,
                decoration: InputDecoration(labelText: l10n.incidentMotif),
                items: [
                  for (final m in motifs)
                    DropdownMenuItem(value: m, child: Text(motifLabel(m))),
                ],
                onChanged: (v) => setState(() => motif = v ?? motif),
              ),
              TextField(
                controller: descCtrl,
                maxLines: 2,
                decoration: InputDecoration(
                  labelText: l10n.incidentDescription,
                ),
              ),
            ],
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
    if (ok != true) return;
    try {
      await ref
          .read(orderRepositoryProvider)
          .requestReturn(
            order['id'] as String,
            motif: motif,
            description: descCtrl.text.trim().isEmpty
                ? null
                : descCtrl.text.trim(),
          );
      ref.invalidate(_ordersProvider);
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(l10n.returnRequested)));
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  /// Reçu PDF de la commande (RF-CMD-10).
  Future<void> _recu(
    BuildContext context,
    WidgetRef ref,
    AppLocalizations l10n,
  ) async {
    try {
      final bytes = await ref
          .read(orderRepositoryProvider)
          .receiptPdf(order['id'] as String);
      await saveAndOpen(bytes, 'recu-${order['numero'] ?? 'commande'}.pdf');
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }

  Future<void> _annuler(
    BuildContext context,
    WidgetRef ref,
    AppLocalizations l10n,
  ) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.cancelOrder),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(ctx, false),
            child: Text(l10n.cancel),
          ),
          FilledButton(
            onPressed: () => Navigator.pop(ctx, true),
            child: Text(l10n.cancelOrder),
          ),
        ],
      ),
    );
    if (ok != true) return;
    try {
      await ref
          .read(orderRepositoryProvider)
          .cancelOrder(order['id'] as String);
      ref.invalidate(_ordersProvider);
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context)
            .showSnackBar(SnackBar(content: Text(e.toString())));
      }
    }
  }
}
