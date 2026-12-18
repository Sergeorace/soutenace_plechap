CREATE EXTENSION IF NOT EXISTS postgis;
CREATE EXTENSION IF NOT EXISTS pgcrypto;

CREATE TABLE utilisateur (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  telephone VARCHAR(20) NOT NULL UNIQUE,
  nom VARCHAR(255),
  prenom VARCHAR(255),
  email VARCHAR(255),
  statut VARCHAR(255),
  cree_le TIMESTAMPTZ
);

CREATE TABLE role (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  code VARCHAR(255) NOT NULL UNIQUE,
  libelle VARCHAR(255)
);

CREATE TABLE code_otp (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  code_hache VARCHAR(255),
  expire_le TIMESTAMPTZ,
  essais INTEGER,
  utilisateur_id UUID NOT NULL
);

CREATE TABLE appareil (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  plateforme VARCHAR(255),
  jeton_push VARCHAR(255),
  vu_le TIMESTAMPTZ,
  utilisateur_id UUID NOT NULL
);

CREATE TABLE session (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  jeton_renouv_hache VARCHAR(255),
  expire_le TIMESTAMPTZ,
  revoquee BOOLEAN,
  appareil_id UUID NOT NULL
);

CREATE TABLE consentement (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  type VARCHAR(255),
  accorde BOOLEAN,
  date_accord TIMESTAMPTZ,
  utilisateur_id UUID NOT NULL
);

CREATE TABLE journal_audit (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  action VARCHAR(255),
  cible VARCHAR(255),
  date_action TIMESTAMPTZ,
  utilisateur_id UUID NOT NULL
);

CREATE TABLE boutique (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  nom VARCHAR(255),
  slug VARCHAR(255) NOT NULL UNIQUE,
  description TEXT,
  logo_url VARCHAR(255),
  adresse_retrait VARCHAR(255),
  position GEOGRAPHY(POINT,4326),
  statut VARCHAR(255),
  utilisateur_id UUID NOT NULL
);

CREATE TABLE employe_boutique (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  droits VARCHAR(255),
  actif BOOLEAN,
  utilisateur_id UUID NOT NULL,
  boutique_id UUID NOT NULL
);

CREATE TABLE horaire_boutique (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  jour INTEGER,
  ouverture TIME,
  fermeture TIME,
  boutique_id UUID NOT NULL
);

CREATE TABLE parametre_boutique (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  moyens_paiement VARCHAR(255),
  payeur_frais VARCHAR(255),
  seuil_livraison_offerte INTEGER CHECK (seuil_livraison_offerte >= 0),
  boutique_id UUID NOT NULL UNIQUE
);

CREATE TABLE point_relais (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  nom VARCHAR(255),
  capacite INTEGER,
  horaires VARCHAR(255),
  boutique_id UUID
);

CREATE TABLE categorie (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  nom VARCHAR(255),
  slug VARCHAR(255) NOT NULL UNIQUE,
  parent_id UUID
);

CREATE TABLE article (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  titre VARCHAR(255),
  description TEXT,
  prix INTEGER CHECK (prix >= 0),
  etat VARCHAR(255),
  taille_colis VARCHAR(255),
  stock INTEGER,
  boutique_id UUID NOT NULL,
  categorie_id UUID NOT NULL
);

CREATE TABLE photo_article (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  url VARCHAR(255),
  ordre INTEGER,
  article_id UUID NOT NULL
);

CREATE TABLE variante_article (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  libelle VARCHAR(255),
  prix INTEGER CHECK (prix >= 0),
  stock INTEGER,
  article_id UUID NOT NULL
);

CREATE TABLE etiquette (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  libelle VARCHAR(255)
);

CREATE TABLE mouvement_stock (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  type VARCHAR(255),
  quantite INTEGER,
  date_mvt TIMESTAMPTZ,
  article_id UUID NOT NULL
);

CREATE TABLE promotion (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  prix_promo INTEGER CHECK (prix_promo >= 0),
  debut TIMESTAMPTZ,
  fin TIMESTAMPTZ,
  article_id UUID NOT NULL
);

