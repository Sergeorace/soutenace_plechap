import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../features/auth/auth_controller.dart';
import '../features/shop/providers.dart';

/// Destination d'un onglet de la barre de navigation inférieure.
class _NavDest {
  const _NavDest(
    this.icon,
    this.selectedIcon,
    this.label,
    this.route, [
    this.pattern,
  ]);

  final IconData icon;
  final IconData selectedIcon;
  final String label;
  final String route;

  /// Expression régulière pour les routes paramétrées (ex. `/boutiques/{id}/dashboard`).
  final RegExp? pattern;

  bool matches(String path) =>
      path == route || (pattern?.hasMatch(path) ?? false);
}

/// Barre de navigation inférieure par rôle (maquette) : client, commerçant,
/// livreur. L'admin utilise la sidebar (Phase admin). La destination
/// sélectionnée est déduite du chemin courant.
class AppBottomNav extends ConsumerWidget {
  const AppBottomNav({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final user = ref.watch(authControllerProvider).user;
    final roles = user?.roles ?? const <String>[];
    // L'admin navigue via la sidebar (AdminShell), pas de barre inférieure.
    if (roles.contains('administrateur') || roles.contains('gestionnaire')) {
      return const SizedBox.shrink();
    }
    final path = GoRouterState.of(context).uri.path;

    final List<_NavDest> dests;
    if (roles.contains('livreur')) {
      dests = [
        _NavDest(
          Icons.two_wheeler_outlined,
          Icons.two_wheeler,
          l10n.missions,
          '/livreur',
        ),
        _NavDest(
          Icons.receipt_long_outlined,
          Icons.receipt_long,
          l10n.myDeliveries,
          '/mes-livraisons',
        ),
        _NavDest(
          Icons.account_balance_wallet_outlined,
          Icons.account_balance_wallet,
          l10n.walletsTitle,
          '/portefeuille',
        ),
        _NavDest(
          Icons.person_outline,
          Icons.person,
          l10n.navAccount,
          '/compte',
        ),
      ];
    } else if (roles.contains('commercant')) {
      final shopId = ref.watch(activeShopIdProvider);
      String shop(String suffix) =>
          shopId == null ? '/mes-boutiques' : '/boutiques/$shopId$suffix';
      dests = [
        _NavDest(
          Icons.dashboard_outlined,
          Icons.dashboard,
          l10n.dashboard,
          shop('/dashboard'),
          RegExp(r'^/boutiques/[^/]+/dashboard'),
        ),
        _NavDest(
          Icons.receipt_long_outlined,
          Icons.receipt_long,
          l10n.shopOrders,
          shop('/commandes'),
          RegExp(r'^/boutiques/[^/]+/commandes'),
        ),
        _NavDest(
          Icons.inventory_2_outlined,
          Icons.inventory_2,
          l10n.myArticles,
          shop('/articles'),
          RegExp(r'^/boutiques/[^/]+/articles'),
        ),
        _NavDest(
          Icons.account_balance_wallet_outlined,
          Icons.account_balance_wallet,
          l10n.walletsTitle,
          '/portefeuille',
        ),
        _NavDest(Icons.more_horiz, Icons.more_horiz, l10n.more, '/compte'),
      ];
    } else {
      dests = [
        _NavDest(Icons.home_outlined, Icons.home, l10n.navHome, '/'),
        _NavDest(Icons.search, Icons.search, l10n.navCatalog, '/catalogue'),
        _NavDest(
          Icons.shopping_cart_outlined,
          Icons.shopping_cart,
          l10n.cart,
          '/panier',
        ),
        _NavDest(
          Icons.list_alt_outlined,
          Icons.list_alt,
          l10n.myOrders,
          '/mes-commandes',
        ),
        _NavDest(
          Icons.person_outline,
          Icons.person,
          l10n.navAccount,
          '/compte',
        ),
      ];
    }

    var selected = dests.indexWhere((d) => d.matches(path));
    if (selected < 0) selected = 0;

    return NavigationBar(
      selectedIndex: selected,
      onDestinationSelected: (i) => context.go(dests[i].route),
      destinations: [
        for (final d in dests)
          NavigationDestination(
            icon: Icon(d.icon),
            selectedIcon: Icon(d.selectedIcon),
            label: d.label,
          ),
      ],
    );
  }
}
