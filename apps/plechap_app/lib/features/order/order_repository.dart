import 'dart:typed_data';

import 'package:plechap_core/plechap_core.dart';

/// Accès aux endpoints panier / commandes / adresses / devis (phase 3).
class OrderRepository {
  OrderRepository(this._api);

  final ApiClient _api;

  // --- Panier ---

  Future<Map<String, dynamic>> cart() async =>
      Map<String, dynamic>.from((await _api.get('/cart') as Map)['panier'] as Map);

  Future<void> addToCart({required String articleId, String? varianteId, int quantite = 1}) =>
      _api.post('/cart/items', data: {
        'article_id': articleId,
        'variante_article_id': ?varianteId,
        'quantite': quantite,
      });

  Future<void> updateQuantity(String ligneId, int quantite) =>
      _api.patch('/cart/items/$ligneId', data: {'quantite': quantite});

  Future<void> removeLine(String ligneId) => _api.delete('/cart/items/$ligneId');

  Future<void> clear() => _api.delete('/cart');

  // --- Devis & commande ---

  Future<List<dynamic>> quote({String? adresseId, Map<String, dynamic>? adresse, String urgence = 'standard'}) async {
    final data = await _api.post('/shipping/quote', data: {
      'adresse_id': ?adresseId,
      'adresse': ?adresse,
      'urgence': urgence,
    });
    return List<dynamic>.from((data as Map)['devis'] as List);
  }

  Future<List<Map<String, dynamic>>> createOrder({
    String? adresseId,
    Map<String, dynamic>? adresse,
    required String modePaiement,
    String? creneau,
    String urgence = 'standard',
    String? cleIdempotence,
  }) async {
    final data = await _api.post('/orders', data: {
      'adresse_id': ?adresseId,
      'adresse': ?adresse,
      'mode_paiement': modePaiement,
      'creneau': ?creneau,
      'urgence': urgence,
      'cle_idempotence': ?cleIdempotence,
    });
    return [
      for (final c in (data as Map)['commandes'] as List) Map<String, dynamic>.from(c as Map),
    ];
  }

  Future<Map<String, dynamic>> order(String id) async =>
      Map<String, dynamic>.from((await _api.get('/orders/$id') as Map)['commande'] as Map);

  Future<List<Map<String, dynamic>>> myOrders() async {
    final data = await _api.get('/orders');
    return [
      for (final c in (data as Map)['commandes'] as List) Map<String, dynamic>.from(c as Map),
    ];
  }

  Future<void> cancelOrder(String id, {String? motif}) =>
      _api.post('/orders/$id/cancel', data: {'motif': ?motif});

  /// Demande de retour/échange client sur commande livrée (RF-INC-05).
  Future<Map<String, dynamic>> requestReturn(String id, {required String motif, String? description}) async =>
      Map<String, dynamic>.from(await _api.post('/orders/$id/return-request', data: {
        'motif': motif,
        'description': ?description,
      }) as Map);

  Future<Map<String, dynamic>> whatsappLink(String id) async =>
      Map<String, dynamic>.from(await _api.get('/orders/$id/whatsapp') as Map);

  /// Reçu PDF de la commande (RF-CMD-10).
  Future<Uint8List> receiptPdf(String id) => _api.download('/orders/$id/receipt.pdf');

  // --- Adresses ---

  /// Adresse depuis un lien/position partagée (RF-ADR-03).
  Future<Map<String, dynamic>> addressFromShare(String texte, {String? libelle}) async =>
      Map<String, dynamic>.from(await _api.post('/addresses/from-share', data: {
        'texte': texte,
        'libelle': ?libelle,
      }) as Map);

  Future<List<Map<String, dynamic>>> addresses() async {
    final data = await _api.get('/addresses');
    return [
      for (final a in (data as Map)['adresses'] as List) Map<String, dynamic>.from(a as Map),
    ];
  }

  Future<Map<String, dynamic>> createAddress(Map<String, dynamic> data) async =>
      Map<String, dynamic>.from((await _api.post('/addresses', data: data) as Map)['adresse'] as Map);

  Future<void> deleteAddress(String id) => _api.delete('/addresses/$id');

  Future<List<Map<String, dynamic>>> zones() async {
    final data = await _api.get('/zones');
    return [
      for (final z in (data as Map)['zones'] as List) Map<String, dynamic>.from(z as Map),
    ];
  }

  // --- Commandes commerçant ---

  Future<Map<String, dynamic>> shopOrders(String shopId, {String? statut, int page = 1}) async {
    final data = await _api.get('/shops/$shopId/orders', query: {
      'statut': ?statut,
      'page': page,
    });
    return Map<String, dynamic>.from(data as Map);
  }

  Future<Map<String, dynamic>> shopOrder(String shopId, String id) async =>
      Map<String, dynamic>.from((await _api.get('/shops/$shopId/orders/$id') as Map)['commande'] as Map);

  Future<void> confirmOrder(String shopId, String id) =>
      _api.post('/shops/$shopId/orders/$id/confirm');

  Future<void> rejectOrder(String shopId, String id, String motif) =>
      _api.post('/shops/$shopId/orders/$id/reject', data: {'motif': motif});

  Future<void> updateOrderStatus(String shopId, String id, String statut, {String? commentaire}) =>
      _api.post('/shops/$shopId/orders/$id/status', data: {
        'statut': statut,
        'commentaire': ?commentaire,
      });

  Future<Map<String, dynamic>> manualOrder(String shopId, {
    required List<Map<String, dynamic>> lignes,
    String? clientNom,
    String? clientTelephone,
    String? modePaiement,
    String? note,
  }) async {
    final data = await _api.post('/shops/$shopId/orders', data: {
      'lignes': lignes,
      'client_nom': ?clientNom,
      'client_telephone': ?clientTelephone,
      'mode_paiement': ?modePaiement,
      'note': ?note,
    });
    return Map<String, dynamic>.from((data as Map)['commande'] as Map);
  }
}