CREATE TABLE favori (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  ajoute_le TIMESTAMPTZ,
  utilisateur_id UUID NOT NULL,
  article_id UUID NOT NULL
);

CREATE TABLE panier (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  jeton_invite VARCHAR(255),
  maj_le TIMESTAMPTZ,
  utilisateur_id UUID
);

CREATE TABLE ligne_panier (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  quantite INTEGER,
  panier_id UUID NOT NULL,
  article_id UUID NOT NULL
);

CREATE TABLE commande (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  numero VARCHAR(255) NOT NULL UNIQUE,
  total INTEGER CHECK (total >= 0),
  frais_livraison INTEGER CHECK (frais_livraison >= 0),
  mode_paiement VARCHAR(255),
  statut VARCHAR(255),
  cree_le TIMESTAMPTZ,
  utilisateur_id UUID NOT NULL,
  boutique_id UUID NOT NULL
);

CREATE TABLE ligne_commande (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  quantite INTEGER,
  prix_unitaire INTEGER CHECK (prix_unitaire >= 0),
  commande_id UUID NOT NULL,
  article_id UUID NOT NULL,
  variante_article_id UUID
);

CREATE TABLE historique_commande (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  statut VARCHAR(255),
  date_statut TIMESTAMPTZ,
  commande_id UUID NOT NULL
);

CREATE TABLE adresse (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  quartier VARCHAR(255),
  ville VARCHAR(255),
  repere VARCHAR(255),
  precisions VARCHAR(255),
  position GEOGRAPHY(POINT,4326),
  code_lieu VARCHAR(255),
  utilisateur_id UUID,
  repere_lieu_id UUID,
  zone_id UUID NOT NULL
);

CREATE TABLE repere_lieu (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  nom VARCHAR(255),
  type VARCHAR(255),
  position GEOGRAPHY(POINT,4326),
  zone_id UUID NOT NULL
);

CREATE TABLE zone (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  nom VARCHAR(255),
  contour GEOGRAPHY(POLYGON,4326)
);

CREATE TABLE tarif_livraison (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  montant INTEGER CHECK (montant >= 0),
  urgence VARCHAR(255),
  zone_depart_id UUID NOT NULL,
  zone_arrivee_id UUID NOT NULL
);

CREATE TABLE livraison (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  numero_suivi VARCHAR(255) NOT NULL UNIQUE,
  code_remise_hache VARCHAR(255),
  statut VARCHAR(255),
  creneau VARCHAR(255),
  urgence VARCHAR(255),
  commande_id UUID UNIQUE,
  adresse_id UUID NOT NULL,
  livreur_id UUID
);

CREATE TABLE historique_livraison (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  statut VARCHAR(255),
  date_statut TIMESTAMPTZ,
  position GEOGRAPHY(POINT,4326),
  livraison_id UUID NOT NULL
);

CREATE TABLE offre_course (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  gain INTEGER CHECK (gain >= 0),
  envoyee_le TIMESTAMPTZ,
  expire_le TIMESTAMPTZ,
  reponse VARCHAR(255),
  livraison_id UUID NOT NULL,
  livreur_id UUID NOT NULL
);

CREATE TABLE livreur (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  vehicule VARCHAR(255),
  plaque VARCHAR(255),
  note_moyenne NUMERIC(6,2),
  statut_validation VARCHAR(255),
  utilisateur_id UUID NOT NULL UNIQUE
);

CREATE TABLE document_livreur (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  type VARCHAR(255),
  fichier_url VARCHAR(255),
  statut VARCHAR(255),
  livreur_id UUID NOT NULL
);

CREATE TABLE disponibilite_livreur (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  etat VARCHAR(255),
  depuis TIMESTAMPTZ,
  livreur_id UUID NOT NULL
);

CREATE TABLE position_gps (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  position GEOGRAPHY(POINT,4326),
  vitesse NUMERIC(6,2),
  releve_le TIMESTAMPTZ,
  livreur_id UUID NOT NULL
);

