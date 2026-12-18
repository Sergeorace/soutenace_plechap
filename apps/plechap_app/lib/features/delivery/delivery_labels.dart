import 'package:plechap_l10n/plechap_l10n.dart';

/// Libellé localisé d'un statut de livraison (partagé client/livreur/boutique).
String deliveryStatutLabelOf(AppLocalizations l10n, String s) => switch (s) {
      'cree' => l10n.statusPending,
      'en_attente_livreur' => l10n.dlvWaitingCourier,
      'assignee' => l10n.dlvAssigned,
      'acceptee' => l10n.dlvAccepted,
      'en_route_retrait' => l10n.dlvToPickup,
      'colis_recupere' => l10n.dlvPickedUp,
      'en_cours_livraison' => l10n.statusInDelivery,
      'arrive_destination' => l10n.dlvArrived,
      'livree' => l10n.statusDelivered,
      'cloturee' => l10n.statusClosed,
      'echec_livraison' => l10n.dlvFailed,
      'reprogrammee' => l10n.dlvRescheduled,
      'retournee' => l10n.dlvReturned,
      'annulee' => l10n.statusCancelled,
      'en_litige' => l10n.statusDisputed,
      _ => s,
    };
