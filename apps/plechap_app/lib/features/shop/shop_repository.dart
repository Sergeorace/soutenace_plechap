import 'package:plechap_core/plechap_core.dart';

/// Espace commerçant : boutiques et catalogue (endpoints authentifiés).
class ShopRepository {
  ShopRepository(this._api);

  final ApiClient _api;

  // --- Boutiques ---
  Future<List<Map<String, dynamic>>> myShops() async {
    final data = await _api.get('/shops');
    return [for (final b in (data as Map)['boutiques'] as List? ?? const []) Map<String, dynamic>.from(b as Map)];
  }

  Future<Map<String, dynamic>> createShop({
    required String nom,
    String? description,
    String? adresseRetrait,
  }) async {
    final data = await _api.post('/shops', data: {
      'nom': nom,
      if (description != null && description.isNotEmpty) 'description': description,
      if (adresseRetrait != null && adresseRetrait.isNotEmpty) 'adresse_retrait': adresseRetrait,
    });
    return Map<String, dynamic>.from((data as Map)['boutique'] as Map);
  }

  // --- Articles ---
  Future<Map<String, dynamic>> articles(String shopId, {String? etat}) async {
    final data = await _api.get('/shops/$shopId/articles', query: {'etat': ?etat});
    return Map<String, dynamic>.from(data as Map);
  }

  Future<Map<String, dynamic>> createArticle(String shopId, Map<String, dynamic> payload) async {
    final data = await _api.post('/shops/$shopId/articles', data: payload);
    return Map<String, dynamic>.from((data as Map)['article'] as Map);
  }

  Future<Map<String, dynamic>> article(String id) async {
    final data = await _api.get('/articles/$id');
    return Map<String, dynamic>.from((data as Map)['article'] as Map);
  }

  Future<Map<String, dynamic>> updateArticle(String id, Map<String, dynamic> payload) async {
    final data = await _api.patch('/articles/$id', data: payload);
    return Map<String, dynamic>.from((data as Map)['article'] as Map);
  }

  Future<void> setArticleState(String id, String etat) =>
      _api.patch('/articles/$id/state', data: {'etat': etat});

  Future<void> updateStock(String id, {required String type, required int quantite, String? motif}) =>
      _api.patch('/articles/$id/stock', data: {'type': type, 'quantite': quantite, 'motif': ?motif});

  Future<List<Map<String, dynamic>>> stockMovements(String id) async {
    final data = await _api.get('/articles/$id/stock-movements');
    return [for (final m in (data as Map)['mouvements'] as List? ?? const []) Map<String, dynamic>.from(m as Map)];
  }

  Future<Map<String, dynamic>> addVariant(String articleId, {required String libelle, required int prix, int? stock}) async {
    final data = await _api.post('/articles/$articleId/variants', data: {
      'libelle': libelle,
      'prix': prix,
      'stock': ?stock,
    });
    return Map<String, dynamic>.from((data as Map)['variante'] as Map);
  }

  Future<void> deleteVariant(String id) => _api.delete('/variants/$id');

  /// Upload de photos (max 8 côté API).
  Future<List<String>> addPhotos(String articleId, List<({List<int> bytes, String filename})> files) async {
    final results = <String>[];
    for (final f in files) {
      final data = await _api.upload(
        '/articles/$articleId/photos',
        champ: 'photos[]',
        bytes: f.bytes,
        filename: f.filename,
        fields: const {},
      );
      // L'API attend un tableau `photos` ; upload() envoie un seul fichier.
      // On gère le cas multi-fichiers côté appelant : voir addPhotosBatch.
      final photos = (data as Map)['photos'] as List? ?? const [];
      results.addAll([for (final p in photos) (p as Map)['url'] as String]);
    }
    return results;
  }

  /// Import CSV d'articles (RF-ART-09) : titre;prix;stock;description.
  Future<Map<String, dynamic>> importArticles(String shopId, List<int> bytes, String filename) async {
    final data = await _api.upload(
      '/shops/$shopId/articles/import',
      champ: 'fichier',
      bytes: bytes,
      filename: filename,
      fields: const {},
    );
    return Map<String, dynamic>.from(data as Map);
  }

  // --- Paramètres boutique (RF-BOU-04, RF-PAI-03) ---
  Future<Map<String, dynamic>> shop(String id) async {
    final data = await _api.get('/shops/$id');
    return Map<String, dynamic>.from((data as Map)['boutique'] as Map);
  }

  Future<Map<String, dynamic>> updateSettings(String shopId, Map<String, dynamic> payload) async {
    final data = await _api.patch('/shops/$shopId/settings', data: payload);
    return Map<String, dynamic>.from((data as Map)['parametres'] as Map);
  }

  // --- Dashboard & stats (RF-BOU-03/08) ---
  Future<Map<String, dynamic>> dashboard(String shopId) async =>
      Map<String, dynamic>.from(await _api.get('/shops/$shopId/dashboard') as Map);

  Future<Map<String, dynamic>> stats(String shopId, {int jours = 30}) async =>
      Map<String, dynamic>.from(await _api.get('/shops/$shopId/stats', query: {'jours': '$jours'}) as Map);

  // --- Employés (RF-CPT-06) ---
  Future<List<Map<String, dynamic>>> employees(String shopId) async {
    final data = await _api.get('/shops/$shopId/employees');
    return [for (final e in (data as Map)['employes'] as List? ?? const []) Map<String, dynamic>.from(e as Map)];
  }

  Future<void> addEmployee(String shopId, {String? telephone, String? utilisateurId, List<String>? droits}) =>
      _api.post('/shops/$shopId/employees', data: {
        if (telephone != null && telephone.isNotEmpty) 'telephone': telephone.trim(),
        'utilisateur_id': ?utilisateurId,
        'droits': ?droits,
      });

  Future<void> updateEmployee(String shopId, String employeeId, {List<String>? droits, bool? actif}) =>
      _api.patch('/shops/$shopId/employees/$employeeId', data: {
        'droits': ?droits,
        'actif': ?actif,
      });


  Future<void> removeEmployee(String shopId, String employeeId) =>
      _api.delete('/shops/$shopId/employees/$employeeId');

  // --- Livreurs privés (RF-BOU-09) ---
  Future<List<Map<String, dynamic>>> couriers(String shopId) async {
    final data = await _api.get('/shops/$shopId/couriers');
    return [for (final l in (data as Map)['livreurs'] as List? ?? const []) Map<String, dynamic>.from(l as Map)];
  }

  Future<void> addCourier(String shopId, String livreurId) =>
      _api.post('/shops/$shopId/couriers', data: {'livreur_id': livreurId});

  Future<void> removeCourier(String shopId, String livreurId) =>
      _api.delete('/shops/$shopId/couriers/$livreurId');

  /// Livreurs validés disponibles (endpoint public /livreurs).
  Future<List<Map<String, dynamic>>> availableCouriers() async {
    final data = await _api.get('/livreurs');
    return [for (final l in (data as Map)['livreurs'] as List? ?? const []) Map<String, dynamic>.from(l as Map)];
  }

  // --- Admin ---
  Future<Map<String, dynamic>> adminShops({String? statut}) async {
    final data = await _api.get('/admin/shops', query: {'statut': ?statut});
    return Map<String, dynamic>.from(data as Map);
  }

  Future<void> setShopStatut(String id, String statut) =>
      _api.patch('/admin/shops/$id/statut', data: {'statut': statut});
}
