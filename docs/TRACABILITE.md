# Traçabilité des exigences — Pléchap

> RF → écran → endpoint → table → test → statut. Mise à jour à chaque PR.
> Conventions API : `GET/POST /api/v1/...`, authentification Bearer (jeton 15 min), en-tête `Idempotency-Key` sur les créations, montants entiers XOF, dates UTC.
> Statuts : `à faire` · `en cours` · `fait` · `simulé` · `non testable`.

## Module VIT — Site vitrine public (13)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-VIT-01 | Page d'accueil vitrine | M | Accueil (web + app) | `GET /vitrine/home` | article, boutique, livreur, banniere, categorie | API + widget | fait |
| RF-VIT-02 | Catalogue public paginé | M | Catalogue, Résultats | `GET /vitrine/articles` (curseur) | article, photo_article, boutique | API + widget | fait |
| RF-VIT-03 | Recherche + filtres + tri | M | Recherche, Résultats | `GET /vitrine/articles?q=&...` | article, categorie, boutique | API | fait |
| RF-VIT-04 | Fiche article | M | Fiche article | `GET /vitrine/articles/{id}` | article, photo_article, variante_article, avis, promotion | API + widget | fait |
| RF-VIT-05 | Annuaire + fiche boutique | M | Boutiques, Fiche boutique | `GET /vitrine/boutiques`, `GET /vitrine/boutiques/{slug}` | boutique, horaire_boutique, article | API + widget | fait |
| RF-VIT-06 | Livreurs disponibles | M | Livreurs disponibles | `GET /vitrine/couriers` (consentement) | livreur, disponibilite_livreur, utilisateur | API | à faire |
| RF-VIT-07 | Vie privée livreur public | M | Livreurs disponibles | filtrage serveur | livreur, consentement | API (autorisation) | à faire |
| RF-VIT-08 | Suivi par code | M | Suivi par code (page légère) | `GET /suivi/{numero}` (HTML) | livraison, historique_livraison, position_gps | API + E2E | à faire |
| RF-VIT-09 | Pages d'information | M | Pages info (Blade) | `GET /pages/{slug}` | page_information | API | fait |
| RF-VIT-10 | Devenir commerçant/livreur | M | Devenir partenaire | `POST /auth/register` (+rôle) | utilisateur, role, livreur | API | à faire |
| RF-VIT-11 | Pages de partage Open Graph | S | Aperçu article/boutique (HTML) | `GET /share/{type}/{id}` | article, boutique, photo_article | API + SEO | fait |
| RF-VIT-12 | Performance web | M | toutes pages vitrine | images WebP, deferred | — | charge + budget | à faire |
| RF-VIT-13 | PWA | C | plechap_web | manifest + SW | — | manuel | à faire |

## Module CPT — Comptes, rôles, vérification (11)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-CPT-01 | Inscription/connexion OTP SMS | M | Connexion OTP, Profil | `POST /api/v1/auth/otp/request`, `POST /api/v1/auth/otp/verify` | code_otp, utilisateur, appareil, session | API + intégration | en cours |
| RF-CPT-02 | Rôles multiples + bascule | M | Sélecteur de rôle | `GET /me/roles`, `POST /auth/switch-role` | utilisateur_role, role | API | en cours |
| RF-CPT-03 | Commande invité → compte | M | Tunnel commande (invité) | `POST /auth/otp/verify` (rattache panier) | panier, utilisateur | API + E2E | à faire |
| RF-CPT-04 | Dossier livreur | M | Dossier et documents | `POST /couriers/me/documents`, `GET /admin/couriers` | livreur, document_livreur | API | à faire |
| RF-CPT-05 | Dossier commerçant | S | Création boutique | `POST /shops` | boutique | API | fait |
| RF-CPT-06 | Employés à droits limités | S | Employés | `POST /shops/{id}/employees`, `PATCH .../{eid}` | employe_boutique | API (droits) | fait |
| RF-CPT-07 | Profil, appareils, suppression | M | Profil, Appareils | `GET/PATCH /me`, `DELETE /me/devices/{id}`, `DELETE /me` | utilisateur, appareil, session | API | en cours |
| RF-CPT-08 | Consentements | M | Paramètres/confidentialité | `GET/POST /me/consents` | consentement | API | à faire |
| RF-CPT-09 | Sessions sécurisées | M | — (transverse) | refresh rotatif `/api/v1/auth/refresh`, `/api/v1/auth/logout`, accès 15 min | session | API | en cours |
| RF-CPT-10 | PIN + biométrie | S | Verrouillage, ops sensibles | `POST /auth/pin`, `POST /auth/biometric` | — (local + jeton step-up) | widget + API | fait |
| RF-CPT-11 | Changement de téléphone | S | Paramètres | `POST /me/phone/change` | utilisateur, code_otp | API | fait |

