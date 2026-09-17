<?php

namespace App\Events;

use App\Models\KdsTicket;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class KdsTicketStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public KdsTicket $ticket
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('kds.' . $this->ticket->kitchen_station_id);
    }

    public function broadcastWith(): array
    {
        return [
            'id'           => $this->ticket->id,
            'status'       => $this->ticket->status,
            'priority'     => $this->ticket->priority,
            'order_number' => $this->ticket->order?->order_number,
            'started_at'   => $this->ticket->started_at?->toIso8601String(),
            'completed_at' => $this->ticket->completed_at?->toIso8601String(),
        ];
    }
}
