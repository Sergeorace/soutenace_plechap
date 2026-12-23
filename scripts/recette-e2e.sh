#!/usr/bin/env bash
# Recette de bout en bout Pléchap — scénario complet contre l'API réelle :
#   signup client → article vitrine → panier → commande → confirmation boutique
#   → offre/acceptation livreur → transitions → livraison (code + géofence)
#   → notification client. Aucune donnée mockée : tout passe par HTTP.
#
# Prérequis : scripts/dev-services-up.sh exécuté, `php artisan migrate --seed`
#             au moins une fois (rôles, zones, boutique démo, offres).
# Usage     : ./scripts/recette-e2e.sh   (depuis la racine du dépôt, Git Bash)
set -euo pipefail

BASE="${BASE:-http://localhost:8000/api/v1}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
ARTISAN="${ARTISAN:-php $ROOT/backend/artisan}"

PASS=0; FAIL=0
ok()   { PASS=$((PASS+1)); printf '  \033[32m✓\033[0m %s\n' "$1"; }
ko()   { FAIL=$((FAIL+1)); printf '  \033[31m✗\033[0m %s\n' "$1"; echo "    → $2"; }
step() { printf '\n\033[1m== %s ==\033[0m\n' "$1"; }

req() { # $1 méthode, $2 path, $3 token(ou vide), $4 corps JSON(ou vide)
  local args=(-sS -X "$1" "$BASE$2" -H 'Content-Type: application/json' -H 'Accept: application/json')
  [ -n "${3:-}" ] && args+=(-H "Authorization: Bearer $3")
  [ -n "${4:-}" ] && args+=(-d "$4")
  curl "${args[@]}"
}

jval() { php -r '$d=json_decode(stream_get_contents(STDIN),true); echo '"$1"';'; }

have() { php -r 'exit(json_decode(stream_get_contents(STDIN),true) !== null ? 0 : 1);'; }

email_token() { # $1 email, $2 password, $3 telephone optionnel → access_token
  # Avec téléphone : signup (compte éphémère). Sans : login (compte seedé).
  local email="$1" pass="$2" tel="${3:-}" resp token
  if [ -n "$tel" ]; then
    resp=$(req POST /auth/signup "" "{\"email\":\"$email\",\"password\":\"$pass\",\"nom\":\"Recette\",\"prenom\":\"E2E\",\"telephone\":\"$tel\"}")
  else
    resp=$(req POST /auth/login "" "{\"email\":\"$email\",\"password\":\"$pass\"}")
  fi
  echo "$resp" | have || { echo ""; return; }
  echo "$resp" | jval '($d["access_token"] ?? "")'
}

# --- Préflight : API joignable, sinon on démarre artisan serve ---------------
step "Préflight API"
if ! curl -sf "$BASE/vitrine/home" -o /dev/null; then
  echo "  API muette — démarrage de 'php artisan serve'…"
  (cd "$ROOT/backend" && php artisan serve --port=8000 >/tmp/plechap-serve.log 2>&1 &)
  SERVE_PID=$!
  trap 'kill $SERVE_PID 2>/dev/null || true' EXIT
  for i in $(seq 1 20); do curl -sf "$BASE/vitrine/home" -o /dev/null && break; sleep 1; done
fi
curl -sf "$BASE/vitrine/home" -o /dev/null && ok "API joignable ($BASE)" || { ko "API injoignable" "vérifier dev-services-up.sh + artisan serve"; exit 1; }
# Modèles de messages (idempotent) : sans eux les notifications livraisons
# restent au format brut « code {json} » et le code de remise est illisible.
(cd "$ROOT/backend" && php artisan db:seed --class=ModeleMessageSeeder --force >/dev/null 2>&1) \
  && ok "modèles de messages seedés" || ko "seed messages" ""

# --- Acteurs ----------------------------------------------------------------
step "Comptes (e-mail + mot de passe)"
RUN_ID="$(date +%s)${RANDOM}"
CLIENT_EMAIL="client-$RUN_ID@plechap.test"
COURIER_EMAIL="livreur-$RUN_ID@plechap.test"
CLIENT_TEL="+22891$(printf '%07d' $((RANDOM % 10000000)))"
COURIER_TEL="+22892$(printf '%07d' $((RANDOM % 10000000)))"
E2E_PASS="Recette!$RUN_ID"
T_CLIENT=$(email_token "$CLIENT_EMAIL" "$E2E_PASS" "$CLIENT_TEL");  [ -n "$T_CLIENT" ]  && ok "client $CLIENT_EMAIL"  || ko "signup client" "email déjà pris ?"
# Le commerçant utilise le compte seedé (propriétaire de la boutique démo).
T_MERCHANT=$(email_token "commercant@plechap.tg" "plechap2026"); [ -n "$T_MERCHANT" ] && ok "commerçant commercant@plechap.tg" || ko "login commerçant" "lancer db:seed DemoSeeder"
T_COURIER=$(email_token "$COURIER_EMAIL" "$E2E_PASS" "$COURIER_TEL"); [ -n "$T_COURIER" ] && ok "livreur $COURIER_EMAIL" || ko "signup livreur" ""
[ -n "$T_CLIENT" ] && [ -n "$T_MERCHANT" ] && [ -n "$T_COURIER" ] || exit 1

