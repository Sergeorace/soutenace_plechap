import 'package:intl/intl.dart';

/// Formats d'affichage Pléchap : FCFA entier, dates à l'heure de Lomé (UTC+0).
abstract final class Format {
  /// `12500` -> `12 500 FCFA`
  static String money(num amount, {String devise = 'XOF'}) {
    final f = NumberFormat('#,##0', 'fr_FR').format(amount);
    return '$f $devise';
  }

  /// Date/heure UTC -> `jj/mm/aaaa HH:mm` (heure de Lomé = UTC).
  static String dateTime(DateTime utc) {
    final lome = utc.toUtc();
    return DateFormat('dd/MM/yyyy HH:mm', 'fr_FR').format(lome);
  }

  /// Date seule -> `jj/mm/aaaa`.
  static String date(DateTime utc) {
    return DateFormat('dd/MM/yyyy', 'fr_FR').format(utc.toUtc());
  }
}
