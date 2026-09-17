<?php

namespace App\Events;

use App\Models\DiningTable;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;

class DiningTableStatusChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets;

    public function __construct(
        public DiningTable $table
    ) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('outlets.' . $this->table->area->outlet_id);
    }

    public function broadcastWith(): array
    {
        return [
            'id'               => $this->table->id,
            'table_number'     => $this->table->table_number,
            'status'           => $this->table->status,
            'current_order_id' => $this->table->current_order_id,
            'running_total'    => $this->table->currentOrder?->total_amount,
        ];
    }
}
