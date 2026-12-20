<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Abonnement;
use App\Models\Adresse;
use App\Models\Article;
use App\Models\Avis;
use App\Models\Boutique;
use App\Models\CodePromo;
use App\Models\Commande;
use App\Models\JournalAudit;
use App\Models\LignePanier;
use App\Models\Livraison;
use App\Models\Livreur;
use App\Models\MessageLivraison;
use App\Models\OffreAbonnement;
use App\Models\OperationPortefeuille;
use App\Models\Panier;
use App\Models\Portefeuille;
use App\Models\Promotion;
use App\Models\Utilisateur;
use App\Models\Zone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Endpoints complémentaires du cahier des charges (phases 20-22) :
 * codes promo, acompte, crédits, réponse avis, étiquette/identité livreur,
 * SOS, chat livraison, adresse depuis partage, simulateur abonnement,
 * source de prélèvement, codes promo admin, import articles CSV.
 */
class ExtrasController extends Controller
{
    // ---------- Codes promo & panier (RF-CMD-11, RF-ART-08) ----------

    /** POST /cart/promo — valide un code promo et estime la remise. */
    public function cartPromo(Request $request): JsonResponse
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:40']]);

        $promo = $this->codePromoValide($data['code']);
        if (! $promo) {
            return response()->json(['valide' => false, 'message' => 'Code invalide ou expiré.'], 422);
        }

        $panier = $this->panierDu($request);
        $total = (int) LignePanier::query()
            ->join('article', 'article.id', '=', 'ligne_panier.article_id')
            ->where('ligne_panier.panier_id', $panier->id)
            ->sum(DB::raw('ligne_panier.quantite * article.prix'));
        $remise = $promo->type === 'pourcentage'
            ? (int) round($total * ((float) $promo->valeur / 100))
            : min((int) $promo->valeur, $total);
        // type 'montant_fixe' = remise forfaitaire

