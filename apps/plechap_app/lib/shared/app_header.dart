import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../features/auth/auth_controller.dart';

/// En-tête sombre commun aux écrans (maquette) : avatar avec initiale,
/// « Bon retour ! », prénom · rôle, cloche notifications.
/// [trailing] permet d'ajouter des actions spécifiques à l'écran.
class AppHeader extends ConsumerWidget {
  const AppHeader({super.key, this.trailing = const []});

  final List<Widget> trailing;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final user = ref.watch(authControllerProvider).user;
    final name = user?.displayName ?? 'Invité';
    final role = switch (user?.roles.firstOrNull) {
      'commercant' => l10n.roleMerchant,
      'livreur' => l10n.roleCourier,
      'admin' => l10n.roleAdmin,
      _ => l10n.roleClient,
    };

    return Container(
      color: PlechapColors.black,
      padding: const EdgeInsets.fromLTRB(16, 16, 8, 20),
      child: Row(
        children: [
          GestureDetector(
            onTap: () => context.push('/compte'),
            child: CircleAvatar(
              radius: 22,
              backgroundColor: PlechapColors.orange,
              child: Text(
                name.isNotEmpty ? name.substring(0, 1).toUpperCase() : '?',
                style: const TextStyle(
                  color: PlechapColors.white,
                  fontWeight: FontWeight.w700,
                ),
              ),
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  l10n.greetingBack,
                  style: const TextStyle(
                    color: PlechapColors.white,
                    fontSize: 13,
                  ),
                ),
                Text(
                  '$name · $role',
                  style: const TextStyle(
                    color: PlechapColors.white,
                    fontSize: 16,
                    fontWeight: FontWeight.w700,
                  ),
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ),
          ...trailing,
          IconButton(
            icon: const Icon(
              Icons.notifications_outlined,
              color: PlechapColors.white,
            ),
            tooltip: l10n.notificationsTitle,
            onPressed: () => context.push('/notifications'),
          ),
        ],
      ),
    );
  }
}
