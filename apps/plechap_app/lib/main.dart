import 'package:cupertino_ui/cupertino_ui.dart';
import 'package:flutter_localizations/flutter_localizations.dart'
    hide GlobalMaterialLocalizations, GlobalCupertinoLocalizations;
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import 'features/account/account_screen.dart';
import 'features/account/privacy_screen.dart';
import 'features/app_config/app_config.dart';
import 'features/app_config/deep_links.dart';
import 'features/auth/auth_controller.dart';
import 'features/delivery/courier_home_screen.dart';
import 'features/delivery/delivery_tracking_screen.dart';
import 'features/delivery/my_deliveries_screen.dart';
import 'features/admin/admin_dashboard_screen.dart';
import 'features/admin/admin_litiges_screen.dart';
import 'features/admin/admin_referentiels_screen.dart';
import 'features/admin/admin_shell.dart';
import 'features/auth/login_screen.dart';
import 'features/auth/reset_password_screen.dart';
import 'features/notifications/notifications_screen.dart';
import 'features/order/addresses_screen.dart';
import 'features/order/cart_screen.dart';
import 'features/order/checkout_screen.dart';
import 'features/order/my_orders_screen.dart';
import 'features/payment/litiges_screen.dart';
import 'features/payment/subscription_screen.dart';
import 'features/payment/wallets_screen.dart';
import 'features/shop/my_articles_screen.dart';
import 'features/shop/my_shops_screen.dart';
import 'features/shop/shop_avis_screen.dart';
import 'features/shop/shop_dashboard_screen.dart';
import 'features/shop/shop_orders_screen.dart';
import 'features/shop/shop_settings_screen.dart';
import 'features/vitrine/article_screen.dart';
import 'features/vitrine/boutiques_screen.dart';
import 'features/vitrine/catalog_screen.dart';
import 'features/vitrine/favorites_screen.dart';
import 'features/support/support_screen.dart';
import 'features/vitrine/info_page_screen.dart';
import 'features/vitrine/vitrine_home_screen.dart';

void main() {
  runApp(const ProviderScope(child: PlechapApp()));
}

/// Chemins accessibles sans compte : vitrine, panier et tunnel de commande.
/// Les sous-chemins métier (`/boutiques/:id/articles`, `/articles/:id/edit`)
/// restent privés.
bool _isPublicPath(String location) {
  const exact = {
    '/',
    '/login',
    '/reset-password',
    '/catalogue',
    '/panier',
    '/commande',
    '/boutiques',
  };
  if (exact.contains(location) ||
      location == '/suivi' ||
      location.startsWith('/suivi/')) {
    return true;
  }
  for (final prefix in ['/articles/', '/boutiques/', '/pages/']) {
    if (location.startsWith(prefix)) {
      final rest = location.substring(prefix.length);
      // Un seul segment = ressource publique ; plus = espace privé.
      if (rest.isNotEmpty && !rest.contains('/')) {
        return prefix != '/articles/' || !rest.endsWith('/edit');
      }
    }
  }
  return false;
}