CREATE TABLE preuve_livraison (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  type VARCHAR(255),
  photo_url VARCHAR(255),
  prise_le TIMESTAMPTZ,
  position GEOGRAPHY(POINT,4326),
  livraison_id UUID NOT NULL
);

CREATE TABLE incident (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  motif VARCHAR(255),
  description TEXT,
  photo_url VARCHAR(255),
  date_incident TIMESTAMPTZ,
  livraison_id UUID NOT NULL
);

CREATE TABLE paiement (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  montant INTEGER CHECK (montant >= 0),
  operateur VARCHAR(255),
  reference VARCHAR(255) NOT NULL UNIQUE,
  statut VARCHAR(255),
  commande_id UUID NOT NULL
);

CREATE TABLE sequestre (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  montant INTEGER CHECK (montant >= 0),
  statut VARCHAR(255),
  libere_le TIMESTAMPTZ,
  paiement_id UUID NOT NULL UNIQUE
);

CREATE TABLE portefeuille (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  solde INTEGER CHECK (solde >= 0),
  utilisateur_id UUID NOT NULL UNIQUE
);

CREATE TABLE operation_portefeuille (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  type VARCHAR(255),
  montant INTEGER CHECK (montant >= 0),
  date_op TIMESTAMPTZ,
  portefeuille_id UUID NOT NULL
);

CREATE TABLE caisse_livreur (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  solde_especes INTEGER CHECK (solde_especes >= 0),
  plafond INTEGER CHECK (plafond >= 0),
  livreur_id UUID NOT NULL UNIQUE
);

CREATE TABLE reversement (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  montant INTEGER CHECK (montant >= 0),
  reference_tx VARCHAR(255),
  statut VARCHAR(255),
  date_rev TIMESTAMPTZ,
  caisse_livreur_id UUID NOT NULL
);

CREATE TABLE commission (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  taux NUMERIC(6,2),
  montant INTEGER CHECK (montant >= 0),
  commande_id UUID NOT NULL
);

CREATE TABLE offre_abonnement (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  code VARCHAR(255) NOT NULL UNIQUE,
  profil VARCHAR(255),
  prix_mensuel INTEGER CHECK (prix_mensuel >= 0),
  taux_commission NUMERIC(6,2),
  limite_articles INTEGER
);

CREATE TABLE abonnement (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  statut VARCHAR(255),
  debut TIMESTAMPTZ,
  echeance TIMESTAMPTZ,
  offre_abonnement_id UUID NOT NULL,
  utilisateur_id UUID NOT NULL
);

CREATE TABLE facture_abonnement (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  numero VARCHAR(255) NOT NULL UNIQUE,
  montant INTEGER CHECK (montant >= 0),
  emise_le TIMESTAMPTZ,
  abonnement_id UUID NOT NULL
);

CREATE TABLE ecriture_comptable (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  libelle VARCHAR(255),
  montant INTEGER CHECK (montant >= 0),
  sens VARCHAR(255),
  date_ecr TIMESTAMPTZ,
  paiement_id UUID
);

CREATE TABLE remboursement (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  montant INTEGER CHECK (montant >= 0),
  motif VARCHAR(255),
  statut VARCHAR(255),
  paiement_id UUID NOT NULL
);

CREATE TABLE avis (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  note INTEGER CHECK (note BETWEEN 1 AND 5),
  commentaire TEXT,
  date_avis TIMESTAMPTZ,
  utilisateur_id UUID NOT NULL,
  commande_id UUID NOT NULL
);

CREATE TABLE litige (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  motif VARCHAR(255),
  description TEXT,
  statut VARCHAR(255),
  decision TEXT,
  commande_id UUID NOT NULL,
  utilisateur_id UUID NOT NULL
);

CREATE TABLE preuve_litige (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  fichier_url VARCHAR(255),
  legende VARCHAR(255),
  litige_id UUID NOT NULL
);

CREATE TABLE liste_noire (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  motif VARCHAR(255),
  date_ajout TIMESTAMPTZ,
  recours VARCHAR(255),
  utilisateur_id UUID NOT NULL
);

