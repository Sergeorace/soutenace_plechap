import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../app_config/app_config.dart';
import '../../shared/app_bottom_nav.dart';
import '../../shared/app_header.dart';
import '../auth/auth_controller.dart';
import '../shop/providers.dart';

/// Espace compte : profil, accès commerçant et admin (RF-CPT-07, RF-VIT-10).
class AccountScreen extends ConsumerWidget {
  const AccountScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final auth = ref.watch(authControllerProvider);
    final user = auth.user;

    return Scaffold(
      bottomNavigationBar: const AppBottomNav(),
      body: Column(
        children: [
          const AppHeader(),
          Expanded(
            child: ListView(
              padding: const EdgeInsets.all(16),
              children: [
                Card(
                  child: ListTile(
                    leading: CircleAvatar(
                      backgroundColor: PlechapColors.orange,
                      child: Text(
                        (user?.email ?? user?.telephone ?? '?').substring(0, 1),
                      ),
                    ),
                    title: Text(user?.email ?? user?.telephone ?? ''),
                    subtitle: Text(
                      [
                        for (final r in user?.roles ?? const <String>[])
                          switch (r) {
                            'commercant' => l10n.roleMerchant,
                            'livreur' => l10n.roleCourier,
                            'administrateur' ||
                            'gestionnaire' => l10n.roleAdmin,
                            _ => r,
                          },
                      ].join(' · '),
                    ),
                  ),
                ),
                const SizedBox(height: 16),
                _MenuTile(
                  icon: Icons.receipt_long_outlined,
                  title: l10n.myOrders,
                  subtitle: l10n.orderDetail,
                  onTap: () => context.push('/mes-commandes'),
                ),
                _MenuTile(
                  icon: Icons.two_wheeler,
                  title: l10n.myDeliveries,
                  subtitle: l10n.trackingTitle,
                  onTap: () => context.push('/mes-livraisons'),
                ),
                if (user?.roles.contains('livreur') == true)
                  _MenuTile(
                    icon: Icons.delivery_dining,
                    title: l10n.courierHome,
                    subtitle: l10n.courierMode,
                    onTap: () => context.push('/livreur'),
                  ),
                _MenuTile(
                  icon: Icons.notifications_outlined,
                  title: l10n.notificationsTitle,
                  subtitle: l10n.notificationsSubtitle,
                  onTap: () => context.push('/notifications'),
                ),
                _MenuTile(
                  icon: Icons.favorite_border,
                  title: l10n.favorites,
                  subtitle: l10n.favoritesEmpty,
                  onTap: () => context.push('/favoris'),
                ),
                _MenuTile(
                  icon: Icons.privacy_tip_outlined,
                  title: l10n.privacyTitle,
                  subtitle: l10n.privacySubtitle,
                  onTap: () => context.push('/confidentialite'),
                ),
                _MenuTile(
                  icon: Icons.place_outlined,
                  title: l10n.myAddresses,
                  subtitle: l10n.noAddresses,
                  onTap: () => context.push('/adresses'),
                ),
                _MenuTile(
                  icon: Icons.account_balance_wallet_outlined,
                  title: l10n.walletsTitle,
                  subtitle: l10n.walletsSubtitle,
                  onTap: () => context.push('/portefeuille'),
                ),
                _MenuTile(
                  icon: Icons.workspace_premium_outlined,
                  title: l10n.subscriptionTitle,
                  subtitle: l10n.subscriptionSubtitle,
                  onTap: () => context.push('/abonnement'),
                ),
                _MenuTile(
                  icon: Icons.gavel_outlined,
                  title: l10n.litigesTitle,
                  subtitle: l10n.litigesSubtitle,
                  onTap: () => context.push('/litiges'),
                ),
                _MenuTile(
                  icon: Icons.support_agent_outlined,
                  title: l10n.supportTitle,
                  subtitle: l10n.supportSubtitle,
                  onTap: () => context.push('/aide'),
                ),
                _MenuTile(
                  icon: Icons.storefront_outlined,
                  title: l10n.merchantSpace,
                  subtitle: l10n.myShops,
                  onTap: () => context.push('/mes-boutiques'),
                ),
                if (user?.roles.contains('administrateur') == true ||
                    user?.roles.contains('gestionnaire') == true) ...[
                  _MenuTile(
                    icon: Icons.dashboard_outlined,
                    title: l10n.adminDashboard,
                    subtitle: l10n.adminSpace,
                    onTap: () => context.push('/admin'),
                  ),
                  _MenuTile(
                    icon: Icons.admin_panel_settings_outlined,
                    title: l10n.adminSpace,
                    subtitle: l10n.adminShops,
                    onTap: () => context.push('/admin/boutiques'),
                  ),
                  _MenuTile(
                    icon: Icons.gavel_outlined,
                    title: l10n.adminLitigesTitle,
                    subtitle: l10n.adminLitigesSubtitle,
                    onTap: () => context.push('/admin/litiges'),
                  ),
                  _MenuTile(
                    icon: Icons.tune_outlined,
                    title: l10n.adminReferentiels,
                    subtitle: l10n.adminReferentielsSubtitle,
                    onTap: () => context.push('/admin/referentiels'),
                  ),
                ],
                SwitchListTile(
                  secondary: const Icon(Icons.data_saver_off_outlined),
                  title: Text(l10n.dataSaver),
                  subtitle: Text(l10n.dataSaverHint),
                  value: ref.watch(dataSaverProvider),
                  onChanged: (v) =>
                      ref.read(dataSaverProvider.notifier).toggle(v),
                ),
                const SizedBox(height: 24),
                OutlinedButton.icon(
                  onPressed: () =>
                      ref.read(authControllerProvider.notifier).logout(),
                  icon: const Icon(Icons.logout),
                  label: Text(l10n.logout),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }
}

class _MenuTile extends StatelessWidget {
  const _MenuTile({
    required this.icon,
    required this.title,
    required this.subtitle,
    required this.onTap,
  });

  final IconData icon;
  final String title;
  final String subtitle;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      child: ListTile(
        leading: Icon(icon, color: PlechapColors.orange),
        title: Text(title),
        subtitle: Text(subtitle),
        trailing: const Icon(Icons.chevron_right),
        onTap: onTap,
      ),
    );
  }
}

/// File de validation des boutiques par l'admin (RF-BOU-02).
class AdminShopsScreen extends ConsumerWidget {
  const AdminShopsScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final shopsAsync = ref.watch(_adminShopsProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.adminShops)),
      body: shopsAsync.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (page) {
          final shops = [
            for (final b in page['boutiques'] as List? ?? const [])
              Map<String, dynamic>.from(b as Map),
          ];
          if (shops.isEmpty) return Center(child: Text(l10n.noResults));
          return ListView.separated(
            padding: const EdgeInsets.all(12),
            itemCount: shops.length,
            separatorBuilder: (_, _) => const SizedBox(height: 8),
            itemBuilder: (_, i) {
              final s = shops[i];
              final statut = s['statut'] as String? ?? '';
              return Card(
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              s['nom'] as String? ?? '',
                              style: Theme.of(context).textTheme.titleMedium,
                            ),
                          ),
                          Chip(
                            label: Text(statut),
                            visualDensity: VisualDensity.compact,
                            backgroundColor: statut == 'en_attente'
                                ? PlechapColors.warning.withValues(alpha: 0.3)
                                : null,
                          ),
                        ],
                      ),
                      if ((s['adresse_retrait'] as String? ?? '').isNotEmpty)
                        Text(
                          s['adresse_retrait'] as String,
                          style: Theme.of(context).textTheme.bodySmall,
                        ),
                      if (s['proprietaire'] != null)
                        Text(
                          '${(s['proprietaire'] as Map)['nom'] ?? ''} ${(s['proprietaire'] as Map)['prenom'] ?? ''} — ${(s['proprietaire'] as Map)['telephone'] ?? ''}',
                          style: Theme.of(context).textTheme.bodySmall,
                        ),
                      const SizedBox(height: 8),
                      Row(
                        children: [
                          if (statut == 'en_attente') ...[
                            FilledButton.tonal(
                              onPressed: () => _setStatut(
                                context,
                                ref,
                                s['id'] as String,
                                'active',
                              ),
                              child: Text(l10n.validate),
                            ),
                            const SizedBox(width: 8),
                            TextButton(
                              onPressed: () => _setStatut(
                                context,
                                ref,
                                s['id'] as String,
                                'rejetee',
                              ),
                              child: Text(
                                l10n.reject,
                                style: TextStyle(color: PlechapColors.danger),
                              ),
                            ),
                          ],
                          if (statut == 'active')
                            TextButton(
                              onPressed: () => _setStatut(
                                context,
                                ref,
                                s['id'] as String,
                                'suspendue',
                              ),
                              child: Text(
                                l10n.suspend,
                                style: TextStyle(color: PlechapColors.danger),
                              ),
                            ),
                        ],
                      ),
                    ],
                  ),
                ),
              );
            },
          );
        },
      ),
    );
  }

  Future<void> _setStatut(
    BuildContext context,
    WidgetRef ref,
    String id,
    String statut,
  ) async {
    try {
      await ref.read(shopRepositoryProvider).setShopStatut(id, statut);
      ref.invalidate(_adminShopsProvider);
    } on Object {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(AppLocalizations.of(context).errorGeneric)),
        );
      }
    }
  }
}

final _adminShopsProvider = FutureProvider.autoDispose<Map<String, dynamic>>(
  (ref) => ref.watch(shopRepositoryProvider).adminShops(statut: 'en_attente'),
);