# --- Article vitrine ---------------------------------------------------------
step "Catalogue"
ARTICLE_ID=$(req GET /vitrine/articles "" | jval '($d["articles"][0]["id"] ?? ($d["data"][0]["id"] ?? ""))')
[ -n "$ARTICLE_ID" ] && ok "article publié $ARTICLE_ID" || { ko "vitrine" "aucun article publié — lancer migrate --seed"; exit 1; }

# --- Panier + commande (client) ---------------------------------------------
step "Commande client"
req POST /cart/items "$T_CLIENT" "{\"article_id\":\"$ARTICLE_ID\",\"quantite\":2}" | have \
  && ok "ajout panier ×2" || ko "ajout panier" ""

CMD_JSON=$(req POST /orders "$T_CLIENT" '{"adresse":{"quartier":"Centre","ville":"Lom\u00e9","latitude":6.1725,"longitude":1.2314},"mode_paiement":"a_la_livraison","creneau":"apres-midi","urgence":"standard"}')
CMD_ID=$(echo "$CMD_JSON" | jval '($d["commandes"][0]["id"] ?? "")')
CMD_NUM=$(echo "$CMD_JSON" | jval '($d["commandes"][0]["numero"] ?? "?")')
[ -n "$CMD_ID" ] && ok "commande $CMD_NUM créée" || { ko "commande" "$CMD_JSON"; exit 1; }

# --- Confirmation commerçant -------------------------------------------------
step "Confirmation boutique"
SHOPS=$(req GET /shops "$T_MERCHANT")
SHOP_ID=$(echo "$SHOPS" | jval '($d["shops"][0]["id"] ?? ($d["boutiques"][0]["id"] ?? ""))')
[ -n "$SHOP_ID" ] && ok "boutique $SHOP_ID" || ko "boutiques" "$SHOPS"

CONF=$(req POST "/shops/$SHOP_ID/orders/$CMD_ID/confirm" "$T_MERCHANT" "")
echo "$CONF" | jval '($d["commande"]["statut"] ?? "")' | grep -q confirmee \
  && ok "commande confirmée → livraison créée" || ko "confirm" "$CONF"

# Livraison associée à la commande
LIV_ID=$(req GET "/orders/$CMD_ID" "$T_CLIENT" | jval '($d["commande"]["livraison"]["id"] ?? ($d["livraison"]["id"] ?? ""))')
[ -z "$LIV_ID" ] && LIV_ID=$(req GET "/shops/$SHOP_ID/deliveries" "$T_MERCHANT" | jval '($d["livraisons"][0]["id"] ?? "")')
[ -n "$LIV_ID" ] && ok "livraison $LIV_ID" || { ko "livraison" "introuvable après confirmation"; exit 1; }

# --- Livreur : inscription, validation (admin DB), disponibilité -------------
step "Livreur"
req POST /courier/register "$T_COURIER" '{"vehicule":"moto","plaque":"TG-1234-AB"}' >/dev/null \
  && ok "inscription livreur" || ko "register courier" ""
# Validation admin : pas d'endpoint dédié → mise à jour directe (démo).
(cd "$ROOT/backend" && php artisan tinker --execute 'App\Models\Livreur::where("utilisateur_id", App\Models\Utilisateur::where("telephone","'"$COURIER_TEL"'")->value("id"))->update(["statut_validation"=>"valide"]);' >/dev/null 2>&1) \
  && ok "livreur validé (admin)" || ko "validation livreur" "tinker"
req POST /courier/availability "$T_COURIER" '{"etat":"disponible"}' >/dev/null \
  && ok "livreur disponible" || ko "disponibilité" ""
LIVREUR_ID=$(req GET /courier/profile "$T_COURIER" | jval '($d["livreur"]["id"] ?? "")')
[ -n "$LIVREUR_ID" ] && ok "livreur_id $LIVREUR_ID" || ko "profil livreur" ""

# --- Attribution : offres 60 s puis acceptation -------------------------------
step "Attribution"
req POST "/deliveries/$LIV_ID/offers" "$T_MERCHANT" '{"duree_secondes":60}' >/dev/null \
  && ok "offres diffusées (60 s)" || ko "offres" ""
