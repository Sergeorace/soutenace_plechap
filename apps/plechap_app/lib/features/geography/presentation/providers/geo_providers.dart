import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../data/models/geo_unite.dart';
import '../../data/repositories/geo_repository.dart';

/// Région → préfecture → commune → canton/quartier/localité/villes.
const geoNiveaux = ['region', 'prefecture', 'commune'];

final geoRegionsProvider = FutureProvider.autoDispose<List<GeoUnite>>(
  (ref) => ref.watch(geoRepositoryProvider).regions(),
);

/// Charge les enfants d'une unité parente pour un niveau donné.
final geoEnfantsProvider = FutureProvider.autoDispose
    .family<List<GeoUnite>, ({String? parentId, String? type})>(
  (ref, args) => ref.watch(geoRepositoryProvider).children(args.parentId, type: args.type),
);

/// Recherche globale par nom (insensible accents, côté API).
final geoSearchProvider = FutureProvider.autoDispose
    .family<List<GeoUnite>, ({String q, String? type})>(
  (ref, args) => ref.watch(geoRepositoryProvider).search(args.q, type: args.type),
);

/// Sélection en cascade : liste des ids choisis par niveau.
/// Changer un parent réinitialise les enfants.
class GeoSelection extends Notifier<List<GeoUnite>> {
  @override
  List<GeoUnite> build() => const [];

  void reset() => state = const [];

  void select(int niveau, GeoUnite unite) {
    state = [...state.take(niveau), unite];
  }

  /// Chemin complet depuis la région jusqu'à la feuille choisie.
  GeoUnite? get feuille => state.isEmpty ? null : state.last;
}

final geoSelectionProvider = NotifierProvider<GeoSelection, List<GeoUnite>>(GeoSelection.new);