        return response()->json([
            'valide' => true,
            'code' => ['id' => $promo->id, 'code' => $promo->code, 'type' => $promo->type, 'valeur' => $promo->valeur],
            'total' => $total,
            'remise' => $remise,
            'total_apres_remise' => max(0, $total - $remise),
        ]);
    }

    /** POST /orders/{id}/acompte — enregistre un acompte sur la commande (RF-PAI-11). */
    public function acompte(Request $request, string $id): JsonResponse
    {
        $commande = Commande::query()->findOrFail($id);
        abort_unless($this->estPartieCommande($request, $commande), 403);

        $data = $request->validate([
            'montant' => ['required', 'numeric', 'min:1'],
            'methode' => ['nullable', 'string', 'max:40'],
        ]);

        $commande->montant_acompte = ($commande->montant_acompte ?? 0) + $data['montant'];
        $commande->save();

        return response()->json(['commande' => ['id' => $commande->id, 'montant_acompte' => $commande->montant_acompte]]);
    }

    /** GET /wallet/credits — avoirs disponibles (RF-PAI-11). */
    public function credits(Request $request): JsonResponse
    {
        $user = $request->user();
        $portefeuilles = Portefeuille::query()->where('utilisateur_id', $user->id)->get();
        $credits = OperationPortefeuille::query()
            ->whereIn('portefeuille_id', $portefeuilles->pluck('id'))
            ->where('type', 'credit')
            ->selectRaw('portefeuille_id, sum(montant) as total')
            ->groupBy('portefeuille_id')->get();

        return response()->json([
            'avoirs' => $portefeuilles->map(fn ($p) => [
                'portefeuille_id' => $p->id,
                'type' => $p->type,
                'solde' => $p->solde,
                'devise' => $p->devise,
                'avoirs' => (int) ($credits->firstWhere('portefeuille_id', $p->id)?->total ?? 0),
            ])->values(),
        ]);
    }

    // ---------- Avis : réponse boutique (RF-EVA-05) ----------

    /** POST /avis/{id}/reply — réponse du commerçant ou admin à un avis. */
    public function avisReply(Request $request, string $id): JsonResponse
    {
        $avis = Avis::query()->findOrFail($id);
        $data = $request->validate(['reponse' => ['required', 'string', 'min:2', 'max:1000']]);

        $autorise = $request->user()->hasRole('administrateur')
            || $this->estProprietaireCible($request->user(), $avis);
        abort_unless($autorise, 403, 'Seul le commerçant concerné ou un admin peut répondre.');

        $avis->reponse = $data['reponse'];
        $avis->repondu_le = now();
        $avis->save();

        return response()->json(['avis' => ['id' => $avis->id, 'reponse' => $avis->reponse]]);
    }

    // ---------- Livraisons : étiquette, livreur, SOS, chat (RF-LIV-02, RF-SUI-07, RF-LVR-11, RF-COM-07) ----------

    /** GET /deliveries/{id}/label — données de l'étiquette colis (RF-LIV-02). */
    public function label(Request $request, string $id): JsonResponse
    {
        $liv = $this->livraisonPartagee($request, $id);

        return response()->json([
            'numero_suivi' => $liv->numero_suivi,
            'qr_code' => $liv->qr_code,
            'statut' => $liv->statut,
            'destinataire' => $liv->destinataire_nom,
            'telephone' => $liv->destinataire_telephone,
            'boutique' => $liv->commande?->boutique?->nom,
            'montant_encaisse' => $liv->montant_encaisse,
            'devise' => $liv->devise_encaisse,
            'suivi_url' => url('/suivi/'.$liv->numero_suivi),
        ]);
    }

    /** GET /deliveries/{id}/courier — identité du livreur pour les parties (RF-SUI-07). */
    public function courierIdentity(Request $request, string $id): JsonResponse
    {
        $liv = $this->livraisonPartagee($request, $id);
        $livreur = $liv->livreur;

        return response()->json([
            'livreur' => $livreur ? [
                'prenom' => $livreur->utilisateur?->prenom ?? $livreur->utilisateur?->nom,
                'vehicule' => $livreur->vehicule,
                'note_moyenne' => $livreur->note_moyenne,
                'fiabilite' => $livreur->fiabilite(),
            ] : null,
        ]);
    }

    /** POST /couriers/me/sos — alerte de sécurité du livreur (RF-LVR-11). */
    public function sos(Request $request): JsonResponse
    {
        $livreur = $request->user()->livreur;
        abort_unless($livreur, 403, 'Profil livreur requis.');

        JournalAudit::query()->create([
            'action' => 'livreur.sos',
            'cible' => 'livreur',
            'cible_id' => $livreur->id,
            'details' => json_encode(['position' => $request->input('position')]),
            'date_action' => now(),
            'utilisateur_id' => $request->user()->id,
        ]);

        return response()->json(['alerte' => true], 201);
    }

    /** GET /deliveries/{id}/messages — chat court client/livreur (RF-COM-07). */
    public function messages(Request $request, string $id): JsonResponse
    {
        $liv = $this->livraisonPartagee($request, $id);

        return response()->json([
            'messages' => MessageLivraison::query()
                ->where('livraison_id', $liv->id)
                ->with('utilisateur:id,prenom,nom')
                ->orderBy('cree_le')->get()
                ->map(fn ($m) => [
                    'id' => $m->id,
                    'contenu' => $m->contenu,
                    'auteur' => $m->utilisateur?->prenom ?? $m->utilisateur?->nom,
                    'cree_le' => $m->cree_le,
                ])->values(),
        ]);
    }

    /** POST /deliveries/{id}/messages — envoie un message dans le chat. */
    public function storeMessage(Request $request, string $id): JsonResponse
    {
        $liv = $this->livraisonPartagee($request, $id);
        $data = $request->validate(['contenu' => ['required', 'string', 'min:1', 'max:500']]);

        $message = MessageLivraison::query()->create([
            'livraison_id' => $liv->id,
            'utilisateur_id' => $request->user()->id,
            'contenu' => $data['contenu'],
        ]);

        return response()->json(['message' => ['id' => $message->id]], 201);
    }

    // ---------- Adresses : depuis un partage (RF-ADR-03, RF-ADR-09) ----------

    /** POST /addresses/from-share — crée une adresse depuis un lien de position (RF-ADR-03). */
    public function addressFromShare(Request $request): JsonResponse
    {
        $data = $request->validate([
            'texte' => ['required', 'string', 'max:2000'],
            'libelle' => ['nullable', 'string', 'max:60'],
        ]);

        // Formats acceptés : "lat,lon", URL Google Maps (q= ou @lat,lon),
        // ou coordonnées dans le texte.
        $lat = $lng = null;
        if (preg_match('/@(-?\d+\.?\d*),(-?\d+\.?\d*)/', $data['texte'], $m)
            || preg_match('/[?&]q=(-?\d+\.?\d*),(-?\d+\.?\d*)/', $data['texte'], $m)
            || preg_match('/(-?\d+\.\d+),\s*(-?\d+\.\d+)/', $data['texte'], $m)) {
            [$lat, $lng] = [(float) $m[1], (float) $m[2]];
        }
        abort_unless($lat !== null && abs($lat) <= 90 && abs($lng) <= 180, 422, 'Position introuvable dans le lien.');

        $zone = Zone::query()->first()
            ?? Zone::query()->create(['nom' => 'Zone par défaut']);
        $adresse = Adresse::query()->create([
            'utilisateur_id' => $request->user()->id,
            'libelle' => $data['libelle'] ?? 'Position partagée',
            'repere' => 'Position partagée',
            'ville' => 'Lomé',
            'zone_id' => $zone->id,
            'principale' => false,
        ]);
        DB::statement('UPDATE adresse SET position = ST_GeogFromText(?) WHERE id = ?', [
            'SRID=4326;POINT('.$lng.' '.$lat.')', $adresse->id,
        ]);

        return response()->json(['adresse' => ['id' => $adresse->id, 'latitude' => $lat, 'longitude' => $lng]], 201);
    }

    /** POST /addresses/{id}/attachments — note vocale / photo façade (RF-ADR-09). */
    public function addressAttachment(Request $request, string $id): JsonResponse
    {
        $adresse = Adresse::query()->where('utilisateur_id', $request->user()->id)->findOrFail($id);
        $data = $request->validate([
            'type' => ['required', 'string', Rule::in(['note_vocale', 'photo_facade'])],
            'fichier_url' => ['required', 'string', 'max:500'],
        ]);

        $adresse->precisions = trim(($adresse->precisions ?? '').' ['.$data['type'].': '.$data['fichier_url'].']');
        $adresse->save();

        return response()->json(['adresse' => ['id' => $adresse->id]], 201);
    }

    // ---------- Abonnement : simulateur & prélèvement (RF-ABO-11, RF-ABO-13) ----------

    /** GET /subscription/simulate — estimation d'économie vs offre gratuite (RF-ABO-11). */
    public function simulate(Request $request): JsonResponse
    {
        $data = $request->validate([
            'profil' => ['required', 'string', Rule::in(['commercant', 'livreur'])],
            'ca_mensuel' => ['required', 'numeric', 'min:0'],
        ]);

        $gratuit = OffreAbonnement::query()
            ->where('profil', $data['profil'])->where('code', 'like', 'gratuit%')->where('active', true)->first();
        $pro = OffreAbonnement::query()
            ->where('profil', $data['profil'])->where('code', 'like', 'pro%')->where('active', true)->first();
        if (! $gratuit || ! $pro) {
            return response()->json(['simulation' => null], 404);
        }

        $ca = (float) $data['ca_mensuel'];
        $commissionGratuite = $ca * ((float) ($gratuit->taux_commission ?? 0) / 100);
        $commissionPro = $ca * ((float) ($pro->taux_commission ?? 0) / 100);

        return response()->json([
            'simulation' => [
                'ca_mensuel' => $ca,
                'gratuit' => ['commission' => round($commissionGratuite), 'cout_total' => round($commissionGratuite), 'prix' => (float) $gratuit->prix_mensuel],
                'pro' => ['commission' => round($commissionPro), 'cout_total' => round($commissionPro + (float) $pro->prix_mensuel), 'prix' => (float) $pro->prix_mensuel],
                'economie' => round($commissionGratuite - $commissionPro - (float) $pro->prix_mensuel),
            ],
        ]);
    }

    /** PATCH /subscription/payment-source — prélèvement sur gains (RF-ABO-13). */
    public function paymentSource(Request $request): JsonResponse
    {
        $data = $request->validate([
            'source' => ['required', 'string', Rule::in(['mobile_money', 'gains_livreur', 'portefeuille'])],
        ]);

        $user = $request->user();
        $prefs = $user->preferences ?? [];
        $prefs['subscription_source'] = $data['source'];
        $user->preferences = $prefs;
        $user->save();

        return response()->json(['source' => $data['source']]);
    }

    // ---------- Admin : codes promo (RF-ABO-14) ----------

    /** GET /admin/promo-codes — liste des codes promo. */
    public function promoCodesIndex(): JsonResponse
    {
        return response()->json(['codes_promo' => CodePromo::query()->orderByDesc('cree_le')->get()]);
    }

    /** POST /admin/promo-codes — crée un code promo (RF-ABO-14). */
    public function promoCodeStore(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'unique:code_promo,code'],
            'type' => ['required', 'string', Rule::in(['pourcentage', 'montant_fixe'])],
            'valeur' => ['required', 'numeric', 'min:0'],
            'devise' => ['nullable', 'string', 'size:3'],
            'debut' => ['nullable', 'date'],
            'fin' => ['nullable', 'date', 'after_or_equal:debut'],
            'limite_utilisation' => ['nullable', 'integer', 'min:0'],
            'boutique_id' => ['nullable', 'uuid', 'exists:boutique,id'],
        ]);
        $data['actif'] = $data['actif'] ?? true;
        $data['utilisations'] = 0;

        return response()->json(['code_promo' => CodePromo::query()->create($data)], 201);
    }

    /** PATCH /admin/promo-codes/{id} — active/désactive un code. */
    public function promoCodeUpdate(Request $request, string $id): JsonResponse
    {
        $promo = CodePromo::query()->findOrFail($id);
        $promo->fill($request->validate([
            'actif' => ['sometimes', 'boolean'],
            'fin' => ['nullable', 'date'],
            'limite_utilisation' => ['nullable', 'integer', 'min:0'],
        ]));
        $promo->save();

        return response()->json(['code_promo' => $promo]);
    }

    // ---------- Articles : promotions & import CSV (RF-ART-08/09) ----------

    /** POST /articles/{id}/promotions — crée une promotion (propriétaire/admin). */
    public function storePromotion(Request $request, string $id): JsonResponse
    {
        $article = Article::query()->with('boutique')->findOrFail($id);
        abort_unless(
            $article->boutique?->utilisateur_id === $request->user()->id || $request->user()->hasRole('administrateur'),
            403
        );

        $data = $request->validate([
            'prix_promo' => ['required', 'numeric', 'min:0'],
            'devise' => ['nullable', 'string', 'size:3'],
            'debut' => ['nullable', 'date'],
            'fin' => ['nullable', 'date', 'after_or_equal:debut'],
        ]);

        return response()->json([
            'promotion' => Promotion::query()->create($data + [
                'article_id' => $article->id,
                'active' => true,
            ]),
        ], 201);
    }

    /** POST /articles/import — import CSV titre;prix;stock;description (RF-ART-09). */
    public function importArticles(Request $request, string $shop): JsonResponse
    {
        $boutique = Boutique::query()->findOrFail($shop);
        abort_unless($boutique->utilisateur_id === $request->user()->id, 403);

        $request->validate(['fichier' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $chemin = $request->file('fichier')->getRealPath();
        $lignes = array_filter(array_map('trim', file($chemin) ?: []));
        $crees = 0;
        $erreurs = [];

        foreach (array_slice($lignes, 1) as $i => $ligne) { // ligne 1 = en-tête
            $cols = array_map('trim', explode(';', $ligne));
            if (count($cols) < 3) {
                $erreurs[] = 'Ligne '.($i + 2).': format invalide';

                continue;
            }
            [$titre, $prix, $stock] = $cols;
            if ($titre === '' || ! is_numeric($prix)) {
                $erreurs[] = 'Ligne '.($i + 2).': titre/prix invalide';

                continue;
            }
            Article::query()->create([
                'boutique_id' => $boutique->id,
                'titre' => $titre,
                'prix' => (int) $prix,
                'devise' => 'XOF',
                'stock' => is_numeric($stock) ? (int) $stock : 0,
                'etat' => 'brouillon',
                'suivi_stock' => true,
            ]);
            $crees++;
        }

        return response()->json(['importes' => $crees, 'erreurs' => $erreurs], 201);
    }

    // ---------- Livreur : documents & selfie (RF-CPT-04, RF-CNF-09) ----------

    /** POST /couriers/me/documents — upload d'un document livreur. */
    public function courierDocument(Request $request): JsonResponse
    {
        $livreur = $request->user()->livreur;
        abort_unless($livreur, 403, 'Profil livreur requis.');

        $data = $request->validate([
            'type' => ['required', 'string', Rule::in(['permis', 'assurance', 'carte_grise', 'selfie', 'autre'])],
            'fichier_url' => ['required', 'string', 'max:500'],
        ]);

        $doc = \App\Models\DocumentLivreur::query()->create([
            'livreur_id' => $livreur->id,
            'type' => $data['type'],
            'fichier_url' => $data['fichier_url'],
            'statut' => 'en_attente',
        ]);

        return response()->json(['document' => ['id' => $doc->id, 'statut' => $doc->statut]], 201);
    }

    /** GET /couriers/me/documents — documents du livreur. */
    public function courierDocuments(Request $request): JsonResponse
    {
        $livreur = $request->user()->livreur;
        abort_unless($livreur, 403, 'Profil livreur requis.');

        return response()->json([
            'documents' => \App\Models\DocumentLivreur::query()
                ->where('livreur_id', $livreur->id)->orderByDesc('cree_le')->get()
                ->map(fn ($d) => ['id' => $d->id, 'type' => $d->type, 'statut' => $d->statut]),
        ]);
    }

    /** POST /couriers/me/selfie — selfie de vérification à la mission (RF-CNF-09). */
    public function courierSelfie(Request $request): JsonResponse
    {
        $livreur = $request->user()->livreur;
        abort_unless($livreur, 403, 'Profil livreur requis.');

        $data = $request->validate(['fichier_url' => ['required', 'string', 'max:500']]);
        \App\Models\DocumentLivreur::query()->create([
            'livreur_id' => $livreur->id,
            'type' => 'selfie',
            'fichier_url' => $data['fichier_url'],
            'statut' => 'en_attente',
        ]);

        return response()->json(['enregistre' => true], 201);
    }

    // ---------- Helpers ----------

    private function panierDu(Request $request): Panier
    {
        $user = $request->user('sanctum');
        $guest = $request->header('X-Guest-Token');

        return Panier::query()
            ->when($user, fn ($q) => $q->where('utilisateur_id', $user->id))
            ->when(! $user && is_string($guest), fn ($q) => $q->where('jeton_invite', $guest))
            ->firstOrFail();
    }

    private function codePromoValide(string $code): ?CodePromo
    {
        $promo = CodePromo::query()->where('code', $code)->where('actif', true)->first();
        if (! $promo) {
            return null;
        }
        if ($promo->debut && now()->lt($promo->debut)) {
            return null;
        }
        if ($promo->fin && now()->gt($promo->fin)) {
            return null;
        }
        if ($promo->limite_utilisation !== null && $promo->utilisations >= $promo->limite_utilisation) {
            return null;
        }

        return $promo;
    }

    private function estPartieCommande(Request $request, Commande $commande): bool
    {
        $user = $request->user();

        return $commande->utilisateur_id === $user->id
            || $user->hasRole('administrateur')
            || Boutique::query()->where('id', $commande->boutique_id)->where('utilisateur_id', $user->id)->exists();
    }

    private function estProprietaireCible(Utilisateur $user, Avis $avis): bool
    {
        return match ($avis->cible_type) {
            'boutique' => Boutique::query()->where('id', $avis->cible_id)->where('utilisateur_id', $user->id)->exists(),
            'article' => Article::query()->where('id', $avis->cible_id)->whereHas('boutique', fn ($q) => $q->where('utilisateur_id', $user->id))->exists(),
            default => false,
        };
    }

    private function livraisonPartagee(Request $request, string $id): Livraison
    {
        $liv = Livraison::query()->with(['livreur.utilisateur', 'commande.boutique', 'adresse'])->findOrFail($id);
        $user = $request->user();

        $autorise = $user->hasRole('administrateur')
            || $liv->livreur?->utilisateur_id === $user->id
            || $liv->commande?->utilisateur_id === $user->id
            || ($liv->commande?->boutique && Boutique::query()
                ->where('id', $liv->commande->boutique->id)
                ->where('utilisateur_id', $user->id)->exists());
        abort_unless($autorise, 403, 'Accès refusé à cette livraison.');

        return $liv;
    }
}
