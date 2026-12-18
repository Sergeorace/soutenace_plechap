<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\JournalAudit;
use App\Models\MessageTicket;
use App\Models\TicketSupport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Tickets support client (RF-SUP-02) et file admin (RF-SUP-04). */
class TicketController extends Controller
{
    /** Ouvre un ticket (sujet + premier message). */
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'sujet' => ['required', 'string', 'max:200'],
            'contenu' => ['required', 'string', 'max:5000'],
            'commande_id' => ['nullable', 'uuid', 'exists:commande,id'],
            'livraison_id' => ['nullable', 'uuid', 'exists:livraison,id'],
        ]);

        $ticket = TicketSupport::query()->create([
            'sujet' => $data['sujet'],
            'statut' => 'ouvert',
            'utilisateur_id' => $request->user()->id,
            'commande_id' => $data['commande_id'] ?? null,
            'livraison_id' => $data['livraison_id'] ?? null,
        ]);
        $this->createMessage($ticket, $request->user()->id, $data['contenu']);

        return response()->json(['ticket' => $this->payload($ticket->fresh('messages'))], 201);
    }

    /** Mes tickets. */
    public function mine(Request $request): JsonResponse
    {
        $tickets = TicketSupport::query()->where('utilisateur_id', $request->user()->id)
            ->orderByDesc('ouvert_le')->paginate(20);

        return response()->json([
            'tickets' => $tickets->getCollection()->map(fn ($t) => $this->payload($t)),
            'meta' => ['total' => $tickets->total()],
        ]);
    }

    /** Détail d'un ticket avec ses messages (hors notes internes pour le client). */
    public function show(Request $request, string $id): JsonResponse
    {
        $ticket = $this->findVisible($request, $id);
        $admin = $this->estAdmin($request);

        $messages = $ticket->messages()
            ->with('utilisateur:id,nom,telephone')
            ->when(! $admin, fn ($q) => $q->where('interne', false))
            ->orderBy('date_msg')->get()
            ->map(fn ($m) => [
                'id' => $m->id,
                'contenu' => $m->contenu,
                'interne' => (bool) $m->interne,
                'auteur' => $m->utilisateur?->nom ?? $m->utilisateur?->telephone,
                'date_msg' => $m->date_msg,
            ]);

        return response()->json(['ticket' => $this->payload($ticket) + ['messages' => $messages]]);
    }

    /** Le client répond à son ticket. */
    public function addMessage(Request $request, string $id): JsonResponse
    {
        $ticket = $this->findVisible($request, $id);
        abort_if(in_array($ticket->statut, ['resolu', 'ferme'], true), 422, 'Ticket clôturé.');
        $data = $request->validate(['contenu' => ['required', 'string', 'max:5000']]);

        $this->createMessage($ticket, $request->user()->id, $data['contenu']);
        if ($ticket->statut === 'en_cours') {
            $ticket->statut = 'ouvert';
            $ticket->save();
        }

        return response()->json(['ticket' => $this->payload($ticket->fresh())], 201);
    }

    /** File admin des tickets (RF-SUP-04). */
    public function adminIndex(Request $request): JsonResponse
    {
        abort_unless($this->estAdmin($request), 403);

        $tickets = TicketSupport::query()
            ->when($request->query('statut'), fn ($q, $s) => $q->where('statut', $s))
            ->with('utilisateur:id,nom,telephone')
            ->orderBy('ouvert_le')->paginate(30);

        return response()->json([
            'tickets' => $tickets->getCollection()->map(fn ($t) => $this->payload($t)),
            'meta' => ['total' => $tickets->total()],
        ]);
    }

    /** Réponse admin (visible client) ou note interne + changement de statut. */
    public function adminReply(Request $request, string $id): JsonResponse
    {
        abort_unless($this->estAdmin($request), 403);

        $ticket = TicketSupport::query()->findOrFail($id);
        $data = $request->validate([
            'contenu' => ['required', 'string', 'max:5000'],
            'interne' => ['nullable', 'boolean'],
            'statut' => ['nullable', 'in:ouvert,en_cours,resolu,ferme'],
        ]);

        $this->createMessage($ticket, $request->user()->id, $data['contenu'], (bool) ($data['interne'] ?? false));
        if (! empty($data['statut'])) {
            $ticket->statut = $data['statut'];
            if (in_array($data['statut'], ['ferme', 'resolu'], true)) {
                $ticket->clos_le = now();
            }
            $ticket->traite_par_id = $request->user()->id;
            $ticket->save();
        }

        JournalAudit::query()->create([
            'action' => 'ticket.reponse',
            'cible' => 'ticket_support',
            'cible_id' => $ticket->id,
            'details' => json_encode(['statut' => $data['statut'] ?? null]),
            'date_action' => now(),
            'utilisateur_id' => $request->user()->id,
        ]);

        return response()->json(['ticket' => $this->payload($ticket->fresh())], 201);
    }

    private function createMessage(TicketSupport $ticket, string $utilisateurId, string $contenu, bool $interne = false): void
    {
        MessageTicket::query()->create([
            'ticket_support_id' => $ticket->id,
            'utilisateur_id' => $utilisateurId,
            'contenu' => $contenu,
            'interne' => $interne,
            'date_msg' => now(),
        ]);
    }

    private function findVisible(Request $request, string $id): TicketSupport
    {
        $ticket = TicketSupport::query()->with('messages')->findOrFail($id);
        $user = $request->user();
        abort_unless($ticket->utilisateur_id === $user->id || $this->estAdmin($request), 403);

        return $ticket;
    }

    private function estAdmin(Request $request): bool
    {
        return $request->user()->hasRole('administrateur') || $request->user()->hasRole('gestionnaire');
    }

    /** @return array<string, mixed> */
    private function payload(TicketSupport $t): array
    {
        return [
            'id' => $t->id,
            'sujet' => $t->sujet,
            'statut' => $t->statut,
            'commande_id' => $t->commande_id,
            'livraison_id' => $t->livraison_id,
            'utilisateur' => $t->utilisateur ? ['nom' => $t->utilisateur->nom, 'telephone' => $t->utilisateur->telephone] : null,
            'messages_count' => $t->messages?->count() ?? $t->messages()->count(),
            'ouvert_le' => $t->ouvert_le,
            'clos_le' => $t->clos_le,
        ];
    }
}
