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
}
