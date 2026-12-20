import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';
import 'package:plechap_l10n/plechap_l10n.dart';

import '../../data/models/geo_unite.dart';
import '../providers/geo_providers.dart';

/// Sélecteur géographique en cascade : région → préfecture → commune →
/// localité/quartier/canton/villes. Réutilisable dans tous les formulaires.
class GeoCascadeField extends ConsumerWidget {
  const GeoCascadeField({super.key, this.onChanged, this.niveaux = const ['region', 'prefecture', 'commune']});

  /// Callback avec la feuille sélectionnée (null si réinitialisé).
  final ValueChanged<GeoUnite?>? onChanged;

  /// Niveaux à proposer (ex. ['region','prefecture','commune','localite']).
  final List<String> niveaux;

  static String label(AppLocalizations l10n, String type) => switch (type) {
        'region' => l10n.geoRegion,
        'prefecture' => l10n.geoPrefecture,
        'commune' => l10n.geoCommune,
        'canton' => l10n.geoCanton,
        'ville' => l10n.geoVille,
        'quartier' => l10n.geoQuartier,
        'localite' => l10n.geoLocalite,
        _ => type,
      };

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final selection = ref.watch(geoSelectionProvider);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        for (var i = 0; i < niveaux.length; i++)
          _NiveauDropdown(
            label: label(l10n, niveaux[i]),
            parentId: i == 0 ? null : selection[i - 1].id,
            type: niveaux[i],
            value: i < selection.length && selection[i].type == niveaux[i] ? selection[i] : null,
            onChanged: (u) {
              final notifier = ref.read(geoSelectionProvider.notifier);
              if (u == null) {
                notifier.reset();
                onChanged?.call(null);
              } else {
                notifier.select(i, u);
                // Si c'est le dernier niveau, notifier la feuille.
                if (i == niveaux.length - 1) {
                  onChanged?.call(u);
                }
              }
            },
          ),
        // Feuilles optionnelles après le dernier niveau fixe.
        if (selection.length >= niveaux.length)
          _FeuillesRow(
            parentId: selection.last.id,
            selection: selection,
            onChanged: onChanged,
          ),
      ],
    );
  }
}

class _NiveauDropdown extends ConsumerWidget {
  const _NiveauDropdown({
    required this.label,
    required this.parentId,
    required this.type,
    required this.value,
    required this.onChanged,
  });

  final String label;
  final String? parentId;
  final String type;
  final GeoUnite? value;
  final ValueChanged<GeoUnite?> onChanged;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final items = ref.watch(geoEnfantsProvider((parentId: parentId, type: type)));

    return items.when(
      loading: () => const Padding(padding: EdgeInsets.symmetric(vertical: 8), child: LinearProgressIndicator()),
      error: (_, _) => const SizedBox.shrink(),
      data: (list) {
        if (list.isEmpty && parentId != null) {
          return const SizedBox.shrink();
        }
        return DropdownButtonFormField<GeoUnite>(
          initialValue: value,
          isExpanded: true,
          decoration: InputDecoration(labelText: label, isDense: true),
          items: [for (final u in list) DropdownMenuItem(value: u, child: Text(u.nom))],
          onChanged: onChanged,
        );
      },
    );
  }
}

/// Rangée de feuilles : canton / quartier / localité / ville de la commune.
class _FeuillesRow extends ConsumerWidget {
  const _FeuillesRow({required this.parentId, required this.selection, required this.onChanged});

  final String parentId;
  final List<GeoUnite> selection;
  final ValueChanged<GeoUnite?>? onChanged;

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final l10n = AppLocalizations.of(context);
    final types = ['canton', 'quartier', 'localite', 'ville'];

    return Column(
      children: [
        for (final t in types)
          _NiveauDropdown(
            label: GeoCascadeField.label(l10n, t),
            parentId: parentId,
            type: t,
            value: null,
            onChanged: (u) {
              if (u != null) {
                ref.read(geoSelectionProvider.notifier).select(selection.length, u);
                onChanged?.call(u);
              }
            },
          ),
      ],
    );
  }
}

/// Champ de recherche globale avec autocomplétion.
class GeoSearchField extends ConsumerStatefulWidget {
  const GeoSearchField({super.key, this.onSelected, this.type});

  final ValueChanged<GeoUnite>? onSelected;
  final String? type;

  @override
  ConsumerState<GeoSearchField> createState() => _GeoSearchFieldState();
}

class _GeoSearchFieldState extends ConsumerState<GeoSearchField> {
  final _ctrl = TextEditingController();
  String _q = '';

  @override
  void dispose() {
    _ctrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    final resultats = _q.length >= 2
        ? ref.watch(geoSearchProvider((q: _q, type: widget.type)))
        : const AsyncData<List<GeoUnite>>([]);

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        TextField(
          controller: _ctrl,
          decoration: const InputDecoration(labelText: 'Rechercher une localité…', prefixIcon: Icon(Icons.search), isDense: true),
          onChanged: (v) => setState(() => _q = v.trim()),
        ),
        resultats.when(
          loading: () => const Padding(padding: EdgeInsets.all(8), child: LinearProgressIndicator()),
          error: (_, _) => const SizedBox.shrink(),
          data: (list) => Column(
            children: [
              for (final u in list.take(8))
                ListTile(
                  dense: true,
                  title: Text(u.nom),
                  subtitle: Text(u.type),
                  onTap: () {
                    _ctrl.text = u.nom;
                    setState(() => _q = '');
                    widget.onSelected?.call(u);
                  },
                ),
            ],
          ),
        ),
      ],
    );
  }
}