CREATE TABLE notification (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  canal VARCHAR(255),
  titre VARCHAR(255),
  contenu TEXT,
  lue BOOLEAN,
  envoyee_le TIMESTAMPTZ,
  utilisateur_id UUID NOT NULL,
  modele_message_id UUID
);

CREATE TABLE modele_message (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  code VARCHAR(255) NOT NULL UNIQUE,
  canal VARCHAR(255),
  texte TEXT
);

CREATE TABLE ticket_support (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  sujet VARCHAR(255),
  statut VARCHAR(255),
  ouvert_le TIMESTAMPTZ,
  utilisateur_id UUID NOT NULL
);

CREATE TABLE message_ticket (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  contenu TEXT,
  date_msg TIMESTAMPTZ,
  ticket_support_id UUID NOT NULL,
  utilisateur_id UUID NOT NULL
);

CREATE TABLE banniere (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  image_url VARCHAR(255),
  lien VARCHAR(255),
  active BOOLEAN,
  utilisateur_id UUID NOT NULL
);

CREATE TABLE page_information (
  id UUID PRIMARY KEY DEFAULT gen_random_uuid(),
  slug VARCHAR(255) NOT NULL UNIQUE,
  titre VARCHAR(255),
  contenu TEXT,
  utilisateur_id UUID NOT NULL
);

CREATE TABLE utilisateur_role (
  utilisateur_id UUID NOT NULL REFERENCES utilisateur(id),
  role_id UUID NOT NULL REFERENCES role(id),
  PRIMARY KEY (utilisateur_id, role_id)
);

CREATE TABLE article_etiquette (
  article_id UUID NOT NULL REFERENCES article(id),
  etiquette_id UUID NOT NULL REFERENCES etiquette(id),
  PRIMARY KEY (article_id, etiquette_id)
);

ALTER TABLE code_otp ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE appareil ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE session ADD FOREIGN KEY (appareil_id)
  REFERENCES appareil(id);
ALTER TABLE consentement ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE journal_audit ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE boutique ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE employe_boutique ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE employe_boutique ADD FOREIGN KEY (boutique_id)
  REFERENCES boutique(id);
ALTER TABLE horaire_boutique ADD FOREIGN KEY (boutique_id)
  REFERENCES boutique(id);
ALTER TABLE parametre_boutique ADD FOREIGN KEY (boutique_id)
  REFERENCES boutique(id);
ALTER TABLE point_relais ADD FOREIGN KEY (boutique_id)
  REFERENCES boutique(id);
ALTER TABLE categorie ADD FOREIGN KEY (parent_id)
  REFERENCES categorie(id);
ALTER TABLE article ADD FOREIGN KEY (boutique_id)
  REFERENCES boutique(id);
ALTER TABLE article ADD FOREIGN KEY (categorie_id)
  REFERENCES categorie(id);
ALTER TABLE photo_article ADD FOREIGN KEY (article_id)
  REFERENCES article(id);
ALTER TABLE variante_article ADD FOREIGN KEY (article_id)
  REFERENCES article(id);
ALTER TABLE mouvement_stock ADD FOREIGN KEY (article_id)
  REFERENCES article(id);
ALTER TABLE promotion ADD FOREIGN KEY (article_id)
  REFERENCES article(id);
ALTER TABLE favori ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE favori ADD FOREIGN KEY (article_id)
  REFERENCES article(id);
ALTER TABLE panier ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE ligne_panier ADD FOREIGN KEY (panier_id)
  REFERENCES panier(id);
ALTER TABLE ligne_panier ADD FOREIGN KEY (article_id)
  REFERENCES article(id);
ALTER TABLE commande ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE commande ADD FOREIGN KEY (boutique_id)
  REFERENCES boutique(id);
ALTER TABLE ligne_commande ADD FOREIGN KEY (commande_id)
  REFERENCES commande(id);
ALTER TABLE ligne_commande ADD FOREIGN KEY (article_id)
  REFERENCES article(id);
ALTER TABLE ligne_commande ADD FOREIGN KEY (variante_article_id)
  REFERENCES variante_article(id);