## Module BOU — Espace commerçant (9)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-BOU-01 | Création boutique | M | Création/édition boutique | `POST /shops`, `PATCH /shops/{id}` | boutique, horaire_boutique, parametre_boutique | API | en cours |
| RF-BOU-02 | États boutique | M | Boutique (statut) | `GET /shops/{id}` | boutique | API | fait |
| RF-BOU-03 | Tableau de bord | M | Tableau de bord | `GET /shops/{id}/dashboard` | commande, article, paiement | API | à faire |
| RF-BOU-04 | Paramètres boutique | S | Paramètres boutique | `PATCH /shops/{id}/settings` | parametre_boutique, tarif_livraison, zone | API | fait |
| RF-BOU-05 | Partage lien + QR | M | Partage | `GET /shops/{id}/share` | boutique | widget | à faire |
| RF-BOU-06 | Personnalisation | C | Boutique (thème) | `PATCH /shops/{id}` | boutique | API | à faire |
| RF-BOU-07 | Plusieurs boutiques | C | Sélecteur boutique | `GET /shops` (liste) | boutique | API | fait |
| RF-BOU-08 | Statistiques | C | Statistiques | `GET /shops/{id}/stats` | commande, ligne_commande | API | à faire |
| RF-BOU-09 | Invitation livreurs privés | S | Employés/livreurs | `POST /shops/{id}/couriers/invite` | livreur, employe_boutique | API | fait |

## Module ART — Catalogue et articles (10)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-ART-01 | Création article | M | Édition article | `POST /shops/{id}/articles`, `POST .../photos` | article, photo_article, categorie | API + widget | fait |
| RF-ART-02 | Variantes | S | Édition article (variantes) | `POST/PATCH/DELETE /articles/{id}/variants` + sélection app | variante_article | API+app | fait |
| RF-ART-03 | Stock + seuils | M | Stock et alertes | `PATCH /articles/{id}/stock`, job seuil | article, mouvement_stock | API + domaine | en cours |
| RF-ART-04 | États article | M | Liste articles | `PATCH /articles/{id}/state` | article | API | fait |
| RF-ART-05 | Publication mobile rapide | M | Édition article (caméra) | upload compressé `POST /uploads` | article, photo_article | intégration | en cours |
| RF-ART-06 | Catégories + étiquettes | M | (admin) Catégories | `GET/POST /categories`, `/tags` | categorie, etiquette, article_etiquette | API | en cours |
| RF-ART-07 | Signalement article | S | Fiche article | `POST /reports` (toutes cibles) | signalement | API | fait |
| RF-ART-08 | Prix promo + codes | C | Édition article, Panier | `POST /articles/{id}/promotions`, `POST /cart/validate` (code) | promotion, code_promo | API | à faire |
| RF-ART-09 | Duplication/import | C | Import Excel/CSV | `POST /articles/import` | article | API | à faire |
| RF-ART-10 | Historique stock | S | Stock et alertes | `GET /articles/{id}/stock-movements` | mouvement_stock | API | fait |

