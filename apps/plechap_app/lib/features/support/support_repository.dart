import 'package:plechap_core/plechap_core.dart';

/// Accès aux endpoints aide / tickets support / signalements (phase 12).
class SupportRepository {
  SupportRepository(this._api);

  final ApiClient _api;

  /// FAQ et pages d'information publiques (RF-SUP-01).
  Future<Map<String, dynamic>> faqs() async =>
      Map<String, dynamic>.from(await _api.get('/help/faqs') as Map);

  /// Mes tickets support (RF-SUP-02).
  Future<List<Map<String, dynamic>>> tickets() async {
    final data = await _api.get('/tickets') as Map;
    return [for (final t in data['tickets'] as List? ?? const []) Map<String, dynamic>.from(t as Map)];
  }

  /// Détail d'un ticket avec messages (RF-SUP-02).
  Future<Map<String, dynamic>> ticket(String id) async =>
      Map<String, dynamic>.from((await _api.get('/tickets/$id') as Map)['ticket'] as Map);

  /// Ouvre un ticket support (RF-SUP-02).
  Future<void> createTicket({required String sujet, required String contenu}) =>
      _api.post('/tickets', data: {'sujet': sujet, 'contenu': contenu});

  /// Répond à un ticket (RF-SUP-02).
  Future<void> replyTicket(String id, String contenu) =>
      _api.post('/tickets/$id/messages', data: {'contenu': contenu});

  /// Signale un abus sur une cible (RF-SUP-05 / RF-ART-07).
  Future<void> report({required String cibleType, required String cibleId, required String motif, String? description}) =>
      _api.post('/reports', data: {
        'cible_type': cibleType,
        'cible_id': cibleId,
        'motif': motif,
        'description': ?description,
      });
}
