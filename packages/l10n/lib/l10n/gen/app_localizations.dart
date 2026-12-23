import 'dart:async';

import 'package:flutter/foundation.dart';
import 'package:flutter/widgets.dart';
import 'package:flutter_localizations/flutter_localizations.dart';
import 'package:intl/intl.dart' as intl;

import 'app_localizations_ee.dart';
import 'app_localizations_fr.dart';
import 'app_localizations_kbp.dart';

// ignore_for_file: type=lint

/// Callers can lookup localized strings with an instance of AppLocalizations
/// returned by `AppLocalizations.of(context)`.
///
/// Applications need to include `AppLocalizations.delegate()` in their app's
/// `localizationDelegates` list, and the locales they support in the app's
/// `supportedLocales` list. For example:
///
/// ```dart
/// import 'gen/app_localizations.dart';
///
/// return MaterialApp(
///   localizationsDelegates: AppLocalizations.localizationsDelegates,
///   supportedLocales: AppLocalizations.supportedLocales,
///   home: MyApplicationHome(),
/// );
/// ```
///
/// ## Update pubspec.yaml
///
/// Please make sure to update your pubspec.yaml to include the following
/// packages:
///
/// ```yaml
/// dependencies:
///   # Internationalization support.
///   flutter_localizations:
///     sdk: flutter
///   intl: any # Use the pinned version from flutter_localizations
///
///   # Rest of dependencies
/// ```
///
/// ## iOS Applications
///
/// iOS applications define key application metadata, including supported
/// locales, in an Info.plist file that is built into the application bundle.
/// To configure the locales supported by your app, you’ll need to edit this
/// file.
///
/// First, open your project’s ios/Runner.xcworkspace Xcode workspace file.
/// Then, in the Project Navigator, open the Info.plist file under the Runner
/// project’s Runner folder.
///
/// Next, select the Information Property List item, select Add Item from the
/// Editor menu, then select Localizations from the pop-up menu.
///
/// Select and expand the newly-created Localizations item then, for each
/// locale your application supports, add a new item and select the locale
/// you wish to add from the pop-up menu in the Value field. This list should
/// be consistent with the languages listed in the AppLocalizations.supportedLocales
/// property.
abstract class AppLocalizations {
  AppLocalizations(String locale)
    : localeName = intl.Intl.canonicalizedLocale(locale.toString());

  final String localeName;

  static AppLocalizations of(BuildContext context) {
    return Localizations.of<AppLocalizations>(context, AppLocalizations)!;
  }

  static const LocalizationsDelegate<AppLocalizations> delegate =
      _AppLocalizationsDelegate();

  /// A list of this localizations delegate along with the default localizations
  /// delegates.
  ///
  /// Returns a list of localizations delegates containing this delegate along with
  /// GlobalMaterialLocalizations.delegates.
  ///
  /// Additional delegates can be added by appending to this list in
  /// MaterialApp. This list does not have to be used at all if a custom list
  /// of delegates is preferred or required.
  static const List<LocalizationsDelegate<dynamic>> localizationsDelegates =
      <LocalizationsDelegate<dynamic>>[
        delegate,
        ...GlobalMaterialLocalizations.delegates,
      ];

  /// A list of this localizations delegate's supported locales.
  static const List<Locale> supportedLocales = <Locale>[
    Locale('ee'),
    Locale('fr'),
    Locale('kbp'),
  ];

  /// No description provided for @appTitle.
  ///
  /// In fr, this message translates to:
  /// **'Pléchap'**
  String get appTitle;

  /// No description provided for @loginTitle.
  ///
  /// In fr, this message translates to:
  /// **'Connexion ou inscription'**
  String get loginTitle;

  /// No description provided for @loginSubtitle.
  ///
  /// In fr, this message translates to:
  /// **'Entrez votre numéro de téléphone pour recevoir un code de vérification.'**
  String get loginSubtitle;

  /// No description provided for @phoneLabel.
  ///
  /// In fr, this message translates to:
  /// **'Numéro de téléphone'**
  String get phoneLabel;

  /// No description provided for @phoneHint.
  ///
  /// In fr, this message translates to:
  /// **'+228 90 00 00 00'**
  String get phoneHint;

  /// No description provided for @sendCode.
  ///
  /// In fr, this message translates to:
  /// **'Recevoir le code'**
  String get sendCode;

  /// No description provided for @codeTitle.
  ///
  /// In fr, this message translates to:
  /// **'Vérification'**
  String get codeTitle;

  /// No description provided for @codeSubtitle.
  ///
  /// In fr, this message translates to:
  /// **'Saisissez le code reçu par SMS.'**
  String get codeSubtitle;

  /// No description provided for @codeLabel.
  ///
  /// In fr, this message translates to:
  /// **'Code à 6 chiffres'**
  String get codeLabel;

  /// No description provided for @verify.
  ///
  /// In fr, this message translates to:
  /// **'Se connecter'**
  String get verify;

  /// No description provided for @resend.
  ///
  /// In fr, this message translates to:
  /// **'Renvoyer le code'**
  String get resend;

  /// No description provided for @changePhone.
  ///
  /// In fr, this message translates to:
  /// **'Changer de numéro'**
  String get changePhone;

  /// No description provided for @logout.
  ///
  /// In fr, this message translates to:
  /// **'Se déconnecter'**
  String get logout;

  /// No description provided for @errorNetwork.
  ///
  /// In fr, this message translates to:
  /// **'Pas de connexion. Vérifiez votre réseau et réessayez.'**
  String get errorNetwork;

  /// No description provided for @errorGeneric.
  ///
  /// In fr, this message translates to:
  /// **'Une erreur est survenue. Réessayez.'**
  String get errorGeneric;

  /// No description provided for @errorInvalidPhone.
  ///
  /// In fr, this message translates to:
  /// **'Numéro de téléphone invalide.'**
  String get errorInvalidPhone;

  /// No description provided for @errorInvalidCode.
  ///
  /// In fr, this message translates to:
  /// **'Code incorrect ou expiré.'**
  String get errorInvalidCode;

  /// No description provided for @homeTitle.
  ///
  /// In fr, this message translates to:
  /// **'Pléchap'**
  String get homeTitle;

  /// No description provided for @devCodeNotice.
  ///
  /// In fr, this message translates to:
  /// **'Code de développement : {code}'**
  String devCodeNotice(String code);

  /// No description provided for @navHome.
  ///
  /// In fr, this message translates to:
  /// **'Accueil'**
  String get navHome;

  /// No description provided for @navCatalog.
  ///
  /// In fr, this message translates to:
  /// **'Catalogue'**
  String get navCatalog;

  /// No description provided for @navShops.
  ///
  /// In fr, this message translates to:
  /// **'Boutiques'**
  String get navShops;

  /// No description provided for @navAccount.
  ///
  /// In fr, this message translates to:
  /// **'Compte'**
  String get navAccount;

  /// No description provided for @searchHint.
  ///
  /// In fr, this message translates to:
  /// **'Rechercher un article, une boutique…'**
  String get searchHint;

  /// No description provided for @allCategories.
  ///
  /// In fr, this message translates to:
  /// **'Toutes les catégories'**
  String get allCategories;

  /// No description provided for @sortRecent.
  ///
  /// In fr, this message translates to:
  /// **'Plus récents'**
  String get sortRecent;

  /// No description provided for @sortPriceAsc.
  ///
  /// In fr, this message translates to:
  /// **'Prix croissant'**
  String get sortPriceAsc;

  /// No description provided for @sortPriceDesc.
  ///
  /// In fr, this message translates to:
  /// **'Prix décroissant'**
  String get sortPriceDesc;

  /// No description provided for @inStock.
  ///
  /// In fr, this message translates to:
  /// **'En stock'**
  String get inStock;

  /// No description provided for @soldOut.
  ///
  /// In fr, this message translates to:
  /// **'Épuisé'**
  String get soldOut;

  /// No description provided for @conditionNew.
  ///
  /// In fr, this message translates to:
  /// **'Neuf'**
  String get conditionNew;

  /// No description provided for @conditionUsed.
  ///
  /// In fr, this message translates to:
  /// **'Occasion'**
  String get conditionUsed;

  /// No description provided for @seeAll.
  ///
  /// In fr, this message translates to:
  /// **'Tout voir'**
  String get seeAll;

  /// No description provided for @articlesCount.
  ///
  /// In fr, this message translates to:
  /// **'{count, plural, =0{aucun article} =1{1 article} other{{count} articles}}'**
  String articlesCount(int count);

  /// No description provided for @noResults.
  ///
  /// In fr, this message translates to:
  /// **'Aucun résultat. Essayez une autre recherche.'**
  String get noResults;

