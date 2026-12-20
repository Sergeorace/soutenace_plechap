import 'dart:typed_data';

import 'package:plechap_core/plechap_core.dart';

/// Accès aux endpoints paiements / portefeuilles / abonnements / litiges / avis (phase 5).
class PaymentRepository {
  PaymentRepository(this._api);

  final ApiClient _api;

  // --- Paiements mobile money (RF-PAI-01/10) ---

  Future<Map<String, dynamic>> initiatePayment(String commandeId, {String operateur = 'tmoney'}) async =>
      Map<String, dynamic>.from((await _api.post('/payments', data: {
        'commande_id': commandeId,
        'operateur': operateur,
      }) as Map)['paiement'] as Map);

  Future<Map<String, dynamic>> paymentStatus(String id) async =>
      Map<String, dynamic>.from((await _api.get('/payments/$id') as Map)['paiement'] as Map);

  /// Simule la confirmation opérateur (simulateur de dev).
  Future<Map<String, dynamic>> simulatePayment(String id) async =>
      Map<String, dynamic>.from((await _api.post('/payments/$id/simulate') as Map)['paiement'] as Map);

  // --- Portefeuilles & reversements (RF-PAI-06/07) ---

  Future<List<Map<String, dynamic>>> wallets() async {
    final data = await _api.get('/wallets') as Map;
    return [for (final p in data['portefeuilles'] as List? ?? const []) Map<String, dynamic>.from(p as Map)];
  }

  Future<void> payout(String shopId, int montant) =>
      _api.post('/shops/$shopId/payouts', data: {'montant': montant});

  Future<Map<String, dynamic>> cashReverse(int montant) async =>
      Map<String, dynamic>.from(((await _api.post('/courier/cash/reverse', data: {'montant': montant}) as Map)['reversement']) as Map);

  // --- Abonnements (RF-ABO) ---

  Future<List<Map<String, dynamic>>> plans() async {
    final data = await _api.get('/subscription/plans') as Map;
    return [for (final p in data['plans'] as List? ?? const []) Map<String, dynamic>.from(p as Map)];
  }

  /// Simulateur d'économie abonnement (RF-ABO-11).
  Future<Map<String, dynamic>> simulate(String profil, double caMensuel) async =>
      Map<String, dynamic>.from(await _api.get('/subscription/simulate', query: {
        'profil': profil,
        'ca_mensuel': '$caMensuel',
      }) as Map);

  Future<Map<String, dynamic>> mySubscription() async =>
      Map<String, dynamic>.from(await _api.get('/subscription/me') as Map);

  Future<Map<String, dynamic>> subscribe(String offreId) async =>
      Map<String, dynamic>.from(await _api.post('/subscription/subscribe', data: {'offre_id': offreId}) as Map);

  /// Relevé CSV des opérations du portefeuille (RF-PAI-09).
  Future<Uint8List> statementCsv() => _api.download('/wallets/statement.csv');

  /// Factures d'abonnement de l'utilisateur (RF-ABO-10).
  Future<List<Map<String, dynamic>>> invoices() async {
    final data = await _api.get('/subscription/invoices') as Map;
    return [for (final f in data['factures'] as List? ?? const []) Map<String, dynamic>.from(f as Map)];
  }

  /// Télécharge la facture PDF (RF-ABO-10).
  Future<Uint8List> invoicePdf(String id) => _api.download('/subscription/invoices/$id.pdf');

  /// Change d'offre d'abonnement (RF-ABO-05).
  Future<Map<String, dynamic>> changeSubscription(String offreId) async =>
      Map<String, dynamic>.from((await _api.post('/subscription/change', data: {'offre_id': offreId}) as Map)['abonnement'] as Map);

  Future<void> cancelSubscription() => _api.post('/subscription/cancel');

  // --- Litiges (INC) ---

  Future<Map<String, dynamic>> createLitige({String? commandeId, String? livraisonId, required String motif, String? description}) async =>
      Map<String, dynamic>.from((await _api.post('/litiges', data: {
        'commande_id': ?commandeId,
        'livraison_id': ?livraisonId,
        'motif': motif,
        'description': ?description,
      }) as Map)['litige'] as Map);

  Future<List<Map<String, dynamic>>> myLitiges() async {
    final data = await _api.get('/litiges/mine') as Map;
    return [for (final l in data['litiges'] as List? ?? const []) Map<String, dynamic>.from(l as Map)];
  }

  // --- Notifications (RF-COM-09) ---

  Future<List<Map<String, dynamic>>> notifications() async {
    final data = await _api.get('/notifications') as Map;
    return [for (final n in data['notifications'] as List? ?? const []) Map<String, dynamic>.from(n as Map)];
  }

  Future<int> unreadCount() async {
    final data = await _api.get('/notifications/unread-count') as Map;
    return (data['non_lues'] as num?)?.toInt() ?? 0;
  }

  Future<void> markNotificationRead(String id) => _api.post('/notifications/$id/read');

  Future<void> markAllNotificationsRead() => _api.post('/notifications/read-all');

  // --- Admin : litiges (INC) ---

  Future<List<Map<String, dynamic>>> adminLitiges({String? statut}) async {
    final data = await _api.get('/admin/litiges', query: {'statut': ?statut}) as Map;
    return [for (final l in data['litiges'] as List? ?? const []) Map<String, dynamic>.from(l as Map)];
  }

  Future<void> resolveLitige(String id, String decision, {String? commentaire}) =>
      _api.post('/admin/litiges/$id/resolve', data: {'decision': decision, 'commentaire': ?commentaire});

  // --- Avis (EVA) ---

  Future<void> createAvis({required String cibleType, required String cibleId, required int note, String? commentaire, String? commandeId}) =>
      _api.post('/avis', data: {
        'cible_type': cibleType,
        'cible_id': cibleId,
        'note': note,
        'commentaire': ?commentaire,
        'commande_id': ?commandeId,
      });

  Future<Map<String, dynamic>> boutiqueReviews(String boutiqueId) async =>
      Map<String, dynamic>.from(await _api.get('/boutiques/$boutiqueId/avis') as Map);
}
