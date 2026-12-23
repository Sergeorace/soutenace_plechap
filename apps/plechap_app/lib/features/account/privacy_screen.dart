import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';
import 'package:plechap_design_system/plechap_design_system.dart';

import '../auth/auth_controller.dart';
import '../auth/providers.dart';

final _consentsProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) async {
    final data = await ref.watch(apiClientProvider).get('/me/consents');
    return [for (final c in (data as Map)['consents'] as List? ?? const []) Map<String, dynamic>.from(c as Map)];
  },
);

final _devicesProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) async {
    final data = await ref.watch(apiClientProvider).get('/me/devices');
    return [for (final a in (data as Map)['appareils'] as List? ?? const []) Map<String, dynamic>.from(a as Map)];
  },
);

const _types = ['geolocalisation', 'pieces_identite', 'photos', 'affichage_public_livreur'];

/// Consentements du compte (RF-CPT-08).
class PrivacyScreen extends ConsumerWidget {
  const PrivacyScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final consents = ref.watch(_consentsProvider);

    String libelle(String type) => switch (type) {
          'geolocalisation' => l10n.consentLocation,
          'pieces_identite' => l10n.consentId,
          'photos' => l10n.consentPhotos,
          'affichage_public_livreur' => l10n.consentPublicCourier,
          _ => type,
        };

    return Scaffold(
      appBar: AppBar(title: Text(l10n.privacyTitle)),
      body: consents.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (items) {
          final parType = {for (final c in items) c['type'] as String: c['accorde'] == true};
          return ListView(
            children: [
              for (final t in _types)
                SwitchListTile(
                  title: Text(libelle(t)),
                  value: parType[t] ?? false,
                  onChanged: (v) async {
                    try {
                      await ref.read(apiClientProvider).post('/me/consents', data: {'type': t, 'accorde': v});
                      ref.invalidate(_consentsProvider);
                    } catch (_) {/* silencieux */}
                  },
                ),
              const Divider(),
              // RF-CPT-07 : appareils connectés + suppression du compte.
              Text(l10n.devicesTitle, style: Theme.of(context).textTheme.titleSmall),
              ref.watch(_devicesProvider).when(
                loading: () => const Padding(padding: EdgeInsets.all(8), child: LinearProgressIndicator()),
                error: (_, _) => Text(l10n.errorGeneric),
                data: (appareils) => Column(
                  children: [
                    for (final a in appareils)
                      ListTile(
                        dense: true,
                        leading: const Icon(Icons.smartphone),
                        title: Text(a['nom_appareil'] as String? ?? a['plateforme'] as String? ?? ''),
                        subtitle: Text(a['plateforme'] as String? ?? ''),
                        trailing: IconButton(
                          icon: const Icon(Icons.link_off),
                          onPressed: () async {
                            await ref.read(apiClientProvider).delete('/me/devices/${a['id']}');
                            ref.invalidate(_devicesProvider);
                          },
                        ),
                      ),
                  ],
                ),
              ),
              const Divider(),
              ListTile(
                leading: const Icon(Icons.delete_forever, color: PlechapColors.danger),
                title: Text(l10n.deleteAccount, style: const TextStyle(color: PlechapColors.danger)),
                onTap: () => _confirmerSuppression(context, ref, l10n),
              ),
            ],
          );
        },
      ),
    );
  }

  Future<void> _confirmerSuppression(BuildContext context, WidgetRef ref, AppLocalizations l10n) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.deleteAccount),
        content: Text(l10n.deleteAccountConfirm),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.deleteAccount)),
        ],
      ),
    );
    if (ok == true && context.mounted) {
      try {
        await ref.read(apiClientProvider).delete('/me');
        ref.read(authControllerProvider.notifier).logout();
      } catch (_) {/* silencieux */}
    }
  }
}