  /// No description provided for @retry.
  ///
  /// In fr, this message translates to:
  /// **'Réessayer'**
  String get retry;

  /// No description provided for @loading.
  ///
  /// In fr, this message translates to:
  /// **'Chargement…'**
  String get loading;

  /// No description provided for @createShop.
  ///
  /// In fr, this message translates to:
  /// **'Créer ma boutique'**
  String get createShop;

  /// No description provided for @myShops.
  ///
  /// In fr, this message translates to:
  /// **'Mes boutiques'**
  String get myShops;

  /// No description provided for @shopName.
  ///
  /// In fr, this message translates to:
  /// **'Nom de la boutique'**
  String get shopName;

  /// No description provided for @shopDescription.
  ///
  /// In fr, this message translates to:
  /// **'Description'**
  String get shopDescription;

  /// No description provided for @shopAddress.
  ///
  /// In fr, this message translates to:
  /// **'Adresse de retrait'**
  String get shopAddress;

  /// No description provided for @shopCreated.
  ///
  /// In fr, this message translates to:
  /// **'Boutique créée ! Elle sera visible après validation.'**
  String get shopCreated;

  /// No description provided for @becomePartner.
  ///
  /// In fr, this message translates to:
  /// **'Devenir commerçant'**
  String get becomePartner;

  /// No description provided for @myAccount.
  ///
  /// In fr, this message translates to:
  /// **'Mon compte'**
  String get myAccount;

  /// No description provided for @myArticles.
  ///
  /// In fr, this message translates to:
  /// **'Mes articles'**
  String get myArticles;

  /// No description provided for @newArticle.
  ///
  /// In fr, this message translates to:
  /// **'Nouvel article'**
  String get newArticle;

  /// No description provided for @editArticle.
  ///
  /// In fr, this message translates to:
  /// **'Modifier l\'article'**
  String get editArticle;

  /// No description provided for @titleLabel.
  ///
  /// In fr, this message translates to:
  /// **'Titre'**
  String get titleLabel;

  /// No description provided for @descriptionLabel.
  ///
  /// In fr, this message translates to:
  /// **'Description'**
  String get descriptionLabel;

  /// No description provided for @priceLabel.
  ///
  /// In fr, this message translates to:
  /// **'Prix (FCFA)'**
  String get priceLabel;

  /// No description provided for @categoryLabel.
  ///
  /// In fr, this message translates to:
  /// **'Catégorie'**
  String get categoryLabel;

  /// No description provided for @stockLabel.
  ///
  /// In fr, this message translates to:
  /// **'Stock'**
  String get stockLabel;

  /// No description provided for @sizeLabel.
  ///
  /// In fr, this message translates to:
  /// **'Taille du colis'**
  String get sizeLabel;

  /// No description provided for @conditionLabel.
  ///
  /// In fr, this message translates to:
  /// **'État'**
  String get conditionLabel;

  /// No description provided for @sizeSmall.
  ///
  /// In fr, this message translates to:
  /// **'Petit'**
  String get sizeSmall;

  /// No description provided for @sizeMedium.
  ///
  /// In fr, this message translates to:
  /// **'Moyen'**
  String get sizeMedium;

  /// No description provided for @sizeLarge.
  ///
  /// In fr, this message translates to:
  /// **'Volumineux'**
  String get sizeLarge;

  /// No description provided for @sizeFragile.
  ///
  /// In fr, this message translates to:
  /// **'Fragile'**
  String get sizeFragile;

  /// No description provided for @save.
  ///
  /// In fr, this message translates to:
  /// **'Enregistrer'**
  String get save;

  /// No description provided for @cancel.
  ///
  /// In fr, this message translates to:
  /// **'Annuler'**
  String get cancel;

  /// No description provided for @publish.
  ///
  /// In fr, this message translates to:
  /// **'Publier'**
  String get publish;

  /// No description provided for @unpublish.
  ///
  /// In fr, this message translates to:
  /// **'Dépublier'**
  String get unpublish;

  /// No description provided for @hide.
  ///
  /// In fr, this message translates to:
  /// **'Masquer'**
  String get hide;

  /// No description provided for @stateDraft.
  ///
  /// In fr, this message translates to:
  /// **'Brouillon'**
  String get stateDraft;

  /// No description provided for @statePublished.
  ///
  /// In fr, this message translates to:
  /// **'Publié'**
  String get statePublished;

  /// No description provided for @stateHidden.
  ///
  /// In fr, this message translates to:
  /// **'Masqué'**
  String get stateHidden;

  /// No description provided for @stateSoldOut.
  ///
  /// In fr, this message translates to:
  /// **'Épuisé'**
  String get stateSoldOut;

  /// No description provided for @stateArchived.
  ///
  /// In fr, this message translates to:
  /// **'Archivé'**
  String get stateArchived;

  /// No description provided for @addPhoto.
  ///
  /// In fr, this message translates to:
  /// **'Ajouter une photo'**
  String get addPhoto;

  /// No description provided for @photosMax.
  ///
  /// In fr, this message translates to:
  /// **'8 photos maximum'**
  String get photosMax;

  /// No description provided for @variants.
  ///
  /// In fr, this message translates to:
  /// **'Variantes'**
  String get variants;

  /// No description provided for @addVariant.
  ///
  /// In fr, this message translates to:
  /// **'Ajouter une variante'**
  String get addVariant;

  /// No description provided for @variantLabel.
  ///
  /// In fr, this message translates to:
  /// **'Libellé (ex : Rouge / M)'**
  String get variantLabel;

  /// No description provided for @stockMovements.
  ///
  /// In fr, this message translates to:
  /// **'Mouvements de stock'**
  String get stockMovements;

  /// No description provided for @adminShops.
  ///
  /// In fr, this message translates to:
  /// **'Validation des boutiques'**
  String get adminShops;

  /// No description provided for @validate.
  ///
  /// In fr, this message translates to:
  /// **'Valider'**
  String get validate;

  /// No description provided for @reject.
  ///
  /// In fr, this message translates to:
  /// **'Rejeter'**
  String get reject;

  /// No description provided for @suspend.
  ///
  /// In fr, this message translates to:
  /// **'Suspendre'**
  String get suspend;

  /// No description provided for @pendingValidation.
  ///
  /// In fr, this message translates to:
  /// **'En attente de validation'**
  String get pendingValidation;

  /// No description provided for @infoPages.
  ///
  /// In fr, this message translates to:
  /// **'Pages d\'information'**
  String get infoPages;

  /// No description provided for @loginRequired.
  ///
  /// In fr, this message translates to:
  /// **'Connectez-vous pour continuer.'**
  String get loginRequired;

  /// No description provided for @openShop.
  ///
  /// In fr, this message translates to:
  /// **'Ouvrir'**
  String get openShop;

  /// No description provided for @phone.
  ///
  /// In fr, this message translates to:
  /// **'Téléphone'**
  String get phone;

  /// No description provided for @roleMerchant.
  ///
  /// In fr, this message translates to:
  /// **'Commerçant'**
  String get roleMerchant;

  /// No description provided for @roleCourier.
  ///
  /// In fr, this message translates to:
  /// **'Livreur'**
  String get roleCourier;

  /// No description provided for @roleAdmin.
  ///
  /// In fr, this message translates to:
  /// **'Administrateur'**
  String get roleAdmin;

  /// No description provided for @merchantSpace.
  ///
  /// In fr, this message translates to:
  /// **'Espace commerçant'**
  String get merchantSpace;

  /// No description provided for @adminSpace.
  ///
  /// In fr, this message translates to:
  /// **'Administration'**
  String get adminSpace;

  /// No description provided for @cart.
  ///
  /// In fr, this message translates to:
  /// **'Panier'**
  String get cart;

  /// No description provided for @cartEmpty.
  ///
  /// In fr, this message translates to:
  /// **'Votre panier est vide.'**
  String get cartEmpty;

  /// No description provided for @addToCart.
  ///
  /// In fr, this message translates to:
  /// **'Ajouter au panier'**
  String get addToCart;

  /// No description provided for @addedToCart.
  ///
  /// In fr, this message translates to:
  /// **'Ajouté au panier'**
  String get addedToCart;

  /// No description provided for @checkout.
  ///
  /// In fr, this message translates to:
  /// **'Commander'**
  String get checkout;

  /// No description provided for @myOrders.
  ///
  /// In fr, this message translates to:
  /// **'Mes commandes'**
  String get myOrders;

  /// No description provided for @total.
  ///
  /// In fr, this message translates to:
  /// **'Total'**
  String get total;

  /// No description provided for @subtotal.
  ///
  /// In fr, this message translates to:
  /// **'Sous-total'**
  String get subtotal;

