<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $boutique->nom }} — Pléchap</title>
<meta name="description" content="{{ \Illuminate\Support\Str::limit($boutique->description ?? 'Boutique sur Pléchap', 160) }}">
<meta property="og:type" content="website">
<meta property="og:title" content="{{ $boutique->nom }} — Pléchap">
<meta property="og:description" content="{{ \Illuminate\Support\Str::limit($boutique->description ?? 'Découvrez cette boutique sur Pléchap.', 160) }}">
<meta property="og:site_name" content="Pléchap">
@if($boutique->logo_url)
<meta property="og:image" content="{{ $boutique->logo_url }}">
@endif
<meta name="twitter:card" content="summary">
<style>
body{font-family:system-ui,sans-serif;max-width:480px;margin:2rem auto;padding:0 1rem;color:#1f2937}
img{max-width:160px;border-radius:12px}
.badge{display:inline-block;background:#dcfce7;color:#166534;font-size:.75rem;padding:.2rem .6rem;border-radius:999px;font-weight:600}
a.btn{display:inline-block;margin-top:1rem;background:#ea580c;color:#fff;padding:.7rem 1.4rem;border-radius:10px;text-decoration:none;font-weight:600}
</style>
</head>
<body>
@if($boutique->logo_url)
<img src="{{ $boutique->logo_url }}" alt="{{ $boutique->nom }}">
@endif
<h1>{{ $boutique->nom }} @if($boutique->statut === 'active')<span class="badge">Vérifiée</span>@endif</h1>
@if($boutique->description)
<p>{{ $boutique->description }}</p>
@endif
@if($boutique->adresse_retrait)
<p>📍 {{ $boutique->adresse_retrait }}</p>
@endif
<a class="btn" href="{{ config('app.frontend_url', 'https://plechap.app') }}/boutiques/{{ $boutique->slug }}">Voir la boutique</a>
</body>
</html>