## Module CMD — Panier et commande (11)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-CMD-01 | Panier persistant + stock | M | Panier | `GET/POST/PATCH/DELETE /cart` (+X-Guest-Token) | panier, ligne_panier, article | API + Flutter | fait |
| RF-CMD-02 | Scission par boutique | M | Tunnel commande | `POST /orders` (→ N commandes) | commande, ligne_commande | domaine + API | fait |
| RF-CMD-03 | Tunnel 4 étapes | M | Adresse → Paiement → Récap → Confirmation | `POST /orders`, `POST /shipping/quote` | commande, adresse | Flutter | fait |
| RF-CMD-04 | Frais de livraison | M | Étape paiement | `POST /shipping/quote`, `POST /cart/quote` | tarif_livraison, zone | domaine + API | fait |
| RF-CMD-05 | 3 modes de paiement | M | Étape paiement | `POST /orders` (mode_paiement) | commande, paiement | API | en cours |
| RF-CMD-06 | Confirmation + délai | M | Commandes (commerçant) | `POST /shops/{shop}/orders/{id}/confirm`, `/status` | commande, historique_commande, mouvement_stock | API | en cours |
| RF-CMD-07 | Modification/annulation | M | Mes commandes | `POST /orders/{id}/cancel`, transitions commerçant | commande, mouvement_stock | API + Flutter | en cours |
| RF-CMD-08 | Commande manuelle | M | Commandes (commerçant) | `POST /shops/{shop}/orders` | commande, ligne_commande | API + Flutter | fait |
| RF-CMD-09 | Commander via WhatsApp | S | Commande | `GET /orders/{id}/whatsapp` + bouton app | commande, panier | API + Flutter | fait |
| RF-CMD-10 | Historique + reçu PDF | S | Mes commandes | `GET /orders`, `GET /orders/{id}` | commande, historique_commande | API + Flutter | fait |
| RF-CMD-11 | Favoris + code promo | C | Favoris, Panier | `GET/POST/DELETE /favorites`, `/cart` (promo) | favori, code_promo | API | à faire |

## Module ADR — Adresses et localisation (9)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-ADR-01 | Adresse 3 niveaux | M | Adresse | `GET/POST /addresses` (quartier/repère/précisions) | adresse, zone | API + Flutter | fait |
| RF-ADR-02 | Pointage carte + repères | M | Adresse | `GET /zones`, `repere_lieu` (modèle) | repere_lieu, zone | API | en cours |
| RF-ADR-03 | Lien WhatsApp / partage position | M | Adresse | `POST /addresses/from-share` | adresse | API | à faire |
| RF-ADR-04 | Adresse incomplète | M | Tunnel commande | zone obligatoire (`OrderService::creerAdresse`) | adresse | domaine + API | fait |
| RF-ADR-05 | Zone + distance auto | M | Tunnel commande | `zoneDepuisPosition` (ST_Covers) + grille tarifaire | zone, tarif_livraison | domaine + API | fait |
| RF-ADR-06 | Code de lieu (Plus Code) | S | Adresse | `adresse.code_lieu` (stocké + payload) | adresse | API | fait |
| RF-ADR-07 | Carnet d'adresses | S | Carnet adresses | `GET/POST/PATCH/DELETE /addresses` | adresse | API + Flutter | fait |
| RF-ADR-08 | Suggestions repères | S | Adresse (saisie) | `GET /places/autocomplete` | repere_lieu | API | fait |
| RF-ADR-09 | Note vocale + photo façade | C | Adresse | `POST /addresses/{id}/attachments` | adresse | API | à faire |

## Module LIV — Livraison et attribution (9)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-LIV-01 | Livraison auto + manuelle | M | (serveur) + Commande manuelle | création interne, `POST /deliveries` | livraison | API | fait |
| RF-LIV-02 | Étiquette colis QR | M | Détail commande | `GET /deliveries/{id}/label` | livraison | API + widget | à faire |
| RF-LIV-03 | Créneau + urgence | S | Tunnel commande | `POST /orders` (creneau, urgence) | commande, livraison, tarif_livraison | API+app | fait |
| RF-LIV-04 | 3 modes d'attribution | M | Choix livreur (commerçant) | `POST /deliveries/{id}/assign`, `/deliveries/{id}/auto` | livraison, livreur | API | fait |
| RF-LIV-05 | Attribution auto 60 s | S | (serveur) + Missions | job `attribution` + Reverb | offre_course, disponibilite_livreur, position_gps | domaine + intégration | fait |
| RF-LIV-06 | Réattribution auto | S | (serveur) | job réattribution | offre_course, livraison | domaine | fait |
| RF-LIV-07 | Disponibilité livreur | M | Accueil livreur | `POST /couriers/me/availability` | disponibilite_livreur | API | fait |
| RF-LIV-08 | Regroupement courses | C | (serveur) | job regroupement | livraison | domaine | à faire |
| RF-LIV-09 | Carte livreurs d'un commerçant | S | Carte colis en cours | `GET /shops/{id}/deliveries/map` | livraison, position_gps | API | fait |

