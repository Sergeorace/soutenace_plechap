import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../../auth/providers.dart';
import '../models/geo_unite.dart';

/// Accès API au référentiel géographique (/api/v1/geo).
class GeoRepository {
  GeoRepository(this._api);

  final dynamic _api;

  Future<List<GeoUnite>> regions() async {
    final data = await _api.get('/geo/regions') as Map;
    return [for (final r in data['regions'] as List? ?? const []) GeoUnite.fromJson(Map<String, dynamic>.from(r as Map))];
  }

  Future<List<GeoUnite>> children(String? parentId, {String? type}) async {
    final query = <String, String>{'type': ?type};
    if (parentId != null) {
      query['parent_id'] = parentId;
    }
    final data = await _api.get('/geo/tree', query: query) as Map;
    return [for (final u in data['unites'] as List? ?? const []) GeoUnite.fromJson(Map<String, dynamic>.from(u as Map))];
  }

  Future<List<GeoUnite>> search(String q, {String? type, int limit = 30}) async {
    final data = await _api.get('/geo/search', query: {
      'q': q,
      'type': ?type,
      'limit': '$limit',
    }) as Map;
    return [for (final u in data['resultats'] as List? ?? const []) GeoUnite.fromJson(Map<String, dynamic>.from(u as Map))];
  }
}

final geoRepositoryProvider = Provider<GeoRepository>(
  (ref) => GeoRepository(ref.watch(apiClientProvider)),
);
