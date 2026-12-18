<?php

namespace App\Events;

use App\Models\PositionGps;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Nouvelle position livreur → suivi client & boutique (RF-SUI-02). */
class PositionUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly PositionGps $position) {}

    /** @return list<Channel> */
    public function broadcastOn(): array
    {
        $livraisons = $this->position->livreur?->livraisons()
            ->whereIn('statut', ['assignee', 'acceptee', 'en_route_retrait', 'colis_recupere', 'en_cours_livraison', 'arrive_destination'])
            ->get(['id', 'numero_suivi']);

        $channels = [];
        foreach ($livraisons as $l) {
            $channels[] = new PrivateChannel('delivery.'.$l->id);
            $channels[] = new PrivateChannel('livraison.'.$l->numero_suivi);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'position.updated';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'livreur_id' => $this->position->livreur_id,
            'latitude' => $this->position->latitude,
            'longitude' => $this->position->longitude,
            'vitesse' => $this->position->vitesse,
            'releve_le' => $this->position->releve_le,
        ];
    }
}
