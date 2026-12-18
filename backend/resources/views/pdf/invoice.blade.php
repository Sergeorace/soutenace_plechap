<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Facture {{ $facture->numero }}</title>
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1a1a1a; }
  .header { border-bottom: 2px solid #e8590c; padding-bottom: 8px; margin-bottom: 12px; }
  .brand { font-size: 20px; font-weight: bold; color: #e8590c; }
  .muted { color: #666; font-size: 10px; }
  table { width: 100%; border-collapse: collapse; margin-top: 8px; }
  td { padding: 5px 2px; border-bottom: 1px solid #eee; }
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
    <div class="muted">Facture d'abonnement — {{ $abonnement?->offre?->libelle ?? 'Offre' }}</div>
  </div>

  <table>
    <tr>
      <td style="width:50%">
        <strong>Facture N° {{ $facture->numero }}</strong><br>
        Émise le : {{ \Illuminate\Support\Carbon::parse($facture->emise_le)->format('d/m/Y') }}<br>
        Statut : {{ $facture->statut }}
        @if($facture->payee_le) — Payée le {{ \Illuminate\Support\Carbon::parse($facture->payee_le)->format('d/m/Y') }} @endif
      </td>
      <td style="width:50%" class="num">
        <strong>Abonné</strong><br>
        {{ $abonnement?->utilisateur?->nom ?? '—' }}<br>
        {{ $abonnement?->utilisateur?->telephone ?? '' }}
      </td>
    </tr>
  </table>

  <table>
    <thead>
      <tr><th>Désignation</th><th class="num">Montant</th></tr>
    </thead>
    <tbody>
      <tr>
        <td>Abonnement {{ $abonnement?->offre?->libelle ?? '' }} — période mensuelle</td>
        <td class="num">{{ number_format((float) $facture->montant, 0, ',', ' ') }} {{ $facture->devise }}</td>
      </tr>
    </tbody>
  </table>

  <table class="totaux">
    <tr class="grand"><td>Total</td><td class="num">{{ number_format((float) $facture->montant, 0, ',', ' ') }} {{ $facture->devise }}</td></tr>
  </table>

  <div class="footer">
    Document généré par Pléchap — {{ now()->format('d/m/Y H:i') }}
  </div>
</body>
</html>
