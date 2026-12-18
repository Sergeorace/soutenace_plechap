<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Suivi livraison {{ $numero }} — Pléchap</title>
<style>
  * { box-sizing: border-box; margin: 0; }
  body { font-family: system-ui, sans-serif; background: #FFF4ED; color: #1F2937; min-height: 100vh; }
  .wrap { max-width: 480px; margin: 0 auto; padding: 24px 16px 48px; }
  .brand { color: #E8590C; font-weight: 800; font-size: 22px; margin-bottom: 16px; }
  .card { background: #fff; border-radius: 16px; padding: 20px; box-shadow: 0 2px 12px rgba(0,0,0,.06); margin-bottom: 16px; }
  h1 { font-size: 18px; margin-bottom: 4px; }
  .sub { color: #6B7280; font-size: 13px; margin-bottom: 16px; }
  .statut { display: inline-block; background: #E8590C; color: #fff; padding: 6px 14px; border-radius: 999px; font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .4px; }
  .row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #F3F4F6; font-size: 14px; }
  .row:last-child { border-bottom: none; }
  .lbl { color: #6B7280; }
  .eta { font-size: 28px; font-weight: 800; color: #E8590C; }
  .timeline { list-style: none; padding: 0; }
  .timeline li { padding: 8px 0 8px 24px; position: relative; font-size: 14px; border-left: 2px solid #E9D5CB; margin-left: 8px; }
  .timeline li::before { content: ''; position: absolute; left: -6px; top: 12px; width: 10px; height: 10px; border-radius: 50%; background: #E8590C; }
  .timeline li span { color: #9CA3AF; font-size: 12px; display: block; }
  .err { color: #B91C1C; }
</style>
</head>
<body>
<div class="wrap">
  <div class="brand">🛵 Pléchap</div>
  <div class="card" id="app">Chargement du suivi…</div>
</div>
<script>
(function () {
  var numero = @json($numero);
  var api = '/api/v1/tracking/' + encodeURIComponent(numero);
  var app = document.getElementById('app');
  var STATUTS = {
    cree: 'Créée', en_attente_livreur: 'En attente d\u2019un livreur',
    assignee: 'Livreur assigné', acceptee: 'Mission acceptée',
    en_route_retrait: 'En route vers le retrait', colis_recupere: 'Colis récupéré',
    en_cours_livraison: 'En cours de livraison', arrive_destination: 'Arrivé à destination',
    livree: 'Livrée ✓', cloturee: 'Clôturée', echec_livraison: 'Échec de livraison',
    reprogrammee: 'Reprogrammée', retournee: 'Retournée', annulee: 'Annulée', en_litige: 'Litige'
  };
  function esc(s) { var d = document.createElement('div'); d.textContent = s == null ? '' : String(s); return d.innerHTML; }
  function fmt(d) { try { return new Date(d).toLocaleString('fr-FR', { timeZone: 'Africa/Lome' }); } catch (e) { return d; } }
  function render(d) {
    var h = '<h1>Livraison ' + esc(d.numero_suivi) + '</h1><div class="sub">' + esc(d.destination_quartier || '') + '</div>'
      + '<span class="statut">' + esc(STATUTS[d.statut] || d.statut) + '</span>';
    h += '<div style="margin-top:16px">';
    if (d.eta) {
      h += '<div class="row"><span class="lbl">Temps estimé</span><span class="eta">~' + d.eta.eta_minutes + ' min</span></div>';
      h += '<div class="row"><span class="lbl">Distance</span><span>' + Math.round(d.eta.distance_metres / 100) / 10 + ' km</span></div>';
    }
    if (d.position) {
      h += '<div class="row"><span class="lbl">Position livreur</span><span>' + d.position.latitude.toFixed(4) + ', ' + d.position.longitude.toFixed(4) + '</span></div>';
    }
    if (d.livreur) h += '<div class="row"><span class="lbl">Livreur</span><span>' + esc(d.livreur.nom || '') + (d.livreur.vehicule ? ' · ' + esc(d.livreur.vehicule) : '') + '</span></div>';
    if (d.retrait) h += '<div class="row"><span class="lbl">Retrait</span><span>' + esc(d.retrait.nom || '') + (d.retrait.adresse ? ' · ' + esc(d.retrait.adresse) : '') + '</span></div>';
    h += '</div>';
    if (d.historique && d.historique.length) {
      h += '<h1 style="margin-top:16px;font-size:15px">Historique</h1><ul class="timeline">';
      d.historique.slice().reverse().forEach(function (e) {
        h += '<li>' + esc(STATUTS[e.statut] || e.statut) + '<span>' + esc(fmt(e.date)) + '</span></li>';
      });
      h += '</ul>';
    }
    app.innerHTML = h;
  }
  function tick() {
    fetch(api, { headers: { 'Accept': 'application/json' } })
      .then(function (r) { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
      .then(render)
      .catch(function () { app.innerHTML = '<div class="err">Suivi indisponible pour le moment.</div>'; });
  }
  tick();
  setInterval(tick, 15000); // repli polling (Reverb temps réel côté app)
})();
</script>
</body>
</html>
