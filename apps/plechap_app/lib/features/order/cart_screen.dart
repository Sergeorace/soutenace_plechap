import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_core/plechap_core.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../../shared/app_bottom_nav.dart';
import '../../shared/app_header.dart';
import 'cart_controller.dart';

/// Panier (RF-CMD-01) : lignes groupées par boutique, quantités, total.
class CartScreen extends ConsumerWidget {
  const CartScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final cart = ref.watch(cartControllerProvider);

    return Scaffold(
      bottomNavigationBar: const AppBottomNav(),
      body: Column(
        children: [
          const AppHeader(),
          Expanded(
            child: cart.when(
              loading: () => const Center(child: CircularProgressIndicator()),
              error: (_, _) => Center(child: Text(l10n.errorGeneric)),
              data: (state) {
                if (state.lignes.isEmpty) {
                  return Center(
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        const Icon(
                          Icons.shopping_cart_outlined,
                          size: 64,
                          color: PlechapColors.orangePale,
                        ),
                        const SizedBox(height: 12),
                        Text(l10n.cartEmpty),
                        const SizedBox(height: 16),
                        FilledButton(
                          onPressed: () => context.go('/catalogue'),
                          child: Text(l10n.navCatalog),
                        ),
                      ],
                    ),
                  );
                }

                // Regroupe les lignes par boutique pour le récap.
                final parBoutique = <String, List<dynamic>>{};
                for (final l in state.lignes) {
                  final b = (l as Map)['boutique'] as Map<String, dynamic>?;
                  parBoutique
                      .putIfAbsent(b?['nom'] as String? ?? '—', () => [])
                      .add(l);
                }

                return Column(
                  children: [
                    Expanded(
                      child: RefreshIndicator(
                        onRefresh: () =>
                            ref.read(cartControllerProvider.notifier).refresh(),
                        child: ListView(
                          padding: const EdgeInsets.all(16),
                          children: [
                            for (final entry in parBoutique.entries) ...[
                              Padding(
                                padding: const EdgeInsets.only(
                                  top: 8,
                                  bottom: 4,
                                ),
                                child: Text(
                                  entry.key,
                                  style: Theme.of(context)
                                      .textTheme
                                      .titleMedium,
                                ),
                              ),
                              for (final l in entry.value)
                                _LignePanier(ligne: l as Map<String, dynamic>),
                            ],
                          ],
                        ),
                      ),
                    ),
                    SafeArea(
                      child: Padding(
                        padding: const EdgeInsets.all(16),
                        child: Column(
                          children: [
                            Row(
                              mainAxisAlignment: MainAxisAlignment.spaceBetween,
                              children: [
                                Text(
                                  l10n.total,
                                  style: Theme.of(context).textTheme.titleLarge,
                                ),
                                Text(
                                  Format.money(state.total),
                                  style: const TextStyle(
                                    fontSize: 20,
                                    fontWeight: FontWeight.w800,
                                    color: PlechapColors.orange,
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 12),
                            SizedBox(
                              width: double.infinity,
                              child: FilledButton.icon(
                                onPressed: () => context.push('/commande'),
                                icon: const Icon(Icons.lock_outline),
                                label: Text(l10n.checkout),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                  ],
                );
              },
            ),
          ),
        ],
      ),
    );
  }
}

class _LignePanier extends ConsumerWidget {
  const _LignePanier({required this.ligne});

  final Map<String, dynamic> ligne;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final article = ligne['article'] as Map<String, dynamic>?;
    final variante = ligne['variante'] as Map<String, dynamic>?;
    final quantite = (ligne['quantite'] as num?)?.toInt() ?? 1;
    final photoUrl = article?['photo_url'] as String?;

    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      child: Padding(
        padding: const EdgeInsets.all(8),
        child: Row(
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(8),
              child: SizedBox(
                width: 64,
                height: 64,
                child: photoUrl != null
                    ? Image.network(
                        photoUrl,
                        fit: BoxFit.cover,
                        errorBuilder: (_, _, _) =>
                            const Icon(Icons.image_outlined),
                      )
                    : Container(
                        color: PlechapColors.orangePale,
                        child: const Icon(Icons.image_outlined),
                      ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    article?['titre'] as String? ?? '',
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                  if (variante != null)
                    Text(
                      variante['libelle'] as String? ?? '',
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                  Text(
                    Format.money((ligne['total'] as num?) ?? 0),
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                ],
              ),
            ),
            IconButton(
              icon: const Icon(Icons.remove_circle_outline),
              onPressed: quantite > 1
                  ? () => ref
                        .read(cartControllerProvider.notifier)
                        .setQuantity(ligne['id'] as String, quantite - 1)
                  : null,
            ),
            Text('$quantite'),
            IconButton(
              icon: const Icon(Icons.add_circle_outline),
              onPressed: () => ref
                  .read(cartControllerProvider.notifier)
                  .setQuantity(ligne['id'] as String, quantite + 1),
            ),
            IconButton(
              icon: const Icon(Icons.delete_outline, color: PlechapColors.danger),
              tooltip: l10n.cancel,
              onPressed: () => ref
                  .read(cartControllerProvider.notifier)
                  .remove(ligne['id'] as String),
            ),
          ],
        ),
      ),
    );
  }
}