## Module LVR — Application livreur (12)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-LVR-01 | Accueil en ligne + offres | M | Accueil, Offre mission | `GET /courier/missions/offers`, `POST .../accept` | offre_course | API + widget | fait |
| RF-LVR-02 | Détail mission | M | Détail mission | `GET /courier/missions/{id}` | livraison, adresse, commande | API | fait |
| RF-LVR-03 | Navigation intégrée | M | Détail mission | url_launcher / flutter_map | — | widget | à faire |
| RF-LVR-04 | Boutons statut larges | M | Mission (actions) | `POST /deliveries/{id}/status` | livraison, historique_livraison | API + domaine | fait |
| RF-LVR-05 | GPS arrière-plan | M | Mission (service) | `POST /couriers/me/positions` (batch) | position_gps | intégration | en cours |
| RF-LVR-06 | Mode économie | M | Paramètres | prefs locales + `PATCH /couriers/me` | — | widget | à faire |
| RF-LVR-07 | Hors connexion livreur | S | File d'attente | rejeu idempotent | (file Drift) | intégration | à faire |
| RF-LVR-08 | Portefeuille livreur | S | Gains, Retrait | `GET /courier/wallet`, `POST /courier/wallet/withdraw` | portefeuille, operation_portefeuille | API | fait |
| RF-LVR-09 | Caisse livreur | S | Caisse | `GET /courier/cash`, `POST /courier/cash/reverse` + app | caisse_livreur, reversement | API + app | fait |
| RF-LVR-10 | Signalement incident | S | Signalement | `POST /deliveries/{id}/incidents` | incident | API | fait |
| RF-LVR-11 | SOS + partage trajet | C | Mission (SOS) | `POST /couriers/me/sos` | journal_audit, notification | API | à faire |
| RF-LVR-12 | Parcours d'accueil | S | Tutoriel, Autorisations | onboarding local | — | widget | fait |

## Module SUI — Suivi temps réel (9)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-SUI-01 | Carte suivi | M | Suivi en direct | Reverb canal `delivery.{id}` | position_gps, livraison | intégration | en cours |
| RF-SUI-02 | Position 5–10 s | M | Suivi en direct | `POST /couriers/me/positions` + Reverb | position_gps | intégration | en cours |
| RF-SUI-03 | ETA + distance | M | Suivi en direct | calculé serveur (`GET /deliveries/{id}/eta`) | position_gps, zone | domaine | fait |
| RF-SUI-04 | Chronologie statuts | M | Suivi en direct | `GET /deliveries/{id}` (historique) | historique_livraison | API | fait |
| RF-SUI-05 | Ancienneté position | M | Suivi en direct | champ `age_seconds` | position_gps | domaine | fait |
| RF-SUI-06 | Page légère <150 Ko | M | Suivi par code (HTML) | `GET /suivi/{numero}` | livraison | perf + E2E | fait |
| RF-SUI-07 | Identité livreur | M | Suivi en direct | `GET /deliveries/{id}/courier` | livreur, utilisateur | API | à faire |
| RF-SUI-08 | Suivi par SMS | S | (serveur) | job SMS étapes | notification, modele_message | job | fait |
| RF-SUI-09 | Carte colis commerçant | S | Carte colis en cours | `GET /shops/{id}/deliveries` | livraison | API | fait |

