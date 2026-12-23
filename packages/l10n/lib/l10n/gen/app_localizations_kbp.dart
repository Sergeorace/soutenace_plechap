// ignore: unused_import
import 'package:intl/intl.dart' as intl;
import 'app_localizations.dart';

// ignore_for_file: type=lint

/// The translations for Kabiyè (`kbp`).
class AppLocalizationsKbp extends AppLocalizations {
  AppLocalizationsKbp([String locale = 'kbp']) : super(locale);

  @override
  String get appTitle => 'Pléchap';

  @override
  String get loginTitle => 'Connexion ou inscription';

  @override
  String get loginSubtitle =>
      'Entrez votre numéro de téléphone pour recevoir un code de vérification.';

  @override
  String get phoneLabel => 'Numéro de téléphone';

  @override
  String get phoneHint => '+228 90 00 00 00';

  @override
  String get sendCode => 'Recevoir le code';

  @override
  String get codeTitle => 'Vérification';

  @override
  String get codeSubtitle => 'Saisissez le code reçu par SMS.';

  @override
  String get codeLabel => 'Code à 6 chiffres';

  @override
  String get verify => 'Se connecter';

  @override
  String get resend => 'Renvoyer le code';

  @override
  String get changePhone => 'Changer de numéro';

  @override
  String get logout => 'Se déconnecter';

  @override
  String get errorNetwork =>
      'Pas de connexion. Vérifiez votre réseau et réessayez.';

  @override
  String get errorGeneric => 'Une erreur est survenue. Réessayez.';

  @override
  String get errorInvalidPhone => 'Numéro de téléphone invalide.';

  @override
  String get errorInvalidCode => 'Code incorrect ou expiré.';

  @override
  String get homeTitle => 'Pléchap';

  @override
  String devCodeNotice(String code) {
    return 'Code de développement : $code';
  }

  @override
  String get navHome => 'Accueil';

  @override
  String get navCatalog => 'Catalogue';

  @override
  String get navShops => 'Boutiques';

  @override
  String get navAccount => 'Compte';

  @override
  String get searchHint => 'Rechercher un article, une boutique…';

  @override
  String get allCategories => 'Toutes les catégories';

  @override
  String get sortRecent => 'Plus récents';

  @override
  String get sortPriceAsc => 'Prix croissant';

  @override
  String get sortPriceDesc => 'Prix décroissant';

  @override
  String get inStock => 'En stock';

  @override
  String get soldOut => 'Épuisé';

  @override
  String get conditionNew => 'Neuf';

  @override
  String get conditionUsed => 'Occasion';

  @override
  String get seeAll => 'Tout voir';