  /// No description provided for @deliveryFee.
  ///
  /// In fr, this message translates to:
  /// **'Livraison'**
  String get deliveryFee;

  /// No description provided for @freeDelivery.
  ///
  /// In fr, this message translates to:
  /// **'Livraison offerte'**
  String get freeDelivery;

  /// No description provided for @paymentMethod.
  ///
  /// In fr, this message translates to:
  /// **'Mode de paiement'**
  String get paymentMethod;

  /// No description provided for @payOnDelivery.
  ///
  /// In fr, this message translates to:
  /// **'Paiement à la livraison'**
  String get payOnDelivery;

  /// No description provided for @payCash.
  ///
  /// In fr, this message translates to:
  /// **'Espèces'**
  String get payCash;

  /// No description provided for @mobileMoney.
  ///
  /// In fr, this message translates to:
  /// **'Mobile Money'**
  String get mobileMoney;

  /// No description provided for @paymentMixed.
  ///
  /// In fr, this message translates to:
  /// **'Mixte (acompte + reste)'**
  String get paymentMixed;

  /// No description provided for @address.
  ///
  /// In fr, this message translates to:
  /// **'Adresse de livraison'**
  String get address;

  /// No description provided for @chooseAddress.
  ///
  /// In fr, this message translates to:
  /// **'Choisir une adresse'**
  String get chooseAddress;

  /// No description provided for @newAddress.
  ///
  /// In fr, this message translates to:
  /// **'Nouvelle adresse'**
  String get newAddress;

  /// No description provided for @neighborhood.
  ///
  /// In fr, this message translates to:
  /// **'Quartier'**
  String get neighborhood;

  /// No description provided for @landmark.
  ///
  /// In fr, this message translates to:
  /// **'Repère'**
  String get landmark;

  /// No description provided for @addressDetails.
  ///
  /// In fr, this message translates to:
  /// **'Précisions (étage, point de repère…)'**
  String get addressDetails;

  /// No description provided for @zone.
  ///
  /// In fr, this message translates to:
  /// **'Zone'**
  String get zone;

  /// No description provided for @deliverySlot.
  ///
  /// In fr, this message translates to:
  /// **'Créneau souhaité'**
  String get deliverySlot;

  /// No description provided for @urgency.
  ///
  /// In fr, this message translates to:
  /// **'Urgence'**
  String get urgency;

  /// No description provided for @standard.
  ///
  /// In fr, this message translates to:
  /// **'Standard'**
  String get standard;

  /// No description provided for @urgent.
  ///
  /// In fr, this message translates to:
  /// **'Express'**
  String get urgent;

  /// No description provided for @confirmOrder.
  ///
  /// In fr, this message translates to:
  /// **'Confirmer la commande'**
  String get confirmOrder;

  /// No description provided for @orderConfirmed.
  ///
  /// In fr, this message translates to:
  /// **'Commande confirmée !'**
  String get orderConfirmed;

  /// No description provided for @orderConfirmedHint.
  ///
  /// In fr, this message translates to:
  /// **'Le commerçant vous contactera pour confirmer.'**
  String get orderConfirmedHint;

  /// No description provided for @shareWhatsapp.
  ///
  /// In fr, this message translates to:
  /// **'Partager sur WhatsApp'**
  String get shareWhatsapp;

  /// No description provided for @cancelOrder.
  ///
  /// In fr, this message translates to:
  /// **'Annuler la commande'**
  String get cancelOrder;

  /// No description provided for @orderCancelled.
  ///
  /// In fr, this message translates to:
  /// **'Commande annulée.'**
  String get orderCancelled;

  /// No description provided for @orderDetail.
  ///
  /// In fr, this message translates to:
  /// **'Détail de la commande'**
  String get orderDetail;

  /// No description provided for @quantity.
  ///
  /// In fr, this message translates to:
  /// **'Quantité'**
  String get quantity;

  /// No description provided for @shopOrders.
  ///
  /// In fr, this message translates to:
  /// **'Commandes'**
  String get shopOrders;

  /// No description provided for @confirm.
  ///
  /// In fr, this message translates to:
  /// **'Confirmer'**
  String get confirm;

  /// No description provided for @rejectOrder.
  ///
  /// In fr, this message translates to:
  /// **'Refuser'**
  String get rejectOrder;

  /// No description provided for @rejectReason.
  ///
  /// In fr, this message translates to:
  /// **'Motif du refus'**
  String get rejectReason;

  /// No description provided for @manualOrder.
  ///
  /// In fr, this message translates to:
  /// **'Commande manuelle'**
  String get manualOrder;

  /// No description provided for @clientName.
  ///
  /// In fr, this message translates to:
  /// **'Nom du client'**
  String get clientName;

  /// No description provided for @clientPhone.
  ///
  /// In fr, this message translates to:
  /// **'Téléphone du client'**
  String get clientPhone;

  /// No description provided for @orderCreated.
  ///
  /// In fr, this message translates to:
  /// **'Commande créée.'**
  String get orderCreated;

  /// No description provided for @statusPending.
  ///
  /// In fr, this message translates to:
  /// **'En attente'**
  String get statusPending;

  /// No description provided for @statusConfirmed.
  ///
  /// In fr, this message translates to:
  /// **'Confirmée'**
  String get statusConfirmed;

  /// No description provided for @statusPreparing.
  ///
  /// In fr, this message translates to:
  /// **'En préparation'**
  String get statusPreparing;

  /// No description provided for @statusReady.
  ///
  /// In fr, this message translates to:
  /// **'Prête'**
  String get statusReady;

  /// No description provided for @statusInDelivery.
  ///
  /// In fr, this message translates to:
  /// **'En livraison'**
  String get statusInDelivery;

  /// No description provided for @statusDelivered.
  ///
  /// In fr, this message translates to:
  /// **'Livrée'**
  String get statusDelivered;

  /// No description provided for @statusCancelled.
  ///
  /// In fr, this message translates to:
  /// **'Annulée'**
  String get statusCancelled;

  /// No description provided for @statusClosed.
  ///
  /// In fr, this message translates to:
  /// **'Clôturée'**
  String get statusClosed;

  /// No description provided for @statusDisputed.
  ///
  /// In fr, this message translates to:
  /// **'En litige'**
  String get statusDisputed;

  /// No description provided for @orderNumber.
  ///
  /// In fr, this message translates to:
  /// **'N° {numero}'**
  String orderNumber(String numero);

  /// No description provided for @itemsInOrder.
  ///
  /// In fr, this message translates to:
  /// **'{count, plural, =0{aucun article} =1{1 article} other{{count} articles}}'**
  String itemsInOrder(int count);

  /// No description provided for @myDeliveries.
  ///
  /// In fr, this message translates to:
  /// **'Mes livraisons'**
  String get myDeliveries;

  /// No description provided for @deliveryNumber.
  ///
  /// In fr, this message translates to:
  /// **'Livraison {numero}'**
  String deliveryNumber(String numero);

  /// No description provided for @trackingTitle.
  ///
  /// In fr, this message translates to:
  /// **'Suivi de livraison'**
  String get trackingTitle;

  /// No description provided for @trackPublic.
  ///
  /// In fr, this message translates to:
  /// **'Suivre ma livraison'**
  String get trackPublic;

  /// No description provided for @etaMinutes.
  ///
  /// In fr, this message translates to:
  /// **'≈ {minutes} min'**
  String etaMinutes(int minutes);

  /// No description provided for @courierHome.
  ///
  /// In fr, this message translates to:
  /// **'Espace livreur'**
  String get courierHome;

  /// No description provided for @courierRegister.
  ///
  /// In fr, this message translates to:
  /// **'Devenir livreur'**
  String get courierRegister;

  /// No description provided for @vehicle.
  ///
  /// In fr, this message translates to:
  /// **'Véhicule'**
  String get vehicle;

  /// No description provided for @plate.
  ///
  /// In fr, this message translates to:
  /// **'Plaque'**
  String get plate;

  /// No description provided for @availability.
  ///
  /// In fr, this message translates to:
  /// **'Disponibilité'**
  String get availability;

  /// No description provided for @available.
  ///
  /// In fr, this message translates to:
  /// **'Disponible'**
  String get available;

  /// No description provided for @unavailable.
  ///
  /// In fr, this message translates to:
  /// **'Indisponible'**
  String get unavailable;

  /// No description provided for @onBreak.
  ///
  /// In fr, this message translates to:
  /// **'En pause'**
  String get onBreak;

  /// No description provided for @missions.
  ///
  /// In fr, this message translates to:
  /// **'Missions'**
  String get missions;

  /// No description provided for @offers.
  ///
  /// In fr, this message translates to:
  /// **'Offres de course'**
  String get offers;

