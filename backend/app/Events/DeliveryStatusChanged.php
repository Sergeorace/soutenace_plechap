<?php

namespace App\Events;

use App\Models\Livraison;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Statut de livraison changé → canal livraison + boutique + client (RF-SUI-01/04). */
class DeliveryStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public readonly Livraison $livraison,
        public readonly string $statut,
    ) {}

    /** @return list<Channel> */
    public function broadcastOn(): array
    {
        $channels = [
            new PrivateChannel('delivery.'.$this->livraison->id),
            new PrivateChannel('livraison.'.$this->livraison->numero_suivi),
        ];
        if ($this->livraison->livreur_id) {
            $channels[] = new PrivateChannel('livreur.'.$this->livraison->livreur_id);
        }
        $boutiqueId = $this->livraison->commande?->boutique_id;
        if ($boutiqueId) {
            $channels[] = new PrivateChannel('boutique.'.$boutiqueId);
        }

        return $channels;
    }

    public function broadcastAs(): string
    {
        return 'delivery.status';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'livraison_id' => $this->livraison->id,
            'numero_suivi' => $this->livraison->numero_suivi,
            'statut' => $this->statut,
            'livreur_id' => $this->livraison->livreur_id,
            'at' => now()->toIso8601String(),
        ];
    }
}
