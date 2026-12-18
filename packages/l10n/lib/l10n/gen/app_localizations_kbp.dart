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
}