  /// No description provided for @accept.
  ///
  /// In fr, this message translates to:
  /// **'Accepter'**
  String get accept;

  /// No description provided for @decline.
  ///
  /// In fr, this message translates to:
  /// **'Refuser'**
  String get decline;

  /// No description provided for @missionGain.
  ///
  /// In fr, this message translates to:
  /// **'Gain : {gain}'**
  String missionGain(String gain);

  /// No description provided for @deliver.
  ///
  /// In fr, this message translates to:
  /// **'Marquer livrée'**
  String get deliver;

  /// No description provided for @deliveryCode.
  ///
  /// In fr, this message translates to:
  /// **'Code de remise'**
  String get deliveryCode;

  /// No description provided for @confirmDelivery.
  ///
  /// In fr, this message translates to:
  /// **'Confirmer la remise'**
  String get confirmDelivery;

  /// No description provided for @reportIncident.
  ///
  /// In fr, this message translates to:
  /// **'Déclarer un incident'**
  String get reportIncident;

  /// No description provided for @incidentMotif.
  ///
  /// In fr, this message translates to:
  /// **'Motif'**
  String get incidentMotif;

  /// No description provided for @incidentDescription.
  ///
  /// In fr, this message translates to:
  /// **'Description'**
  String get incidentDescription;

  /// No description provided for @pickup.
  ///
  /// In fr, this message translates to:
  /// **'Retrait'**
  String get pickup;

  /// No description provided for @destination.
  ///
  /// In fr, this message translates to:
  /// **'Destination'**
  String get destination;

  /// No description provided for @cashBalance.
  ///
  /// In fr, this message translates to:
  /// **'Solde espèces'**
  String get cashBalance;

  /// No description provided for @courierPending.
  ///
  /// In fr, this message translates to:
  /// **'Compte livreur en attente de validation.'**
  String get courierPending;

  /// No description provided for @noMissions.
  ///
  /// In fr, this message translates to:
  /// **'Aucune mission en cours.'**
  String get noMissions;

  /// No description provided for @shopDeliveries.
  ///
  /// In fr, this message translates to:
  /// **'Livraisons'**
  String get shopDeliveries;

  /// No description provided for @assignCourier.
  ///
  /// In fr, this message translates to:
  /// **'Assigner un livreur'**
  String get assignCourier;

  /// No description provided for @sendOffers.
  ///
  /// In fr, this message translates to:
  /// **'Envoyer une offre (60 s)'**
  String get sendOffers;

  /// No description provided for @offersSent.
  ///
  /// In fr, this message translates to:
  /// **'{count, plural, =0{aucune offre envoyée} =1{1 offre envoyée} other{{count} offres envoyées}}'**
  String offersSent(int count);

  /// No description provided for @viewTracking.
  ///
  /// In fr, this message translates to:
  /// **'Suivre'**
  String get viewTracking;

  /// No description provided for @dlvWaitingCourier.
  ///
  /// In fr, this message translates to:
  /// **'En attente livreur'**
  String get dlvWaitingCourier;

  /// No description provided for @dlvAssigned.
  ///
  /// In fr, this message translates to:
  /// **'Livreur assigné'**
  String get dlvAssigned;

  /// No description provided for @dlvAccepted.
  ///
  /// In fr, this message translates to:
  /// **'Mission acceptée'**
  String get dlvAccepted;

  /// No description provided for @dlvToPickup.
  ///
  /// In fr, this message translates to:
  /// **'Vers le retrait'**
  String get dlvToPickup;

  /// No description provided for @dlvPickedUp.
  ///
  /// In fr, this message translates to:
  /// **'Colis récupéré'**
  String get dlvPickedUp;

  /// No description provided for @dlvArrived.
  ///
  /// In fr, this message translates to:
  /// **'Arrivé à destination'**
  String get dlvArrived;

  /// No description provided for @dlvFailed.
  ///
  /// In fr, this message translates to:
  /// **'Échec de livraison'**
  String get dlvFailed;

  /// No description provided for @dlvRescheduled.
  ///
  /// In fr, this message translates to:
  /// **'Reprogrammée'**
  String get dlvRescheduled;

  /// No description provided for @dlvReturned.
  ///
  /// In fr, this message translates to:
  /// **'Retournée'**
  String get dlvReturned;

  /// No description provided for @nextStep.
  ///
  /// In fr, this message translates to:
  /// **'Étape suivante'**
  String get nextStep;

  /// No description provided for @codeDelivered.
  ///
  /// In fr, this message translates to:
  /// **'Remise confirmée.'**
  String get codeDelivered;

  /// No description provided for @courierMode.
  ///
  /// In fr, this message translates to:
  /// **'Mode livreur'**
  String get courierMode;

  /// No description provided for @historyTitle.
  ///
  /// In fr, this message translates to:
  /// **'Historique'**
  String get historyTitle;

  /// No description provided for @payTitle.
  ///
  /// In fr, this message translates to:
  /// **'Paiement mobile money'**
  String get payTitle;

  /// No description provided for @payAmount.
  ///
  /// In fr, this message translates to:
  /// **'Montant à payer'**
  String get payAmount;

  /// No description provided for @payStatus.
  ///
  /// In fr, this message translates to:
  /// **'Statut'**
  String get payStatus;

  /// No description provided for @payInitiate.
  ///
  /// In fr, this message translates to:
  /// **'Payer'**
  String get payInitiate;

  /// No description provided for @paySimulate.
  ///
  /// In fr, this message translates to:
  /// **'Simuler la confirmation'**
  String get paySimulate;

  /// No description provided for @paySimulateHint.
  ///
  /// In fr, this message translates to:
  /// **'Simulateur de dev : confirme le paiement comme le ferait l opérateur.'**
  String get paySimulateHint;

  /// No description provided for @done.
  ///
  /// In fr, this message translates to:
  /// **'Terminé'**
  String get done;

  /// No description provided for @walletsTitle.
  ///
  /// In fr, this message translates to:
  /// **'Portefeuille'**
  String get walletsTitle;

  /// No description provided for @walletsSubtitle.
  ///
  /// In fr, this message translates to:
  /// **'Soldes et reversements'**
  String get walletsSubtitle;

  /// No description provided for @walletsEmpty.
  ///
  /// In fr, this message translates to:
  /// **'Aucun portefeuille pour le moment'**
  String get walletsEmpty;

  /// No description provided for @walletShop.
  ///
  /// In fr, this message translates to:
  /// **'Boutique'**
  String get walletShop;

  /// No description provided for @walletCourier.
  ///
  /// In fr, this message translates to:
  /// **'Livreur'**
  String get walletCourier;

  /// No description provided for @walletClient.
  ///
  /// In fr, this message translates to:
  /// **'Client'**
  String get walletClient;

  /// No description provided for @subscriptionTitle.
  ///
  /// In fr, this message translates to:
  /// **'Abonnement'**
  String get subscriptionTitle;

  /// No description provided for @subscriptionSubtitle.
  ///
  /// In fr, this message translates to:
  /// **'Offres et facturation'**
  String get subscriptionSubtitle;

  /// No description provided for @subscriptionFree.
  ///
  /// In fr, this message translates to:
  /// **'Gratuit'**
  String get subscriptionFree;

  /// No description provided for @subscriptionNone.
  ///
  /// In fr, this message translates to:
  /// **'Aucun abonnement'**
  String get subscriptionNone;

  /// No description provided for @subscriptionPlans.
  ///
  /// In fr, this message translates to:
  /// **'Offres disponibles'**
  String get subscriptionPlans;

  /// No description provided for @subscriptionCurrent.
  ///
  /// In fr, this message translates to:
  /// **'Actuelle'**
  String get subscriptionCurrent;

  /// No description provided for @subscriptionChoose.
  ///
  /// In fr, this message translates to:
  /// **'Choisir'**
  String get subscriptionChoose;

  /// No description provided for @subscriptionCancel.
  ///
  /// In fr, this message translates to:
  /// **'Résilier'**
  String get subscriptionCancel;

  /// No description provided for @subscriptionActivated.
  ///
  /// In fr, this message translates to:
  /// **'Abonnement activé.'**
  String get subscriptionActivated;

  /// No description provided for @subscriptionPaymentPending.
  ///
  /// In fr, this message translates to:
  /// **'Paiement en attente de confirmation.'**
  String get subscriptionPaymentPending;

  /// No description provided for @litigesTitle.
  ///
  /// In fr, this message translates to:
  /// **'Litiges'**
  String get litigesTitle;

  /// No description provided for @litigesSubtitle.
  ///
  /// In fr, this message translates to:
  /// **'Réclamations et suivi'**
  String get litigesSubtitle;

