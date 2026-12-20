import 'package:plechap_core/plechap_core.dart';

/// Accès aux endpoints livraison / livreur / suivi (phase 4, jalon C).
class DeliveryRepository {
  DeliveryRepository(this._api);

  final ApiClient _api;

  // --- Client / boutique ---

  Future<Map<String, dynamic>> delivery(String id) async =>
      Map<String, dynamic>.from((await _api.get('/deliveries/$id') as Map)['livraison'] as Map);

  Future<List<Map<String, dynamic>>> myDeliveries() async {
    final data = await _api.get('/deliveries/mine');
    return [
      for (final l in (data as Map)['livraisons'] as List) Map<String, dynamic>.from(l as Map),
    ];
  }

  Future<Map<String, dynamic>> shopDeliveries(String shopId, {String? statut}) async {
    final data = await _api.get('/shops/$shopId/deliveries', query: {'statut': ?statut});
    return Map<String, dynamic>.from(data as Map);
  }

  Future<void> sos() => _api.post('/couriers/me/sos');

  // --- Identité livreur & étiquette (RF-SUI-07, RF-LIV-02) ---

  Future<Map<String, dynamic>> courierIdentity(String id) async =>
      Map<String, dynamic>.from(await _api.get('/deliveries/$id/courier') as Map);

  Future<Map<String, dynamic>> deliveryLabel(String id) async =>
      Map<String, dynamic>.from(await _api.get('/deliveries/$id/label') as Map);

  // --- Chat livraison (RF-COM-07) ---

  Future<List<Map<String, dynamic>>> deliveryMessages(String id) async {
    final data = await _api.get('/deliveries/$id/messages');
    return [
      for (final m in (data as Map)['messages'] as List) Map<String, dynamic>.from(m as Map),
    ];
  }

  Future<void> sendDeliveryMessage(String id, String contenu) =>
      _api.post('/deliveries/$id/messages', data: {'contenu': contenu});

  Future<void> cancelDelivery(String id) => _api.post('/deliveries/$id/cancel');

  Future<void> rescheduleDelivery(String id, {String? creneau, String? commentaire}) =>
      _api.post('/deliveries/$id/reschedule', data: {'creneau': ?creneau, 'commentaire': ?commentaire});

  Future<void> returnDelivery(String id, {String? commentaire}) =>
      _api.post('/deliveries/$id/return', data: {'commentaire': ?commentaire});

  Future<void> assignDelivery(String id, String livreurId) =>
      _api.post('/deliveries/$id/assign', data: {'livreur_id': livreurId});

  Future<void> sendOffers(String id, {int dureeSecondes = 60}) =>
      _api.post('/deliveries/$id/offers', data: {'duree_secondes': dureeSecondes});

  Future<void> transitionDelivery(String id, String statut, {String? commentaire}) =>
      _api.post('/deliveries/$id/status', data: {
        'statut': statut,
        'commentaire': ?commentaire,
      });

  // --- Attribution commerçant ---

  Future<List<Map<String, dynamic>>> couriers() async {
    final data = await _api.get('/livreurs');
    return [
      for (final l in (data as Map)['livreurs'] as List) Map<String, dynamic>.from(l as Map),
    ];
  }

  // --- Suivi public (sans compte) ---

  Future<Map<String, dynamic>> tracking(String numero) async =>
      Map<String, dynamic>.from(await _api.get('/tracking/$numero') as Map);

  // --- Application livreur ---

  Future<Map<String, dynamic>> courierProfile() async {
    final data = await _api.get('/courier/profile');
    return Map<String, dynamic>.from(data as Map);
  }

  Future<void> courierRegister(String vehicule, {String? plaque}) =>
      _api.post('/courier/register', data: {'vehicule': vehicule, 'plaque': ?plaque});

  Future<void> setAvailability(String etat) =>
      _api.post('/courier/availability', data: {'etat': etat});

  Future<Map<String, dynamic>> courierMissions() async =>
      Map<String, dynamic>.from(await _api.get('/courier/missions') as Map);

  Future<Map<String, dynamic>> courierMission(String id) async =>
      Map<String, dynamic>.from((await _api.get('/courier/missions/$id') as Map)['livraison'] as Map);

  Future<void> acceptOffer(String offreId) => _api.post('/courier/offers/$offreId/accept');

  Future<void> declineOffer(String offreId) => _api.post('/courier/offers/$offreId/decline');

  Future<void> sendPositions(List<Map<String, dynamic>> positions) =>
      _api.post('/courier/positions', data: {'positions': positions});

  Future<void> missionStatus(String id, String statut, {String? commentaire, double? latitude, double? longitude}) =>
      _api.post('/courier/missions/$id/status', data: {
        'statut': statut,
        'commentaire': ?commentaire,
        'position': ?(latitude != null && longitude != null ? {'latitude': latitude, 'longitude': longitude} : null),
      });

  Future<void> deliver(String id, {String? code, double? latitude, double? longitude}) =>
      _api.post('/courier/missions/$id/deliver', data: {
        'code': ?code,
        'latitude': ?latitude,
        'longitude': ?longitude,
      });

  Future<Map<String, dynamic>> missionIncident(
    String id, {
    required String motif,
    String? description,
    String? photoUrl,
    bool bloquant = false,
  }) async =>
      Map<String, dynamic>.from(await _api.post('/courier/missions/$id/incident', data: {
        'motif': motif,
        'description': ?description,
        'photo_url': ?photoUrl,
        'bloquant': bloquant,
      }) as Map);

  Future<Map<String, dynamic>> courierCash() async =>
      Map<String, dynamic>.from(await _api.get('/courier/cash') as Map);
}
