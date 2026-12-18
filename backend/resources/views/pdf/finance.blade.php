<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Journal comptable</title>
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1a1a1a; }
  .header { border-bottom: 2px solid #e8590c; padding-bottom: 8px; margin-bottom: 12px; }
  .brand { font-size: 18px; font-weight: bold; color: #e8590c; }
  .muted { color: #666; font-size: 9px; }
  table { width: 100%; border-collapse: collapse; margin-top: 8px; }
  th { text-align: left; border-bottom: 1px solid #ddd; padding: 4px 2px; font-size: 9px; text-transform: uppercase; color: #666; }
  td { padding: 4px 2px; border-bottom: 1px solid #eee; }
  .num { text-align: right; white-space: nowrap; }
  .footer { margin-top: 20px; font-size: 9px; color: #666; text-align: center; }
</style>
</head>
<body>
  <div class="header">
    <div class="brand">Pléchap — Journal comptable</div>
    <div class="muted">Export du {{ now()->format('d/m/Y H:i') }} — {{ $ecritures->count() }} écritures</div>
  </div>

  <table>
    <thead>
      <tr><th>Date</th><th>Libellé</th><th>Sens</th><th class="num">Montant</th></tr>
    </thead>
    <tbody>
      @foreach($ecritures as $e)
      <tr>
        <td>{{ \Illuminate\Support\Carbon::parse($e->date_ecr)->format('d/m/Y') }}</td>
        <td>{{ $e->libelle }}</td>
        <td>{{ $e->sens }}</td>
        <td class="num">{{ number_format((float) $e->montant, 0, ',', ' ') }} {{ $e->devise ?? 'XOF' }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>

  <div class="footer">
    Document généré par Pléchap — {{ now()->format('d/m/Y H:i') }}
  </div>
</body>
</html>