  /// No description provided for @litigesEmpty.
  ///
  /// In fr, this message translates to:
  /// **'Aucun litige'**
  String get litigesEmpty;

  /// No description provided for @litigeNew.
  ///
  /// In fr, this message translates to:
  /// **'Déclarer un litige'**
  String get litigeNew;

  /// No description provided for @litigeCreated.
  ///
  /// In fr, this message translates to:
  /// **'Litige déclaré.'**
  String get litigeCreated;

  /// No description provided for @litigeReason.
  ///
  /// In fr, this message translates to:
  /// **'Motif'**
  String get litigeReason;

  /// No description provided for @litigeDescription.
  ///
  /// In fr, this message translates to:
  /// **'Description'**
  String get litigeDescription;

  /// No description provided for @litigeDelivery.
  ///
  /// In fr, this message translates to:
  /// **'Problème de livraison'**
  String get litigeDelivery;

  /// No description provided for @litigeProduct.
  ///
  /// In fr, this message translates to:
  /// **'Produit non conforme'**
  String get litigeProduct;

  /// No description provided for @litigePayment.
  ///
  /// In fr, this message translates to:
  /// **'Problème de paiement'**
  String get litigePayment;

  /// No description provided for @litigeOther.
  ///
  /// In fr, this message translates to:
  /// **'Autre'**
  String get litigeOther;

  /// No description provided for @avisTitle.
  ///
  /// In fr, this message translates to:
  /// **'Noter la boutique'**
  String get avisTitle;

  /// No description provided for @avisComment.
  ///
  /// In fr, this message translates to:
  /// **'Commentaire (optionnel)'**
  String get avisComment;

  /// No description provided for @avisSent.
  ///
  /// In fr, this message translates to:
  /// **'Merci pour votre avis !'**
  String get avisSent;

  /// No description provided for @cashReverse.
  ///
  /// In fr, this message translates to:
  /// **'Reversement'**
  String get cashReverse;

  /// No description provided for @cashReverseHint.
  ///
  /// In fr, this message translates to:
  /// **'Espèces à reverser à la plateforme'**
  String get cashReverseHint;

  /// No description provided for @cashReverseAmount.
  ///
  /// In fr, this message translates to:
  /// **'Montant (FCFA)'**
  String get cashReverseAmount;

  /// No description provided for @cashReversed.
  ///
  /// In fr, this message translates to:
  /// **'Reversement enregistré.'**
  String get cashReversed;

  /// Limite d articles
  ///
  /// In fr, this message translates to:
  /// **'{count} articles max'**
  String subscriptionMaxArticles(int count);

  /// No description provided for @notificationsTitle.
  ///
  /// In fr, this message translates to:
  /// **'Notifications'**
  String get notificationsTitle;

  /// No description provided for @notificationsSubtitle.
  ///
  /// In fr, this message translates to:
  /// **'Alertes et messages'**
  String get notificationsSubtitle;

  /// No description provided for @notificationsMarkAll.
  ///
  /// In fr, this message translates to:
  /// **'Tout marquer lu'**
  String get notificationsMarkAll;

  /// No description provided for @notificationsEmpty.
  ///
  /// In fr, this message translates to:
  /// **'Aucune notification'**
  String get notificationsEmpty;

  /// No description provided for @adminLitigesTitle.
  ///
  /// In fr, this message translates to:
  /// **'Litiges (admin)'**
  String get adminLitigesTitle;

  /// No description provided for @adminLitigesSubtitle.
  ///
  /// In fr, this message translates to:
  /// **'Arbitrage des réclamations'**
  String get adminLitigesSubtitle;

  /// No description provided for @litigeResolveDone.
  ///
  /// In fr, this message translates to:
  /// **'Marquer résolu'**
  String get litigeResolveDone;

  /// No description provided for @litigeResolveReject.
  ///
  /// In fr, this message translates to:
  /// **'Rejeter'**
  String get litigeResolveReject;

  /// No description provided for @litigeResolveClose.
  ///
  /// In fr, this message translates to:
  /// **'Clore'**
  String get litigeResolveClose;

  /// No description provided for @litigeInProgress.
  ///
  /// In fr, this message translates to:
  /// **'En cours'**
  String get litigeInProgress;

  /// No description provided for @litigeAwaitEvidence.
  ///
  /// In fr, this message translates to:
  /// **'En attente de preuves'**
  String get litigeAwaitEvidence;

  /// No description provided for @litigeComment.
  ///
  /// In fr, this message translates to:
  /// **'Commentaire de décision'**
  String get litigeComment;

  /// No description provided for @deliveryReschedule.
  ///
  /// In fr, this message translates to:
  /// **'Reprogrammer'**
  String get deliveryReschedule;

  /// No description provided for @deliveryRescheduleSlot.
  ///
  /// In fr, this message translates to:
  /// **'Nouveau créneau'**
  String get deliveryRescheduleSlot;

  /// No description provided for @deliveryRescheduled.
  ///
  /// In fr, this message translates to:
  /// **'Livraison reprogrammée.'**
  String get deliveryRescheduled;

  /// No description provided for @deliveryReturn.
  ///
  /// In fr, this message translates to:
  /// **'Retourner au commerçant'**
  String get deliveryReturn;

  /// No description provided for @deliveryReturned.
  ///
  /// In fr, this message translates to:
  /// **'Colis retourné, stock restauré.'**
  String get deliveryReturned;

  /// No description provided for @incidentBlocking.
  ///
  /// In fr, this message translates to:
  /// **'Incident bloquant (échec de la course)'**
  String get incidentBlocking;

  /// No description provided for @incidentMotifClientIndisponible.
  ///
  /// In fr, this message translates to:
  /// **'Client indisponible'**
  String get incidentMotifClientIndisponible;

  /// No description provided for @incidentMotifAdresseIncorrecte.
  ///
  /// In fr, this message translates to:
  /// **'Adresse incorrecte'**
  String get incidentMotifAdresseIncorrecte;

  /// No description provided for @incidentMotifColisEndommage.
  ///
  /// In fr, this message translates to:
  /// **'Colis endommagé'**
  String get incidentMotifColisEndommage;

  /// No description provided for @incidentMotifRefusColis.
  ///
  /// In fr, this message translates to:
  /// **'Refus du colis'**
  String get incidentMotifRefusColis;

  /// No description provided for @incidentMotifRetardataire.
  ///
  /// In fr, this message translates to:
  /// **'Retardataire'**
  String get incidentMotifRetardataire;

  /// No description provided for @incidentMotifObjetIntrouvable.
  ///
  /// In fr, this message translates to:
  /// **'Objet introuvable'**
  String get incidentMotifObjetIntrouvable;

  /// No description provided for @incidentMotifAutre.
  ///
  /// In fr, this message translates to:
  /// **'Autre'**
  String get incidentMotifAutre;

  /// No description provided for @returnRequest.
  ///
  /// In fr, this message translates to:
  /// **'Retour / échange'**
  String get returnRequest;

  /// No description provided for @returnRequested.
  ///
  /// In fr, this message translates to:
  /// **'Demande de retour envoyée.'**
  String get returnRequested;

  /// No description provided for @returnMotifRetour.
  ///
  /// In fr, this message translates to:
  /// **'Retour'**
  String get returnMotifRetour;

  /// No description provided for @returnMotifEchange.
  ///
  /// In fr, this message translates to:
  /// **'Échange'**
  String get returnMotifEchange;

  /// No description provided for @returnMotifDefaut.
  ///
  /// In fr, this message translates to:
  /// **'Défaut produit'**
  String get returnMotifDefaut;

  /// No description provided for @returnMotifAutre.
  ///
  /// In fr, this message translates to:
  /// **'Autre'**
  String get returnMotifAutre;

  /// No description provided for @receiptPdf.
  ///
  /// In fr, this message translates to:
  /// **'Reçu PDF'**
  String get receiptPdf;

  /// No description provided for @statementCsv.
  ///
  /// In fr, this message translates to:
  /// **'Relevé CSV'**
  String get statementCsv;

  /// No description provided for @subscriptionInvoices.
  ///
  /// In fr, this message translates to:
  /// **'Mes factures'**
  String get subscriptionInvoices;

  /// No description provided for @subscriptionNoInvoices.
  ///
  /// In fr, this message translates to:
  /// **'Aucune facture pour le moment.'**
  String get subscriptionNoInvoices;

  /// No description provided for @downloadPdf.
  ///
  /// In fr, this message translates to:
  /// **'Télécharger le PDF'**
  String get downloadPdf;

  /// No description provided for @send.
  ///
  /// In fr, this message translates to:
  /// **'Envoyer'**
  String get send;

