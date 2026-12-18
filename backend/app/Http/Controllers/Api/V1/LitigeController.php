<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Commande;
use App\Models\JournalAudit;
use App\Models\Litige;
use App\Models\Livraison;
use App\Models\PreuveLitige;
use App\Models\Utilisateur;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Litiges client/boutique et résolution admin (module INC). */
class LitigeController extends Controller
{
    /** Déclare un litige sur une commande ou une livraison. */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'commande_id' => ['nullable', 'uuid', 'required_without:livraison_id'],
            'livraison_id' => ['nullable', 'uuid', 'required_without:commande_id'],
            'motif' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        // Vérifie que le demandeur est partie à la commande/livraison.
        $this->authorizePartie($request, $data);

        $litige = Litige::query()->create([
            'motif' => $data['motif'],
            'description' => $data['description'] ?? null,
            'statut' => 'ouvert',
            'commande_id' => $data['commande_id'] ?? null,
            'livraison_id' => $data['livraison_id'] ?? null,
            'utilisateur_id' => $request->user()->id,
        ]);

        return response()->json(['litige' => $this->payload($litige)], 201);
    }

    /** Litiges de l'utilisateur connecté. */
    public function mine(Request $request): JsonResponse
    {
        $litiges = Litige::query()->where('utilisateur_id', $request->user()->id)
            ->orderByDesc('cree_le')->paginate(20);

        return response()->json([
            'litiges' => $litiges->getCollection()->map(fn ($l) => $this->payload($l)),
            'meta' => ['total' => $litiges->total()],
        ]);
    }

    /** Détail d'un litige (parties + admin) avec ses preuves — RF-INC-07. */
    public function show(Request $request, string $id): JsonResponse
    {
        $litige = Litige::query()->with(['preuves.auteur:id,nom', 'commande:id,numero', 'livraison:id,numero_suivi'])->findOrFail($id);
        $this->authorizePartieLitige($request, $litige);

        return response()->json(['litige' => $this->payload($litige, detail: true)]);
    }

    /** Ajoute une preuve (image) à un litige — RF-INC-06. */
    public function addPreuve(Request $request, string $id): JsonResponse
    {
        $litige = Litige::query()->findOrFail($id);
        $this->authorizePartieLitige($request, $litige);

        $data = $request->validate([
            'fichier' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'legende' => ['nullable', 'string', 'max:255'],
        ]);

        $ext = $data['fichier']->getClientOriginalExtension() ?: 'jpg';
        $path = "litiges/{$litige->id}/".Str::uuid().".{$ext}";
        Storage::disk('s3')->put($path, file_get_contents($data['fichier']->getRealPath()), 'public');

        $preuve = PreuveLitige::query()->create([
            'litige_id' => $litige->id,
            'fichier_url' => Storage::disk('s3')->url($path),
            'legende' => $data['legende'] ?? null,
            'auteur_id' => $request->user()->id,
        ]);

        return response()->json(['preuve' => [
            'id' => $preuve->id,
            'fichier_url' => $preuve->fichier_url,
            'legende' => $preuve->legende,
        ]], 201);
    }

    /** File admin des litiges. */
    public function adminIndex(Request $request): JsonResponse
    {
        $litiges = Litige::query()
            ->when($request->query('statut'), fn ($q, $s) => $q->where('statut', $s))
            ->with(['utilisateur:id,nom,telephone', 'commande:id,numero'])
            ->orderBy('cree_le')->paginate(30);

        return response()->json([
            'litiges' => $litiges->getCollection()->map(fn ($l) => $this->payload($l)),
            'meta' => ['total' => $litiges->total()],
        ]);
    }

    /** Résolution admin : resolu / rejete / clos. */
    public function resolve(Request $request, string $id): JsonResponse
    {
        $litige = Litige::query()->findOrFail($id);
        $data = $request->validate([
            'decision' => ['required', 'in:resolu,rejete,clos,en_cours,en_attente_preuves'],
            'commentaire' => ['nullable', 'string', 'max:500'],
        ]);

        $litige->statut = $data['decision'];
        $litige->decision = $data['commentaire'] ?? $data['decision'];
        $litige->traite_par_id = $request->user()->id;
        if (in_array($data['decision'], ['resolu', 'rejete', 'clos'], true)) {
            $litige->resolu_le = now();
        }
        $litige->save();

        JournalAudit::query()->create([
            'action' => 'litige.'.$data['decision'],
            'cible' => 'litige',
            'cible_id' => $litige->id,
            'details' => json_encode(['commentaire' => $data['commentaire'] ?? null]),
            'date_action' => now(),
            'utilisateur_id' => $request->user()->id,
        ]);

        return response()->json(['litige' => $this->payload($litige)]);
    }

    private function authorizePartie(Request $request, array $data): void
    {
        $user = $request->user();
        if ($user->hasRole('administrateur') || $user->hasRole('gestionnaire')) {
            return;
        }
        $ok = false;
        if (! empty($data['commande_id'])) {
            $c = Commande::query()->find($data['commande_id']);
            $ok = $c && $this->estPartieCommande($c, $user);
        }
        if (! $ok && ! empty($data['livraison_id'])) {
            $livraison = Livraison::query()->find($data['livraison_id']);
            $ok = $livraison && $livraison->commande && $this->estPartieCommande($livraison->commande, $user);
        }
        abort_unless($ok, 403, 'Vous n\'êtes pas partie à cette commande.');
    }

    /** Seules les parties au litige (ou l'admin) peuvent voir / preuves. */
    private function authorizePartieLitige(Request $request, Litige $litige): void
    {
        $user = $request->user();
        if ($user->hasRole('administrateur') || $user->hasRole('gestionnaire')) {
            return;
        }
        $ok = $litige->utilisateur_id === $user->id;
        if (! $ok && $litige->commande) {
            $ok = $this->estPartieCommande($litige->commande, $user);
        }
        if (! $ok && $litige->livraison?->commande) {
            $ok = $this->estPartieCommande($litige->livraison->commande, $user);
        }
        abort_unless($ok, 403, 'Vous n\'êtes pas partie à ce litige.');
    }

    private function estPartieCommande(Commande $c, Utilisateur $user): bool
    {
        return $c->utilisateur_id === $user->id
            || $c->boutique?->utilisateur_id === $user->id
            || $c->boutique?->employes()->where('utilisateur_id', $user->id)->where('actif', true)->exists();
    }

    /** @return array<string, mixed> */
    private function payload(Litige $l, bool $detail = false): array
    {
        $p = [
            'id' => $l->id,
            'motif' => $l->motif,
            'description' => $l->description,
            'statut' => $l->statut,
            'decision' => $l->decision,
            'commande_id' => $l->commande_id,
            'commande_numero' => $l->commande?->numero,
            'livraison_id' => $l->livraison_id,
            'utilisateur' => $l->utilisateur ? ['nom' => $l->utilisateur->nom, 'telephone' => $l->utilisateur->telephone] : null,
            'cree_le' => $l->cree_le,
            'resolu_le' => $l->resolu_le,
        ];
        if ($detail) {
            $p['preuves'] = $l->preuves->map(fn ($pr) => [
                'id' => $pr->id,
                'fichier_url' => $pr->fichier_url,
                'legende' => $pr->legende,
                'auteur' => $pr->auteur?->nom,
            ]);
            $p['livraison_numero'] = $l->livraison?->numero_suivi;
        }

        return $p;
    }
}
