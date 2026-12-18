import 'package:plechap_core/plechap_core.dart';

/// Accès aux endpoints publics `/vitrine/*` et `/pages/*`.
class VitrineRepository {
  VitrineRepository(this._api);

  final ApiClient _api;

  Future<Map<String, dynamic>> home() async =>
      Map<String, dynamic>.from(await _api.get('/vitrine/home') as Map);

  Future<Map<String, dynamic>> articles({
    String? q,
    String? categorieId,
    String? boutiqueId,
    String? tri,
    String? cursor,
  }) async {
    final data = await _api.get('/vitrine/articles', query: {
      if (q != null && q.isNotEmpty) 'q': q,
      'categorie_id': ?categorieId,
      'boutique_id': ?boutiqueId,
      'tri': ?tri,
      'cursor': ?cursor,
    });
    return Map<String, dynamic>.from(data as Map);
  }

  Future<Map<String, dynamic>> article(String id) async =>
      Map<String, dynamic>.from((await _api.get('/vitrine/articles/$id') as Map)['article'] as Map);

  Future<Map<String, dynamic>> boutiques({String? q, String? cursor}) async {
    final data = await _api.get('/vitrine/boutiques', query: {
      if (q != null && q.isNotEmpty) 'q': q,
      'cursor': ?cursor,
    });
    return Map<String, dynamic>.from(data as Map);
  }

  Future<Map<String, dynamic>> boutique(String slug) async =>
      Map<String, dynamic>.from((await _api.get('/vitrine/boutiques/$slug') as Map)['boutique'] as Map);

  Future<List<dynamic>> categories() async =>
      List<dynamic>.from((await _api.get('/vitrine/categories') as Map)['categories'] as List);

  Future<Map<String, dynamic>> page(String slug) async =>
      Map<String, dynamic>.from((await _api.get('/vitrine/pages/$slug') as Map)['page'] as Map);
}