ALTER TABLE historique_commande ADD FOREIGN KEY (commande_id)
  REFERENCES commande(id);
ALTER TABLE adresse ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE adresse ADD FOREIGN KEY (repere_lieu_id)
  REFERENCES repere_lieu(id);
ALTER TABLE adresse ADD FOREIGN KEY (zone_id)
  REFERENCES zone(id);
ALTER TABLE repere_lieu ADD FOREIGN KEY (zone_id)
  REFERENCES zone(id);
ALTER TABLE tarif_livraison ADD FOREIGN KEY (zone_depart_id)
  REFERENCES zone(id);
ALTER TABLE tarif_livraison ADD FOREIGN KEY (zone_arrivee_id)
  REFERENCES zone(id);
ALTER TABLE livraison ADD FOREIGN KEY (commande_id)
  REFERENCES commande(id);
ALTER TABLE livraison ADD FOREIGN KEY (adresse_id)
  REFERENCES adresse(id);
ALTER TABLE livraison ADD FOREIGN KEY (livreur_id)
  REFERENCES livreur(id);
ALTER TABLE historique_livraison ADD FOREIGN KEY (livraison_id)
  REFERENCES livraison(id);
ALTER TABLE offre_course ADD FOREIGN KEY (livraison_id)
  REFERENCES livraison(id);
ALTER TABLE offre_course ADD FOREIGN KEY (livreur_id)
  REFERENCES livreur(id);
ALTER TABLE livreur ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE document_livreur ADD FOREIGN KEY (livreur_id)
  REFERENCES livreur(id);
ALTER TABLE disponibilite_livreur ADD FOREIGN KEY (livreur_id)
  REFERENCES livreur(id);
ALTER TABLE position_gps ADD FOREIGN KEY (livreur_id)
  REFERENCES livreur(id);
ALTER TABLE preuve_livraison ADD FOREIGN KEY (livraison_id)
  REFERENCES livraison(id);
ALTER TABLE incident ADD FOREIGN KEY (livraison_id)
  REFERENCES livraison(id);
ALTER TABLE paiement ADD FOREIGN KEY (commande_id)
  REFERENCES commande(id);
ALTER TABLE sequestre ADD FOREIGN KEY (paiement_id)
  REFERENCES paiement(id);
ALTER TABLE portefeuille ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE operation_portefeuille ADD FOREIGN KEY (portefeuille_id)
  REFERENCES portefeuille(id);
ALTER TABLE caisse_livreur ADD FOREIGN KEY (livreur_id)
  REFERENCES livreur(id);
ALTER TABLE reversement ADD FOREIGN KEY (caisse_livreur_id)
  REFERENCES caisse_livreur(id);
ALTER TABLE commission ADD FOREIGN KEY (commande_id)
  REFERENCES commande(id);
ALTER TABLE abonnement ADD FOREIGN KEY (offre_abonnement_id)
  REFERENCES offre_abonnement(id);
ALTER TABLE abonnement ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE facture_abonnement ADD FOREIGN KEY (abonnement_id)
  REFERENCES abonnement(id);
ALTER TABLE ecriture_comptable ADD FOREIGN KEY (paiement_id)
  REFERENCES paiement(id);
ALTER TABLE remboursement ADD FOREIGN KEY (paiement_id)
  REFERENCES paiement(id);
ALTER TABLE avis ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE avis ADD FOREIGN KEY (commande_id)
  REFERENCES commande(id);
ALTER TABLE litige ADD FOREIGN KEY (commande_id)
  REFERENCES commande(id);
ALTER TABLE litige ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE preuve_litige ADD FOREIGN KEY (litige_id)
  REFERENCES litige(id);
ALTER TABLE liste_noire ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE notification ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE notification ADD FOREIGN KEY (modele_message_id)
  REFERENCES modele_message(id);
ALTER TABLE ticket_support ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE message_ticket ADD FOREIGN KEY (ticket_support_id)
  REFERENCES ticket_support(id);