## Module PAI — Paiements, caisse, reversements (11)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-PAI-01 | Mobile money + webhook | S | Étape paiement | `POST /payments`, `POST /webhooks/payment/{provider}` | paiement, sequestre | API + signature | fait |
| RF-PAI-02 | Séquestre | S | (serveur) | libération après remise/délai | sequestre, ecriture_comptable | domaine | fait |
| RF-PAI-03 | Payeur des frais | S | Paramètres boutique | `PATCH /shops/{id}/settings` | parametre_boutique | API | fait |
| RF-PAI-04 | Paiement à la livraison | S | Détail mission, Encaissement | `POST /deliveries/{id}/collect` | livraison, paiement, caisse_livreur | API + alerte | fait |
| RF-PAI-05 | Plafond caisse | S | Caisse livreur | contrôle avant offre | caisse_livreur | domaine | fait |
| RF-PAI-06 | Reversement espèces | S | Caisse | `POST /courier/cash/reverse` | reversement | API | fait |
| RF-PAI-07 | Reversement commerçant | S | Finances | `POST /shops/{id}/payouts` (job) | portefeuille, operation_portefeuille | job + domaine | fait |
| RF-PAI-08 | Remboursement | S | Litige/Commandes | `POST /payments/{id}/refund` | remboursement | API | fait |
| RF-PAI-09 | Relevé PDF/CSV | S | Finances | `GET /reports/finance?format=` | paiement, ecriture_comptable | API | fait |
| RF-PAI-10 | Journal inaltérable + webhooks idempotents | S | (serveur) | `ecriture_comptable` (append-only) | ecriture_comptable, paiement | API + idempotence | fait |
| RF-PAI-11 | Acompte + avoir | C | Tunnel commande | `POST /orders` (acompte), `GET /wallet/credits` | commande.montant_acompte | API | à faire |

## Module ABO — Abonnements (14)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-ABO-01 | Offres paramétrables | S | Mon abonnement (admin CRUD) | `GET /subscription/plans`, `/admin/plans` | offre_abonnement | API | fait |
| RF-ABO-02 | Offre gratuite | S | Mon abonnement | `GET /subscription/me` | abonnement | API | fait |
| RF-ABO-03 | Essai 30 jours | S | Mon abonnement | création auto à l'inscription | abonnement.essai_jusqu_au | domaine | fait |
| RF-ABO-04 | Souscription mobile money + rappels | S | Mon abonnement | `POST /subscription/subscribe`, commande `subscriptions:daily` (rappels J-5/J-1 + impayé) | abonnement, paiement, facture_abonnement | API + job | fait |
| RF-ABO-05 | Changement/résiliation | S | Mon abonnement | `POST /subscription/change`, `/cancel` + app | abonnement | API + app | fait |
| RF-ABO-06 | Grâce 7 j puis downgrade | S | (serveur) | job échéances | abonnement | job | fait |
| RF-ABO-07 | Impayé livreur : fin missions | S | Missions | contrôle statut abonnement | abonnement, offre_course | domaine | fait |
| RF-ABO-08 | Commission par offre | S | (serveur) | taux_commission de l'offre effective déduit au reversement | commission, offre_abonnement | domaine | fait |
| RF-ABO-09 | Limites par offre | S | Articles (plafond) | `PATCH /articles/{id}/state` (contrôle à la publication) | article, offre_abonnement | API | fait |
| RF-ABO-10 | Factures PDF | S | Mon abonnement | `GET /subscription/invoices`, `GET /subscription/invoices/{id}.pdf` | facture_abonnement | API | fait |
| RF-ABO-11 | Simulateur d'économie | C | Mon abonnement | `GET /subscription/simulate` | — | domaine | à faire |
| RF-ABO-12 | Dashboard abonnés | S | Admin : Abonnements | `GET /admin/subscriptions/stats` | abonnement, offre_abonnement | API | fait |
| RF-ABO-13 | Prélèvement sur gains | C | Mon abonnement | `PATCH /subscription/payment-source` | portefeuille, abonnement | API | à faire |
| RF-ABO-14 | Codes de lancement | C | Admin | `POST /admin/promo-codes` | code_promo | API | à faire |

