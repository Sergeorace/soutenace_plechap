/// Unité géographique du référentiel national (région → localité).
class GeoUnite {
  const GeoUnite({
    required this.id,
    required this.type,
    required this.nom,
    this.nomAlt,
    this.code,
    this.parentId,
    this.latitude,
    this.longitude,
    this.aVerifier = false,
  });

  final String id;
  final String type;
  final String nom;
  final String? nomAlt;
  final String? code;
  final String? parentId;
  final double? latitude;
  final double? longitude;
  final bool aVerifier;

  factory GeoUnite.fromJson(Map<String, dynamic> j) => GeoUnite(
        id: j['id'] as String,
        type: j['type'] as String,
        nom: j['nom'] as String,
        nomAlt: j['nom_alt'] as String?,
        code: j['code'] as String?,
        parentId: j['parent_id'] as String?,
        latitude: (j['latitude'] as num?)?.toDouble(),
        longitude: (j['longitude'] as num?)?.toDouble(),
        aVerifier: j['a_verifier'] == true,
      );
}
