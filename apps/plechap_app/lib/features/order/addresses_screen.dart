import 'package:file_selector/file_selector.dart';
import 'package:flutter_image_compress/flutter_image_compress.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../auth/providers.dart';
import '../geography/data/models/geo_unite.dart';
import '../geography/presentation/widgets/geo_cascade_field.dart';

final _addressesProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>(
  (ref) async {
    final data = await ref.watch(apiClientProvider).get('/addresses');
    return [for (final a in (data as Map)['adresses'] as List? ?? const []) Map<String, dynamic>.from(a as Map)];
  },
);

/// Gestion des adresses : liste, ajout, suppression, pièces jointes (RF-ADR-09).
class AddressesScreen extends ConsumerWidget {
  const AddressesScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final adresses = ref.watch(_addressesProvider);

    return Scaffold(
      appBar: AppBar(title: Text(l10n.myAddresses)),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: () => _ajouter(context, ref, l10n),
        icon: const Icon(Icons.add_location_alt_outlined),
        label: Text(l10n.newAddress),
      ),
      body: adresses.when(
        loading: () => const Center(child: CircularProgressIndicator()),
        error: (_, _) => Center(child: Text(l10n.errorGeneric)),
        data: (list) => list.isEmpty
            ? Center(child: Text(l10n.noAddresses))
            : ListView.separated(
                padding: const EdgeInsets.all(12),
                itemCount: list.length,
                separatorBuilder: (_, _) => const SizedBox(height: 8),
                itemBuilder: (_, i) => _AdresseCard(adresse: list[i]),
              ),
      ),
    );
  }

  Future<void> _ajouter(BuildContext context, WidgetRef ref, AppLocalizations l10n) async {
    final libelle = TextEditingController();
    final quartier = TextEditingController();
    final ville = TextEditingController();
    final repere = TextEditingController();
    GeoUnite? geoUnite;
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(l10n.newAddress),
        content: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              TextField(controller: libelle, decoration: InputDecoration(labelText: l10n.addressLabel)),
              TextField(controller: quartier, decoration: InputDecoration(labelText: l10n.addressDistrict)),
              TextField(controller: ville, decoration: InputDecoration(labelText: l10n.addressCity)),
              TextField(controller: repere, decoration: InputDecoration(labelText: l10n.addressLandmark)),
              const SizedBox(height: 8),
              GeoCascadeField(
                onChanged: (u) => geoUnite = u,
              ),
            ],
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.pop(ctx, false), child: Text(l10n.cancel)),
          FilledButton(onPressed: () => Navigator.pop(ctx, true), child: Text(l10n.create)),
        ],
      ),
    );
    if (ok == true) {
      try {
        await ref.read(apiClientProvider).post('/addresses', data: {
          'libelle': libelle.text.trim(),
          'quartier': quartier.text.trim(),
          'ville': ville.text.trim(),
          if (repere.text.trim().isNotEmpty) 'repere': repere.text.trim(),
          if (geoUnite != null) 'geo_unite_id': geoUnite!.id,
        });
        ref.invalidate(_addressesProvider);
      } catch (_) {
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.errorGeneric)));
        }
      }
    }
  }
}

class _AdresseCard extends ConsumerWidget {
  const _AdresseCard({required this.adresse});

  final Map<String, dynamic> adresse;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final sousTitre = ['${adresse['quartier'] ?? ''} ${adresse['ville'] ?? ''} ${adresse['repere'] ?? ''}']
        .where((s) => s.trim().isNotEmpty)
        .join(' · ');

    return Card(
      child: ListTile(
        leading: Icon(adresse['principale'] == true ? Icons.home : Icons.place_outlined),
        title: Text(adresse['libelle'] as String? ?? l10n.address),
        subtitle: Text(sousTitre),
        trailing: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            IconButton(
              icon: const Icon(Icons.attach_file),
              tooltip: l10n.addressAttachments,
              onPressed: () => _piecesJointes(context, ref, l10n),
            ),
            IconButton(
              icon: const Icon(Icons.delete_outline),
              onPressed: () async {
                await ref.read(apiClientProvider).delete('/addresses/${adresse['id']}');
                ref.invalidate(_addressesProvider);
              },
            ),
          ],
        ),
      ),
    );
  }

  /// RF-ADR-09 : photo façade ou note vocale jointe à l'adresse.
  Future<void> _piecesJointes(BuildContext context, WidgetRef ref, AppLocalizations l10n) async {
    final type = await showModalBottomSheet<String>(
      context: context,
      builder: (ctx) => SafeArea(
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.photo_camera_outlined),
              title: Text(l10n.attachmentFacade),
              onTap: () => Navigator.pop(ctx, 'photo_facade'),
            ),
            ListTile(
              leading: const Icon(Icons.mic_none),
              title: Text(l10n.attachmentVoice),
              onTap: () => Navigator.pop(ctx, 'note_vocale'),
            ),
          ],
        ),
      ),
    );
    if (type == null || !context.mounted) {
      return;
    }

    String? fichierUrl;
    try {
      if (type == 'photo_facade') {
        final picked = await ImagePicker().pickImage(source: ImageSource.gallery, imageQuality: 85);
        if (picked == null) return;
        var bytes = await picked.readAsBytes();
        final comp = await FlutterImageCompress.compressWithList(bytes, minWidth: 1280, minHeight: 1280, quality: 80);
        if (comp.isNotEmpty) bytes = comp;
        final up = await ref.read(apiClientProvider).upload(
          '/uploads', champ: 'fichier', bytes: bytes, filename: 'facade.jpg', fields: const {},
        );
        fichierUrl = (up as Map)['url'] as String?;
      } else {
        final file = await openFile();
        if (file == null) return;
        final bytes = await file.readAsBytes();
        final up = await ref.read(apiClientProvider).upload(
          '/uploads', champ: 'fichier', bytes: bytes, filename: file.name, fields: const {},
        );
        fichierUrl = (up as Map)['url'] as String?;
      }
    } catch (_) {
      fichierUrl = null;
    }

    if (fichierUrl == null || !context.mounted) {
      return;
    }
    try {
      await ref.read(apiClientProvider).post('/addresses/${adresse['id']}/attachments', data: {
        'type': type,
        'fichier_url': fichierUrl,
      });
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.attachmentSaved)));
      }
    } catch (_) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(l10n.errorGeneric)));
      }
    }
  }
}