## Module CNF — Preuves et confiance (9)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-CNF-01 | Code remise 4 chiffres | M | Livraison (code), Détail mission | `POST /deliveries/{id}/deliver` | livraison.code_remise_hache | domaine + API | fait |
| RF-CNF-02 | Photos retrait/remise | S | Retrait, Livraison | `POST /deliveries/{id}/proofs` | preuve_livraison | API | fait |
| RF-CNF-03 | Géofence 150 m | S | Livraison | validation distance (PostGIS) | livraison, adresse.position | domaine | fait |
| RF-CNF-04 | Badge boutique vérifiée | S | Fiche boutique | `PATCH /admin/shops/{id}/verify` | boutique.statut | API | fait |
| RF-CNF-05 | Score fiabilité livreur | S | Profil livreur, admin | calculé + `GET /couriers/{id}/score` | livreur.note_moyenne, historique | domaine | fait |
| RF-CNF-06 | Liste noire + recours | S | Admin, Paramètres | `POST /admin/blacklist`, `POST /blacklist/{id}/appeal` | liste_noire | API | fait |
| RF-CNF-07 | Score client | C | Commandes (commerçant) | `GET /orders` (score client) | historique_commande | domaine | à faire |
| RF-CNF-08 | Détection position suspecte | C | (serveur) | job analyse vitesses | position_gps | domaine | à faire |
| RF-CNF-09 | Selfie livreur | C | Dossier livreur | `POST /couriers/me/selfie` | document_livreur | API | à faire |

## Module COM — Communication (9)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-COM-01 | Notifications multicanal + bascule SMS | M | (serveur) + Centre notifs | `POST /notifications` (interne), job envoi | notification, modele_message | job + simulateur | à faire |
| RF-COM-02 | Messages types | M | (serveur) | `GET /admin/message-templates` | modele_message | API | à faire |
| RF-COM-03 | Alertes commerçant | M | (serveur) | jobs événements | notification | job | à faire |
| RF-COM-04 | Alerte proximité | S | (serveur) | job ETA → notif J-5min | notification | job | fait |
| RF-COM-05 | Préférences notifications | S | Paramètres | `PATCH /me/notification-prefs` | utilisateur.preferences | API | fait |
| RF-COM-06 | Appel masqué | C | Suivi | — (WebRTC/broker) | — | non testable (pas de provider) | à faire |
| RF-COM-07 | Chat court | C | Suivi | `POST /deliveries/{id}/messages` | message_ticket? → à décider | API | à faire |
| RF-COM-08 | i18n FR + structure ewe/kbp | S | (toutes) | fichiers ARB | l10n | widget | en cours |
| RF-COM-09 | Centre de notifications | S | Notifications | `GET /notifications`, `POST .../read` | notification | API | fait |

## Module INC — Incidents, retours, litiges (8)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-INC-01 | Motifs d'échec normalisés | S | Signalement | `POST /courier/missions/{id}/incident` (enum 7 motifs) | incident, livraison | API+app | fait |
| RF-INC-02 | Procédure d'échec | S | Mission | incident `bloquant` → `echec_livraison` + photo_url + historique | incident, historique_livraison | API+domaine | fait |
| RF-INC-03 | Reprogrammation | S | Commandes, Mission | `POST /deliveries/{id}/reschedule` + app | livraison | API+app | fait |
| RF-INC-04 | Retour commerçant | S | Mission | `POST /deliveries/{id}/return` + app livreur | livraison, mouvement_stock | API+app | fait |
| RF-INC-05 | Retour/échange client | S | Commandes | `POST /orders/{id}/return-request` + app | litige, livraison | API+app | fait |
| RF-INC-06 | Litige + preuves + arbitrage | S | Litiges | `POST /litiges/{id}/preuves`, `POST /litiges/{id}/resolve` | litige, preuve_litige | API | fait |
| RF-INC-07 | Suivi litiges | S | Litiges (admin) | `GET /litiges/{id}`, `GET /litiges/mine`, `GET /admin/litiges` | litige | API | fait |
| RF-INC-08 | Tiers autorisé / point relais | C | Livraison | `POST /deliveries/{id}/deliver` (type) | livraison, point_relais | API | à faire |