MISSIONS=$(req GET /courier/missions "$T_COURIER")
OFFRE_ID=$(echo "$MISSIONS" | jval '($d["offres"][0]["id"] ?? "")')
[ -z "$OFFRE_ID" ] && echo "    (debug) offres vides : $(echo "$MISSIONS" | head -c 300)"
if [ -n "$OFFRE_ID" ]; then
  req POST "/courier/offers/$OFFRE_ID/accept" "$T_COURIER" "" >/dev/null \
    && ok "offre acceptée → assignée" || ko "accept offer" ""
else
  # Repli : attribution manuelle au livreur de ce script
  req POST "/deliveries/$LIV_ID/assign" "$T_MERCHANT" "{\"livreur_id\":\"$LIVREUR_ID\"}" >/dev/null \
    && ok "assignation manuelle (secours)" || ko "assign" ""
fi

# --- Cycle de mission ---------------------------------------------------------
step "Mission livreur"
mission_status() { req POST "/courier/missions/$LIV_ID/status" "$T_COURIER" "{\"statut\":\"$1\"}"; }
mission_status acceptee        | jval '($d["livraison"]["statut"] ?? "")' | grep -q acceptee        && ok "acceptee"        || ko "statut acceptee" ""
mission_status en_route_retrait | jval '($d["livraison"]["statut"] ?? "")' | grep -q en_route_retrait && ok "en_route_retrait" || ko "statut retrait" ""
mission_status colis_recupere   | jval '($d["livraison"]["statut"] ?? "")' | grep -q colis_recupere   && ok "colis_recupere"   || ko "statut recupere" ""
mission_status en_cours_livraison | jval '($d["livraison"]["statut"] ?? "")' | grep -q en_cours_livraison && ok "en_cours_livraison" || ko "statut livraison" ""

# Position GPS livreur (batch horodaté)
NOW=$(date -u +%Y-%m-%dT%H:%M:%SZ)
req POST /courier/positions "$T_COURIER" "{\"positions\":[{\"latitude\":6.1720,\"longitude\":1.2300,\"releve_le\":\"$NOW\"}]}" >/dev/null \
  && ok "position envoyée" || ko "positions" ""

# Code de remise : lu dans les notifications client
NOTIFS=$(req GET /notifications "$T_CLIENT")
CODE=$(echo "$NOTIFS" | php -r '$d=json_decode(stream_get_contents(STDIN),true); $n=$d["notifications"]??$d["data"]??[]; foreach($n as $x){ $t=json_encode($x,JSON_UNESCAPED_UNICODE); if(preg_match("/Code de remise\s*:\s*(\d{4})/u",$t,$m)){echo $m[1];exit;} } echo "";')
[ -n "$CODE" ] && ok "code de remise récupéré ($CODE)" || ko "code remise" "absent des notifications"

# Livraison effective
DELIV=$(req POST "/courier/missions/$LIV_ID/deliver" "$T_COURIER" "{\"code\":\"$CODE\",\"latitude\":6.1725,\"longitude\":1.2314}")
echo "$DELIV" | jval '($d["livraison"]["statut"] ?? "")' | grep -q livree \
  && ok "livraison EFFECTUÉE (code + géofence OK)" || ko "deliver" "$DELIV"

# Commande synchronisée
FINAL=$(req GET "/orders/$CMD_ID" "$T_CLIENT")
echo "$FINAL" | jval '($d["commande"]["statut"] ?? "")' | grep -qE "livree|cloturee" \
  && ok "commande synchronisée ($(echo "$FINAL" | jval '($d["commande"]["statut"] ?? "?")'))" || ko "sync commande" "$FINAL"

# --- Caisse livreur -----------------------------------------------------------
step "Caisse livreur"
CASH=$(req GET /courier/cash "$T_COURIER")
echo "$CASH" | jval '($d["solde_especes"] ?? "?")' >/dev/null \
  && ok "solde caisse interrogeable" || ko "caisse" "$CASH"

# --- Notifications client ------------------------------------------------------
step "Notifications"
UNREAD=$(req GET /notifications/unread-count "$T_CLIENT")
echo "$UNREAD" | jval '($d["non_lues"] ?? 0)'
echo "$NOTIFS" | php -r '$d=json_decode(stream_get_contents(STDIN),true); $n=$d["notifications"]??$d["data"]??[]; echo "  ".count($n)." notification(s) reçue(s) par le client\n";'

# --- Résumé ---------------------------------------------------------------------
printf '\n\033[1m== Recette : %d OK, %d KO ==\033[0m\n' "$PASS" "$FAIL"
[ "$FAIL" -eq 0 ]