  /// No description provided for @supportTitle.
  ///
  /// In fr, this message translates to:
  /// **'Aide & support'**
  String get supportTitle;

  /// No description provided for @supportSubtitle.
  ///
  /// In fr, this message translates to:
  /// **'FAQ et tickets'**
  String get supportSubtitle;

  /// No description provided for @supportFaq.
  ///
  /// In fr, this message translates to:
  /// **'Questions fréquentes'**
  String get supportFaq;

  /// No description provided for @supportMyTickets.
  ///
  /// In fr, this message translates to:
  /// **'Mes tickets'**
  String get supportMyTickets;

  /// No description provided for @supportNoTickets.
  ///
  /// In fr, this message translates to:
  /// **'Aucun ticket pour le moment.'**
  String get supportNoTickets;

  /// No description provided for @supportNewTicket.
  ///
  /// In fr, this message translates to:
  /// **'Nouveau ticket'**
  String get supportNewTicket;

  /// No description provided for @supportSubject.
  ///
  /// In fr, this message translates to:
  /// **'Sujet'**
  String get supportSubject;

  /// No description provided for @supportMessage.
  ///
  /// In fr, this message translates to:
  /// **'Message'**
  String get supportMessage;

  /// No description provided for @supportReply.
  ///
  /// In fr, this message translates to:
  /// **'Votre réponse'**
  String get supportReply;

  /// No description provided for @shopSettings.
  ///
  /// In fr, this message translates to:
  /// **'Paramètres boutique'**
  String get shopSettings;

  /// No description provided for @feePayer.
  ///
  /// In fr, this message translates to:
  /// **'Payeur des frais de livraison'**
  String get feePayer;

  /// No description provided for @feePayerClient.
  ///
  /// In fr, this message translates to:
  /// **'Le client'**
  String get feePayerClient;

  /// No description provided for @feePayerShop.
  ///
  /// In fr, this message translates to:
  /// **'La boutique'**
  String get feePayerShop;

  /// No description provided for @freeDeliveryThreshold.
  ///
  /// In fr, this message translates to:
  /// **'Seuil de livraison offerte (FCFA)'**
  String get freeDeliveryThreshold;

  /// No description provided for @paymentMethods.
  ///
  /// In fr, this message translates to:
  /// **'Moyens de paiement acceptés'**
  String get paymentMethods;

  /// No description provided for @settingsSaved.
  ///
  /// In fr, this message translates to:
  /// **'Paramètres enregistrés.'**
  String get settingsSaved;

  /// No description provided for @methodCash.
  ///
  /// In fr, this message translates to:
  /// **'Espèces'**
  String get methodCash;

  /// No description provided for @methodCard.
  ///
  /// In fr, this message translates to:
  /// **'Carte'**
  String get methodCard;

  /// No description provided for @employees.
  ///
  /// In fr, this message translates to:
  /// **'Employés'**
  String get employees;

  /// No description provided for @addEmployee.
  ///
  /// In fr, this message translates to:
  /// **'Ajouter un employé'**
  String get addEmployee;

  /// No description provided for @noEmployees.
  ///
  /// In fr, this message translates to:
  /// **'Aucun employé.'**
  String get noEmployees;

  /// No description provided for @allRights.
  ///
  /// In fr, this message translates to:
  /// **'Tous droits'**
  String get allRights;

  /// No description provided for @privateCouriers.
  ///
  /// In fr, this message translates to:
  /// **'Livreurs privés'**
  String get privateCouriers;

  /// No description provided for @addCourier.
  ///
  /// In fr, this message translates to:
  /// **'Ajouter un livreur'**
  String get addCourier;

  /// No description provided for @noCouriers.
  ///
  /// In fr, this message translates to:
  /// **'Aucun livreur privé.'**
  String get noCouriers;

  /// No description provided for @noCouriersAvailable.
  ///
  /// In fr, this message translates to:
  /// **'Aucun livreur disponible.'**
  String get noCouriersAvailable;

  /// No description provided for @selectCourier.
  ///
  /// In fr, this message translates to:
  /// **'Choisir un livreur'**
  String get selectCourier;

  /// No description provided for @contactSupport.
  ///
  /// In fr, this message translates to:
  /// **'Contacter le support'**
  String get contactSupport;

  /// No description provided for @contactWhatsapp.
  ///
  /// In fr, this message translates to:
  /// **'WhatsApp'**
  String get contactWhatsapp;

  /// No description provided for @courierOnboardingTitle.
  ///
  /// In fr, this message translates to:
  /// **'Bienvenue dans l\'espace livreur'**
  String get courierOnboardingTitle;

  /// No description provided for @courierOnboardingStep1.
  ///
  /// In fr, this message translates to:
  /// **'Activez votre disponibilité pour recevoir des offres de course.'**
  String get courierOnboardingStep1;

  /// No description provided for @courierOnboardingStep2.
  ///
  /// In fr, this message translates to:
  /// **'Acceptez une offre sous 60 secondes pour être assigné.'**
  String get courierOnboardingStep2;

  /// No description provided for @courierOnboardingStep3.
  ///
  /// In fr, this message translates to:
  /// **'Suivez le cycle : retrait, livraison, code de remise.'**
  String get courierOnboardingStep3;

  /// No description provided for @courierOnboardingPermissions.
  ///
  /// In fr, this message translates to:
  /// **'L\'application a besoin de votre position GPS et des notifications pour fonctionner.'**
  String get courierOnboardingPermissions;

  /// No description provided for @courierOnboardingStart.
  ///
  /// In fr, this message translates to:
  /// **'Commencer'**
  String get courierOnboardingStart;

  /// No description provided for @chooseFromGallery.
  ///
  /// In fr, this message translates to:
  /// **'Galerie'**
  String get chooseFromGallery;

  /// No description provided for @takePhoto.
  ///
  /// In fr, this message translates to:
  /// **'Prendre une photo'**
  String get takePhoto;

  /// No description provided for @dataSaver.
  ///
  /// In fr, this message translates to:
  /// **'Économie de données'**
  String get dataSaver;

  /// No description provided for @dataSaverHint.
  ///
  /// In fr, this message translates to:
  /// **'Réduit la taille des images chargées'**
  String get dataSaverHint;

  /// No description provided for @maintenanceMode.
  ///
  /// In fr, this message translates to:
  /// **'Maintenance en cours'**
  String get maintenanceMode;

  /// No description provided for @appUpdateRequired.
  ///
  /// In fr, this message translates to:
  /// **'Mise à jour requise'**
  String get appUpdateRequired;

  /// No description provided for @appUpdateMessage.
  ///
  /// In fr, this message translates to:
  /// **'Une nouvelle version est nécessaire (minimum'**
  String get appUpdateMessage;

  /// No description provided for @permissionLocationTitle.
  ///
  /// In fr, this message translates to:
  /// **'Position GPS requise'**
  String get permissionLocationTitle;

  /// No description provided for @permissionLocationBody.
  ///
  /// In fr, this message translates to:
  /// **'La position est nécessaire pour recevoir les offres de course et suivre vos livraisons.'**
  String get permissionLocationBody;

  /// No description provided for @permissionOpenSettings.
  ///
  /// In fr, this message translates to:
  /// **'Ouvrir les paramètres'**
  String get permissionOpenSettings;

  /// No description provided for @favorites.
  ///
  /// In fr, this message translates to:
  /// **'Favoris'**
  String get favorites;

  /// No description provided for @favoritesEmpty.
  ///
  /// In fr, this message translates to:
  /// **'Aucun favori pour le moment'**
  String get favoritesEmpty;

  /// No description provided for @sos.
  ///
  /// In fr, this message translates to:
  /// **'SOS'**
  String get sos;

  /// No description provided for @chatTitle.
  ///
  /// In fr, this message translates to:
  /// **'Messages'**
  String get chatTitle;

  /// No description provided for @messageHint.
  ///
  /// In fr, this message translates to:
  /// **'Votre message…'**
  String get messageHint;

  /// No description provided for @dashboard.
  ///
  /// In fr, this message translates to:
  /// **'Tableau de bord'**
  String get dashboard;

  /// No description provided for @todayOrders.
  ///
  /// In fr, this message translates to:
  /// **'Commandes aujourd\'hui'**
  String get todayOrders;

  /// No description provided for @todayRevenue.
  ///
  /// In fr, this message translates to:
  /// **'CA du jour'**
  String get todayRevenue;

  /// No description provided for @ordersInProgress.
  ///
  /// In fr, this message translates to:
  /// **'En cours'**
  String get ordersInProgress;

  /// No description provided for @articlesPublished.
  ///
  /// In fr, this message translates to:
  /// **'Articles publiés'**
  String get articlesPublished;

