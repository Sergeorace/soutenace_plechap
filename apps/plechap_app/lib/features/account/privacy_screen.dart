import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../auth/providers.dart';

final _consentsProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) async {
    final data = await ref.watch(apiClientProvider).get('/me/consents');
    return [for (final c in (data as Map)['consents'] as List? ?? const []) Map<String, dynamic>.from(c as Map)];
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
            ],
          );
        },
      ),
    );
  }
}
