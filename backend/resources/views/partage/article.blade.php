<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $article->titre }} — Pléchap</title>
<meta name="description" content="{{ \Illuminate\Support\Str::limit($article->description ?? $article->titre, 160) }}">
<meta property="og:type" content="product">
<meta property="og:title" content="{{ $article->titre }} — Pléchap">
<meta property="og:description" content="{{ number_format($article->prix, 0, ',', ' ') }} {{ $article->devise }} — {{ $article->boutique?->nom }}">
<meta property="og:site_name" content="Pléchap">
@if($article->photos->first())
<meta property="og:image" content="{{ $article->photos->first()->url }}">
@endif
<meta name="twitter:card" content="summary_large_image">
<style>
body{font-family:system-ui,sans-serif;max-width:480px;margin:2rem auto;padding:0 1rem;color:#1f2937}
img{max-width:100%;border-radius:12px}
.prix{font-size:1.6rem;font-weight:700;color:#ea580c}
.boutique{color:#6b7280;font-size:.9rem}
a.btn{display:inline-block;margin-top:1rem;background:#ea580c;color:#fff;padding:.7rem 1.4rem;border-radius:10px;text-decoration:none;font-weight:600}
</style>
</head>
<body>
@if($article->photos->first())
<img src="{{ $article->photos->first()->url }}" alt="{{ $article->titre }}">
@endif
<h1>{{ $article->titre }}</h1>
<p class="prix">{{ number_format($article->prix, 0, ',', ' ') }} {{ $article->devise }}</p>
@if($article->boutique)
<p class="boutique">chez {{ $article->boutique->nom }}</p>
@endif
@if($article->description)
<p>{{ $article->description }}</p>
@endif
<a class="btn" href="{{ config('app.frontend_url', 'https://plechap.app') }}/articles/{{ $article->id }}">Voir sur Pléchap</a>
</body>
</html>