## Module EVA — Évaluations (5)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-EVA-01 | Note livraison | S | Notation et avis | `POST /avis` (cible livraison, achat vérifié) | avis (cible livraison) | API | fait |
| RF-EVA-02 | Avis article/boutique (achat vérifié) | S | Notation et avis | `POST /avis` (cible article/boutique, achat vérifié) | avis, commande | API | fait |
| RF-EVA-03 | Moyennes + badges | S | Fiche boutique/article | `note_moyenne`/`avis_count` dans vitrine + `GET /articles/{id}/avis` | avis | API | fait |
| RF-EVA-04 | Modération avis | S | Admin | `GET /admin/avis`, `PATCH /admin/avis/{id}` (publie/masque/signale) | avis.statut | API | fait |
| RF-EVA-05 | Note client/commerçant + réponse | C | Notation | `POST /reviews/{id}/reply` | avis | API | à faire |

## Module RAP — Rapports (5)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-RAP-01 | Dashboard commerçant | M | Tableau de bord, Finances | `GET /shops/{id}/dashboard`, `/reports` | commande, paiement, article | API | à faire |
| RF-RAP-02 | Dashboard livreur | S | Gains | `GET /courier/stats` | livraison, caisse_livreur | API | fait |
| RF-RAP-03 | Dashboard admin | S | Pilotage | `GET /admin/dashboard` | toutes | API | fait |
| RF-RAP-04 | Alertes pilotage | C | Pilotage | jobs + notifications | — | job | à faire |
| RF-RAP-05 | Exports PDF/Excel/CSV | S | Finances, Rapports | `GET /reports/finance.csv`, `GET /reports/finance.pdf`, `GET /shops/{id}/reports/sales.csv` | paiement, ecriture_comptable | API | fait |

## Module ADM — Administration (9)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-ADM-01 | Utilisateurs, validations | M | Validation boutiques/livreurs, Utilisateurs | `GET /admin/users`, `PATCH /admin/shops/{id}`, `PATCH /admin/couriers/{id}` | utilisateur, boutique, livreur | API (rôle) | en cours |
| RF-ADM-02 | Catégories, interdits, modération | M | Catégories, Modération | `CRUD /admin/categories`, `/admin/reports` | categorie, signalement | API | à faire |
| RF-ADM-03 | Zones, tarifs, commissions, offres | M | Zones et tarifs, Commissions | `CRUD /admin/zones`, `/admin/tariffs`, `/admin/plans` | zone, tarif_livraison, offre_abonnement | API | à faire |
| RF-ADM-04 | Contenu vitrine | M | Contenu vitrine | `CRUD /admin/banners`, `/admin/pages`, `/admin/featured` | banniere, page_information | API | à faire |
| RF-ADM-05 | Litiges, remboursements, sanctions | S | Litiges | `GET /admin/litiges`, `POST .../resolve`, `GET/POST/DELETE /admin/blacklist` | litige, remboursement, liste_noire | API | fait |
| RF-ADM-06 | Modèles messages + notifications | S | Modèles | `CRUD /admin/message-templates` | modele_message | API | fait |
| RF-ADM-07 | Journal d'audit | S | Journal d'audit | `GET /admin/audit` | journal_audit | API | fait |
| RF-ADM-08 | Points relais | C | Points relais | `CRUD /admin/relay-points` | point_relais | API | à faire |
| RF-ADM-09 | Versions + maintenance + interrupteurs | M | Versions et interrupteurs | `GET /app-config` (public), `/admin/config` | app_config | API | à faire |

## Module SUP — Support (6)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-SUP-01 | Centre d'aide | S | Aide et support | `GET /help/faqs` + écran /aide | page_information | API+app | fait |
| RF-SUP-02 | Ticket support | S | Aide (ticket) | `POST /tickets`, `GET /tickets/{id}`, messages + app /aide | ticket_support, message_ticket | API+app | fait |
| RF-SUP-03 | Contact support | S | Aide | url_launcher tel/WhatsApp | — | widget | fait |
| RF-SUP-04 | File tickets admin | S | Tickets de support | `GET /admin/tickets`, `POST /admin/tickets/{id}/reply` (interne/statut) | ticket_support, message_ticket | API | fait |
| RF-SUP-05 | Signalement d'abus | S | (contextuel) | `POST /reports` + `GET/PATCH /admin/reports` | signalement | API | fait |
| RF-SUP-06 | Tutoriels | C | Aide | `GET /help/tutorials` | page_information | API | à faire |

