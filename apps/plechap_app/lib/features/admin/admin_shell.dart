import 'package:go_router/go_router.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_design_system/plechap_design_system.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

/// Coquille admin (maquette) : sidebar sombre fixe + contenu.
/// [selected] correspond à la clé de section active.
class AdminShell extends StatelessWidget {
  const AdminShell({super.key, required this.selected, required this.child});

  final String selected;
  final Widget child;

  @override
  Widget build(BuildContext context) {
    final l10n = AppLocalizations.of(context);

    final items = <(String, String, IconData, IconData)>[
      (
        'dashboard',
        l10n.adminDashboard,
        Icons.dashboard_outlined,
        Icons.dashboard,
      ),
      ('boutiques', l10n.navShops, Icons.storefront_outlined, Icons.storefront),
      ('litiges', l10n.adminLitigesTitle, Icons.gavel_outlined, Icons.gavel),
      ('referentiels', l10n.adminReferentiels, Icons.tune_outlined, Icons.tune),
    ];

    return Scaffold(
      body: Row(
        children: [
          Container(
            width: 200,
            color: PlechapColors.black,
            child: SafeArea(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.stretch,
                children: [
                  Padding(
                    padding: const EdgeInsets.fromLTRB(16, 20, 16, 8),
                    child: Text(
                      'Pléchap',
                      style: Theme.of(context).textTheme.titleLarge?.copyWith(
                        color: PlechapColors.white,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                  Text(
                    l10n.adminSpace,
                    style: TextStyle(color: PlechapColors.white.withValues(alpha: 0.54), fontSize: 12),
                  ),
                  const SizedBox(height: 16),
                  for (final (key, label, icon, iconSelected) in items)
                    _SidebarItem(
                      icon: key == selected ? iconSelected : icon,
                      label: label,
                      selected: key == selected,
                      onTap: () => context.go(switch (key) {
                        'dashboard' => '/admin',
                        'boutiques' => '/admin/boutiques',
                        'litiges' => '/admin/litiges',
                        _ => '/admin/referentiels',
                      }),
                    ),
                  const Spacer(),
                  _SidebarItem(
                    icon: Icons.arrow_back,
                    label: l10n.navAccount,
                    selected: false,
                    onTap: () => context.go('/compte'),
                  ),
                  const SizedBox(height: 8),
                ],
              ),
            ),
          ),
          const VerticalDivider(width: 1),
          Expanded(child: child),
        ],
      ),
    );
  }
}

class _SidebarItem extends StatelessWidget {
  const _SidebarItem({
    required this.icon,
    required this.label,
    required this.selected,
    required this.onTap,
  });

  final IconData icon;
  final String label;
  final bool selected;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) {
    return InkWell(
      onTap: onTap,
      child: Container(
        margin: const EdgeInsets.symmetric(horizontal: 8, vertical: 2),
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: selected ? PlechapColors.orange.withValues(alpha: 0.18) : null,
          borderRadius: BorderRadius.circular(8),
        ),
        child: Row(
          children: [
            Icon(
              icon,
              size: 20,
              color: selected ? PlechapColors.orangeLight : PlechapColors.white.withValues(alpha: 0.7),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                label,
                style: TextStyle(
                  color: selected ? PlechapColors.white : PlechapColors.white.withValues(alpha: 0.7),
                  fontWeight: selected ? FontWeight.w700 : FontWeight.w400,
                  fontSize: 13,
                ),
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
