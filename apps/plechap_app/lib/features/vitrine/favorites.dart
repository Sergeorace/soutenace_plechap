import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:plechap_core/plechap_core.dart';

import '../auth/providers.dart';

/// Favoris client (RF-CMD-11) : liste et bascule via l'API.
final favoritesProvider = FutureProvider.autoDispose<List<Map<String, dynamic>>>((ref) async {
  final data = await ref.watch(apiClientProvider).get('/favorites');
  return (data['favoris'] as List? ?? []).cast<Map<String, dynamic>>();
});

/// Ajoute ou retire un favori ; renvoie le nouvel état.
Future<bool> toggleFavorite(ApiClient api, String articleId, bool isFavorite) async {
  if (isFavorite) {
    await api.delete('/favorites/$articleId');
    return false;
  }
  await api.post('/favorites', data: {'article_id': articleId});
  return true;
}