## Module MOB — Fonctions transverses Flutter (13)

| RF | Exigence | Prio | Écrans | Endpoints | Tables | Tests | Statut |
|---|---|---|---|---|---|---|---|
| RF-MOB-01 | Monorepo Dart partagé | M | (structure) | melos + packages/ | — | CI build | fait |
| RF-MOB-02 | Hors connexion + file | M | (transverse) | rejeu idempotent | Drift local | intégration | à faire |
| RF-MOB-03 | Mode économie données | M | Paramètres | dataSaverProvider + cacheWidth | — | widget | fait |
| RF-MOB-04 | Contrôle de version | M | Splash | `GET /app-config` | AppConfigGate | API + widget | fait |
| RF-MOB-05 | Liens profonds | M | go_router | app_links + plechap:// (intent-filter + CFBundleURLTypes) | — | intégration | en cours |
| RF-MOB-06 | Permissions guidées | M | Autorisations | permission_handler + dialog justification | — | widget | fait |
| RF-MOB-07 | Capture + compression images | M | Édition article, preuves | image_picker + flutter_image_compress | — | intégration | fait |
| RF-MOB-08 | i18n ARB (fr, ewe, kbp) | M | (toutes) | l10n, ARB fr/ee/kbp (traductions réelles en cours) | — | widget | en cours |
| RF-MOB-09 | Crashlytics/analytics | M | (transverse) | Firebase | — | — | à faire |
| RF-MOB-10 | Compat Android 6+/iOS 13+ | M | (build) | minSdk 23 / iOS 13 | — | build | fait |
| RF-MOB-11 | Accessibilité | S | (toutes) | thème, contrastes, Semantics | — | widget/a11y | en cours |
| RF-MOB-12 | Démarrage rapide | S | Splash | deferred loading | — | perf | à faire |
| RF-MOB-13 | Remote Config | C | (transverse) | app_config feature flags | feature flags `/app-config` | API | en cours |

## Synthèse

| Module | Total | M | S | C | Fait | En cours | À faire |
|---|---|---|---|---|---|---|---|
| VIT | 13 | 11 | 1 | 1 | 0 | 0 | 13 |
| CPT | 11 | 7 | 4 | 0 | 0 | 0 | 11 |
| BOU | 9 | 5 | 3 | 1 | 0 | 0 | 9 |
| ART | 10 | 6 | 2 | 2 | 0 | 0 | 10 |
| CMD | 11 | 7 | 3 | 1 | 0 | 0 | 11 |
| ADR | 9 | 5 | 3 | 1 | 0 | 0 | 9 |
| LIV | 9 | 4 | 4 | 1 | 0 | 0 | 9 |
| LVR | 12 | 8 | 3 | 1 | 0 | 0 | 12 |
| SUI | 9 | 7 | 2 | 0 | 0 | 0 | 9 |
| PAI | 11 | 0 | 10 | 1 | 0 | 0 | 11 |
| ABO | 14 | 0 | 11 | 3 | 0 | 0 | 14 |
| CNF | 9 | 1 | 5 | 3 | 0 | 0 | 9 |
| COM | 9 | 5 | 3 | 1 | 0 | 0 | 9 |
| INC | 8 | 0 | 7 | 1 | 0 | 0 | 8 |
| EVA | 5 | 0 | 4 | 1 | 0 | 0 | 5 |
| RAP | 5 | 1 | 3 | 1 | 0 | 0 | 5 |
| ADM | 9 | 5 | 3 | 1 | 0 | 0 | 9 |
| SUP | 6 | 0 | 5 | 1 | 0 | 0 | 6 |
| MOB | 13 | 10 | 2 | 1 | 0 | 0 | 13 |
| **Total** | **182** | **77** | **80** | **25** | 0 | 0 | 182 |