class PlechapApp extends ConsumerWidget {
  const PlechapApp({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final router = GoRouter(
      initialLocation: '/',
      routes: [
        // --- Vitrine publique (sans compte) ---
        GoRoute(path: '/', builder: (_, _) => const VitrineHomeScreen()),
        GoRoute(
          path: '/catalogue',
          builder: (_, state) => CatalogScreen(
            categorieId: state.uri.queryParameters['categorie'],
          ),
        ),
        GoRoute(
          path: '/articles/:id',
          builder: (_, state) =>
              ArticleScreen(articleId: state.pathParameters['id']!),
        ),
        GoRoute(path: '/boutiques', builder: (_, _) => const BoutiquesScreen()),
        GoRoute(
          path: '/boutiques/:slug',
          builder: (_, state) =>
              BoutiqueScreen(slug: state.pathParameters['slug']!),
        ),
        GoRoute(
          path: '/pages/:slug',
          builder: (_, state) =>
              InfoPageScreen(slug: state.pathParameters['slug']!),
        ),

        // --- Panier & commande (invité ou compte) ---
        GoRoute(path: '/panier', builder: (_, _) => const CartScreen()),
        GoRoute(path: '/commande', builder: (_, _) => const CheckoutScreen()),

        // --- Suivi public d'une livraison (sans compte) ---
        GoRoute(
          path: '/suivi/:numero',
          builder: (_, state) =>
              DeliveryTrackingScreen(numero: state.pathParameters['numero']!),
        ),

        // --- Authentification ---
        GoRoute(path: '/login', builder: (_, _) => const LoginScreen()),
        GoRoute(path: '/reset-password', builder: (_, _) => const ResetPasswordScreen()),

        // --- Espace connecté ---
        GoRoute(path: '/compte', builder: (_, _) => const AccountScreen()),
        GoRoute(
          path: '/devenir-commercant',
          builder: (_, _) => const ShopFormScreen(),
        ),
        GoRoute(
          path: '/mes-boutiques',
          builder: (_, _) => const MyShopsScreen(),
        ),
        GoRoute(
          path: '/boutiques/:id/articles',
          builder: (_, state) =>
              MyArticlesScreen(shopId: state.pathParameters['id']!),
        ),
        GoRoute(
          path: '/boutiques/:shopId/articles/nouveau',
          builder: (_, state) =>
              ArticleFormScreen(shopId: state.pathParameters['shopId']!),
        ),
        GoRoute(
          path: '/articles/:id/edit',
          builder: (_, state) => ArticleFormScreen(
            shopId: '',
            articleId: state.pathParameters['id'],
          ),
        ),
        GoRoute(
          path: '/admin',
          builder: (_, _) => const AdminShell(
            selected: 'dashboard',
            child: AdminDashboardScreen(),
          ),
        ),
        GoRoute(
          path: '/admin/boutiques',
          builder: (_, _) => const AdminShell(
            selected: 'boutiques',
            child: AdminShopsScreen(),
          ),
        ),
        GoRoute(
          path: '/mes-commandes',
          builder: (_, _) => const MyOrdersScreen(),
        ),
        GoRoute(
          path: '/mes-livraisons',
          builder: (_, _) => const MyDeliveriesScreen(),
        ),
        GoRoute(
          path: '/portefeuille',
          builder: (_, _) => const WalletsScreen(),
        ),
        GoRoute(
          path: '/abonnement',
          builder: (_, _) => const SubscriptionScreen(),
        ),
        GoRoute(path: '/litiges', builder: (_, _) => const LitigesScreen()),
        GoRoute(path: '/aide', builder: (_, _) => const SupportScreen()),
        GoRoute(
          path: '/notifications',
          builder: (_, _) => const NotificationsScreen(),
        ),
        GoRoute(path: '/favoris', builder: (_, _) => const FavoritesScreen()),
        GoRoute(
          path: '/confidentialite',
          builder: (_, _) => const PrivacyScreen(),
        ),
        GoRoute(path: '/adresses', builder: (_, _) => const AddressesScreen()),
        GoRoute(
          path: '/admin/litiges',
          builder: (_, _) => const AdminShell(
            selected: 'litiges',
            child: AdminLitigesScreen(),
          ),
        ),
        GoRoute(
          path: '/admin/referentiels',
          builder: (_, _) => const AdminShell(
            selected: 'referentiels',
            child: AdminReferentielsScreen(),
          ),
        ),
        GoRoute(path: '/livreur', builder: (_, _) => const CourierHomeScreen()),
        GoRoute(
          path: '/boutiques/:id/commandes',
          builder: (_, state) =>
              ShopOrdersScreen(shopId: state.pathParameters['id']!),
        ),
        GoRoute(
          path: '/boutiques/:id/parametres',
          builder: (_, state) =>
              ShopSettingsScreen(shopId: state.pathParameters['id']!),
        ),
        GoRoute(
          path: '/boutiques/:id/dashboard',
          builder: (_, state) =>
              ShopDashboardScreen(shopId: state.pathParameters['id']!),
        ),
        GoRoute(
          path: '/boutiques/:id/avis',
          builder: (_, state) =>
              ShopAvisScreen(shopId: state.pathParameters['id']!),
        ),
      ],
      redirect: (context, state) {
        final auth = ref.read(authControllerProvider);
        final location = state.matchedLocation;
        final isPublic = _isPublicPath(location);

        if (auth.status == AuthStatus.unknown) {
          return null; // restauration en cours
        }
        if (!auth.isAuthenticated && !isPublic) return '/login';
        if (auth.isAuthenticated && location == '/login') return '/compte';
        return null;
      },
    );

    return MaterialApp.router(
      title: 'Pléchap',
      debugShowCheckedModeBanner: false,
      theme: PlechapTheme.light(),
      darkTheme: PlechapTheme.dark(),
      localizationsDelegates: const [
        AppLocalizations.delegate,
        GlobalMaterialLocalizations.delegate,
        GlobalWidgetsLocalizations.delegate,
        GlobalCupertinoLocalizations.delegate,
      ],
      supportedLocales: AppLocalizations.supportedLocales,
      locale: const Locale('fr'),
      routerConfig: router,
      builder: (context, child) => DeepLinkHandler(
        router: router,
        child: AppConfigGate(child: child ?? const SizedBox.shrink()),
      ),
    );
  }
}
