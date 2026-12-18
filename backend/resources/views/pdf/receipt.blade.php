<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Reçu {{ $commande->numero }}</title>
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1a1a1a; }
  .header { border-bottom: 2px solid #e8590c; padding-bottom: 8px; margin-bottom: 12px; }
  .brand { font-size: 20px; font-weight: bold; color: #e8590c; }
  .muted { color: #666; font-size: 10px; }
  table { width: 100%; border-collapse: collapse; margin-top: 8px; }
  th { text-align: left; border-bottom: 1px solid #ddd; padding: 4px 2px; font-size: 10px; text-transform: uppercase; color: #666; }
  td { padding: 5px 2px; border-bottom: 1px solid #eee; vertical-align: top; }
  .num { text-align: right; white-space: nowrap; }
  .totaux { margin-top: 12px; width: 45%; margin-left: auto; }
  .totaux td { border: none; padding: 3px 2px; }
  .totaux .grand { font-weight: bold; font-size: 14px; border-top: 1px solid #e8590c; }
  .footer { margin-top: 24px; font-size: 10px; color: #666; text-align: center; }
</style>
</head>
<body>
  <div class="header">
    <div class="brand">Pléchap</div>
    <div class="muted">Marché en ligne au Togo — Lomé et environs</div>
  </div>

  <table>
    <tr>
      <td style="width:50%">
        <strong>Reçu de commande</strong><br>
        N° {{ $commande->numero }}<br>
        Date : {{ \Illuminate\Support\Carbon::parse($commande->cree_le)->format('d/m/Y H:i') }}<br>
        Statut : {{ $commande->statut }}
      </td>
      <td style="width:50%" class="num">
        <strong>Boutique</strong><br>
        {{ $commande->boutique?->nom ?? '—' }}<br>
        {{ $commande->boutique?->adresse_retrait ?? '' }}<br>
        Mode de paiement : {{ $commande->mode_paiement }}
      </td>
    </tr>
    <tr><td colspan="2" class="muted" style="padding-top:6px">
      Client : {{ trim(($commande->utilisateur?->prenom ?? '').' '.($commande->utilisateur?->nom ?? '')) ?: '—' }}
      {{ $commande->utilisateur?->telephone ?? '' }}
      @if($commande->adresse)
        — Livraison : {{ $commande->adresse->quartier }}, {{ $commande->adresse->ville }}
        {{ $commande->adresse->repere ? '('.$commande->adresse->repere.')' : '' }}
      @endif
    </td></tr>
  </table>

  <table>
    <thead>
      <tr><th>Article</th><th class="num">Qté</th><th class="num">P.U.</th><th class="num">Total</th></tr>
    </thead>
    <tbody>
      @foreach($commande->lignes as $ligne)
      <tr>
        <td>
          {{ $ligne->article?->titre ?? 'Article' }}
          @if($ligne->variante) <span class="muted">({{ $ligne->variante->libelle }})</span> @endif
        </td>
        <td class="num">{{ $ligne->quantite }}</td>
        <td class="num">{{ number_format((float) $ligne->prix_unitaire, 0, ',', ' ') }} FCFA</td>
        <td class="num">{{ number_format((float) $ligne->prix_unitaire * $ligne->quantite, 0, ',', ' ') }} FCFA</td>
      </tr>
      @endforeach
    </tbody>
  </table>

  <table class="totaux">
    <tr><td>Sous-total</td><td class="num">{{ number_format((float) $commande->total, 0, ',', ' ') }} FCFA</td></tr>
    <tr><td>Frais de livraison</td><td class="num">{{ number_format((float) $commande->frais_livraison, 0, ',', ' ') }} FCFA</td></tr>
    @if((int) $commande->montant_acompte > 0)
    <tr><td>Acompte versé</td><td class="num">-{{ number_format((float) $commande->montant_acompte, 0, ',', ' ') }} FCFA</td></tr>
    @endif
    <tr class="grand"><td>Total</td><td class="num">{{ number_format($montantTotal, 0, ',', ' ') }} FCFA</td></tr>
  </table>

  <div class="footer">
    Document généré par Pléchap — {{ now()->format('d/m/Y H:i') }}<br>
    Conservez ce reçu pour tout litige ou retour.
  </div>
</body>
</html>
