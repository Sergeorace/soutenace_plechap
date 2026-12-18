<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Centre de notifications in-app (RF-COM-09). */
class NotificationController extends Controller
{
    /** Notifications de l'utilisateur, non lues d'abord. */
    public function index(Request $request): JsonResponse
    {
        $notifications = Notification::query()
            ->where('utilisateur_id', $request->user()->id)
            ->orderByDesc('lue')
            ->orderByDesc('cree_le')
            ->paginate(30);

        return response()->json([
            'notifications' => $notifications->getCollection()->map(fn ($n) => $this->payload($n)),
            'meta' => [
                'total' => $notifications->total(),
                'non_lues' => Notification::query()
                    ->where('utilisateur_id', $request->user()->id)->where('lue', false)->count(),
            ],
        ]);
    }

    /** Marque une notification comme lue. */
    public function markRead(Request $request, string $id): JsonResponse
    {
        $n = Notification::query()
            ->where('utilisateur_id', $request->user()->id)->findOrFail($id);
        $n->lue = true;
        $n->save();

        return response()->json(['notification' => $this->payload($n)]);
    }

    /** Marque toutes les notifications comme lues. */
    public function markAllRead(Request $request): JsonResponse
    {
        Notification::query()
            ->where('utilisateur_id', $request->user()->id)->where('lue', false)
            ->update(['lue' => true]);

        return response()->json(['ok' => true]);
    }

    /** Nombre de notifications non lues (badge). */
    public function unreadCount(Request $request): JsonResponse
    {
        return response()->json([
            'non_lues' => Notification::query()
                ->where('utilisateur_id', $request->user()->id)->where('lue', false)->count(),
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(Notification $n): array
    {
        return [
            'id' => $n->id,
            'canal' => $n->canal,
            'titre' => $n->titre,
            'contenu' => $n->contenu,
            'lue' => (bool) $n->lue,
            'envoyee_le' => $n->envoyee_le,
            'cree_le' => $n->cree_le,
        ];
    }
}
