<?php

namespace App\Events;

use App\Models\OffreCourse;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Offre de course → canal livreur (RF-LVR-01). */
class MissionOffered implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public readonly OffreCourse $offre) {}

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('courier.'.$this->offre->livreur_id)];
    }

    public function broadcastAs(): string
    {
        return 'mission.offered';
    }

    /** @return array<string, mixed> */
    public function broadcastWith(): array
    {
        return [
            'offre_id' => $this->offre->id,
            'livraison_id' => $this->offre->livraison_id,
            'gain' => $this->offre->gain,
            'expire_le' => $this->offre->expire_le,
        ];
    }
}
