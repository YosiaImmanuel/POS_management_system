<?php

namespace App\Services;

use App\Models\KitchenStation;
use App\Models\KdsTicket;
use App\Models\Order;
use Illuminate\Validation\ValidationException;

class KdsService
{
    /**
     * Split an order's active items into per-station KDS tickets based on
     * the category → kitchen station routing.
     * Only for DINE_IN / TAKE_AWAY orders. Returns created tickets.
     *
     * @param  int[]|null $onlyItemIds  Batasi ke item tertentu (tambahan pesanan
     *                                  pada order yang sudah ada) agar item lama
     *                                  tidak dibuatkan tiket ulang.
     * @return KdsTicket[]
     */
    public function createTicketsForOrder(Order $order, ?array $onlyItemIds = null): array
    {
        if (!in_array($order->order_type, ['DINE_IN', 'TAKE_AWAY'])) {
            return [];
        }

        $items = $order->items()
            ->where('status', 'ACTIVE')
            ->when($onlyItemIds !== null, fn ($q) => $q->whereIn('id', $onlyItemIds))
            ->with('product')
            ->get();

        // Group order items per kitchen station
        $perStation = [];

        foreach ($items as $item) {
            $categoryId = $item->product?->category_id;

            $stationIds = $categoryId
                ? KitchenStation::where('outlet_id', $order->outlet_id)
                    ->whereHas('categories', fn ($q) => $q->where('categories.id', $categoryId))
                    ->pluck('id')
                    ->toArray()
                : [];

            // Fallback: first KDS-enabled station of the outlet
            if (empty($stationIds)) {
                $fallback = KitchenStation::where('outlet_id', $order->outlet_id)
                    ->where('is_kds_enabled', true)
                    ->first();
                $stationIds = $fallback ? [$fallback->id] : [];
            }

            foreach ($stationIds as $stationId) {
                $perStation[$stationId][] = $item->id;
            }
        }

        $tickets = [];

        foreach ($perStation as $stationId => $orderItemIds) {
            $ticket = KdsTicket::create([
                'order_id'           => $order->id,
                'kitchen_station_id' => $stationId,
                'status'             => 'PENDING',
                'priority'           => 'NORMAL',
            ]);

            foreach ($orderItemIds as $orderItemId) {
                $ticket->items()->create([
                    'order_item_id' => $orderItemId,
                    'status'        => 'PENDING',
                ]);
            }

            $tickets[] = $ticket->fresh(['items.orderItem.product', 'items.orderItem.variant', 'items.orderItem.modifiers', 'order']);
        }

        return $tickets;
    }

    /**
     * Cancel all non-SERVED tickets of an order (on void).
     *
     * @return KdsTicket[] Cancelled tickets (for broadcasting)
     */
    public function cancelTicketsForOrder(Order $order): array
    {
        $tickets = KdsTicket::where('order_id', $order->id)
            ->where('status', '!=', 'SERVED')
            ->where('status', '!=', 'CANCELLED')
            ->get();

        foreach ($tickets as $ticket) {
            $ticket->update(['status' => 'CANCELLED']);
        }

        return $tickets->map(fn ($t) => $t->fresh('order'))->all();
    }

    /**
     * Remove KDS ticket line(s) linked to voided order item(s).
     * Baris tiket dihapus (bukan diubah status) karena enum status
     * kds_ticket_items hanya mengenal PENDING/COOKING/DONE. Tiket yang
     * seluruh barisnya habis diberstatus CANCELLED agar hilang dari layar dapur.
     *
     * @param int[] $orderItemIds
     * @return KdsTicket[] Tiket yang berubah status (untuk broadcast)
     */
    public function cancelTicketLinesForItems(array $orderItemIds): array
    {
        if (empty($orderItemIds)) {
            return [];
        }

        $items = KdsTicketItem::whereIn('order_item_id', $orderItemIds)->with('ticket')->get();
        $affected = [];

        foreach ($items->groupBy('kds_ticket_id') as $ticketId => $ticketItems) {
            $ticket = $ticketItems->first()->ticket;
            if (!$ticket || in_array($ticket->status, ['CANCELLED', 'SERVED'])) {
                continue;
            }

            KdsTicketItem::whereIn('id', $ticketItems->pluck('id'))->delete();

            if (KdsTicketItem::where('kds_ticket_id', $ticketId)->doesntExist()) {
                $ticket->update(['status' => 'CANCELLED']);
            }

            $affected[] = $ticket->fresh('order');
        }

        return $affected;
    }

    /**
     * Advance a ticket through its lifecycle: PENDING → PREPARING → READY → SERVED.
     */
    public function advanceTicket(KdsTicket $ticket, string $status): KdsTicket
    {
        // Idempoten: klik ganda / permintaan yang meminta status yang sama
        // dianggap sukses tanpa efek (mencegah error 422 di layar KDS).
        if ($ticket->status === $status) {
            return $ticket->fresh(['items.orderItem.product', 'items.orderItem.variant', 'items.orderItem.modifiers', 'order']);
        }

        $allowedTransitions = [
            'PENDING'   => ['PREPARING'],
            'PREPARING' => ['READY'],
            'READY'     => ['SERVED'],
        ];

        $allowed = $allowedTransitions[$ticket->status] ?? [];

        if (!in_array($status, $allowed)) {
            throw ValidationException::withMessages([
                'status' => "Tiket berstatus {$ticket->status} tidak dapat diubah menjadi {$status}.",
            ]);
        }

        $updates = ['status' => $status];

        if ($status === 'PREPARING') {
            $updates['started_at'] = now();
        } elseif ($status === 'READY' || $status === 'SERVED') {
            // completed_at juga diperbarui saat SERVED agar tiket yang baru
            // disajikan hari ini tidak tersaring dari daftar "Selesai"
            // (query riwayat memakai completed_at = hari ini).
            $updates['completed_at'] = now();
        }

        $ticket->update($updates);

        // Sync item statuses
        $itemStatus = match ($status) {
            'PREPARING'     => 'COOKING',
            'READY', 'SERVED' => 'DONE',
            default         => null,
        };

        if ($itemStatus) {
            $ticket->items()->update(['status' => $itemStatus]);
        }

        return $ticket->fresh(['items.orderItem.product', 'items.orderItem.variant', 'items.orderItem.modifiers', 'order']);
    }
}