  /// No description provided for @topArticles.
  ///
  /// In fr, this message translates to:
  /// **'Top articles (30 j)'**
  String get topArticles;

  /// No description provided for @courierIdentity.
  ///
  /// In fr, this message translates to:
  /// **'Livreur'**
  String get courierIdentity;

  /// No description provided for @privacyTitle.
  ///
  /// In fr, this message translates to:
  /// **'Confidentialité'**
  String get privacyTitle;

  /// No description provided for @privacySubtitle.
  ///
  /// In fr, this message translates to:
  /// **'Vos consentements'**
  String get privacySubtitle;

  /// No description provided for @consentLocation.
  ///
  /// In fr, this message translates to:
  /// **'Géolocalisation'**
  String get consentLocation;

  /// No description provided for @consentId.
  ///
  /// In fr, this message translates to:
  /// **'Pièces d\'identité'**
  String get consentId;

  /// No description provided for @consentPhotos.
  ///
  /// In fr, this message translates to:
  /// **'Photos'**
  String get consentPhotos;

  /// No description provided for @consentPublicCourier.
  ///
  /// In fr, this message translates to:
  /// **'Affichage public livreur'**
  String get consentPublicCourier;

  /// No description provided for @devicesTitle.
  ///
  /// In fr, this message translates to:
  /// **'Appareils connectés'**
  String get devicesTitle;

  /// No description provided for @deleteAccount.
  ///
  /// In fr, this message translates to:
  /// **'Supprimer mon compte'**
  String get deleteAccount;

  /// No description provided for @deleteAccountConfirm.
  ///
  /// In fr, this message translates to:
  /// **'Cette action est irréversible. Les données comptables seront anonymisées.'**
  String get deleteAccountConfirm;

  /// No description provided for @simulateTitle.
  ///
  /// In fr, this message translates to:
  /// **'Simulateur d.économie'**
  String get simulateTitle;

  /// No description provided for @simulateCa.
  ///
  /// In fr, this message translates to:
  /// **'CA mensuel (FCFA)'**
  String get simulateCa;

  /// No description provided for @simulateFree.
  ///
  /// In fr, this message translates to:
  /// **'Gratuit'**
  String get simulateFree;

  /// No description provided for @simulatePro.
  ///
  /// In fr, this message translates to:
  /// **'Pro'**
  String get simulatePro;

  /// No description provided for @simulateSavings.
  ///
  /// In fr, this message translates to:
  /// **'Économie estimée'**
  String get simulateSavings;

  /// No description provided for @adminReferentiels.
  ///
  /// In fr, this message translates to:
  /// **'Référentiels'**
  String get adminReferentiels;

  /// No description provided for @adminReferentielsSubtitle.
  ///
  /// In fr, this message translates to:
  /// **'Livreurs et codes promo'**
  String get adminReferentielsSubtitle;

  /// No description provided for @couriersValidation.
  ///
  /// In fr, this message translates to:
  /// **'Validation livreurs'**
  String get couriersValidation;

  /// No description provided for @promoCodes.
  ///
  /// In fr, this message translates to:
  /// **'Codes promo'**
  String get promoCodes;

  /// No description provided for @newPromoCode.
  ///
  /// In fr, this message translates to:
  /// **'Nouveau code promo'**
  String get newPromoCode;

  /// No description provided for @promoCode.
  ///
  /// In fr, this message translates to:
  /// **'Code'**
  String get promoCode;

  /// No description provided for @promoValue.
  ///
  /// In fr, this message translates to:
  /// **'Valeur'**
  String get promoValue;

  /// No description provided for @create.
  ///
  /// In fr, this message translates to:
  /// **'Créer'**
  String get create;

  /// No description provided for @zones.
  ///
  /// In fr, this message translates to:
  /// **'Zones'**
  String get zones;

  /// No description provided for @configTitle.
  ///
  /// In fr, this message translates to:
  /// **'Configuration'**
  String get configTitle;

  /// No description provided for @newZone.
  ///
  /// In fr, this message translates to:
  /// **'Nouvelle zone'**
  String get newZone;

  /// No description provided for @zoneName.
  ///
  /// In fr, this message translates to:
  /// **'Nom de la zone'**
  String get zoneName;

  /// No description provided for @newConfig.
  ///
  /// In fr, this message translates to:
  /// **'Nouvelle clé'**
  String get newConfig;

  /// No description provided for @configKey.
  ///
  /// In fr, this message translates to:
  /// **'Clé'**
  String get configKey;

  /// No description provided for @configValue.
  ///
  /// In fr, this message translates to:
  /// **'Valeur'**
  String get configValue;

  /// No description provided for @importCsv.
  ///
  /// In fr, this message translates to:
  /// **'Importer CSV'**
  String get importCsv;

  /// No description provided for @importCsvDone.
  ///
  /// In fr, this message translates to:
  /// **'articles importés'**
  String get importCsvDone;

  /// No description provided for @addressFromShare.
  ///
  /// In fr, this message translates to:
  /// **'Importer un lien'**
  String get addressFromShare;

  /// No description provided for @addressShareHint.
  ///
  /// In fr, this message translates to:
  /// **'Collez un lien Google Maps ou « lat, lon »'**
  String get addressShareHint;

  /// No description provided for @import.
  ///
  /// In fr, this message translates to:
  /// **'Importer'**
  String get import;

  /// No description provided for @tariffs.
  ///
  /// In fr, this message translates to:
  /// **'Tarifs'**
  String get tariffs;

  /// No description provided for @banners.
  ///
  /// In fr, this message translates to:
  /// **'Bannières'**
  String get banners;

  /// No description provided for @relayPoints.
  ///
  /// In fr, this message translates to:
  /// **'Points relais'**
  String get relayPoints;

  /// No description provided for @newBanner.
  ///
  /// In fr, this message translates to:
  /// **'Nouvelle bannière'**
  String get newBanner;

  /// No description provided for @bannerUrl.
  ///
  /// In fr, this message translates to:
  /// **'URL de l\'image'**
  String get bannerUrl;

  /// No description provided for @newRelayPoint.
  ///
  /// In fr, this message translates to:
  /// **'Nouveau point relais'**
  String get newRelayPoint;

  /// No description provided for @pointName.
  ///
  /// In fr, this message translates to:
  /// **'Nom du point'**
  String get pointName;

  /// No description provided for @shopAvis.
  ///
  /// In fr, this message translates to:
  /// **'Avis clients'**
  String get shopAvis;

  /// No description provided for @replyAvis.
  ///
  /// In fr, this message translates to:
  /// **'Répondre'**
  String get replyAvis;

  /// No description provided for @replyAvisHint.
  ///
  /// In fr, this message translates to:
  /// **'Votre réponse…'**
  String get replyAvisHint;

  /// No description provided for @myAddresses.
  ///
  /// In fr, this message translates to:
  /// **'Mes adresses'**
  String get myAddresses;

  /// No description provided for @noAddresses.
  ///
  /// In fr, this message translates to:
  /// **'Aucune adresse enregistrée'**
  String get noAddresses;

  /// No description provided for @addressLabel.
  ///
  /// In fr, this message translates to:
  /// **'Libellé'**
  String get addressLabel;

  /// No description provided for @addressDistrict.
  ///
  /// In fr, this message translates to:
  /// **'Quartier'**
  String get addressDistrict;

  /// No description provided for @addressCity.
  ///
  /// In fr, this message translates to:
  /// **'Ville'**
  String get addressCity;

  /// No description provided for @addressLandmark.
  ///
  /// In fr, this message translates to:
  /// **'Repère'**
  String get addressLandmark;

  /// No description provided for @addressAttachments.
  ///
  /// In fr, this message translates to:
  /// **'Pièces jointes'**
  String get addressAttachments;

  /// No description provided for @attachmentFacade.
  ///
  /// In fr, this message translates to:
  /// **'Photo de la façade'**
  String get attachmentFacade;

  /// No description provided for @attachmentVoice.
  ///
  /// In fr, this message translates to:
  /// **'Note vocale'**
  String get attachmentVoice;

  /// No description provided for @attachmentSaved.
  ///
  /// In fr, this message translates to:
  /// **'Pièce jointe enregistrée'**
  String get attachmentSaved;

  /// No description provided for @geoRegion.
  ///
  /// In fr, this message translates to:
  /// **'Région'**
  String get geoRegion;

  /// No description provided for @geoPrefecture.
  ///
  /// In fr, this message translates to:
  /// **'Préfecture'**
  String get geoPrefecture;

  /// No description provided for @geoCommune.
  ///
  /// In fr, this message translates to:
  /// **'Commune'**
  String get geoCommune;

