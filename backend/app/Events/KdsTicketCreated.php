<?php

namespace App\Events;

use App\Models\KdsTicket;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class KdsTicketCreated implements ShouldBroadcastNow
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
        $order = $this->ticket->order;

        return [
            'id'               => $this->ticket->id,
            'status'           => $this->ticket->status,
            'priority'         => $this->ticket->priority,
            'order_number'     => $order?->order_number,
            'order_type'       => $order?->order_type,
            'table_identifier' => $order?->table_identifier,
            'created_at'       => $this->ticket->created_at?->toIso8601String(),
            'items'            => $this->ticket->items->map(fn ($item) => [
                'name'      => $item->orderItem?->product?->name,
                'variant'   => $item->orderItem?->variant?->name,
                'modifiers' => $item->orderItem?->modifiers?->map(fn ($m) => [
                    'id'   => $m->id,
                    'name' => $m->name,
                ])->values()->toArray() ?? [],
                'quantity'  => $item->orderItem?->quantity,
                'notes'     => $item->orderItem?->notes,
            ])->toArray(),
        ];
    }
}