ALTER TABLE message_ticket ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE banniere ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);
ALTER TABLE page_information ADD FOREIGN KEY (utilisateur_id)
  REFERENCES utilisateur(id);

CREATE INDEX ON code_otp (utilisateur_id);
CREATE INDEX ON appareil (utilisateur_id);
CREATE INDEX ON session (appareil_id);
CREATE INDEX ON consentement (utilisateur_id);
CREATE INDEX ON journal_audit (utilisateur_id);
CREATE INDEX ON boutique (utilisateur_id);
CREATE INDEX ON employe_boutique (utilisateur_id);
CREATE INDEX ON employe_boutique (boutique_id);
CREATE INDEX ON horaire_boutique (boutique_id);
CREATE INDEX ON point_relais (boutique_id);
CREATE INDEX ON categorie (parent_id);
CREATE INDEX ON article (boutique_id);
CREATE INDEX ON article (categorie_id);
CREATE INDEX ON photo_article (article_id);
CREATE INDEX ON variante_article (article_id);
CREATE INDEX ON mouvement_stock (article_id);
CREATE INDEX ON promotion (article_id);
CREATE INDEX ON favori (utilisateur_id);
CREATE INDEX ON favori (article_id);
CREATE INDEX ON panier (utilisateur_id);
CREATE INDEX ON ligne_panier (panier_id);
CREATE INDEX ON ligne_panier (article_id);
CREATE INDEX ON commande (utilisateur_id);
CREATE INDEX ON commande (boutique_id);
CREATE INDEX ON ligne_commande (commande_id);
CREATE INDEX ON ligne_commande (article_id);
CREATE INDEX ON ligne_commande (variante_article_id);
CREATE INDEX ON historique_commande (commande_id);
CREATE INDEX ON adresse (utilisateur_id);
CREATE INDEX ON adresse (repere_lieu_id);
CREATE INDEX ON adresse (zone_id);
CREATE INDEX ON repere_lieu (zone_id);
CREATE INDEX ON tarif_livraison (zone_depart_id);
CREATE INDEX ON tarif_livraison (zone_arrivee_id);
CREATE INDEX ON livraison (adresse_id);
CREATE INDEX ON livraison (livreur_id);
CREATE INDEX ON historique_livraison (livraison_id);
CREATE INDEX ON offre_course (livraison_id);
CREATE INDEX ON offre_course (livreur_id);
CREATE INDEX ON document_livreur (livreur_id);
CREATE INDEX ON disponibilite_livreur (livreur_id);
CREATE INDEX ON position_gps (livreur_id);
CREATE INDEX ON preuve_livraison (livraison_id);
CREATE INDEX ON incident (livraison_id);
CREATE INDEX ON paiement (commande_id);
CREATE INDEX ON operation_portefeuille (portefeuille_id);
CREATE INDEX ON reversement (caisse_livreur_id);
CREATE INDEX ON commission (commande_id);
CREATE INDEX ON abonnement (offre_abonnement_id);
CREATE INDEX ON abonnement (utilisateur_id);
CREATE INDEX ON facture_abonnement (abonnement_id);
CREATE INDEX ON ecriture_comptable (paiement_id);
CREATE INDEX ON remboursement (paiement_id);
CREATE INDEX ON avis (utilisateur_id);
CREATE INDEX ON avis (commande_id);
CREATE INDEX ON litige (commande_id);
CREATE INDEX ON litige (utilisateur_id);
CREATE INDEX ON preuve_litige (litige_id);
CREATE INDEX ON liste_noire (utilisateur_id);
CREATE INDEX ON notification (utilisateur_id);
CREATE INDEX ON notification (modele_message_id);
CREATE INDEX ON ticket_support (utilisateur_id);
CREATE INDEX ON message_ticket (ticket_support_id);
CREATE INDEX ON message_ticket (utilisateur_id);
CREATE INDEX ON banniere (utilisateur_id);
CREATE INDEX ON page_information (utilisateur_id);
CREATE INDEX ON adresse USING GIST (position);
CREATE INDEX ON position_gps USING GIST (position);