  /// No description provided for @geoCanton.
  ///
  /// In fr, this message translates to:
  /// **'Canton'**
  String get geoCanton;

  /// No description provided for @geoVille.
  ///
  /// In fr, this message translates to:
  /// **'Ville'**
  String get geoVille;

  /// No description provided for @geoQuartier.
  ///
  /// In fr, this message translates to:
  /// **'Quartier'**
  String get geoQuartier;

  /// No description provided for @geoLocalite.
  ///
  /// In fr, this message translates to:
  /// **'Localité'**
  String get geoLocalite;

  /// No description provided for @signupTitle.
  ///
  /// In fr, this message translates to:
  /// **'Créer un compte'**
  String get signupTitle;

  /// No description provided for @forgotPassword.
  ///
  /// In fr, this message translates to:
  /// **'Mot de passe oublié ?'**
  String get forgotPassword;

  /// No description provided for @resetTitle.
  ///
  /// In fr, this message translates to:
  /// **'Réinitialiser le mot de passe'**
  String get resetTitle;

  /// No description provided for @resetStep1Hint.
  ///
  /// In fr, this message translates to:
  /// **'Entrez votre e-mail pour recevoir un code de réinitialisation.'**
  String get resetStep1Hint;

  /// No description provided for @resetCodeSent.
  ///
  /// In fr, this message translates to:
  /// **'Si ce compte existe, un code a été envoyé à votre e-mail.'**
  String get resetCodeSent;

  /// No description provided for @resetCodeLabel.
  ///
  /// In fr, this message translates to:
  /// **'Code reçu par e-mail'**
  String get resetCodeLabel;

  /// No description provided for @resetNewPasswordLabel.
  ///
  /// In fr, this message translates to:
  /// **'Nouveau mot de passe'**
  String get resetNewPasswordLabel;

  /// No description provided for @resetSubmit.
  ///
  /// In fr, this message translates to:
  /// **'Réinitialiser'**
  String get resetSubmit;

  /// No description provided for @resetDone.
  ///
  /// In fr, this message translates to:
  /// **'Mot de passe modifié. Vous pouvez vous connecter.'**
  String get resetDone;

  /// No description provided for @backToLogin.
  ///
  /// In fr, this message translates to:
  /// **'Retour à la connexion'**
  String get backToLogin;

  /// No description provided for @emailLabel.
  ///
  /// In fr, this message translates to:
  /// **'E-mail'**
  String get emailLabel;

  /// No description provided for @emailHint.
  ///
  /// In fr, this message translates to:
  /// **'vous@exemple.com'**
  String get emailHint;

  /// No description provided for @passwordLabel.
  ///
  /// In fr, this message translates to:
  /// **'Mot de passe'**
  String get passwordLabel;

  /// No description provided for @confirmPassword.
  ///
  /// In fr, this message translates to:
  /// **'Confirmer le mot de passe'**
  String get confirmPassword;

  /// No description provided for @passwordMismatch.
  ///
  /// In fr, this message translates to:
  /// **'Les mots de passe ne correspondent pas.'**
  String get passwordMismatch;

  /// No description provided for @nameLabel.
  ///
  /// In fr, this message translates to:
  /// **'Nom'**
  String get nameLabel;

  /// No description provided for @firstNameLabel.
  ///
  /// In fr, this message translates to:
  /// **'Prénom'**
  String get firstNameLabel;

  /// No description provided for @phoneLabelOptional.
  ///
  /// In fr, this message translates to:
  /// **'Téléphone (optionnel)'**
  String get phoneLabelOptional;

  /// No description provided for @signupButton.
  ///
  /// In fr, this message translates to:
  /// **'Créer mon compte'**
  String get signupButton;

  /// No description provided for @haveAccount.
  ///
  /// In fr, this message translates to:
  /// **'J\'ai déjà un compte'**
  String get haveAccount;

  /// No description provided for @noAccount.
  ///
  /// In fr, this message translates to:
  /// **'Pas encore de compte ? Créer un compte'**
  String get noAccount;

  /// No description provided for @greetingBack.
  ///
  /// In fr, this message translates to:
  /// **'Bon retour !'**
  String get greetingBack;

  /// No description provided for @featuredTitle.
  ///
  /// In fr, this message translates to:
  /// **'À la une'**
  String get featuredTitle;

  /// No description provided for @roleClient.
  ///
  /// In fr, this message translates to:
  /// **'Client'**
  String get roleClient;

  /// No description provided for @trackOrderTitle.
  ///
  /// In fr, this message translates to:
  /// **'Suivre un colis'**
  String get trackOrderTitle;

  /// No description provided for @trackOrderSubtitle.
  ///
  /// In fr, this message translates to:
  /// **'Entrez votre numéro de suivi pour suivre votre colis en temps réel.'**
  String get trackOrderSubtitle;

  /// No description provided for @trackOrderHint.
  ///
  /// In fr, this message translates to:
  /// **'Numéro de suivi'**
  String get trackOrderHint;

  /// No description provided for @trackOrderCta.
  ///
  /// In fr, this message translates to:
  /// **'Suivre'**
  String get trackOrderCta;

  /// No description provided for @more.
  ///
  /// In fr, this message translates to:
  /// **'Plus'**
  String get more;

  /// No description provided for @adminDashboard.
  ///
  /// In fr, this message translates to:
  /// **'Tableau de bord'**
  String get adminDashboard;

  /// No description provided for @kpiUsers.
  ///
  /// In fr, this message translates to:
  /// **'Utilisateurs'**
  String get kpiUsers;

  /// No description provided for @kpiActiveShops.
  ///
  /// In fr, this message translates to:
  /// **'Boutiques actives'**
  String get kpiActiveShops;

  /// No description provided for @kpiOrders.
  ///
  /// In fr, this message translates to:
  /// **'Commandes'**
  String get kpiOrders;

  /// No description provided for @kpiOrdersInProgress.
  ///
  /// In fr, this message translates to:
  /// **'Commandes en cours'**
  String get kpiOrdersInProgress;

  /// No description provided for @kpiActiveDeliveries.
  ///
  /// In fr, this message translates to:
  /// **'Livraisons actives'**
  String get kpiActiveDeliveries;

  /// No description provided for @kpiOpenLitiges.
  ///
  /// In fr, this message translates to:
  /// **'Litiges ouverts'**
  String get kpiOpenLitiges;

  /// No description provided for @kpiOpenTickets.
  ///
  /// In fr, this message translates to:
  /// **'Tickets ouverts'**
  String get kpiOpenTickets;

  /// No description provided for @kpiActiveSubscriptions.
  ///
  /// In fr, this message translates to:
  /// **'Abonnements actifs'**
  String get kpiActiveSubscriptions;

  /// No description provided for @ordersLast7Days.
  ///
  /// In fr, this message translates to:
  /// **'Commandes — 7 derniers jours'**
  String get ordersLast7Days;

  /// No description provided for @outOfStock.
  ///
  /// In fr, this message translates to:
  /// **'Ruptures'**
  String get outOfStock;

  /// No description provided for @ordersTodayCount.
  ///
  /// In fr, this message translates to:
  /// **'{count, plural, =0{aucune commande} =1{1 commande} other{{count} commandes}} aujourd\'hui'**
  String ordersTodayCount(int count);

  /// No description provided for @revenuePeriod.
  ///
  /// In fr, this message translates to:
  /// **'Chiffre d\'affaires sur {days} jours'**
  String revenuePeriod(int days);

  /// No description provided for @expiresIn.
  ///
  /// In fr, this message translates to:
  /// **'Expire dans {time}'**
  String expiresIn(String time);
}

class _AppLocalizationsDelegate
    extends LocalizationsDelegate<AppLocalizations> {
  const _AppLocalizationsDelegate();

  @override
  Future<AppLocalizations> load(Locale locale) {
    return SynchronousFuture<AppLocalizations>(lookupAppLocalizations(locale));
  }

  @override
  bool isSupported(Locale locale) =>
      <String>['ee', 'fr', 'kbp'].contains(locale.languageCode);

  @override
  bool shouldReload(_AppLocalizationsDelegate old) => false;
}

AppLocalizations lookupAppLocalizations(Locale locale) {
  // Lookup logic when only language code is specified.
  switch (locale.languageCode) {
    case 'ee':
      return AppLocalizationsEe();
    case 'fr':
      return AppLocalizationsFr();
    case 'kbp':
      return AppLocalizationsKbp();
  }

  throw FlutterError(
    'AppLocalizations.delegate failed to load unsupported locale "$locale". This is likely '
    'an issue with the localizations generation tool. Please file an issue '
    'on GitHub with a reproducible sample app and the gen-l10n configuration '
    'that was used.',
  );
}