  @override
  String articlesCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count articles',
      one: '1 article',
      zero: 'aucun article',
    );
    return '$_temp0';
  }

  @override
  String get noResults => 'Aucun résultat. Essayez une autre recherche.';

  @override
  String get retry => 'Réessayer';

  @override
  String get loading => 'Chargement…';

  @override
  String get createShop => 'Créer ma boutique';

  @override
  String get myShops => 'Mes boutiques';

  @override
  String get shopName => 'Nom de la boutique';

  @override
  String get shopDescription => 'Description';

  @override
  String get shopAddress => 'Adresse de retrait';

  @override
  String get shopCreated =>
      'Boutique créée ! Elle sera visible après validation.';

  @override
  String get becomePartner => 'Devenir commerçant';

  @override
  String get myAccount => 'Mon compte';

  @override
  String get myArticles => 'Mes articles';

  @override
  String get newArticle => 'Nouvel article';

  @override
  String get editArticle => 'Modifier l\'article';

  @override
  String get titleLabel => 'Titre';

  @override
  String get descriptionLabel => 'Description';

  @override
  String get priceLabel => 'Prix (FCFA)';

  @override
  String get categoryLabel => 'Catégorie';

  @override
  String get stockLabel => 'Stock';

  @override
  String get sizeLabel => 'Taille du colis';

  @override
  String get conditionLabel => 'État';

  @override
  String get sizeSmall => 'Petit';

  @override
  String get sizeMedium => 'Moyen';

  @override
  String get sizeLarge => 'Volumineux';

  @override
  String get sizeFragile => 'Fragile';

  @override
  String get save => 'Enregistrer';

  @override
  String get cancel => 'Annuler';

  @override
  String get publish => 'Publier';

  @override
  String get unpublish => 'Dépublier';

  @override
  String get hide => 'Masquer';

  @override
  String get stateDraft => 'Brouillon';

  @override
  String get statePublished => 'Publié';

  @override
  String get stateHidden => 'Masqué';

  @override
  String get stateSoldOut => 'Épuisé';

  @override
  String get stateArchived => 'Archivé';

  @override
  String get addPhoto => 'Ajouter une photo';

  @override
  String get photosMax => '8 photos maximum';

  @override
  String get variants => 'Variantes';

  @override
  String get addVariant => 'Ajouter une variante';

  @override
  String get variantLabel => 'Libellé (ex : Rouge / M)';

  @override
  String get stockMovements => 'Mouvements de stock';

  @override
  String get adminShops => 'Validation des boutiques';

  @override
  String get validate => 'Valider';

  @override
  String get reject => 'Rejeter';

  @override
  String get suspend => 'Suspendre';

  @override
  String get pendingValidation => 'En attente de validation';

  @override
  String get infoPages => 'Pages d\'information';

  @override
  String get loginRequired => 'Connectez-vous pour continuer.';

  @override
  String get openShop => 'Ouvrir';

  @override
  String get phone => 'Téléphone';

  @override
  String get roleMerchant => 'Commerçant';

  @override
  String get roleCourier => 'Livreur';

  @override
  String get roleAdmin => 'Administrateur';

  @override
  String get merchantSpace => 'Espace commerçant';

  @override
  String get adminSpace => 'Administration';

  @override
  String get cart => 'Panier';

  @override
  String get cartEmpty => 'Votre panier est vide.';

  @override
  String get addToCart => 'Ajouter au panier';

  @override
  String get addedToCart => 'Ajouté au panier';

  @override
  String get checkout => 'Commander';

  @override
  String get myOrders => 'Mes commandes';

  @override
  String get total => 'Total';

  @override
  String get subtotal => 'Sous-total';

  @override
  String get deliveryFee => 'Livraison';

  @override
  String get freeDelivery => 'Livraison offerte';

  @override
  String get paymentMethod => 'Mode de paiement';

  @override
  String get payOnDelivery => 'Paiement à la livraison';

  @override
  String get payCash => 'Espèces';

  @override
  String get mobileMoney => 'Mobile Money';

  @override
  String get paymentMixed => 'Mixte (acompte + reste)';

  @override
  String get address => 'Adresse de livraison';

  @override
  String get chooseAddress => 'Choisir une adresse';

  @override
  String get newAddress => 'Nouvelle adresse';

  @override
  String get neighborhood => 'Quartier';

  @override
  String get landmark => 'Repère';

  @override
  String get addressDetails => 'Précisions (étage, point de repère…)';

  @override
  String get zone => 'Zone';

  @override
  String get deliverySlot => 'Créneau souhaité';

  @override
  String get urgency => 'Urgence';

  @override
  String get standard => 'Standard';

  @override
  String get urgent => 'Express';

  @override
  String get confirmOrder => 'Confirmer la commande';

  @override
  String get orderConfirmed => 'Commande confirmée !';

  @override
  String get orderConfirmedHint =>
      'Le commerçant vous contactera pour confirmer.';

  @override
  String get shareWhatsapp => 'Partager sur WhatsApp';

  @override
  String get cancelOrder => 'Annuler la commande';

  @override
  String get orderCancelled => 'Commande annulée.';

  @override
  String get orderDetail => 'Détail de la commande';

  @override
  String get quantity => 'Quantité';

  @override
  String get shopOrders => 'Commandes';

  @override
  String get confirm => 'Confirmer';

  @override
  String get rejectOrder => 'Refuser';

  @override
  String get rejectReason => 'Motif du refus';

  @override
  String get manualOrder => 'Commande manuelle';

  @override
  String get clientName => 'Nom du client';

  @override
  String get clientPhone => 'Téléphone du client';

  @override
  String get orderCreated => 'Commande créée.';

  @override
  String get statusPending => 'En attente';

  @override
  String get statusConfirmed => 'Confirmée';

  @override
  String get statusPreparing => 'En préparation';

  @override
  String get statusReady => 'Prête';

  @override
  String get statusInDelivery => 'En livraison';

  @override
  String get statusDelivered => 'Livrée';

  @override
  String get statusCancelled => 'Annulée';

  @override
  String get statusClosed => 'Clôturée';

  @override
  String get statusDisputed => 'En litige';

  @override
  String orderNumber(String numero) {
    return 'N° $numero';
  }

  @override
  String itemsInOrder(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count articles',
      one: '1 article',
      zero: 'aucun article',
    );
    return '$_temp0';
  }

  @override
  String get myDeliveries => 'Mes livraisons';

  @override
  String deliveryNumber(String numero) {
    return 'Livraison $numero';
  }

  @override
  String get trackingTitle => 'Suivi de livraison';

  @override
  String get trackPublic => 'Suivre ma livraison';

  @override
  String etaMinutes(int minutes) {
    return '≈ $minutes min';
  }

  @override
  String get courierHome => 'Espace livreur';

  @override
  String get courierRegister => 'Devenir livreur';

  @override
  String get vehicle => 'Véhicule';

  @override
  String get plate => 'Plaque';

  @override
  String get availability => 'Disponibilité';

  @override
  String get available => 'Disponible';

  @override
  String get unavailable => 'Indisponible';

  @override
  String get onBreak => 'En pause';

  @override
  String get missions => 'Missions';

  @override
  String get offers => 'Offres de course';

  @override
  String get accept => 'Accepter';

  @override
  String get decline => 'Refuser';

  @override
  String missionGain(String gain) {
    return 'Gain : $gain';
  }

  @override
  String get deliver => 'Marquer livrée';

  @override
  String get deliveryCode => 'Code de remise';

  @override
  String get confirmDelivery => 'Confirmer la remise';

  @override
  String get reportIncident => 'Déclarer un incident';

  @override
  String get incidentMotif => 'Motif';

  @override
  String get incidentDescription => 'Description';

  @override
  String get pickup => 'Retrait';

  @override
  String get destination => 'Destination';

  @override
  String get cashBalance => 'Solde espèces';

  @override
  String get courierPending => 'Compte livreur en attente de validation.';

  @override
  String get noMissions => 'Aucune mission en cours.';

  @override
  String get shopDeliveries => 'Livraisons';

  @override
  String get assignCourier => 'Assigner un livreur';

  @override
  String get sendOffers => 'Envoyer une offre (60 s)';

  @override
  String offersSent(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count offres envoyées',
      one: '1 offre envoyée',
      zero: 'aucune offre envoyée',
    );
    return '$_temp0';
  }

  @override
  String get viewTracking => 'Suivre';

  @override
  String get dlvWaitingCourier => 'En attente livreur';

  @override
  String get dlvAssigned => 'Livreur assigné';

  @override
  String get dlvAccepted => 'Mission acceptée';

  @override
  String get dlvToPickup => 'Vers le retrait';

  @override
  String get dlvPickedUp => 'Colis récupéré';

  @override
  String get dlvArrived => 'Arrivé à destination';

  @override
  String get dlvFailed => 'Échec de livraison';

  @override
  String get dlvRescheduled => 'Reprogrammée';

  @override
  String get dlvReturned => 'Retournée';

  @override
  String get nextStep => 'Étape suivante';

  @override
  String get codeDelivered => 'Remise confirmée.';

  @override
  String get courierMode => 'Mode livreur';

  @override
  String get historyTitle => 'Historique';

  @override
  String get payTitle => 'Paiement mobile money';

  @override
  String get payAmount => 'Montant à payer';

  @override
  String get payStatus => 'Statut';

  @override
  String get payInitiate => 'Payer';

  @override
  String get paySimulate => 'Simuler la confirmation';

  @override
  String get paySimulateHint =>
      'Simulateur de dev : confirme le paiement comme le ferait l opérateur.';

  @override
  String get done => 'Terminé';

  @override
  String get walletsTitle => 'Portefeuille';

  @override
  String get walletsSubtitle => 'Soldes et reversements';

  @override
  String get walletsEmpty => 'Aucun portefeuille pour le moment';

  @override
  String get walletShop => 'Boutique';

  @override
  String get walletCourier => 'Livreur';

  @override
  String get walletClient => 'Client';

  @override
  String get subscriptionTitle => 'Abonnement';

  @override
  String get subscriptionSubtitle => 'Offres et facturation';

  @override
  String get subscriptionFree => 'Gratuit';

  @override
  String get subscriptionNone => 'Aucun abonnement';

  @override
  String get subscriptionPlans => 'Offres disponibles';

  @override
  String get subscriptionCurrent => 'Actuelle';

  @override
  String get subscriptionChoose => 'Choisir';

  @override
  String get subscriptionCancel => 'Résilier';

  @override
  String get subscriptionActivated => 'Abonnement activé.';

  @override
  String get subscriptionPaymentPending =>
      'Paiement en attente de confirmation.';

  @override
  String get litigesTitle => 'Litiges';

  @override
  String get litigesSubtitle => 'Réclamations et suivi';

  @override
  String get litigesEmpty => 'Aucun litige';

  @override
  String get litigeNew => 'Déclarer un litige';

  @override
  String get litigeCreated => 'Litige déclaré.';

  @override
  String get litigeReason => 'Motif';

  @override
  String get litigeDescription => 'Description';

  @override
  String get litigeDelivery => 'Problème de livraison';

  @override
  String get litigeProduct => 'Produit non conforme';

  @override
  String get litigePayment => 'Problème de paiement';

  @override
  String get litigeOther => 'Autre';

  @override
  String get avisTitle => 'Noter la boutique';

  @override
  String get avisComment => 'Commentaire (optionnel)';

  @override
  String get avisSent => 'Merci pour votre avis !';

  @override
  String get cashReverse => 'Reversement';

  @override
  String get cashReverseHint => 'Espèces à reverser à la plateforme';

  @override
  String get cashReverseAmount => 'Montant (FCFA)';

  @override
  String get cashReversed => 'Reversement enregistré.';

  @override
  String subscriptionMaxArticles(int count) {
    return '$count articles max';
  }

  @override
  String get notificationsTitle => 'Notifications';

  @override
  String get notificationsSubtitle => 'Alertes et messages';

  @override
  String get notificationsMarkAll => 'Tout marquer lu';

  @override
  String get notificationsEmpty => 'Aucune notification';

  @override
  String get adminLitigesTitle => 'Litiges (admin)';

  @override
  String get adminLitigesSubtitle => 'Arbitrage des réclamations';

  @override
  String get litigeResolveDone => 'Marquer résolu';

  @override
  String get litigeResolveReject => 'Rejeter';

  @override
  String get litigeResolveClose => 'Clore';

  @override
  String get litigeInProgress => 'En cours';

  @override
  String get litigeAwaitEvidence => 'En attente de preuves';

  @override
  String get litigeComment => 'Commentaire de décision';

  @override
  String get deliveryReschedule => 'Reprogrammer';

  @override
  String get deliveryRescheduleSlot => 'Nouveau créneau';

  @override
  String get deliveryRescheduled => 'Livraison reprogrammée.';

  @override
  String get deliveryReturn => 'Retourner au commerçant';

  @override
  String get deliveryReturned => 'Colis retourné, stock restauré.';

  @override
  String get incidentBlocking => 'Incident bloquant (échec de la course)';

  @override
  String get incidentMotifClientIndisponible => 'Client indisponible';

  @override
  String get incidentMotifAdresseIncorrecte => 'Adresse incorrecte';

  @override
  String get incidentMotifColisEndommage => 'Colis endommagé';

  @override
  String get incidentMotifRefusColis => 'Refus du colis';

  @override
  String get incidentMotifRetardataire => 'Retardataire';

  @override
  String get incidentMotifObjetIntrouvable => 'Objet introuvable';

  @override
  String get incidentMotifAutre => 'Autre';

  @override
  String get returnRequest => 'Retour / échange';

  @override
  String get returnRequested => 'Demande de retour envoyée.';

  @override
  String get returnMotifRetour => 'Retour';

  @override
  String get returnMotifEchange => 'Échange';

  @override
  String get returnMotifDefaut => 'Défaut produit';

  @override
  String get returnMotifAutre => 'Autre';

  @override
  String get receiptPdf => 'Reçu PDF';

  @override
  String get statementCsv => 'Relevé CSV';

  @override
  String get subscriptionInvoices => 'Mes factures';

  @override
  String get subscriptionNoInvoices => 'Aucune facture pour le moment.';

  @override
  String get downloadPdf => 'Télécharger le PDF';

  @override
  String get send => 'Envoyer';

  @override
  String get supportTitle => 'Aide & support';

  @override
  String get supportSubtitle => 'FAQ et tickets';

  @override
  String get supportFaq => 'Questions fréquentes';

  @override
  String get supportMyTickets => 'Mes tickets';

  @override
  String get supportNoTickets => 'Aucun ticket pour le moment.';

  @override
  String get supportNewTicket => 'Nouveau ticket';

  @override
  String get supportSubject => 'Sujet';

  @override
  String get supportMessage => 'Message';

  @override
  String get supportReply => 'Votre réponse';

  @override
  String get shopSettings => 'Paramètres boutique';

  @override
  String get feePayer => 'Payeur des frais de livraison';

  @override
  String get feePayerClient => 'Le client';

  @override
  String get feePayerShop => 'La boutique';

  @override
  String get freeDeliveryThreshold => 'Seuil de livraison offerte (FCFA)';

  @override
  String get paymentMethods => 'Moyens de paiement acceptés';

  @override
  String get settingsSaved => 'Paramètres enregistrés.';

  @override
  String get methodCash => 'Espèces';

  @override
  String get methodCard => 'Carte';

  @override
  String get employees => 'Employés';

  @override
  String get addEmployee => 'Ajouter un employé';

  @override
  String get noEmployees => 'Aucun employé.';

  @override
  String get allRights => 'Tous droits';

  @override
  String get privateCouriers => 'Livreurs privés';

  @override
  String get addCourier => 'Ajouter un livreur';

  @override
  String get noCouriers => 'Aucun livreur privé.';

  @override
  String get noCouriersAvailable => 'Aucun livreur disponible.';

  @override
  String get selectCourier => 'Choisir un livreur';

  @override
  String get contactSupport => 'Contacter le support';

  @override
  String get contactWhatsapp => 'WhatsApp';

  @override
  String get courierOnboardingTitle => 'Bienvenue dans l\'espace livreur';

  @override
  String get courierOnboardingStep1 =>
      'Activez votre disponibilité pour recevoir des offres de course.';

  @override
  String get courierOnboardingStep2 =>
      'Acceptez une offre sous 60 secondes pour être assigné.';

  @override
  String get courierOnboardingStep3 =>
      'Suivez le cycle : retrait, livraison, code de remise.';

  @override
  String get courierOnboardingPermissions =>
      'L\'application a besoin de votre position GPS et des notifications pour fonctionner.';

  @override
  String get courierOnboardingStart => 'Commencer';

  @override
  String get chooseFromGallery => 'Galerie';

  @override
  String get takePhoto => 'Prendre une photo';

  @override
  String get dataSaver => 'Économie de données';

  @override
  String get dataSaverHint => 'Réduit la taille des images chargées';

  @override
  String get maintenanceMode => 'Maintenance en cours';

  @override
  String get appUpdateRequired => 'Mise à jour requise';

  @override
  String get appUpdateMessage => 'Une nouvelle version est nécessaire (minimum';

  @override
  String get permissionLocationTitle => 'Position GPS requise';

  @override
  String get permissionLocationBody =>
      'La position est nécessaire pour recevoir les offres de course et suivre vos livraisons.';

  @override
  String get permissionOpenSettings => 'Ouvrir les paramètres';

  @override
  String get favorites => 'Favoris';

  @override
  String get favoritesEmpty => 'Aucun favori pour le moment';

  @override
  String get sos => 'SOS';

  @override
  String get chatTitle => 'Messages';

  @override
  String get messageHint => 'Votre message…';

  @override
  String get dashboard => 'Tableau de bord';

  @override
  String get todayOrders => 'Commandes aujourd\'hui';

  @override
  String get todayRevenue => 'CA du jour';

  @override
  String get ordersInProgress => 'En cours';

  @override
  String get articlesPublished => 'Articles publiés';

  @override
  String get topArticles => 'Top articles (30 j)';

  @override
  String get courierIdentity => 'Livreur';

  @override
  String get privacyTitle => 'Confidentialité';

  @override
  String get privacySubtitle => 'Vos consentements';

  @override
  String get consentLocation => 'Géolocalisation';

  @override
  String get consentId => 'Pièces d\'identité';

  @override
  String get consentPhotos => 'Photos';

  @override
  String get consentPublicCourier => 'Affichage public livreur';

  @override
  String get devicesTitle => 'Appareils connectés';

  @override
  String get deleteAccount => 'Supprimer mon compte';

  @override
  String get deleteAccountConfirm =>
      'Cette action est irréversible. Les données comptables seront anonymisées.';

  @override
  String get simulateTitle => 'Simulateur d.économie';

  @override
  String get simulateCa => 'CA mensuel (FCFA)';

  @override
  String get simulateFree => 'Gratuit';

  @override
  String get simulatePro => 'Pro';

  @override
  String get simulateSavings => 'Économie estimée';

  @override
  String get adminReferentiels => 'Référentiels';

  @override
  String get adminReferentielsSubtitle => 'Livreurs et codes promo';

  @override
  String get couriersValidation => 'Validation livreurs';

  @override
  String get promoCodes => 'Codes promo';

  @override
  String get newPromoCode => 'Nouveau code promo';

  @override
  String get promoCode => 'Code';

  @override
  String get promoValue => 'Valeur';

  @override
  String get create => 'Créer';

  @override
  String get zones => 'Zones';

  @override
  String get configTitle => 'Configuration';

  @override
  String get newZone => 'Nouvelle zone';

  @override
  String get zoneName => 'Nom de la zone';

  @override
  String get newConfig => 'Nouvelle clé';

  @override
  String get configKey => 'Clé';

  @override
  String get configValue => 'Valeur';

  @override
  String get importCsv => 'Importer CSV';

  @override
  String get importCsvDone => 'articles importés';

  @override
  String get addressFromShare => 'Importer un lien';

  @override
  String get addressShareHint => 'Collez un lien Google Maps ou « lat, lon »';

  @override
  String get import => 'Importer';

  @override
  String get tariffs => 'Tarifs';

  @override
  String get banners => 'Bannières';

  @override
  String get relayPoints => 'Points relais';

  @override
  String get newBanner => 'Nouvelle bannière';

  @override
  String get bannerUrl => 'URL de l\'image';

  @override
  String get newRelayPoint => 'Nouveau point relais';

  @override
  String get pointName => 'Nom du point';

  @override
  String get shopAvis => 'Avis clients';

  @override
  String get replyAvis => 'Répondre';

  @override
  String get replyAvisHint => 'Votre réponse…';

  @override
  String get myAddresses => 'Mes adresses';

  @override
  String get noAddresses => 'Aucune adresse enregistrée';

  @override
  String get addressLabel => 'Libellé';

  @override
  String get addressDistrict => 'Quartier';

  @override
  String get addressCity => 'Ville';

  @override
  String get addressLandmark => 'Repère';

  @override
  String get addressAttachments => 'Pièces jointes';

  @override
  String get attachmentFacade => 'Photo de la façade';

  @override
  String get attachmentVoice => 'Note vocale';

  @override
  String get attachmentSaved => 'Pièce jointe enregistrée';

  @override
  String get geoRegion => 'Région';

  @override
  String get geoPrefecture => 'Préfecture';

  @override
  String get geoCommune => 'Commune';

  @override
  String get geoCanton => 'Canton';

  @override
  String get geoVille => 'Ville';

  @override
  String get geoQuartier => 'Quartier';

  @override
  String get geoLocalite => 'Localité';

  @override
  String get signupTitle => 'Créer un compte';

  @override
  String get forgotPassword => 'Mot de passe oublié ?';

  @override
  String get resetTitle => 'Réinitialiser le mot de passe';

  @override
  String get resetStep1Hint =>
      'Entrez votre e-mail pour recevoir un code de réinitialisation.';

  @override
  String get resetCodeSent =>
      'Si ce compte existe, un code a été envoyé à votre e-mail.';

  @override
  String get resetCodeLabel => 'Code reçu par e-mail';

  @override
  String get resetNewPasswordLabel => 'Nouveau mot de passe';

  @override
  String get resetSubmit => 'Réinitialiser';

  @override
  String get resetDone => 'Mot de passe modifié. Vous pouvez vous connecter.';

  @override
  String get backToLogin => 'Retour à la connexion';

  @override
  String get emailLabel => 'E-mail';

  @override
  String get emailHint => 'vous@exemple.com';

  @override
  String get passwordLabel => 'Mot de passe';

  @override
  String get confirmPassword => 'Confirmer le mot de passe';

  @override
  String get passwordMismatch => 'Les mots de passe ne correspondent pas.';

  @override
  String get nameLabel => 'Nom';

  @override
  String get firstNameLabel => 'Prénom';

  @override
  String get phoneLabelOptional => 'Téléphone (optionnel)';

  @override
  String get signupButton => 'Créer mon compte';

  @override
  String get haveAccount => 'J\'ai déjà un compte';

  @override
  String get noAccount => 'Pas encore de compte ? Créer un compte';

  @override
  String get greetingBack => 'Bon retour !';

  @override
  String get featuredTitle => 'À la une';

  @override
  String get roleClient => 'Client';

  @override
  String get trackOrderTitle => 'Suivre un colis';

  @override
  String get trackOrderSubtitle =>
      'Entrez votre numéro de suivi pour suivre votre colis en temps réel.';

  @override
  String get trackOrderHint => 'Numéro de suivi';

  @override
  String get trackOrderCta => 'Suivre';

  @override
  String get more => 'Plus';

  @override
  String get adminDashboard => 'Tableau de bord';

  @override
  String get kpiUsers => 'Utilisateurs';

  @override
  String get kpiActiveShops => 'Boutiques actives';

  @override
  String get kpiOrders => 'Commandes';

  @override
  String get kpiOrdersInProgress => 'Commandes en cours';

  @override
  String get kpiActiveDeliveries => 'Livraisons actives';

  @override
  String get kpiOpenLitiges => 'Litiges ouverts';

  @override
  String get kpiOpenTickets => 'Tickets ouverts';

  @override
  String get kpiActiveSubscriptions => 'Abonnements actifs';

  @override
  String get ordersLast7Days => 'Commandes — 7 derniers jours';

  @override
  String get outOfStock => 'Ruptures';

  @override
  String ordersTodayCount(int count) {
    String _temp0 = intl.Intl.pluralLogic(
      count,
      locale: localeName,
      other: '$count commandes',
      one: '1 commande',
      zero: 'aucune commande',
    );
    return '$_temp0 aujourd\'hui';
  }

  @override
  String revenuePeriod(int days) {
    return 'Chiffre d\'affaires sur $days jours';
  }

  @override
  String expiresIn(String time) {
    return 'Expire dans $time';
  }
}
